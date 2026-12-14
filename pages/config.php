<?php
# Same permission MantisBT requires to manage plugins (default ADMINISTRATOR).
access_ensure_global_level( config_get( 'manage_plugin_threshold' ) );

$t_page = plugin_page( 'config', true );

/** Validates the form; returns the error string key or ''. */
function customstatuses_validate( $p_value, $p_name, $p_label, $p_color, $p_ignore_id ) {
    if ( $p_value <= 0 || $p_value > 999 ) {
        return 'error_value';
    }
    if ( !preg_match( '/^[a-z][a-z0-9_ ]{0,63}$/', $p_name ) ) {
        return 'error_name';
    }
    if ( $p_label === '' || strpbrk( $p_label, ',:' ) !== false ) {
        return 'error_label';
    }
    if ( !preg_match( '/^#[0-9a-fA-F]{6}$/', $p_color ) ) {
        return 'error_color';
    }
    # Value and name must not collide with any status already known to MantisBT (other than this one),
    # on all projects and on every project with its own status list: the plugin writes into all of them.
    $t_self = customstatuses_find( $p_ignore_id );
    foreach ( CustomStatusesPlugin::target_projects() as $t_project_id ) {
        $t_existing = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );
        if ( $t_self !== null ) {
            unset( $t_existing[ (int) $t_self['value'] ] );
        }
        if ( isset( $t_existing[ $p_value ] ) ) {
            return 'error_value_used';
        }
        if ( in_array( $p_name, $t_existing, true ) ) {
            return 'error_name_used';
        }
    }
    return '';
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

function customstatuses_find( $p_id ) {
    foreach ( CustomStatusesPlugin::all_statuses() as $t_row ) {
        if ( (int) $t_row['id'] === (int) $p_id ) {
            return $t_row;
        }
    }
    return null;
}

// ── Actions ──────────────────────────────────────────────────────────────────

$t_action = gpc_get_string( 'action', '' );

if ( $t_action === 'add' || $t_action === 'update' ) {
    form_security_validate( 'customstatuses_' . $t_action );
    $t_id    = gpc_get_int( 'status_id', 0 );
    $t_value = gpc_get_int( 'value', 0 );
    $t_name  = strtolower( trim( gpc_get_string( 'name', '' ) ) );
    $t_label = trim( gpc_get_string( 'label', '' ) );
    $t_color = trim( gpc_get_string( 'color', '#ffffff' ) );
    $t_old   = $t_action === 'update' ? customstatuses_find( $t_id ) : null;
    if ( $t_action === 'update' && $t_old === null ) {
        print_header_redirect( $t_page );
    }
    if ( $t_old !== null ) {
        # Value and name of a status in use are not changed: tickets and history refer to them.
        $t_value = (int) $t_old['value'];
        $t_name  = $t_old['name'];
    }

    $t_err = customstatuses_validate( $t_value, $t_name, $t_label, $t_color, $t_id );
    form_security_purge( 'customstatuses_' . $t_action );
    if ( $t_err !== '' ) {
        print_header_redirect( $t_page . '&err=' . $t_err . ( $t_id ? '&status_id=' . $t_id : '' ) );
    }

    if ( $t_old === null ) {
        db_query( 'INSERT INTO ' . plugin_table( 'status' ) . ' (value, name, label, color) VALUES ('
            . db_param() . ', ' . db_param() . ', ' . db_param() . ', ' . db_param() . ')',
            array( $t_value, $t_name, $t_label, $t_color ) );
    } else {
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET label = ' . db_param() . ', color = ' . db_param()
            . ' WHERE id = ' . db_param(), array( $t_label, $t_color, $t_id ) );
    }
    CustomStatusesPlugin::apply_to_config();
    print_header_redirect( $t_page . '&msg=saved' );
}

if ( $t_action === 'color' ) {
    # Color of any status, also the ones defined in MantisBT's configuration.
    form_security_validate( 'customstatuses_color' );
    $t_value = gpc_get_int( 'value' );
    $t_color = trim( gpc_get_string( 'color', '' ) );
    form_security_purge( 'customstatuses_color' );
    if ( !preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color ) ) {
        print_header_redirect( $t_page . '&err=error_color' );
    }
    db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET color = ' . db_param() . ' WHERE value = ' . db_param(),
        array( $t_color, $t_value ) );
    CustomStatusesPlugin::set_color( $t_value, $t_color );
    print_header_redirect( $t_page . '&msg=saved' );
}

