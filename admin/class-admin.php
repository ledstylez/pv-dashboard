<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PV_Admin {

    public static function register() {
        add_options_page(
            'PV Dashboard',
            'PV Dashboard',
            'manage_options',
            'pv-dashboard',
            [ __CLASS__, 'render_page' ]
        );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
    }

    public static function register_settings() {
        register_setting( 'pv_dashboard_settings', 'pv_dashboard_api_key',    [ 'sanitize_callback' => 'sanitize_text_field' ] );
        register_setting( 'pv_dashboard_settings', 'pv_dashboard_refresh',    [ 'sanitize_callback' => 'absint', 'default' => 10 ] );

        add_settings_section( 'pv_main', 'Grundeinstellungen', '__return_false', 'pv-dashboard' );

        add_settings_field( 'pv_api_key', 'API-Key (für HomeAssistant)', [ __CLASS__, 'field_api_key' ], 'pv-dashboard', 'pv_main' );
        add_settings_field( 'pv_refresh', 'Auto-Refresh (Sekunden)',      [ __CLASS__, 'field_refresh' ],  'pv-dashboard', 'pv_main' );
    }

    public static function field_api_key() {
        $val = esc_attr( get_option( 'pv_dashboard_api_key', '' ) );
        echo "<input type='text' name='pv_dashboard_api_key' value='{$val}' class='regular-text' />";
        echo "<p class='description'>Wird als <code>X-PV-API-Key</code>-Header von HomeAssistant mitgeschickt. Zufälligen Wert wählen (mind. 32 Zeichen).</p>";

        // Endpunkt anzeigen
        $endpoint = esc_url( rest_url( 'pv-dashboard/v1/reading' ) );
        echo "<p class='description'>HomeAssistant-Endpunkt: <code>{$endpoint}</code></p>";
    }

    public static function field_refresh() {
        $val = intval( get_option( 'pv_dashboard_refresh', 10 ) );
        echo "<input type='number' name='pv_dashboard_refresh' value='{$val}' min='5' max='300' class='small-text' /> Sekunden";
        echo "<p class='description'>Wie oft das Live-Dashboard neue Daten abruft (min. 5 s).</p>";
    }

    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;

        // API-Key generieren
        if ( isset( $_POST['generate_key'] ) && check_admin_referer( 'pv_generate_key' ) ) {
            $new_key = bin2hex( random_bytes( 24 ) );
            update_option( 'pv_dashboard_api_key', $new_key );
            echo '<div class="notice notice-success"><p>Neuer API-Key generiert.</p></div>';
        }
        ?>
        <div class="wrap">
            <h1>PV Dashboard - Einstellungen</h1>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'pv_dashboard_settings' );
                do_settings_sections( 'pv-dashboard' );
                submit_button( 'Speichern' );
                ?>
            </form>

            <hr>
            <h2>API-Key generieren</h2>
            <form method="post">
                <?php wp_nonce_field( 'pv_generate_key' ); ?>
                <input type="hidden" name="generate_key" value="1">
                <?php submit_button( 'Zufälligen API-Key generieren', 'secondary' ); ?>
            </form>

            <hr>
            <h2>Datenbank-Status</h2>
            <?php self::render_db_status(); ?>

            <hr>
            <h2>Shortcode-Verwendung</h2>
            <p>Jede Kachel kann einzeln auf beliebigen Seiten eingebettet werden und aktualisiert sich automatisch (Live-Refresh).</p>
            <table class="widefat striped" style="max-width:700px">
                <thead><tr><th>Shortcode</th><th>DB-Feld</th><th>Beschreibung</th></tr></thead>
                <tbody>
                <?php foreach ( PV_Shortcode::TILES as $key => $cfg ) : ?>
                    <tr>
                        <td><code>[pv_tile_<?php echo esc_html($key); ?>]</code></td>
                        <td><code><?php echo esc_html($cfg['field']); ?></code></td>
                        <td><?php echo esc_html($cfg['label']); ?> (<?php echo esc_html($cfg['unit']); ?>)</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p>Optionen für alle Kacheln:<br>
            <code>label</code> - Bezeichnung überschreiben &nbsp;|&nbsp;
            <code>size</code> - <code>normal</code> , <code>compact</code> , <code>large</code> &nbsp;|&nbsp;
            <code>prefix</code> / <code>suffix</code> - Text vor/nach dem Wert</p>
            <pre>[pv_tile_sun_e label="Solarertrag" size="large"]
