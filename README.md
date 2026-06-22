# PV Dashboard – WordPress Plugin

Displays energy and power data from a PV system as an animated energy flow dashboard or individual tiles.

The data is written to the WordPress database by **Home Assistant via REST API** - meaning Home Assistant **does not need to be publicly accessible**.


## Database structure

Table `wp_pv_dashboard`:

| NAME       |  TYPE  | OPTIONS | DESCRIPTION                                      |
|:-----------|:------:|:-------:|:-------------------------------------------------|
| ID         | BIGINT | AI & PK |                                                  |
| REC_TIME   | BIGINT |         | UNIX Timestamp                                   |
| SUN_P      | FLOAT  |         | Solar power in kW                                |
| GRID_P     | FLOAT  |         | Import from grid (+) / Export to grid (-) in kW  |
| HOME_P     | FLOAT  |         | Home power in kW                                 |
| BAT_P      | FLOAT  |         | Battery charge (+) / Battery discharge (-) in kW |
| BAT_SOC    | FLOAT  |         | Battery state of charge in %                     |
| SUN_E      | FLOAT  |         | Daily solar energy in kWh                        |
| GRID_IN_E  | FLOAT  |         | Daily grid import in kWh                         |
| GRID_OUT_E | FLOAT  |         | Daily grid export in kWh                         |
| BAT_IN_E   | FLOAT  |         | Daily battery charge in kWh                      |
| BAT_OUT_E  | FLOAT  |         | Daily battery discharge in kWh                   |
| HOME_E     | FLOAT  |         | Daily energy consumption in kWh                  |


## Installation

1. Copy the plugin folder to `wp-content/plugins/pv-dashboard/`.
2. Activate under **Plugins** in the WP backend → the table is created.
3. Under **Settings → PV Dashboard**:
    - Generate an API key (or enter your own string of 32+ characters).
    - Set the auto-refresh interval (default: 10 seconds).


## Shortcode

```[pv_dashboard]```

Options:

| Attribute     | Default | Description                               |
|---------------|:-------:|-------------------------------------------|
| `show_chart`  | `true`  | Show history chart                        |
| `show_daily`  | `true`  | Show daily kWh statistics                 |
| `chart_hours` | `24`    | Initial number of hours for the chart     |


## REST-API

### Write Data (HomeAssistant → WordPress)

```
POST /wp-json/pv-dashboard/v1/reading
Header: X-PV-API-Key: YOUR-API-KEY
Content-Type: application/json
{
  "solar_w":          1234.5,
  "grid_w":           -200.0,
  "home_w":           850.0,
  "battery_w":        300.0,
  "battery_soc":      72.5,
  "solar_day_kwh":    8.2,
  "grid_in_day_kwh":  0.5,
  "grid_out_day_kwh": 4.1,
  "home_day_kwh":     6.3,
  "recorded_at":      "2024-06-01T12:00:00Z"
}
```

### Read Data (Frontend)

```
GET /wp-json/pv-dashboard/v1/latest
GET /wp-json/pv-dashboard/v1/history?hours=24
GET /wp-json/pv-dashboard/v1/daily?days=7
```


## HomeAssistant Configuration

### `configuration.yaml`
```yaml
rest_command:
  pv_push_data:
    url: "https://YOUR-DOMAIN/wp-json/pv-dashboard/v1/reading"
    method: POST
    headers:
      Content-Type: application/json
      X-PV-API-Key: "YOUR-API-KEY"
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
```

### `automations.yaml`

```yaml
- alias: "Send PV Data to WordPress"
  trigger:
    - platform: time_pattern
      hours: "*"          # every hour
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
```

> **Adjust sensor names**: `sensor.pv_power` etc. must match the actual entity IDs in your HA instance.


## Data Protection / Security

- The API key is stored as a WordPress option (encrypted in the WP database).
- The read endpoints (`/latest`, `/history`, `/daily`) are public - they do not contain any personal data.
- For additional security, the write endpoint can be restricted to specific IP addresses via `.htaccess`:

```apache
<Location /wp-json/pv-dashboard/v1/reading>
    Order Deny,Allow
    Deny from all
    Allow from 192.168.1.0/24   # HA-IP
</Location>
```


## Database Maintenance (optional)

Regularly delete old entries (e.g., via WP-Cron or directly in MySQL):

```sql
DELETE FROM wp_pv_readings
WHERE recorded_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY);
```


## Single Tiles (Shortcodes)

Each field can be embedded as an independent tile on any page. Upon page load, all tiles load the current value and then automatically update via live refresh.

### Available Shortcodes

| Shortcode              | Field      | Description                                      |
|:-----------------------|:-----------|:-------------------------------------------------|
| `[pv_tile_sun_p]`      | SUN_P      | Solar power in kW                                |
| `[pv_tile_grid_p]`     | GRID_P     | Import from grid (+) / Export to grid (-) in kW  |
| `[pv_tile_home_p]`     | HOME_P     | Home power in kW                                 |
| `[pv_tile_bat_p]`      | BAT_P      | Battery charge (+) / Battery discharge (-) in kW |
| `[pv_tile_bat_soc]`    | BAT_SOC    | Battery state of charge in %                     |
| `[pv_tile_sun_e]`      | SUN_E      | Daily solar energy in kWh                        |
| `[pv_tile_grid_in_e]`  | GRID_IN_E  | Daily grid import in kWh                         |
| `[pv_tile_grid_out_e]` | GRID_OUT_E | Daily grid export in kWh                         |
| `[pv_tile_home_e]`     | HOME_E     | Daily battery charge in kWh                      |
| `[pv_tile_bat_in_e]`   | BAT_IN_E   | Daily battery discharge in kWh                   |
| `[pv_tile_bat_out_e]`  | BAT_OUT_E  | Daily energy consumption in kWh                  |

### Options

All tiles support these attributes:

| Attribute | Default  | Description                |
|:----------|:---------|:---------------------------|
| `label`   | (name)   | overwrite name             |
| `size`    | `medium` | `small` `medium` `large`   |
| `prefix`  | –        | Text before value          |
| `suffix`  | –        | Text after value           |

### Examples

- Without modifications
    - `[pv_tile_sun_e]`
- German label, large tile
    - `[pv_tile_sun_e label="Solarertrag" size="large"]`
- Small tile
    - `[pv_tile_bat_soc size="small"]`
- Replace unit with german unit
    - `[pv_tile_grid_p suffix="Watt"]`