<?php
/**
 * CustomStatuses Plugin for MantisBT
 *
 * Adds custom ticket statuses from the administration page, without editing config_inc.php
 * or custom_strings_inc.php.
 *
 * - Status list and colors: written with config_set() into MantisBT's own configuration
 *   (status_enum_string, status_colors), for all projects and for every project that has its
 *   own status list. They stay valid even if the plugin is uninstalled.
 * - Texts: the label of the status and the strings MantisBT looks up for it
 *   (<name>_bug_title, <name>_bug_button, email_notification_title_for_status_bug_<name>)
 *   are injected into the loaded languages at EVENT_CORE_READY.
 * - Workflow: the new status must be enabled in Manage > Configuration > Workflow Transitions.
 */

class CustomStatusesPlugin extends MantisPlugin {

    public function register() {
        $this->name        = plugin_lang_get( 'plugin_name' );
        $this->description = plugin_lang_get( 'plugin_description' );
        $this->version     = '1.0.0';
        $this->requires    = array( 'MantisCore' => '2.0.0' );
        $this->page        = 'config';
        $this->author      = 'Federico D\'Amico';
        $this->contact     = '';
        $this->url         = 'https://github.com/FedDam/CustomStatuses';
    }

    public function schema() {
        return array(
            array( 'CreateTableSQL', array(
                plugin_table( 'status' ),
                "id     I       NOTNULL UNSIGNED AUTOINCREMENT PRIMARY,
                 value  I       NOTNULL,
                 name   C(64)   NOTNULL,
                 label  C(128)  NOTNULL,
                 color  C(16)   NOTNULL DEFAULT '#ffffff'",
                array( 'mysql' => 'DEFAULT CHARSET=utf8' )
            ) ),
            array( 'CreateIndexSQL', array( 'idx_customstatuses_value', plugin_table( 'status' ), 'value', array( 'UNIQUE' ) ) ),
            # Names given to statuses that MantisBT already has (they keep their code, ID, position and workflow).
            array( 'CreateTableSQL', array(
                plugin_table( 'override' ),
                "value  I       NOTNULL PRIMARY,
                 label  C(128)  NOTNULL",
                array( 'mysql' => 'DEFAULT CHARSET=utf8' )
            ) ),
        );
    }

    public function hooks() {
        return array(
            'EVENT_CORE_READY' => 'inject_strings',
            # Backup: if a language was loaded after the first injection, lock it too just before the page is drawn.
            'EVENT_LAYOUT_CONTENT_BEGIN' => 'inject_strings',
        );
    }

    // =========================================================================
    // Language strings
    // =========================================================================

    /** Adds the texts of the custom statuses to the languages that pages and emails will use. */
    public function inject_strings( $p_event ) {
        static $t_statuses = null;   # read once per request: this runs on several events
        if ( $t_statuses === null ) {
            $t_statuses = self::all_statuses();
        }
        $t_langs = array_unique( array( lang_get_current(), 'english', 'italian', config_get_global( 'default_language' ) ) );
        foreach ( $t_langs as $t_lang ) {
            if ( $t_lang === 'auto' || !lang_language_exists( $t_lang ) ) {
                continue;
            }
            self::inject_language( $t_lang, $t_statuses );
        }
    }

