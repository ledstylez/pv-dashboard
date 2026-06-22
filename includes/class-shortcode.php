<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PV_Shortcode {

    /**
     * All available Single-Shortcodes.
     * key   → Shortcode-Name  [pv_tile_KEY]
     * field → DB field name
     * label → Display name
     * unit  → Unit
     * type  → 'power' (W) or 'energy' (kWh) or 'soc' (%)
     * icon  → SVG path data (inline)
     * color → CSS Custom Property Value
     */
    const TILES = [
        'sun_p'      => [ 'field' => 'SUN_P',       'label' => 'Leistung',         'unit' => 'W',   'type' => 'power', 'icon' => '☀️' ],
        'grid_p'     => [ 'field' => 'GRID_P',      'label' => 'Netz',             'unit' => 'W',   'type' => 'power', 'icon' => '🔌' ],
        'home_p'     => [ 'field' => 'HOME_P',      'label' => 'Haus',             'unit' => 'W',   'type' => 'power', 'icon' => '🏡' ],
        'bat_p'      => [ 'field' => 'BAT_P',       'label' => 'Batterie',         'unit' => 'W',   'type' => 'power', 'icon' => '🔋' ],
        'bat_soc'    => [ 'field' => 'BAT_SOC',     'label' => 'Ladestand',        'unit' => '%',   'type' => 'soc',   'icon' => '🔋' ],
        'sun_e'      => [ 'field' => 'SUN_E',       'label' => 'Ertrag',           'unit' => 'Wh',  'type' => 'energy', 'icon' => '☀️' ],
        'grid_in_e'  => [ 'field' => 'GRID_IN_E',   'label' => 'Bezug',            'unit' => 'Wh',  'type' => 'energy', 'icon' => '🔌' ],
        'grid_out_e' => [ 'field' => 'GRID_OUT_E',  'label' => 'Einspeisung',      'unit' => 'Wh',  'type' => 'energy', 'icon' => '🔌' ],
        'home_e'     => [ 'field' => 'HOME_E',      'label' => 'Verbrauch',        'unit' => 'Wh',  'type' => 'energy', 'icon' => '🏡' ],
        'bat_in_e'   => [ 'field' => 'BAT_IN_E',    'label' => 'Batterieladung',   'unit' => 'Wh',  'type' => 'energy', 'icon' => '🔋' ],
        'bat_out_e'  => [ 'field' => 'BAT_OUT_E',   'label' => 'Batterieentladung','unit' => 'Wh',  'type' => 'energy', 'icon' => '🪫' ],
    ];

    public static function register() {
        // Single-Tiles
        foreach ( self::TILES as $key => $cfg ) {
            add_shortcode( "pv_tile_{$key}", function( $atts ) use ( $key, $cfg ) {
                return self::render_tile( $key, $cfg, $atts );
            });
        }
    }

    /* ------------------------------------------------------------------
     * Assets – enqueued on first tile render (works with Gutenberg too)
     * ------------------------------------------------------------------ */

    private static $assets_enqueued = false;

    public static function enqueue_assets() {
        if ( self::$assets_enqueued ) return;
        self::$assets_enqueued = true;

        wp_enqueue_style(
            'pv-dashboard',
            PV_DASHBOARD_URL . 'assets/css/dashboard.css',
            [],
            PV_DASHBOARD_VERSION
        );
        wp_enqueue_script(
            'pv-dashboard',
            PV_DASHBOARD_URL . 'assets/js/dashboard.js',
            [],
            PV_DASHBOARD_VERSION,
            true
        );
        wp_localize_script( 'pv-dashboard', 'pvDashboard', [
            'apiBase'    => rest_url( 'pv-dashboard/v1' ),
            'nonce'      => wp_create_nonce( 'wp_rest' ),
            'refreshSec' => intval( get_option( 'pv_dashboard_refresh', 10 ) ),
        ] );
    }

    /* ------------------------------------------------------------------
     * Single-Tile
     * ------------------------------------------------------------------ */

    /**
     * Shortcode-Attributes:
     *   label    – Overwrite the heading
     *   size     – 'small' | 'medium' | 'large'
     *   prefix   – Text before value (prefix)
     *   suffix   – Text after value (suffix), overwrtes unit
     */
    public static function render_tile( string $key, array $cfg, $atts ): string {
        $atts = shortcode_atts( [
            'label'  => $cfg['label'],
            'size'   => 'medium',
            'prefix' => '',
            'suffix' => '',
        ], $atts, "pv_tile_{$key}" );

        self::enqueue_assets();

        ob_start();
        ?>
        <div class="pvd-tile pvd-tile--<?php echo esc_attr( $atts['size'] ); ?>"
            data-pv-tile="<?php echo esc_attr( $key ); ?>"
            data-pv-field="<?php echo esc_attr( $cfg['field'] ); ?>"
            data-pv-type="<?php echo esc_attr( $cfg['type'] ); ?>"
            data-pv-unit="<?php echo esc_attr( $cfg['unit'] ); ?>"
            data-pv-prefix="<?php echo esc_attr( $atts['prefix'] ); ?>">
            <div class="pvd-tile-icon"><?php echo esc_html( $cfg['icon'] ); ?></div>
            <div class="pvd-tile-body">
                <div class="pvd-tile-label"><?php echo esc_html( $atts['label'] ); ?></div>
                <div class="pvd-tile-value">-<?php echo esc_html( $atts['unit'] ); ?></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