if ( $t_action === 'delete' ) {
    form_security_validate( 'customstatuses_delete' );
    $t_row = customstatuses_find( gpc_get_int( 'status_id' ) );
    form_security_purge( 'customstatuses_delete' );
    if ( $t_row !== null ) {
        if ( CustomStatusesPlugin::bugs_in_status( $t_row['value'] ) > 0 ) {
            print_header_redirect( $t_page . '&err=error_in_use' );
        }
        db_query( 'DELETE FROM ' . plugin_table( 'status' ) . ' WHERE id = ' . db_param(), array( (int) $t_row['id'] ) );
        CustomStatusesPlugin::apply_to_config( array( (int) $t_row['value'] => $t_row['name'] ) );
    }
    print_header_redirect( $t_page . '&msg=deleted' );
}

// ── Data ─────────────────────────────────────────────────────────────────────

$t_errors = array( 'error_value', 'error_name', 'error_label', 'error_color', 'error_value_used', 'error_name_used', 'error_in_use' );
$t_err = gpc_get_string( 'err', '' );
if ( !in_array( $t_err, $t_errors, true ) ) {
    $t_err = '';
}
$t_msg = gpc_get_string( 'msg', '' );
if ( !in_array( $t_msg, array( 'saved', 'deleted' ), true ) ) {
    $t_msg = '';
}

$t_custom = array();
foreach ( CustomStatusesPlugin::all_statuses() as $t_row ) {
    $t_custom[ (int) $t_row['value'] ] = $t_row;
}
$t_enum   = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, ALL_PROJECTS ) );
$t_edit   = customstatuses_find( gpc_get_int( 'status_id', 0 ) );

layout_page_header( plugin_lang_get( 'plugin_name' ) );
layout_page_begin();
print_manage_menu( 'manage_plugin_page.php' );
?>