    private static function inject_language( $p_lang, array $p_statuses ) {
        global $g_lang_strings;
        lang_ensure_loaded( $p_lang );

        # MantisBT re-reads custom_strings_inc.php (which may redefine the status names) every time ANY plugin asks for one of
        # its own strings, putting the original names back. The strings written here are locked, so nothing can undo them:
        # every page and every plugin, ours or not, sees the names set here.
        if ( !isset( $g_lang_strings[ $p_lang ] ) ) {
            $g_lang_strings[ $p_lang ] = array();
        }
        if ( !( $g_lang_strings[ $p_lang ] instanceof CustomStatusesLangStrings ) ) {
            $g_lang_strings[ $p_lang ] = new CustomStatusesLangStrings( $g_lang_strings[ $p_lang ] );
        }
        $t_lang_strings = $g_lang_strings[ $p_lang ];

        $t_italian = ( $p_lang === 'italian' );
        $t_localized = isset( $t_lang_strings['status_enum_string'] )
            ? MantisEnum::getAssocArrayIndexedByValues( $t_lang_strings['status_enum_string'] )
            : array();

        # Names given to statuses MantisBT already has: same treatment, they only change what is shown.
        $t_renamed = array();
        static $t_overrides = null;
        if ( $t_overrides === null ) {
            $t_overrides = self::overrides();
        }
        foreach ( $t_overrides as $t_value => $t_label ) {
            $t_renamed[] = array( 'value' => $t_value, 'label' => $t_label, 'name' => MantisEnum::getLabel( config_get( 'status_enum_string' ), $t_value ) );
        }
        # Two statuses can share one code (65 and 76 on some instances): the strings MantisBT looks up by code
        # (button, title, e-mail) are one per code, so a rename must not write them or it would rename the other too.
        $t_codes = array_count_values( MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string' ) ) );
        foreach ( array_merge( $t_renamed, $p_statuses ) as $t_status ) {
            if ( $t_status['name'] === '' ) {
                continue;
            }
            $t_label = $t_status['label'];
            $t_shared_code = isset( $t_codes[ $t_status['name'] ] ) && $t_codes[ $t_status['name'] ] > 1;
            $t_key   = str_replace( ' ', '_', $t_status['name'] );
            $t_localized[ (int) $t_status['value'] ] = $t_label;
            if ( $t_shared_code ) {
                continue;
            }
            $t_lang_strings->lock( $t_key . '_bug_title', ( $t_italian ? 'Passa a ' : 'Change to ' ) . $t_label );
            $t_lang_strings->lock( $t_key . '_bug_button', $t_label );
            $t_lang_strings->lock( 'email_notification_title_for_status_bug_' . $t_key, $t_italian
                ? 'Il ticket è passato in stato ' . $t_label . '.'
                : 'The issue is now ' . $t_label . '.' );
        }

        ksort( $t_localized );
        $t_lang_strings->lock( 'status_enum_string', self::enum_string( $t_localized ) );

        # Statuses defined only in the configuration often lack the strings MantisBT looks up for them
        # (the email title then shows the raw key): default texts, never overriding existing ones.
        $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string' ) );
        foreach ( $t_enum as $t_value => $t_name ) {
            $t_key   = str_replace( ' ', '_', $t_name );
            $t_label = isset( $t_localized[ $t_value ] ) ? $t_localized[ $t_value ] : $t_name;
            $t_defaults = array(
                $t_key . '_bug_title'  => ( $t_italian ? 'Passa a ' : 'Change to ' ) . $t_label,
                $t_key . '_bug_button' => $t_label,
                'email_notification_title_for_status_bug_' . $t_key => $t_italian
                    ? 'Il ticket è passato in stato ' . $t_label . '.'
                    : 'The issue is now ' . $t_label . '.',
            );
            foreach ( $t_defaults as $t_string => $t_text ) {
                if ( !isset( $t_lang_strings[ $t_string ] ) ) {
                    $t_lang_strings[ $t_string ] = $t_text;
                }
            }
        }
    }

    // =========================================================================
    // Data and MantisBT configuration (used by pages/config.php)
    // =========================================================================

    /** value => name chosen by the admin for a status MantisBT already has. */
    public static function overrides() {
        $t_out = array();
        $t_result = db_query( 'SELECT value, label FROM ' . plugin_table( 'override', 'CustomStatuses' ) );
        while ( $t_row = db_fetch_array( $t_result ) ) {
            $t_out[ (int) $t_row['value'] ] = $t_row['label'];
        }
        return $t_out;
    }

    public static function set_override( $p_value, $p_label ) {
        db_query( 'DELETE FROM ' . plugin_table( 'override' ) . ' WHERE value = ' . db_param(), array( (int) $p_value ) );
        if ( $p_label !== null ) {
            db_query( 'INSERT INTO ' . plugin_table( 'override' ) . ' ( value, label ) VALUES ( ' . db_param() . ', ' . db_param() . ' )', array( (int) $p_value, $p_label ) );
        }
    }

    public static function all_statuses() {
        $t_result = db_query( 'SELECT id, value, name, label, color FROM ' . plugin_table( 'status', 'CustomStatuses' )
            . ' ORDER BY value' );
        $t_rows = array();
        while ( $t_row = db_fetch_array( $t_result ) ) {
            $t_rows[] = $t_row;
        }
        return $t_rows;
    }

    /** "10:new,20:feedback" from array( 10 => 'new', 20 => 'feedback' ). */
    public static function enum_string( array $p_values ) {
        $t_parts = array();
        foreach ( $p_values as $t_value => $t_name ) {
            $t_parts[] = (int) $t_value . ':' . $t_name;
        }
        return implode( ',', $t_parts );
    }

    /** All projects plus every project with its own status list. */
    public static function target_projects() {
        $t_projects = array( ALL_PROJECTS );
        $t_result = db_query(
            'SELECT DISTINCT project_id FROM ' . db_get_table( 'config' )
            . ' WHERE config_id = ' . db_param() . ' AND user_id = ' . db_param() . ' AND project_id <> ' . db_param(),
            array( 'status_enum_string', NO_USER, ALL_PROJECTS )
        );
        while ( $t_row = db_fetch_array( $t_result ) ) {
            $t_projects[] = (int) $t_row['project_id'];
        }
        return $t_projects;
    }

    /**
     * Writes the custom statuses into status_enum_string and status_colors of every target project.
     * $p_removed: array( value => name ) of statuses to take out (deleted or renamed).
     */
    public static function apply_to_config( array $p_removed = array() ) {
        $t_statuses = self::all_statuses();
        foreach ( self::target_projects() as $t_project_id ) {
            $t_enum = MantisEnum::getAssocArrayIndexedByValues(
                config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );
            $t_colors = config_get( 'status_colors', array(), NO_USER, $t_project_id );

            foreach ( $p_removed as $t_value => $t_name ) {
                unset( $t_enum[ (int) $t_value ] );
                unset( $t_colors[ $t_name ] );
            }
            foreach ( $t_statuses as $t_status ) {
                $t_enum[ (int) $t_status['value'] ] = $t_status['name'];
                $t_colors[ $t_status['name'] ] = $t_status['color'];
            }
            ksort( $t_enum );

            config_set( 'status_enum_string', self::enum_string( $t_enum ), NO_USER, $t_project_id );
            config_set( 'status_colors', $t_colors, NO_USER, $t_project_id );
        }
    }

    /** Sets the color of a status (by value) in status_colors of every target project. */
    public static function set_color( $p_value, $p_color ) {
        foreach ( self::target_projects() as $t_project_id ) {
            $t_name = MantisEnum::getLabel( config_get( 'status_enum_string', null, NO_USER, $t_project_id ), $p_value );
            if ( $t_name === '' || strpos( $t_name, '@' ) !== false ) {
                continue;
            }
            $t_colors = config_get( 'status_colors', array(), NO_USER, $t_project_id );
            $t_colors[ $t_name ] = $p_color;
            config_set( 'status_colors', $t_colors, NO_USER, $t_project_id );
        }
    }

    // =========================================================================
    // Workflow (status_enum_workflow) and position
    // =========================================================================

    /** All projects plus every project with its own workflow. */
    public static function workflow_projects() {
        $t_projects = array( ALL_PROJECTS );
        $t_result = db_query(
            'SELECT DISTINCT project_id FROM ' . db_get_table( 'config' )
            . ' WHERE config_id = ' . db_param() . ' AND user_id = ' . db_param() . ' AND project_id <> ' . db_param(),
            array( 'status_enum_workflow', NO_USER, ALL_PROJECTS )
        );
        while ( $t_row = db_fetch_array( $t_result ) ) {
            $t_projects[] = (int) $t_row['project_id'];
        }
        return $t_projects;
    }

    /** An empty workflow means every transition is allowed: then there is nothing to configure. */
    public static function workflow_is_free() {
        $t_workflow = config_get( 'status_enum_workflow', array(), NO_USER, ALL_PROJECTS );
        return empty( $t_workflow );
    }

    /** array( 'from' => values that lead to the status, 'to' => values reachable from it ), on all projects. */
    public static function transitions( $p_value ) {
        $t_workflow = config_get( 'status_enum_workflow', array(), NO_USER, ALL_PROJECTS );
        $t_from = array();
        foreach ( $t_workflow as $t_source => $t_targets ) {
            if ( in_array( (int) $p_value, array_map( 'intval', MantisEnum::getValues( $t_targets ) ), true ) ) {
                $t_from[] = (int) $t_source;
            }
        }
        $t_to = isset( $t_workflow[ $p_value ] ) ? array_map( 'intval', MantisEnum::getValues( $t_workflow[ $p_value ] ) ) : array();
        return array( 'from' => $t_from, 'to' => $t_to );
    }

    /**
     * Sets the transitions of one status in every workflow (all projects and projects with their own).
     * Transitions between other statuses are left as they are. With $p_from = $p_to = array() the status is
     * taken out of the workflow (used when it is deleted).
     */
    public static function set_transitions( $p_value, array $p_from, array $p_to ) {
        $p_value = (int) $p_value;
        foreach ( self::workflow_projects() as $t_project_id ) {
            $t_workflow = config_get( 'status_enum_workflow', array(), NO_USER, $t_project_id );
            if ( empty( $t_workflow ) && $t_project_id !== ALL_PROJECTS ) {
                continue;
            }
            $t_names = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );

            # Every source status: add or remove the transition towards this status.
            foreach ( $t_names as $t_source => $t_name ) {
                if ( (int) $t_source === $p_value ) {
                    continue;
                }
                $t_targets = isset( $t_workflow[ $t_source ] )
                    ? MantisEnum::getAssocArrayIndexedByValues( $t_workflow[ $t_source ] ) : array();
                if ( in_array( (int) $t_source, $p_from, true ) && isset( $t_names[ $p_value ] ) ) {
                    $t_targets[ $p_value ] = $t_names[ $p_value ];
                } else {
                    unset( $t_targets[ $p_value ] );
                }
                ksort( $t_targets );
                if ( empty( $t_targets ) ) {
                    unset( $t_workflow[ $t_source ] );
                } else {
                    $t_workflow[ $t_source ] = self::enum_string( $t_targets );
                }
            }

            # The status itself: where it can go.
            $t_targets = array();
            foreach ( $p_to as $t_target ) {
                if ( isset( $t_names[ $t_target ] ) && (int) $t_target !== $p_value ) {
                    $t_targets[ (int) $t_target ] = $t_names[ $t_target ];
                }
            }
            ksort( $t_targets );
            if ( empty( $t_targets ) ) {
                unset( $t_workflow[ $p_value ] );
            } else {
                $t_workflow[ $p_value ] = self::enum_string( $t_targets );
            }

            ksort( $t_workflow );
            config_set( 'status_enum_workflow', $t_workflow, NO_USER, $t_project_id );
        }
    }