[pv_tile_bat_soc size="compact"]
[pv_tile_grid_p suffix="Watt"]</pre>

            <hr>
            <h2>HomeAssistant-Konfiguration</h2>
            <?php self::render_ha_example(); ?>
        </div>
        <?php
    }

    private static function render_db_status() {
        global $wpdb;
        $table  = $wpdb->prefix . 'pv_readings';
        $exists = $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" );
        $count  = $exists ? $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) : 0;
        $latest = $exists ? $wpdb->get_var( "SELECT REC_TIME FROM {$table} ORDER BY REC_TIME DESC LIMIT 1" ) : null;

        if ( $exists ) {
            echo "<p>✅ Tabelle <code>{$table}</code> vorhanden – <strong>{$count}</strong> Einträge";
            if ( $latest ) echo " – Letzter Eintrag: <strong>{$latest}</strong> UTC";
            echo "</p>";
        } else {
            echo "<p>❌ Tabelle nicht vorhanden. Plugin neu aktivieren.</p>";
        }
    }

    private static function render_ha_example() {
        $endpoint = rest_url( 'pv-dashboard/v1/reading' );
        $api_key  = get_option( 'pv_dashboard_api_key', 'DEIN-API-KEY' );
        ?>
        <p>Beispiel <code>configuration.yaml</code> für HomeAssistant (REST-Command + Automation):</p>
        <pre style="background:#1e1e1e;color:#d4d4d4;padding:1em;overflow:auto;border-radius:6px;font-size:12px"><?php echo esc_html( self::get_ha_example( $endpoint, $api_key ) ); ?></pre>
        <?php
    }

    private static function get_ha_example( $endpoint, $api_key ) {
        return <<<YAML
# configuration.yaml
rest_command:
  pv_push_data:
    url: "{$endpoint}"
    method: POST
    headers:
      Content-Type: application/json
      X-PV-API-Key: "{$api_key}"
    payload: >-
      {
        "REC_TIME":   {{ rec_time   }},
        "SUN_P":      {{ sun_p      }},
        "GRID_P":     {{ grid_p     }},
        "HOME_P":     {{ home_p     }},
        "BAT_P":      {{ bat_p      }},
        "BAT_SOC":    {{ bat_soc    }},
        "SUN_E":      {{ sun_e      }},
        "GRID_IN_E":  {{ grid_in_e  }},
        "GRID_OUT_E": {{ grid_out_e }},
        "HOME_E":     {{ home_e     }},
        "BAT_IN_E":   {{ bat_in_e   }},
        "BAT_OUT_E":  {{ bat_out_e  }}
      }

# automations.yaml  (alle 30 Sekunden senden)
- alias: "PV Daten an WordPress senden"
  trigger:
    - platform: time_pattern
      seconds: "/30"
  action:
    - service: rest_command.pv_push_data
      data:
        rec_time:    "{{ as_timestamp(now())                      | int      }}"
        sun_p:       "{{ states('sensor.pv_power')                | float(0) }}"
        grid_p:      "{{ states('sensor.grid_power')              | float(0) }}"
        home_p:      "{{ states('sensor.house_power')             | float(0) }}"
        bat_p:       "{{ states('sensor.battery_power')           | float(0) }}"
        bat_soc:     "{{ states('sensor.battery_soc')             | float(0) }}"
        sun_e:       "{{ states('sensor.pv_energy_today')         | float(0) }}"
        grid_in_e:   "{{ states('sensor.grid_import_today')       | float(0) }}"
        grid_out_e:  "{{ states('sensor.grid_export_today')       | float(0) }}"
        home_e:      "{{ states('sensor.house_energy_today')      | float(0) }}"
        bat_in_e:    "{{ states('sensor.battery_charge_today')    | float(0) }}"
        bat_out_e:   "{{ states('sensor.battery_discharge_today') | float(0) }}"
YAML;
    }
}
