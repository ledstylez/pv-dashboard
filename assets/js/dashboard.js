/**
 * PV Dashboard - Frontend JS
 * Fetches data from the WP REST API,
 * updates the energy flow card, and renders the chart.
 */
(function () {
    'use strict';

    const API     = window.pvDashboard?.apiBase  ?? '/wp-json/pv-dashboard/v1';
    const REFRESH = Math.max( 5, parseInt( window.pvDashboard?.refreshSec ?? 10, 10 ) );

    const tiles = document.querySelectorAll('[data-pv-tile]');
    if ( ! tiles.length ) return;

    /* -- Format -- */
    function formatValue( raw, unit, precision = 3 ) {
        const space = "\u2009";

        if ( raw === null || raw === undefined ) return `-${space}${unit}`;

        const v = parseFloat( raw );
        
        const prefixes = {'Q':1e30,'R':1e27,'Y':1e24,'Z':1e21,'E':1e18,'P':1e15,'T':1e12,'G':1e9,'M':1e6,'k':1e3,'':1e0,'m':1e-3,'u':1e-6,'n':1e-9,'p':1e-12,'f':1e-15,'a':1e-18,'z':1e-21,'y':1e-24,'r':1e-27,'q':1e-30};
        
        for (const [pre, mult] of Object.entries(prefixes)) {
            if (Math.abs(v) >= mult * 100) {
                return (v / mult).toFixed( Math.max( precision - 3, 0 ) ) + `${space}${pre}${unit}`;
            } else if (Math.abs(v) >= mult * 10) {
                return (v / mult).toFixed( Math.max( precision - 2, 0 ) ) + `${space}${pre}${unit}`;
            } else if (Math.abs(v) >= mult) {
                return (v / mult).toFixed( Math.max( precision - 1, 0 ) ) + `${space}${pre}${unit}`;
            }
        }
        return v + `${space}${unit}`;
    }

    /* -- Update all tileswith one API-Call -- */
    async function refreshTiles() {
        try {
            const res = await fetch( `${API}/latest` );
            if ( ! res.ok ) throw new Error( res.status );
            const d = await res.json();

            tiles.forEach( tile => {
                const field  = tile.dataset.pvField;
                const type   = tile.dataset.pvType;
                const unit   = tile.dataset.pvUnit;
                const prefix = tile.dataset.pvPrefix ?? '';
                const raw    = d[ field ];

                const valEl = tile.querySelector('.pvd-tile-value');
                if ( valEl ) valEl.textContent = prefix + formatValue( raw, unit, ( type === 'soc' ? 0 : 3) );
            });
        } catch ( e ) {
            // Error case: Don't change anything
        }
    }

    /* -- Bootstrap -- */
    refreshTiles();
    setInterval( refreshTiles, REFRESH * 1000 );

})();
