/**
 * Script principale per WooCommerce Merge Products
 * Gestisce le funzionalità frontend se necessarie
 */

jQuery(document).ready(function($) {
    'use strict';

    // Funzioni di utilità per il frontend, se necessarie in futuro
    
    // Esempio: gestione di eventi personalizzati per i prodotti variabili creati
    $(document).on('wmp_product_created', function(event, productData) {
        console.log('Nuovo prodotto variabile creato:', productData);
        
        // Qui si possono aggiungere logiche personalizzate
        // ad esempio notifiche, aggiornamenti UI, etc.
    });

    // Funzione per gestire eventuali shortcode o widget futuri
    window.WMP = window.WMP || {};
    
    window.WMP.utils = {
        /**
         * Valida un SKU
         */
        validateSKU: function(sku) {
            return /^[A-Z0-9\-_]+$/i.test(sku.trim());
        },

        /**
         * Pulisce un SKU da caratteri non validi
         */
        sanitizeSKU: function(sku) {
            return sku.trim().toUpperCase().replace(/[^A-Z0-9\-_]/g, '');
        },

        /**
         * Genera un nome leggibile da uno SKU
         */
        skuToName: function(sku) {
            return sku.replace(/[-_]/g, ' ')
                     .toLowerCase()
                     .replace(/\b\w/g, function(l) { return l.toUpperCase(); });
        }
    };

    // Debug mode per sviluppo
    if (typeof wmp_debug !== 'undefined' && wmp_debug) {
        console.log('WMP Debug Mode: ON');
        console.log('WMP Utils loaded:', window.WMP.utils);
    }
});