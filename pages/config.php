<?php
# CustomStatuses — creates issue statuses (name, position, color, workflow). Mapping statuses for some users is
# StatusMapper's job, not this plugin's.
# Same permission MantisBT requires to manage plugins (default ADMINISTRATOR).
access_ensure_global_level( config_get( 'manage_plugin_threshold' ) );

$t_page = plugin_page( 'config', true );

function customstatuses_find( $p_id ) {
    foreach ( CustomStatusesPlugin::all_statuses() as $t_row ) {
        if ( (int) $t_row['id'] === (int) $p_id ) {
            return $t_row;
        }
    }
    return null;
}

/** #rrggbb for the color picker (MantisBT colors may be names or #rgb). */
function customstatuses_hex( $p_color ) {
    if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $p_color ) ) {
        return strtolower( $p_color );
    }
    if ( preg_match( '/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $p_color, $m ) ) {
        return strtolower( '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] );
    }
    return '#ffffff';
}

/** Black or white text, whichever reads better on the given background. */
function customstatuses_text_color( $p_hex ) {
    $t_hex = ltrim( customstatuses_hex( $p_hex ), '#' );
    $t_luma = 0.299 * hexdec( substr( $t_hex, 0, 2 ) ) + 0.587 * hexdec( substr( $t_hex, 2, 2 ) ) + 0.114 * hexdec( substr( $t_hex, 4, 2 ) );
    return $t_luma > 150 ? '#222' : '#fff';
}

/** A status drawn as a pill in its own color. */
function customstatuses_pill( $p_value, $p_label ) {
    $t_bg = customstatuses_hex( get_status_color( $p_value, null, ALL_PROJECTS ) );
    return '<span class="cs-pill" data-status="' . (int) $p_value . '" style="background:' . $t_bg . ';color:'
        . customstatuses_text_color( $t_bg ) . '">' . string_html_specialchars( $p_label ) . '</span>';
}

/** Name in use by any status (on all projects and on projects with their own list)? */
function customstatuses_name_used( $p_name ) {
    foreach ( CustomStatusesPlugin::target_projects() as $t_project_id ) {
        $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );
        if ( in_array( $p_name, $t_enum, true ) ) {
            return true;
        }
    }
    return false;
}

/** Status values posted as checkboxes. */
function customstatuses_values( $p_field ) {
    return array_map( 'intval', gpc_get_int_array( $p_field, array() ) );
}

function customstatuses_redirect( $p_query ) {
    global $t_page;
    print_header_redirect( $t_page . $p_query );
}

// ── Actions ──────────────────────────────────────────────────────────────────

$t_action = gpc_get_string( 'action', '' );

if ( $t_action === 'add' || $t_action === 'update' ) {
    form_security_validate( 'customstatuses_' . $t_action );
    $t_label = trim( gpc_get_string( 'label', '' ) );
    $t_color = trim( gpc_get_string( 'color', '#ffffff' ) );
    $t_from  = customstatuses_values( 'from' );
    $t_to    = customstatuses_values( 'to' );
    form_security_purge( 'customstatuses_' . $t_action );

    if ( $t_label === '' || strpbrk( $t_label, ',:' ) !== false ) {
        customstatuses_redirect( '&err=error_label' );
    }
    if ( !preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color ) ) {
        customstatuses_redirect( '&err=error_color' );
    }

    if ( $t_action === 'add' ) {
        $t_value = CustomStatusesPlugin::value_after( gpc_get_int( 'after', 0 ) );
        if ( $t_value === null ) {
            customstatuses_redirect( '&err=error_no_room' );
        }
        # Code from the name; a number is added if another status already uses it.
        $t_base = CustomStatusesPlugin::code_from_label( $t_label );
        $t_name = $t_base;
        for ( $i = 2; customstatuses_name_used( $t_name ); $i++ ) {
            $t_name = $t_base . '_' . $i;
        }
        db_query( 'INSERT INTO ' . plugin_table( 'status' ) . ' (value, name, label, color) VALUES ('
            . db_param() . ', ' . db_param() . ', ' . db_param() . ', ' . db_param() . ')',
            array( $t_value, $t_name, $t_label, $t_color ) );
    } else {
        $t_row = customstatuses_find( gpc_get_int( 'status_id', 0 ) );
        if ( $t_row === null ) {
            customstatuses_redirect( '' );
        }
        $t_value = (int) $t_row['value'];
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET label = ' . db_param() . ', color = ' . db_param()
            . ' WHERE id = ' . db_param(), array( $t_label, $t_color, (int) $t_row['id'] ) );
    }

    CustomStatusesPlugin::apply_to_config();
    if ( !CustomStatusesPlugin::workflow_is_free() ) {
        CustomStatusesPlugin::set_transitions( $t_value, $t_from, $t_to );
    }
    customstatuses_redirect( '&msg=saved' );
}