<div class="col-md-12 col-xs-12">

    <?php if ( $t_err !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-danger"><?php echo plugin_lang_get( $t_err ) ?></div>
    <?php endif ?>
    <?php if ( $t_msg !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-success">
        <?php echo plugin_lang_get( 'msg_' . $t_msg ) ?>
        <a href="manage_config_workflow_page.php"><?php echo plugin_lang_get( 'workflow_link' ) ?></a>
    </div>
    <?php endif ?>

    <div class="space-10"></div>
    <div class="widget-box widget-color-blue2">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo plugin_lang_get( 'statuses_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main no-padding">
            <table class="table table-bordered table-condensed table-striped">
                <thead><tr>
                    <th><?php echo plugin_lang_get( 'col_value' ) ?></th>
                    <th><?php echo plugin_lang_get( 'col_name' ) ?></th>
                    <th><?php echo plugin_lang_get( 'col_label' ) ?></th>
                    <th><?php echo plugin_lang_get( 'col_color' ) ?></th>
                    <th><?php echo plugin_lang_get( 'col_source' ) ?></th>
                    <th><?php echo plugin_lang_get( 'col_actions' ) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                    <?php $t_row = isset( $t_custom[ $t_value ] ) ? $t_custom[ $t_value ] : null; ?>
                    <tr>
                        <td><?php echo (int) $t_value ?></td>
                        <td><?php echo string_html_specialchars( $t_name ) ?></td>
                        <td><?php echo string_html_specialchars( get_enum_element( 'status', $t_value ) ) ?></td>
                        <td style="white-space:nowrap">
                            <form method="post" action="<?php echo plugin_page( 'config' ) ?>" style="display:inline">
                                <?php echo form_security_field( 'customstatuses_color' ) ?>
                                <input type="hidden" name="action" value="color">
                                <input type="hidden" name="value" value="<?php echo (int) $t_value ?>">
                                <input type="color" name="color" value="<?php echo string_attribute( customstatuses_hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) ) ?>">
                                <button type="submit" class="btn btn-xs btn-white btn-primary"><?php echo plugin_lang_get( 'save' ) ?></button>
                            </form>
                        </td>
                        <td><?php echo plugin_lang_get( $t_row ? 'source_plugin' : 'source_core' ) ?></td>
                        <td class="center" style="white-space:nowrap">
                        <?php if ( $t_row ): ?>
                            <a class="btn btn-xs btn-primary" href="<?php echo string_attribute( $t_page . '&status_id=' . (int) $t_row['id'] ) ?>"><?php echo plugin_lang_get( 'edit' ) ?></a>
                            <form method="post" action="<?php echo plugin_page( 'config' ) ?>" style="display:inline">
                                <?php echo form_security_field( 'customstatuses_delete' ) ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="status_id" value="<?php echo (int) $t_row['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-xs"
                                        onclick="return confirm('<?php echo string_attribute( plugin_lang_get( 'confirm_delete' ) ) ?>')"><?php echo plugin_lang_get( 'delete' ) ?></button>
                            </form>
                        <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div></div>
    </div>

    <div class="space-10"></div>
    <div class="widget-box <?php echo $t_edit ? 'widget-color-orange' : 'widget-color-blue2' ?>">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo plugin_lang_get( $t_edit ? 'edit_title' : 'add_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main no-padding">
            <form method="post" action="<?php echo plugin_page( 'config' ) ?>">
                <?php echo form_security_field( $t_edit ? 'customstatuses_update' : 'customstatuses_add' ) ?>
                <input type="hidden" name="action" value="<?php echo $t_edit ? 'update' : 'add' ?>">
                <?php if ( $t_edit ): ?><input type="hidden" name="status_id" value="<?php echo (int) $t_edit['id'] ?>"><?php endif ?>
                <table class="table table-bordered table-condensed table-striped">
                    <tr>
                        <td class="category" style="width:30%"><?php echo plugin_lang_get( 'col_value' ) ?><br><small><?php echo plugin_lang_get( 'help_value' ) ?></small></td>
                        <td><input type="number" name="value" min="1" max="999" class="input-sm" required
                                   value="<?php echo $t_edit ? (int) $t_edit['value'] : '' ?>" <?php echo $t_edit ? 'disabled' : '' ?>></td>
                    </tr>
                    <tr>
                        <td class="category"><?php echo plugin_lang_get( 'col_name' ) ?><br><small><?php echo plugin_lang_get( 'help_name' ) ?></small></td>
                        <td><input type="text" name="name" maxlength="64" class="input-sm" required pattern="[a-z][a-z0-9_ ]*"
                                   value="<?php echo $t_edit ? string_attribute( $t_edit['name'] ) : '' ?>" <?php echo $t_edit ? 'disabled' : '' ?>></td>
                    </tr>
                    <tr>
                        <td class="category"><?php echo plugin_lang_get( 'col_label' ) ?><br><small><?php echo plugin_lang_get( 'help_label' ) ?></small></td>
                        <td><input type="text" name="label" maxlength="128" class="input-sm" required
                                   value="<?php echo $t_edit ? string_attribute( $t_edit['label'] ) : '' ?>"></td>
                    </tr>
                    <tr>
                        <td class="category"><?php echo plugin_lang_get( 'col_color' ) ?></td>
                        <td><input type="color" name="color" value="<?php echo $t_edit ? string_attribute( $t_edit['color'] ) : '#ffffff' ?>"></td>
                    </tr>
                    <tr>
                        <td colspan="2" class="center">
                            <input type="submit" class="btn btn-primary btn-sm" value="<?php echo plugin_lang_get( $t_edit ? 'save' : 'add' ) ?>">
                            <?php if ( $t_edit ): ?><a class="btn btn-default btn-sm" href="<?php echo string_attribute( $t_page ) ?>"><?php echo plugin_lang_get( 'cancel' ) ?></a><?php endif ?>
                        </td>
                    </tr>
                </table>
            </form>
        </div></div>
    </div>
    <div class="space-10"></div>
    <div class="alert alert-info"><?php echo plugin_lang_get( 'workflow_hint' ) ?>
        <a href="manage_config_workflow_page.php"><?php echo plugin_lang_get( 'workflow_link' ) ?></a></div>
</div>

<?php layout_page_end(); ?>
