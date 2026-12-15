<?php
# CustomStatuses: form actions of the configuration page.
access_ensure_global_level( config_get( 'manage_plugin_threshold' ) );

$t_action = gpc_get_string( 'action', '' );


if ( $t_action === 'add' || $t_action === 'update' ) {
    form_security_validate( 'plugin_CustomStatuses_' . $t_action );
    $t_label = trim( gpc_get_string( 'label', '' ) );
    $t_color = trim( gpc_get_string( 'color', '#ffffff' ) );
    $t_edit_id = $t_action === 'update' ? gpc_get_int( 'status_id', 0 ) : 0;
    $t_from  = CustomStatusesPlugin::values( 'from' );
    $t_to    = CustomStatusesPlugin::values( 'to' );
    form_security_purge( 'plugin_CustomStatuses_' . $t_action );

    if ( $t_label === '' || strpbrk( $t_label, ',:' ) !== false ) {
        CustomStatusesPlugin::redirect_error( 'error_label', $t_edit_id );
    }
    if ( !preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color ) ) {
        CustomStatusesPlugin::redirect_error( 'error_color', $t_edit_id );
    }

    if ( $t_action === 'add' ) {
        # Position and ID exclude each other: the form sends "place" = position or id, and only the chosen one counts.
        if ( gpc_get_string( 'place', 'position' ) === 'id' ) {
            $t_value = gpc_get_int( 'status_value', 0 );
            if ( $t_value < 1 || $t_value > 999 ) {
                CustomStatusesPlugin::redirect_error( 'error_id_range', $t_edit_id );
            }
            if ( !CustomStatusesPlugin::value_is_valid( $t_value ) ) {
                CustomStatusesPlugin::redirect_error( 'error_id_used', $t_edit_id );
            }
        } else {
            $t_value = CustomStatusesPlugin::value_after( gpc_get_int( 'after', 0 ) );
            if ( $t_value === null ) {
                CustomStatusesPlugin::redirect_error( 'error_no_room', $t_edit_id );
            }
        }
        # Code from the name; a number is added if another status already uses it.
        $t_base = CustomStatusesPlugin::code_from_label( $t_label );
        $t_name = $t_base;
        for ( $i = 2; CustomStatusesPlugin::name_used( $t_name ); $i++ ) {
            $t_name = $t_base . '_' . $i;
        }
        db_query( 'INSERT INTO ' . plugin_table( 'status' ) . ' (value, name, label, color) VALUES ('
            . db_param() . ', ' . db_param() . ', ' . db_param() . ', ' . db_param() . ')',
            array( $t_value, $t_name, $t_label, $t_color ) );
    } else {
        $t_row = CustomStatusesPlugin::find( gpc_get_int( 'status_id', 0 ) );
        if ( $t_row === null ) {
            CustomStatusesPlugin::redirect( '' );
        }
        $t_value = (int) $t_row['value'];
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET label = ' . db_param() . ', color = ' . db_param()
            . ' WHERE id = ' . db_param(), array( $t_label, $t_color, (int) $t_row['id'] ) );
    }

    CustomStatusesPlugin::apply_to_config();
    if ( !CustomStatusesPlugin::workflow_is_free() ) {
        CustomStatusesPlugin::set_transitions( $t_value, $t_from, $t_to );
    }
    CustomStatusesPlugin::redirect( '&msg=saved' );
}

# A status MantisBT already has: its name can be changed (and put back), and its color.
if ( $t_action === 'system_update' || $t_action === 'system_reset' ) {
    form_security_validate( 'plugin_CustomStatuses_system' );
    $t_value = gpc_get_int( 'value', 0 );
    $t_label = trim( gpc_get_string( 'label', '' ) );
    $t_color = trim( gpc_get_string( 'color', '' ) );
    form_security_purge( 'plugin_CustomStatuses_system' );
    $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, ALL_PROJECTS ) );
    if ( !isset( $t_enum[ $t_value ] ) ) {
        CustomStatusesPlugin::redirect( '' );
    }
    if ( $t_action === 'system_reset' ) {
        CustomStatusesPlugin::set_override( $t_value, null );
        CustomStatusesPlugin::redirect( '&msg=saved' );
    }
    if ( $t_label === '' || strpbrk( $t_label, ',:' ) !== false ) {
        session_set( 'customstatuses_form', array( 'label' => $t_label, 'color' => $t_color, 'place' => 'position', 'after' => 0, 'status_value' => '', 'from' => array(), 'to' => array() ) );
        CustomStatusesPlugin::redirect( '&err=error_label&system=' . $t_value );
    }
    CustomStatusesPlugin::set_override( $t_value, $t_label );
    if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color )
        && CustomStatusesPlugin::hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) !== strtolower( $t_color ) ) {
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET color = ' . db_param() . ' WHERE value = ' . db_param(), array( $t_color, $t_value ) );
        CustomStatusesPlugin::set_color( $t_value, $t_color );
    }
    CustomStatusesPlugin::redirect( '&msg=saved' );
}

if ( $t_action === 'colors' ) {
    # One save for the colors of every status, also the ones defined in MantisBT's configuration.
    form_security_validate( 'plugin_CustomStatuses_colors' );
    $t_colors = gpc_get_string_array( 'colors', array() );
    form_security_purge( 'plugin_CustomStatuses_colors' );
    $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, ALL_PROJECTS ) );
    foreach ( $t_colors as $t_value => $t_color ) {
        $t_value = (int) $t_value;
        if ( !isset( $t_enum[ $t_value ] ) || !preg_match( '/^#[0-9a-fA-F]{6}$/', $t_color ) ) {
            continue;
        }
        if ( CustomStatusesPlugin::hex( get_status_color( $t_value, null, ALL_PROJECTS ) ) === strtolower( $t_color ) ) {
            continue; # unchanged
        }
        db_query( 'UPDATE ' . plugin_table( 'status' ) . ' SET color = ' . db_param() . ' WHERE value = ' . db_param(),
            array( $t_color, $t_value ) );
        CustomStatusesPlugin::set_color( $t_value, $t_color );
    }
    CustomStatusesPlugin::redirect( '&msg=colors_saved' );
}

if ( $t_action === 'delete' ) {
    form_security_validate( 'plugin_CustomStatuses_delete' );
    $t_row = CustomStatusesPlugin::find( gpc_get_int( 'status_id' ) );
    form_security_purge( 'plugin_CustomStatuses_delete' );
    if ( $t_row !== null ) {
        if ( CustomStatusesPlugin::bugs_in_status( $t_row['value'] ) > 0 ) {
            CustomStatusesPlugin::redirect( '&err=error_in_use' );
        }
        if ( !CustomStatusesPlugin::workflow_is_free() ) {
            CustomStatusesPlugin::set_transitions( (int) $t_row['value'], array(), array() );
        }
        db_query( 'DELETE FROM ' . plugin_table( 'status' ) . ' WHERE id = ' . db_param(), array( (int) $t_row['id'] ) );
        CustomStatusesPlugin::apply_to_config( array( (int) $t_row['value'] => $t_row['name'] ) );
    }
    CustomStatusesPlugin::redirect( '&msg=deleted' );
}

print_header_redirect( plugin_page( 'config', true ) );