if ( $t_action === 'colors' ) {
    # One save for the colors of every status, also the ones defined in MantisBT's configuration.
    form_security_validate( 'customstatuses_colors' );
    $t_colors = gpc_get_string_array( 'colors', array() );
    form_security_purge( 'customstatuses_colors' );
    $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, ALL_PROJECTS ) );
    foreach ( $t_colors as $t_value => $t_color ) {
        $t_value = (int) $t_value;
        if ( !isset( $t_enum[ $t_value ] ) || !preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color ) ) {
            continue;
        }
        if ( customstatuses_hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) === strtolower( $t_color ) ) {
            continue; # unchanged
        }
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET color = ' . db_param() . ' WHERE value = ' . db_param(),
            array( $t_color, $t_value ) );
        CustomStatusesPlugin::set_color( $t_value, $t_color );
    }
    customstatuses_redirect( '&msg=colors_saved' );
}

if ( $t_action === 'delete' ) {
    form_security_validate( 'customstatuses_delete' );
    $t_row = customstatuses_find( gpc_get_int( 'status_id' ) );
    form_security_purge( 'customstatuses_delete' );
    if ( $t_row !== null ) {
        if ( CustomStatusesPlugin::bugs_in_status( $t_row['value'] ) > 0 ) {
            customstatuses_redirect( '&err=error_in_use' );
        }
        if ( !CustomStatusesPlugin::workflow_is_free() ) {
            CustomStatusesPlugin::set_transitions( (int) $t_row['value'], array(), array() );
        }
        db_query( 'DELETE FROM ' . plugin_table( 'status' ) . ' WHERE id = ' . db_param(), array( (int) $t_row['id'] ) );
        CustomStatusesPlugin::apply_to_config( array( (int) $t_row['value'] => $t_row['name'] ) );
    }
    customstatuses_redirect( '&msg=deleted' );
}

// ── Data ─────────────────────────────────────────────────────────────────────

$t_err = gpc_get_string( 'err', '' );
if ( !in_array( $t_err, array( 'error_label', 'error_color', 'error_no_room', 'error_in_use' ), true ) ) {
    $t_err = '';
}
$t_msg = gpc_get_string( 'msg', '' );
if ( !in_array( $t_msg, array( 'saved', 'colors_saved', 'deleted' ), true ) ) {
    $t_msg = '';
}

$t_custom = array();
foreach ( CustomStatusesPlugin::all_statuses() as $t_row ) {
    $t_custom[ (int) $t_row['value'] ] = $t_row;
}
$t_enum     = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, ALL_PROJECTS ) );
$t_resolved = (int) config_get( 'bug_resolved_status_threshold', null, NO_USER, ALL_PROJECTS );
$t_free     = CustomStatusesPlugin::workflow_is_free();
$t_edit     = customstatuses_find( gpc_get_int( 'status_id', 0 ) );
$t_trans    = $t_edit ? CustomStatusesPlugin::transitions( (int) $t_edit['value'] ) : array( 'from' => array(), 'to' => array() );

$t_labels = array();
foreach ( $t_enum as $t_value => $t_name ) {
    $t_labels[ $t_value ] = get_enum_element( 'status', $t_value );
}
# MantisBT keys colors by the status code: statuses sharing a code share the color too.
$t_shared = array();
foreach ( $t_enum as $t_value => $t_name ) {
    foreach ( $t_enum as $t_other => $t_other_name ) {
        if ( $t_other !== $t_value && $t_other_name === $t_name ) {
            $t_shared[ $t_value ][] = $t_labels[ $t_other ];
        }
    }
}

layout_page_header( plugin_lang_get( 'plugin_name' ) );
layout_page_begin();
print_manage_menu( 'manage_plugin_page.php' );
?>
<link rel="stylesheet" href="<?php echo string_attribute( plugin_file( 'customstatuses.css' ) ) ?>">