    /** Every status value in use in any project the plugin writes to, sorted. */
    public static function used_values() {
        $t_used = array();
        foreach ( self::target_projects() as $t_project_id ) {
            $t_used += MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );
        }
        $t_values = array_map( 'intval', array_keys( $t_used ) );
        sort( $t_values );
        return $t_values;
    }

    /** true when $p_value can be used as the ID of a new status: 1..999 and not used by another status. */
    public static function value_is_valid( $p_value ) {
        return $p_value >= 1 && $p_value <= 999 && !in_array( $p_value, self::used_values(), true );
    }

    /**
     * Free value right after $p_after_value (halfway to the next status), or null if there is no room.
     * The value decides the order of statuses and whether a status counts as resolved.
     */
    public static function value_after( $p_after_value ) {
        $t_values = self::used_values();
        $t_next = 1000;
        foreach ( $t_values as $t_v ) {
            if ( $t_v > $p_after_value ) {
                $t_next = $t_v;
                break;
            }
        }
        $t_value = (int) floor( ( $p_after_value + $t_next ) / 2 );
        return ( $t_value > $p_after_value && $t_value < $t_next && $t_value <= 999 ) ? $t_value : null;
    }

    /** Internal code from the displayed name: "Da testare (cliente)" -> "da_testare_cliente". */
    public static function code_from_label( $p_label ) {
        $t_code = strtolower( $p_label );
        if ( function_exists( 'iconv' ) ) {
            $t_ascii = @iconv( 'UTF-8', 'ASCII//TRANSLIT', $t_code );
            if ( $t_ascii !== false ) {
                $t_code = strtolower( $t_ascii );
            }
        }
        $t_code = trim( preg_replace( '/[^a-z0-9]+/', '_', $t_code ), '_' );
        if ( $t_code === '' || !preg_match( '/^[a-z]/', $t_code ) ) {
            $t_code = 'stato_' . $t_code;
        }
        return substr( $t_code, 0, 60 );
    }

    // =========================================================================
    // Helpers of the configuration pages
    // =========================================================================

    public static function find( $p_id ) {
        foreach ( CustomStatusesPlugin::all_statuses() as $t_row ) {
            if ( (int) $t_row['id'] === (int) $p_id ) {
                return $t_row;
            }
        }
        return null;
    }

    /** #rrggbb for the color picker (MantisBT colors may be names or #rgb). */
    public static function hex( $p_color ) {
        if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $p_color ) ) {
            return strtolower( $p_color );
        }
        if ( preg_match( '/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $p_color, $m ) ) {
            return strtolower( '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] );
        }
        return '#ffffff';
    }

    /** Black or white text, whichever reads better on the given background. */
    public static function text_color( $p_hex ) {
        $t_hex = ltrim( self::hex( $p_hex ), '#' );
        $t_luma = 0.299 * hexdec( substr( $t_hex, 0, 2 ) ) + 0.587 * hexdec( substr( $t_hex, 2, 2 ) ) + 0.114 * hexdec( substr( $t_hex, 4, 2 ) );
        return $t_luma > 150 ? '#222' : '#fff';
    }

    /** A status drawn as a pill in its own color. */
    public static function pill( $p_value, $p_label ) {
        $t_bg = self::hex( get_status_color( $p_value, null, ALL_PROJECTS ) );
        return '<span class="cs-pill" data-status="' . (int) $p_value . '" style="background:' . $t_bg . ';color:'
            . self::text_color( $t_bg ) . '">' . string_html_specialchars( $p_label ) . '</span>';
    }

    /** Name in use by any status (on all projects and on projects with their own list)? */
    public static function name_used( $p_name ) {
        foreach ( CustomStatusesPlugin::target_projects() as $t_project_id ) {
            $t_enum = MantisEnum::getAssocArrayIndexedByValues( config_get( 'status_enum_string', null, NO_USER, $t_project_id ) );
            if ( in_array( $p_name, $t_enum, true ) ) {
                return true;
            }
        }
        return false;
    }

    /** Status values posted as checkboxes. */
    public static function values( $p_field ) {
        return array_map( 'intval', gpc_get_int_array( $p_field, array() ) );
    }

    /**
     * Back to the page with an error, keeping what the user typed: the values wait in the session and the
     * page shows the form filled in again. $p_edit_id > 0 returns to the edit form of that status.
     */
    public static function redirect_error( $p_error, $p_edit_id = 0 ) {
        session_set( 'customstatuses_form', array(
            'label'        => trim( gpc_get_string( 'label', '' ) ),
            'color'        => trim( gpc_get_string( 'color', '#ffffff' ) ),
            'place'        => gpc_get_string( 'place', 'position' ) === 'id' ? 'id' : 'position',
            'after'        => gpc_get_int( 'after', 0 ),
            'status_value' => gpc_get_string( 'status_value', '' ),
            'from'         => self::values( 'from' ),
            'to'           => self::values( 'to' ),
        ) );
        self::redirect( '&err=' . $p_error . ( $p_edit_id > 0 ? '&status_id=' . (int) $p_edit_id : '' ) );
    }

    public static function redirect( $p_query ) {
        print_header_redirect( plugin_page( 'config', true ) . $p_query );
    }

    /** Tickets currently in the given status (a status in use cannot be deleted). */
    public static function bugs_in_status( $p_value ) {
        $t_result = db_query( 'SELECT COUNT(*) FROM ' . db_get_table( 'bug' ) . ' WHERE status = ' . db_param(),
            array( (int) $p_value ) );
        return (int) db_result( $t_result );
    }
}

/** The strings of one language: the ones CustomStatuses sets are locked, so a later reload of the language cannot undo them. */
class CustomStatusesLangStrings extends ArrayObject {
    private $locked = array();

    public function lock( $p_key, $p_value ) {
        $this->locked[ $p_key ] = true;
        parent::offsetSet( $p_key, $p_value );
    }

    #[\ReturnTypeWillChange]
    public function offsetSet( $p_key, $p_value ) {
        if ( $p_key !== null && isset( $this->locked[ $p_key ] ) ) {
            return;
        }
        parent::offsetSet( $p_key, $p_value );
    }
}
