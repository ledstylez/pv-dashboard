<?php
/**
 * REST API endpoints for Home Assistant integration. 
 *
 * POST /wp-json/pv-dashboard/v1/reading
 * Header: X-PV-API-Key: <your-api-key>
 *
 * Body (JSON):
 * {
 *   "REC_TIME":   1717228800,   // REQUIRED - Unix-Timestamp (UTC)
 *   "SUN_P":      1234.5,
 *   "GRID_P":     -200.0,       // negative = feed-in
 *   "HOME_P":     850.0,
 *   "BAT_P":      300.0,        // positive = charging
 *   "BAT_SOC":    72.5,
 *   "SUN_E":      8.2,
 *   "GRID_IN_E":  0.5,
 *   "GRID_OUT_E": 4.1,
 *   "HOME_E":     6.3,
 *   "BAT_IN_E":   1.2,
 *   "BAT_OUT_E":  0.8
 * }
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class PV_API {

    const NAMESPACE = 'pv-dashboard/v1';

    public static function register_routes() {

        // Write data point (HomeAssistant → WP)
        register_rest_route( self::NAMESPACE, '/reading', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [ __CLASS__, 'handle_push' ],
            'permission_callback' => [ __CLASS__, 'check_api_key' ],
            'args'                => self::get_push_args(),
        ] );

        // Retrieve last measurement (JS frontend)
        register_rest_route( self::NAMESPACE, '/latest', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ __CLASS__, 'handle_latest' ],
            'permission_callback' => '__return_true',
        ] );
    }

    /* ------------------------------------------------------------------
     * Authentication via API key
     * ------------------------------------------------------------------ */

    public static function check_api_key( WP_REST_Request $request ) {
        $stored_key = get_option( 'pv_dashboard_api_key', '' );

        if ( empty( $stored_key ) ) {
            return new WP_Error( 'no_api_key', 'No API-Key configured.', [ 'status' => 500 ] );
        }

        $provided = $request->get_header( 'X-PV-API-Key' );

        if ( ! $provided || ! hash_equals( $stored_key, $provided ) ) {
            return new WP_Error( 'forbidden', 'Invalid API-Key.', [ 'status' => 403 ] );
        }

        return true;
    }

    /* ------------------------------------------------------------------
     * Handler
     * ------------------------------------------------------------------ */

    public static function handle_push( WP_REST_Request $request ) {
        $params = $request->get_json_params();

        // REC_TIME is a mandatory field – already checked via 'required' => true in the schema,
        // but explicitly validate it here again and ensure it is an integer.
        $rec_time = isset( $params['REC_TIME'] ) ? intval( $params['REC_TIME'] ) : 0;
        if ( $rec_time <= 0 ) {
            return new WP_Error(
                'missing_rec_time',
                'REC_TIME is required and must be a valid Unix timestamp.',
                [ 'status' => 400 ]
            );
        }

        $data = [
            'REC_TIME'   => $rec_time,
            'SUN_P'      => floatval( $params['SUN_P']      ?? 0 ),
            'GRID_P'     => floatval( $params['GRID_P']     ?? 0 ),
            'HOME_P'     => floatval( $params['HOME_P']     ?? 0 ),
            'BAT_P'      => floatval( $params['BAT_P']      ?? 0 ),
            'BAT_SOC'    => floatval( $params['BAT_SOC']    ?? 0 ),
            'SUN_E'      => floatval( $params['SUN_E']      ?? 0 ),
            'GRID_IN_E'  => floatval( $params['GRID_IN_E']  ?? 0 ),
            'GRID_OUT_E' => floatval( $params['GRID_OUT_E'] ?? 0 ),
            'HOME_E'     => floatval( $params['HOME_E']     ?? 0 ),
            'BAT_IN_E'   => floatval( $params['BAT_IN_E']   ?? 0 ),
            'BAT_OUT_E'  => floatval( $params['BAT_OUT_E']  ?? 0 ),
        ];

        $id = PV_DB::insert( $data );

        if ( ! $id ) {
            return new WP_Error( 'db_error', 'Database error.', [ 'status' => 500 ] );
        }

        return rest_ensure_response( [ 'success' => true, 'ID' => $id ] );
    }

    public static function handle_latest( WP_REST_Request $request ) {
        $row = PV_DB::get_latest();
        return rest_ensure_response( $row ?? new stdClass() );
    }

    /* ------------------------------------------------------------------
     * Argument-Schema
     * ------------------------------------------------------------------ */

    private static function get_push_args() {
        $float_opt = [
            'type'              => 'number',
            'required'          => false,
        ];
        return [
            // Mandatory field
            'REC_TIME'   => [
                'type'              => 'integer',
                'required'          => true,
                'description'       => 'Unix-Timestamp (UTC) - required.',
            ],
            // Power values
            'SUN_P'      => $float_opt,
            'GRID_P'     => $float_opt,
            'HOME_P'     => $float_opt,
            'BAT_P'      => $float_opt,
            'BAT_SOC'    => $float_opt,
            // Energy values (daily)
            'SUN_E'      => $float_opt,
            'GRID_IN_E'  => $float_opt,
            'GRID_OUT_E' => $float_opt,
            'HOME_E'     => $float_opt,
            'BAT_IN_E'   => $float_opt,
            'BAT_OUT_E'  => $float_opt,
        ];
    }
}
