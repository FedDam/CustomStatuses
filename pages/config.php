<?php
# CustomStatuses — creates issue statuses (name, position, color, workflow). Mapping statuses for some users is
# StatusMapper's job, not this plugin's.
# Same permission MantisBT requires to manage plugins (default ADMINISTRATOR).
access_ensure_global_level( config_get( 'manage_plugin_threshold' ) );

$t_page = plugin_page( 'config', true );



$t_err = gpc_get_string( 'err', '' );
if ( !in_array( $t_err, array( 'error_label', 'error_color', 'error_no_room', 'error_in_use', 'error_id_range', 'error_id_used' ), true ) ) {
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
$t_edit     = CustomStatusesPlugin::find( gpc_get_int( 'status_id', 0 ) );
$t_system   = gpc_get_int( 'system', 0 );   # a status MantisBT already has, being renamed
if ( !isset( $t_enum[ $t_system ] ) || isset( $t_custom[ $t_system ] ) ) {
    $t_system = 0;
}
$t_overrides = CustomStatusesPlugin::overrides();
$t_trans    = $t_edit ? CustomStatusesPlugin::transitions( (int) $t_edit['value'] ) : array( 'from' => array(), 'to' => array() );

# After an error the form comes back as the user left it.
$t_form = session_get( 'customstatuses_form', null );
session_delete( 'customstatuses_form' );
if ( $t_err === '' || !is_array( $t_form ) ) {
    $t_form = null;
}
if ( $t_form ) {
    $t_trans = array( 'from' => $t_form['from'], 'to' => $t_form['to'] );
}
$t_in_label = $t_form ? $t_form['label'] : ( $t_edit ? $t_edit['label'] : '' );
$t_in_color = $t_form ? $t_form['color'] : ( $t_edit ? $t_edit['color'] : '#d9edf7' );
$t_in_place = $t_form ? $t_form['place'] : 'position';
$t_in_after = $t_form ? (int) $t_form['after'] : 0;
$t_in_value = $t_form ? $t_form['status_value'] : '';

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
<link rel="stylesheet" href="<?php echo string_attribute( plugin_file( 'customstatuses.css' ) . '&v=' . filemtime( dirname( __DIR__ ) . '/files/customstatuses.css' ) ) ?>">

<div class="col-md-12 col-xs-12 cs-page">

    <?php if ( $t_err !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-danger"><?php echo plugin_lang_get( $t_err ) ?></div>
    <?php endif ?>
    <?php if ( $t_msg !== '' ): ?>
    <div class="space-10"></div>
    <div class="alert alert-success"><?php echo plugin_lang_get( 'msg_' . $t_msg ) ?></div>
    <?php endif ?>

    <!-- Statuses and colors -->
    <div class="col-md-12 col-xs-12 cs-wide">
    <div class="space-10"></div>
    <div class="widget-box widget-color-blue2">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo plugin_lang_get( 'statuses_title' ) ?></h4>
        </div>
        <div class="widget-body">
            <div class="widget-toolbox padding-8 clearfix"><button type="button" class="btn btn-success btn-white btn-round btn-sm cs-open-modal"><?php echo plugin_lang_get( 'add_title' ) ?></button></div>
            <div class="widget-main no-padding">
            <form id="customstatuses-colors" method="post" action="<?php echo plugin_page( 'config_update' ) ?>">
                <?php echo form_security_field( 'plugin_CustomStatuses_colors' ) ?>
                <input type="hidden" name="action" value="colors">
            </form>
            <table class="table table-condensed table-hover cs-table">
                <tbody>
                <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                    <?php $t_row = isset( $t_custom[ $t_value ] ) ? $t_custom[ $t_value ] : null; ?>
                    <tr<?php echo ( $t_edit && (int) $t_edit['value'] === (int) $t_value ) ? ' class="info"' : '' ?>>
                        <td class="cs-id" title="<?php echo string_attribute( plugin_lang_get( 'col_id' ) ) ?>"><span class="cs-muted">#<?php echo (int) $t_value ?></span></td>
                        <td class="cs-slug" title="<?php echo string_attribute( plugin_lang_get( 'col_slug' ) ) ?>"><code><?php echo string_html_specialchars( $t_name ) ?></code></td>
                        <td><?php echo CustomStatusesPlugin::pill( $t_value, $t_labels[ $t_value ] ) ?>
                            <?php if ( isset( $t_shared[ $t_value ] ) ): ?>
                                <div class="cs-muted"><?php echo sprintf( plugin_lang_get( 'shared_color' ),
                                    string_html_specialchars( implode( ', ', $t_shared[ $t_value ] ) ) ) ?></div>
                            <?php endif ?></td>
                        <td class="cs-color"><input type="color" form="customstatuses-colors" data-status="<?php echo (int) $t_value ?>" data-code="<?php echo string_attribute( $t_name ) ?>"
                                   name="colors[<?php echo (int) $t_value ?>]" title="<?php echo string_attribute( plugin_lang_get( 'col_color' ) ) ?>"
                                   value="<?php echo string_attribute( CustomStatusesPlugin::hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) ) ?>"></td>
                        <td class="cs-actions">
                        <?php if ( isset( $t_overrides[ $t_value ] ) ): ?><span class="cs-muted" title="<?php echo string_attribute( plugin_lang_get( 'renamed' ) ) ?>">✎</span><?php endif ?>
                        <?php if ( $t_row ): ?>
                            <a class="btn btn-primary btn-white btn-round btn-xs" href="<?php echo string_attribute( $t_page . '&status_id=' . (int) $t_row['id'] ) ?>"><?php echo plugin_lang_get( 'edit' ) ?></a>
                            <form method="post" action="<?php echo plugin_page( 'config_update' ) ?>" class="cs-inline cs-confirm"
                                  data-confirm="<?php echo string_attribute( plugin_lang_get( 'confirm_delete' ) ) ?>">
                                <?php echo form_security_field( 'plugin_CustomStatuses_delete' ) ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="status_id" value="<?php echo (int) $t_row['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-white btn-round btn-xs"><?php echo plugin_lang_get( 'delete' ) ?></button>
                            </form>
                        <?php else: ?>
                            <span class="cs-muted"><?php echo plugin_lang_get( 'system_status' ) ?></span>
                            <a class="btn btn-primary btn-white btn-round btn-xs" href="<?php echo string_attribute( $t_page . '&system=' . (int) $t_value ) ?>"><?php echo plugin_lang_get( 'edit' ) ?></a>
                        <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
            <div class="widget-toolbox padding-8 clearfix">
                <button type="submit" form="customstatuses-colors" class="btn btn-primary btn-white btn-round btn-sm"><?php echo plugin_lang_get( 'save_colors' ) ?></button>
                <span class="cs-muted" style="margin-left:8px"><?php echo plugin_lang_get( 'help_colors' ) ?></span>
            </div>
        </div></div>
    </div>
    </div>


    <div class="col-md-12 col-xs-12"><div class="space-10"></div>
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
                <?php echo CustomStatusesPlugin::pill( $t_value, $t_labels[ $t_value ] ) ?>
            <?php endforeach ?>
        </div></div>
    </div>
    </div>

    <!-- New / edit status: a modal. It opens by itself when editing, or when an error brings the form back. -->
    <div class="modal fade" id="cs-modal" tabindex="-1" role="dialog" data-open="<?php echo ( $t_edit || $t_system || $t_form || $t_err !== '' ) ? '1' : '0' ?>"
         data-reload="<?php echo ( $t_edit || $t_system || $t_form || $t_err !== '' ) ? '1' : '0' ?>" data-base="<?php echo string_attribute( $t_page ) ?>">
        <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
            <button type="button" class="close cs-close-modal" aria-label="Close">&times;</button>
    <!-- New / edit status -->
    <?php if ( $t_system ): ?>
    <div class="widget-box widget-color-orange">
        <div class="widget-header widget-header-small"><h4 class="widget-title lighter"><?php echo plugin_lang_get( 'edit_title' ) . ': ' . string_html_specialchars( $t_labels[ $t_system ] ) ?> (#<?php echo (int) $t_system ?>)</h4></div>
        <div class="widget-body"><div class="widget-main">
            <form method="post" action="<?php echo plugin_page( 'config_update' ) ?>" class="cs-form">
                <?php echo form_security_field( 'plugin_CustomStatuses_system' ) ?>
                <input type="hidden" name="value" value="<?php echo (int) $t_system ?>">
                <div class="cs-step">
                    <label class="cs-label"><span class="cs-num">1</span> <?php echo plugin_lang_get( 'step_name' ) ?></label>
                    <div class="cs-row">
                        <input type="text" name="label" maxlength="128" class="form-control input-sm cs-name" required
                               value="<?php echo string_attribute( $t_form ? $t_form['label'] : $t_labels[ $t_system ] ) ?>">
                        <input type="color" name="color" class="cs-new-color" title="<?php echo string_attribute( plugin_lang_get( 'col_color' ) ) ?>"
                               value="<?php echo string_attribute( CustomStatusesPlugin::hex( get_status_color( $t_system, null, ALL_PROJECTS ) ) ) ?>">
                    </div>
                    <div class="cs-muted"><?php echo plugin_lang_get( 'help_system' ) ?></div>
                </div>
                <div class="cs-buttons">
                    <button type="submit" name="action" value="system_update" class="btn btn-primary btn-white btn-round btn-sm"><?php echo plugin_lang_get( 'save' ) ?></button>
                    <?php if ( isset( $t_overrides[ $t_system ] ) ): ?>
                        <button type="submit" name="action" value="system_reset" formnovalidate class="btn btn-default btn-white btn-round btn-sm"><?php echo plugin_lang_get( 'restore_name' ) ?></button>
                    <?php endif ?>
                    <a class="btn btn-default btn-white btn-round btn-sm" href="<?php echo string_attribute( $t_page ) ?>"><?php echo plugin_lang_get( 'cancel' ) ?></a>
                </div>
            </form>
        </div></div>
    </div>
    <?php else: ?>
    <div class="widget-box <?php echo $t_edit ? 'widget-color-orange' : 'widget-color-green' ?>">
        <div class="widget-header widget-header-small">
            <h4 class="widget-title lighter"><?php echo $t_edit
                ? plugin_lang_get( 'edit_title' ) . ': ' . string_html_specialchars( $t_edit['label'] )
                : plugin_lang_get( 'add_title' ) ?></h4>
        </div>
        <div class="widget-body"><div class="widget-main">
            <form method="post" action="<?php echo plugin_page( 'config_update' ) ?>" class="cs-form">
                <?php echo form_security_field( $t_edit ? 'plugin_CustomStatuses_update' : 'plugin_CustomStatuses_add' ) ?>
                <input type="hidden" name="action" value="<?php echo $t_edit ? 'update' : 'add' ?>">
                <?php if ( $t_edit ): ?><input type="hidden" name="status_id" value="<?php echo (int) $t_edit['id'] ?>"><?php endif ?>

                <div class="cs-step">
                    <label class="cs-label"><span class="cs-num">1</span> <?php echo plugin_lang_get( 'step_name' ) ?></label>
                    <div class="cs-row">
                        <input type="text" name="label" maxlength="128" class="form-control input-sm cs-name" required
                               placeholder="<?php echo string_attribute( plugin_lang_get( 'placeholder_label' ) ) ?>"
                               value="<?php echo string_attribute( $t_in_label ) ?>">
                        <input type="color" name="color" class="cs-new-color" title="<?php echo string_attribute( plugin_lang_get( 'col_color' ) ) ?>"
                               value="<?php echo string_attribute( $t_in_color ) ?>">
                        <span class="cs-pill cs-preview" style="background:<?php echo string_attribute( $t_in_color ) ?>;color:#222"><?php
                            echo $t_in_label !== '' ? string_html_specialchars( $t_in_label ) : plugin_lang_get( 'preview' ) ?></span>
                    </div>
                    <div class="cs-muted"><?php echo plugin_lang_get( 'help_label' ) ?></div>
                </div>

                <?php if ( !$t_edit ): ?>
                <div class="cs-step cs-place">
                    <label class="cs-label"><span class="cs-num">2</span> <?php echo plugin_lang_get( 'step_position' ) ?></label>
                    <div class="radio"><label>
                        <input type="radio" class="ace" name="place" value="position" <?php echo $t_in_place === 'position' ? 'checked' : '' ?>>
                        <span class="lbl"> <?php echo plugin_lang_get( 'place_position' ) ?></span></label>
                        <select name="after" class="form-control input-sm cs-after">
                            <?php foreach ( $t_enum as $t_value => $t_name ): ?>
                                <option value="<?php echo (int) $t_value ?>"<?php echo $t_in_after === (int) $t_value ? ' selected' : '' ?>><?php echo plugin_lang_get( 'after' ) . ' ' . string_html_specialchars( $t_labels[ $t_value ] )
                                    . ' (#' . (int) $t_value . ')'
                                    . ( $t_value >= $t_resolved ? ' (' . plugin_lang_get( 'kind_resolved' ) . ')' : '' ) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="radio"><label>
                        <input type="radio" class="ace" name="place" value="id" <?php echo $t_in_place === 'id' ? 'checked' : '' ?>>
                        <span class="lbl"> <?php echo plugin_lang_get( 'place_id' ) ?></span></label>
                        <input type="number" name="status_value" min="1" max="999" class="form-control input-sm cs-value" disabled
                               value="<?php echo string_attribute( $t_in_value ) ?>"
                               placeholder="<?php echo string_attribute( plugin_lang_get( 'placeholder_id' ) ) ?>">
                    </div>
                    <div class="cs-muted"><?php echo sprintf( plugin_lang_get( 'help_position' ),
                        string_html_specialchars( get_enum_element( 'status', $t_resolved ) ) ) ?></div>
                    <div class="cs-muted"><?php echo sprintf( plugin_lang_get( 'help_id' ), (int) $t_resolved,
                        string_html_specialchars( implode( ', ', CustomStatusesPlugin::used_values() ) ) ) ?></div>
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
                                    <?php echo CustomStatusesPlugin::pill( $t_value, $t_labels[ $t_value ] ) ?>
                                </label>
                            <?php endforeach ?>
                        </div>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>

                <div class="cs-buttons">
                    <input type="submit" class="btn btn-primary btn-white btn-round btn-sm" value="<?php echo plugin_lang_get( $t_edit ? 'save' : 'add' ) ?>">
                    <?php if ( $t_edit ): ?><a class="btn btn-default btn-white btn-round btn-sm" href="<?php echo string_attribute( $t_page ) ?>"><?php echo plugin_lang_get( 'cancel' ) ?></a><?php endif ?>
                </div>
            </form>
        </div></div>
    </div>
    <?php endif ?>
        </div></div>
    </div>
</div>
<script src="<?php echo string_attribute( plugin_file( 'customstatuses.js' ) . '&v=' . filemtime( dirname( __DIR__ ) . '/files/customstatuses.js' ) ) ?>"></script>

<?php layout_page_end(); ?>
