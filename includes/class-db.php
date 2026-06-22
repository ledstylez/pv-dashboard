<?php
/**
 * Database structure and helper functions.
 *
 * Table: wp_pv_readings
 * +--------------+------------------+--------------------------------------------------+
 * | Name         | Type             | Description                                      |
 * +--------------+------------------+--------------------------------------------------+
 * | ID           | BIGINT UNSIGNED  | Auto-Increment PK                                |
 * | REC_TIME     | BIGINT UNSIGNED  | UNIX Timestamp                                   |
 * | SUN_P        | FLOAT            | Solar power in kW                                |
 * | GRID_P       | FLOAT            | Import from grid (+) / Export to grid (-) in kW  |
 * | HOME_P       | FLOAT            | Home power in kW                                 |
 * | BAT_P        | FLOAT            | Battery charge (+) / Battery discharge (-) in kW |
 * | BAT_SOC      | FLOAT            | Battery state of charge in %                     |
 * | SUN_E        | FLOAT            | Daily solar energy in kWh                        |
 * | GRID_IN_E    | FLOAT            | Daily grid import in kWh                         |
 * | GRID_OUT_E   | FLOAT            | Daily grid export in kWh                         |
 * | HOME_E       | FLOAT            | Daily battery charge in kWh                      |
 * | BAT_IN_E     | FLOAT            | Daily battery discharge in kWh                   |
 * | BAT_OUT_E    | FLOAT            | Daily energy consumption in kWh                  |
 * +--------------+------------------+--------------------------------------------------+
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class PV_DB {

    const TABLE = 'pv_readings';

    /* ------------------------------------------------------------------
     * Database Installation
     * ------------------------------------------------------------------ */

    public static function install() {
        global $wpdb;
        $table   = $wpdb->prefix . self::TABLE;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            ID          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            REC_TIME    BIGINT UNSIGNED NOT NULL,
            SUN_P       FLOAT           DEFAULT 0,
            GRID_P      FLOAT           DEFAULT 0,
            HOME_P      FLOAT           DEFAULT 0,
            BAT_P       FLOAT           DEFAULT 0,
            BAT_SOC     FLOAT           DEFAULT 0,
            SUN_E       FLOAT           DEFAULT 0,
            GRID_IN_E   FLOAT           DEFAULT 0,
            GRID_OUT_E  FLOAT           DEFAULT 0,
            HOME_E      FLOAT           DEFAULT 0,
            BAT_IN_E    FLOAT           DEFAULT 0,
            BAT_OUT_E   FLOAT           DEFAULT 0,
            PRIMARY KEY (ID),
            INDEX IDX_REC_TIME (REC_TIME)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'pv_dashboard_db_version', PV_DASHBOARD_VERSION );
    }

    /* ------------------------------------------------------------------
     * Database Uninstalling
     * ------------------------------------------------------------------ */

    public static function uninstall() {
        global $wpdb;
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}" . self::TABLE );
        delete_option( 'pv_dashboard_db_version' );
        delete_option( 'pv_dashboard_api_key' );
    }

    /* ------------------------------------------------------------------
     * Insert record
     * ------------------------------------------------------------------ */

    /**
     * Saves a new measurement value.
     *
     * @param array $data Associative array containing the table fields (excluding ID). 
     *                    REC_TIME is mandatory (Unix timestamp). 
     * @return int|false  ID of the new entry, or false on failure. 
     */
    public static function insert( array $data ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;

        $defaults = [
            'SUN_P'      => 0,
            'GRID_P'     => 0,
            'HOME_P'     => 0,
            'BAT_P'      => 0,
            'BAT_SOC'    => 0,
            'SUN_E'      => 0,
            'GRID_IN_E'  => 0,
            'GRID_OUT_E' => 0,
            'HOME_E'     => 0,
            'BAT_IN_E'   => 0,
            'BAT_OUT_E'  => 0,
        ];

        $row = array_merge( $defaults, $data );

        $ok = $wpdb->insert( $table, $row, [
            '%d', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f', '%f',
        ] );

        return $ok ? $wpdb->insert_id : false;
    }

    /* ------------------------------------------------------------------
     * Retrieve current values
     * ------------------------------------------------------------------ */

    /**
     * Latest dataset (live display).
     *
     * @return object|null
     */
    public static function get_latest() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE;
        return $wpdb->get_row(
            "SELECT * FROM {$table} ORDER BY REC_TIME DESC LIMIT 1"
        );
    }
}