<div class="col-md-12 col-xs-12 cs-page">

    <?php if ( $t_err !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-danger"><?php echo plugin_lang_get( $t_err ) ?></div>
    <?php endif ?>
    <?php if ( $t_msg !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-success"><?php echo plugin_lang_get( 'msg_' . $t_msg ) ?></div>
    <?php endif ?>

    <!-- The life of a ticket, in order: open statuses, then resolved ones -->
    <div class="space-10"></div>
    <div class="widget-box widget-color-blue2">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo plugin_lang_get( 'order_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main cs-strip">
            <?php $t_first_resolved = true; ?>
            <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                <?php if ( $t_value >= $t_resolved && $t_first_resolved ): $t_first_resolved = false; ?>
                    <span class="cs-divider"><?php echo plugin_lang_get( 'kind_resolved' ) ?> →</span>
                <?php endif ?>
                <?php echo customstatuses_pill( $t_value, $t_labels[ $t_value ] ) ?>
            <?php endforeach ?>
        </div></div>
    </div>

    <div class="row">
    <!-- Statuses and colors -->
    <div class="col-md-6 col-xs-12">
    <div class="space-10"></div>
    <div class="widget-box widget-color-blue2">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo plugin_lang_get( 'statuses_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main no-padding">
            <form id="customstatuses-colors" method="post" action="<?php echo plugin_page( 'config' ) ?>">
                <?php echo form_security_field( 'customstatuses_colors' ) ?>
                <input type="hidden" name="action" value="colors">
            </form>
            <table class="table table-condensed table-hover cs-table">
                <tbody>
                <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                    <?php $t_row = isset( $t_custom[ $t_value ] ) ? $t_custom[ $t_value ] : null; ?>
                    <tr<?php echo ( $t_edit && (int) $t_edit['value'] === (int) $t_value ) ? ' class="info"' : '' ?>>
                        <td><?php echo customstatuses_pill( $t_value, $t_labels[ $t_value ] ) ?>
                            <?php if ( isset( $t_shared[ $t_value ] ) ): ?>
                                <div class="cs-muted"><?php echo sprintf( plugin_lang_get( 'shared_color' ),
                                    string_html_specialchars( implode( ', ', $t_shared[ $t_value ] ) ) ) ?></div>
                            <?php endif ?></td>
                        <td class="cs-color"><input type="color" form="customstatuses-colors" data-status="<?php echo (int) $t_value ?>" data-code="<?php echo string_attribute( $t_name ) ?>"
                                   name="colors[<?php echo (int) $t_value ?>]" title="<?php echo string_attribute( plugin_lang_get( 'col_color' ) ) ?>"
                                   value="<?php echo string_attribute( customstatuses_hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) ) ?>"></td>
                        <td class="cs-actions">
                        <?php if ( $t_row ): ?>
                            <a class="btn btn-xs btn-white btn-primary" href="<?php echo string_attribute( $t_page . '&status_id=' . (int) $t_row['id'] ) ?>"><?php echo plugin_lang_get( 'edit' ) ?></a>
                            <form method="post" action="<?php echo plugin_page( 'config' ) ?>" class="cs-inline cs-confirm"
                                  data-confirm="<?php echo string_attribute( plugin_lang_get( 'confirm_delete' ) ) ?>">
                                <?php echo form_security_field( 'customstatuses_delete' ) ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="status_id" value="<?php echo (int) $t_row['id'] ?>">
                                <button type="submit" class="btn btn-xs btn-white btn-danger"><?php echo plugin_lang_get( 'delete' ) ?></button>
                            </form>
                        <?php else: ?>
                            <span class="cs-muted"><?php echo plugin_lang_get( 'system_status' ) ?></span>
                        <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
            <div class="widget-toolbox padding-8 clearfix">
                <span class="cs-muted"><?php echo plugin_lang_get( 'help_colors' ) ?></span>
                <button type="submit" form="customstatuses-colors" class="btn btn-primary btn-sm pull-right"><?php echo plugin_lang_get( 'save_colors' ) ?></button>
            </div>
        </div></div>
    </div>
    </div>

    <!-- New / edit status -->
    <div class="col-md-6 col-xs-12">
    <div class="space-10"></div>
    <div class="widget-box <?php echo $t_edit ? 'widget-color-orange' : 'widget-color-green' ?>">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo $t_edit
                ? plugin_lang_get( 'edit_title' ) . ': ' . string_html_specialchars( $t_edit['label'] )
                : plugin_lang_get( 'add_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main">
            <form method="post" action="<?php echo plugin_page( 'config' ) ?>" class="cs-form">
                <?php echo form_security_field( $t_edit ? 'customstatuses_update' : 'customstatuses_add' ) ?>
                <input type="hidden" name="action" value="<?php echo $t_edit ? 'update' : 'add' ?>">
                <?php if ( $t_edit ): ?><input type="hidden" name="status_id" value="<?php echo (int) $t_edit['id'] ?>"><?php endif ?>

                <div class="cs-step">
                    <label class="cs-label"><span class="cs-num">1</span> <?php echo plugin_lang_get( 'step_name' ) ?></label>
                    <div class="cs-row">
                        <input type="text" name="label" maxlength="128" class="form-control input-sm cs-name" required
                               placeholder="<?php echo string_attribute( plugin_lang_get( 'placeholder_label' ) ) ?>"
                               value="<?php echo $t_edit ? string_attribute( $t_edit['label'] ) : '' ?>">
                        <input type="color" name="color" class="cs-new-color" title="<?php echo string_attribute( plugin_lang_get( 'col_color' ) ) ?>"
                               value="<?php echo $t_edit ? string_attribute( $t_edit['color'] ) : '#d9edf7' ?>">
                        <span class="cs-pill cs-preview" style="background:<?php echo $t_edit ? string_attribute( $t_edit['color'] ) : '#d9edf7' ?>;color:#222"><?php
                            echo $t_edit ? string_html_specialchars( $t_edit['label'] ) : plugin_lang_get( 'preview' ) ?></span>
                    </div>
                    <div class="cs-muted"><?php echo plugin_lang_get( 'help_label' ) ?></div>
                </div>

                <?php if ( !$t_edit ): ?>
                <div class="cs-step">
                    <label class="cs-label"><span class="cs-num">2</span> <?php echo plugin_lang_get( 'step_position' ) ?></label>
                    <select name="after" class="form-control input-sm">
                        <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                            <option value="<?php echo (int) $t_value ?>"><?php echo plugin_lang_get( 'after' ) . ' ' . string_html_specialchars( $t_labels[ $t_value ] )
                                . ( $t_value >= $t_resolved ? ' (' . plugin_lang_get( 'kind_resolved' ) . ')' : '' ) ?></option>
                        <?php endforeach ?>
                    </select>
                    <div class="cs-muted"><?php echo sprintf( plugin_lang_get( 'help_position' ),
                        string_html_specialchars( get_enum_element( 'status', $t_resolved ) ) ) ?></div>
                </div>
                <?php endif ?>

                <div class="cs-step">
                    <label class="cs-label"><span class="cs-num"><?php echo $t_edit ? 2 : 3 ?></span> <?php echo plugin_lang_get( 'step_workflow' ) ?></label>
                    <?php if ( $t_free ): ?>
                        <div class="cs-muted"><?php echo plugin_lang_get( 'workflow_free' ) ?></div>
                    <?php else: ?>
                        <?php foreach ( array( 'from' => 'comes_from', 'to' => 'goes_to' ) as $t_field => $t_caption ): ?>
                        <div class="cs-sub"><?php echo plugin_lang_get( $t_caption ) ?></div>
                        <div class="cs-checks">
                            <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                                <?php if ( $t_edit && (int) $t_edit['value'] === (int) $t_value ) { continue; } ?>
                                <label class="cs-check">
                                    <input type="checkbox" name="<?php echo $t_field ?>[]" value="<?php echo (int) $t_value ?>"
                                        <?php echo in_array( (int) $t_value, $t_trans[ $t_field ], true ) ? 'checked' : '' ?>>
                                    <?php echo customstatuses_pill( $t_value, $t_labels[ $t_value ] ) ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>

                <div class="cs-buttons">
                    <input type="submit" class="btn btn-primary btn-sm" value="<?php echo plugin_lang_get( $t_edit ? 'save' : 'add' ) ?>">
                    <?php if ( $t_edit ): ?><a class="btn btn-default btn-sm" href="<?php echo string_attribute( $t_page ) ?>"><?php echo plugin_lang_get( 'cancel' ) ?></a><?php endif ?>
                </div>
            </form>
        </div></div>
    </div>
    </div>
    </div>
</div>
<script src="<?php echo string_attribute( plugin_file( 'customstatuses.js' ) ) ?>"></script>

<?php layout_page_end(); ?>
