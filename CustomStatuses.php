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
        );
    }

    public function hooks() {
        return array(
            'EVENT_CORE_READY' => 'inject_strings',
        );
    }

    // =========================================================================
    // Language strings
    // =========================================================================

    /** Adds the texts of the custom statuses to the languages that pages and emails will use. */
    public function inject_strings( $p_event ) {
        $t_statuses = self::all_statuses();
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

        $t_italian = ( $p_lang === 'italian' );
        $t_localized = isset( $g_lang_strings[ $p_lang ]['status_enum_string'] )
            ? MantisEnum::getAssocArrayIndexedByValues( $g_lang_strings[ $p_lang ]['status_enum_string'] )
            : array();

        foreach ( $p_statuses as $t_status ) {
            $t_label = $t_status['label'];
            $t_key   = str_replace( ' ', '_', $t_status['name'] );
            $t_localized[ (int) $t_status['value'] ] = $t_label;
            $g_lang_strings[ $p_lang ][ $t_key . '_bug_title' ]  = ( $t_italian ? 'Passa a ' : 'Change to ' ) . $t_label;
            $g_lang_strings[ $p_lang ][ $t_key . '_bug_button' ] = $t_label;
            $g_lang_strings[ $p_lang ][ 'email_notification_title_for_status_bug_' . $t_key ] = $t_italian
                ? 'Il ticket è passato in stato ' . $t_label . '.'
                : 'The issue is now ' . $t_label . '.';
        }

        ksort( $t_localized );
        $g_lang_strings[ $p_lang ]['status_enum_string'] = self::enum_string( $t_localized );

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
                if ( !isset( $g_lang_strings[ $p_lang ][ $t_string ] ) ) {
                    $g_lang_strings[ $p_lang ][ $t_string ] = $t_text;
                }
            }
        }
    }

    // =========================================================================
    // Data and MantisBT configuration (used by pages/config.php)
    // =========================================================================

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

    /** Tickets currently in the given status (a status in use cannot be deleted). */
    public static function bugs_in_status( $p_value ) {
        $t_result = db_query( 'SELECT COUNT(*) FROM ' . db_get_table( 'bug' ) . ' WHERE status = ' . db_param(),
            array( (int) $p_value ) );
        return (int) db_result( $t_result );
    }
}
