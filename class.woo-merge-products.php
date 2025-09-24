<?php

namespace WMP;

// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit;
}

// Import delle classi e funzioni WordPress/WooCommerce dal namespace globale
use WP_Error;
use WC_Product_Variable;
use WC_Product_Attribute;  
use WC_Product;
use WC_Product_Variation;

/**
 * Classe principale per la gestione del merge di prodotti WooCommerce
 */
class Woo_Merge_Products
{
  /**
   * Inizializza il plugin
   */
  public static function init()
  {
    load_plugin_textdomain('woo-merge-products', false, dirname(\plugin_basename(__FILE__)) . '/languages');
    add_action('wp_enqueue_scripts', array(__CLASS__, 'woo_merge_products_assets'));
    
    // Verifica che WooCommerce sia attivo
    if (class_exists('WC_Product')) {
      // Registra le funzioni principali
      add_action('init', array(__CLASS__, 'register_merge_functions'), 20);
      
      // Registra il comando WP-CLI se disponibile
      if (defined('WP_CLI') && WP_CLI) {
        add_action('init', array(__CLASS__, 'register_cli_command'), 30);
      }
    }
  }

  /**
   * Registra le funzioni di merge
   */
  public static function register_merge_functions()
  {
    if (!function_exists('wmp_make_variable_from_skus')) {
      /**
       * Crea un prodotto variabile da due prodotti semplici esistenti (per SKU)
       *
       * @param string $sku1         SKU del primo prodotto esistente (obbligatorio)
       * @param string $sku2         SKU del secondo prodotto esistente (obbligatorio)
       * @param string $parent_sku   SKU del nuovo prodotto variabile da creare (obbligatorio)
       * @param string $parent_name  Nome del nuovo prodotto variabile (obbligatorio)
       * @param array $options       Opzioni aggiuntive per il merge (opzionale)
       *                           - categories: array di ID categorie da assegnare
       *                           - featured_image: 'product1', 'product2' o 'none'
       *                           - gallery_images: 'product1', 'product2', 'both' o 'none'
       *                           - description_source: 'product1', 'product2', 'combine' o 'custom'
       *                           - custom_description: stringa HTML per descrizione personalizzata
       *                           - short_description_source: 'product1', 'product2', 'combine', 'custom' o 'none'
       *                           - custom_short_description: stringa per descrizione breve personalizzata
       * @return int|WP_Error        ID del prodotto variabile creato o WP_Error
       */
      function wmp_make_variable_from_skus($sku1, $sku2, $parent_sku, $parent_name, $options = array())
      {
        // Validazione argomenti
        if (empty($sku1) || empty($sku2) || empty($parent_sku) || empty($parent_name)) {
          return new WP_Error('invalid_args', 'Tutti gli argomenti sono obbligatori.');
        }

        // Imposta opzioni predefinite
        $default_options = array(
          'categories' => array(),
          'featured_image' => 'product1',
          'gallery_images' => 'both',
          'description_source' => 'product1',
          'custom_description' => '',
          'short_description_source' => 'product1',
          'custom_short_description' => ''
        );
        $options = wp_parse_args($options, $default_options);

        // Recupera i due prodotti di partenza
        $id1 = wc_get_product_id_by_sku($sku1);
        $id2 = wc_get_product_id_by_sku($sku2);

        if (!$id1 || !$id2) {
          return new WP_Error('not_found', 'Impossibile trovare uno o entrambi i prodotti per gli SKU forniti.');
        }

        $p1 = wc_get_product($id1);
        $p2 = wc_get_product($id2);

        if (!$p1 || !$p2) {
          return new WP_Error('not_products', 'Gli ID trovati non corrispondono a prodotti validi.');
        }

        // Verifica che il parent_sku non esista già
        if (wc_get_product_id_by_sku($parent_sku)) {
          return new WP_Error('sku_exists', 'Lo SKU del prodotto padre esiste già.');
        }

        // Crea il prodotto variabile padre
        $parent = new WC_Product_Variable();
        $parent->set_name($parent_name);
        $parent->set_sku($parent_sku);
        $parent->set_status('publish');
        $parent->set_catalog_visibility('visible');
        
        // Gestione categorie
        if (!empty($options['categories']) && is_array($options['categories'])) {
          $category_ids = array_map('intval', $options['categories']);
          $parent->set_category_ids($category_ids);
        }
        
        // Gestione immagine principale
        $featured_image_id = 0;
        if ($options['featured_image'] === 'product1' && $p1->get_image_id()) {
          $featured_image_id = $p1->get_image_id();
        } elseif ($options['featured_image'] === 'product2' && $p2->get_image_id()) {
          $featured_image_id = $p2->get_image_id();
        }
        if ($featured_image_id) {
          $parent->set_image_id($featured_image_id);
        }
        
        // Gestione galleria immagini
        $gallery_ids = array();
        if ($options['gallery_images'] === 'product1') {
          $gallery_ids = $p1->get_gallery_image_ids();
        } elseif ($options['gallery_images'] === 'product2') {
          $gallery_ids = $p2->get_gallery_image_ids();
        } elseif ($options['gallery_images'] === 'both') {
          $gallery_ids = array_merge($p1->get_gallery_image_ids(), $p2->get_gallery_image_ids());
          $gallery_ids = array_unique($gallery_ids); // Rimuove duplicati
        }
        if (!empty($gallery_ids)) {
          $parent->set_gallery_image_ids($gallery_ids);
        }
        
        // Gestione descrizione prodotto
        $description = '';
        if ($options['description_source'] === 'product1') {
          $description = $p1->get_description();
        } elseif ($options['description_source'] === 'product2') {
          $description = $p2->get_description();
        } elseif ($options['description_source'] === 'combine') {
          $desc1 = $p1->get_description();
          $desc2 = $p2->get_description();
          if (!empty($desc1) && !empty($desc2)) {
            $description = $desc1 . "\n\n<hr>\n\n" . $desc2;
          } elseif (!empty($desc1)) {
            $description = $desc1;
          } elseif (!empty($desc2)) {
            $description = $desc2;
          }
        } elseif ($options['description_source'] === 'custom' && !empty($options['custom_description'])) {
          $description = $options['custom_description'];
        }
        if (!empty($description)) {
          $parent->set_description($description);
        }
        
        // Gestione descrizione breve
        $short_description = '';
        if ($options['short_description_source'] === 'product1') {
          $short_description = $p1->get_short_description();
        } elseif ($options['short_description_source'] === 'product2') {
          $short_description = $p2->get_short_description();
        } elseif ($options['short_description_source'] === 'combine') {
          $short_desc1 = $p1->get_short_description();
          $short_desc2 = $p2->get_short_description();
          if (!empty($short_desc1) && !empty($short_desc2)) {
            $short_description = $short_desc1 . " | " . $short_desc2;
          } elseif (!empty($short_desc1)) {
            $short_description = $short_desc1;
          } elseif (!empty($short_desc2)) {
            $short_description = $short_desc2;
          }
        } elseif ($options['short_description_source'] === 'custom' && !empty($options['custom_short_description'])) {
          $short_description = $options['custom_short_description'];
        }
        if (!empty($short_description)) {
          $parent->set_short_description($short_description);
        }
        
        $parent->save();
        $parent_id = $parent->get_id();

        // Determina i valori dell'attributo "Versione" (user-friendly: preferisci i titoli; fallback agli SKU)
        $label1 = trim(wp_strip_all_tags($p1->get_name()));
        $label2 = trim(wp_strip_all_tags($p2->get_name()));
        if ($label1 === $label2 || $label1 === '' || $label2 === '') {
          $label1 = $sku1;
          $label2 = $sku2;
        }

        // Crea un attributo personalizzato "Versione" da usare come attributo di variazione
        $attr = new WC_Product_Attribute();
        $attr->set_id(0); // attributo custom (non tassonomico)
        $attr->set_name('Versione');
        $attr->set_options(array_unique([$label1, $label2]));
        $attr->set_visible(true);
        $attr->set_variation(true);

        $parent->set_attributes([$attr]);
        $parent->save(); // importante: salva prima di creare le varianti

        // MODIFICA GLI SKU DEI PRODOTTI ORIGINALI PRIMA DI CREARE LE VARIAZIONI
        // Questo permette alle variazioni di mantenere gli SKU originali
        $original_sku1 = $p1->get_sku();
        $original_sku2 = $p2->get_sku();
        
        // Cambia gli SKU dei prodotti originali aggiungendo "-old"
        if (!empty($original_sku1)) {
          $new_old_sku1 = $original_sku1 . '-old';
          // Assicura che il nuovo SKU sia unico
          $counter = 1;
          while (wc_get_product_id_by_sku($new_old_sku1)) {
            $new_old_sku1 = $original_sku1 . '-old-' . $counter;
            $counter++;
          }
          $p1->set_sku($new_old_sku1);
          $p1->save();
        }
        
        if (!empty($original_sku2)) {
          $new_old_sku2 = $original_sku2 . '-old';
          // Assicura che il nuovo SKU sia unico
          $counter = 1;
          while (wc_get_product_id_by_sku($new_old_sku2)) {
            $new_old_sku2 = $original_sku2 . '-old-' . $counter;
            $counter++;
          }
          $p2->set_sku($new_old_sku2);
          $p2->save();
        }

        // Helper: clona i dati principali da un prodotto a una nuova variation
        $create_variation_from_product = function (WC_Product $source, $parent_id, $version_value, $original_sku) {

          $variation = new WC_Product_Variation();
          $variation->set_parent_id($parent_id);

          // Attributo di variazione: per attributi custom, la chiave è "attribute_" + sanitize_title(name)
          $variation->set_attributes([
            'attribute_' . sanitize_title('Versione') => $version_value,
          ]);

          // Copia proprietà chiave
          $variation->set_status('publish');
          $variation->set_virtual($source->get_virtual('edit'));
          $variation->set_downloadable($source->get_downloadable('edit'));

          // Prezzi
          $variation->set_regular_price($source->get_regular_price('edit'));
          $variation->set_sale_price($source->get_sale_price('edit'));
          $variation->set_date_on_sale_from($source->get_date_on_sale_from('edit'));
          $variation->set_date_on_sale_to($source->get_date_on_sale_to('edit'));

          // Stock
          $variation->set_manage_stock($source->get_manage_stock('edit'));
          $variation->set_stock_status($source->get_stock_status('edit'));
          $variation->set_stock_quantity($source->get_stock_quantity('edit'));
          $variation->set_backorders($source->get_backorders('edit'));

          // Tassazione & spedizione
          $variation->set_tax_status($source->get_tax_status('edit'));
          $variation->set_tax_class($source->get_tax_class('edit'));
          $variation->set_weight($source->get_weight('edit'));
          $variation->set_length($source->get_length('edit'));
          $variation->set_width($source->get_width('edit'));
          $variation->set_height($source->get_height('edit'));
          $variation->set_shipping_class_id($source->get_shipping_class_id('edit'));

          // Downloadabili
          if ($source->get_downloadable('edit')) {
            $variation->set_downloads($source->get_downloads('edit'));
            $variation->set_download_limit($source->get_download_limit('edit'));
            $variation->set_download_expiry($source->get_download_expiry('edit'));
          }

          // Immagine principale (la variation supporta un'unica immagine)
          $variation->set_image_id($source->get_image_id('edit'));

          // SKU della variation: usa lo SKU originale passato come parametro
          if (!empty($original_sku)) {
            $variation->set_sku($original_sku);
          }

          $variation->save();
          $variation_id = $variation->get_id();

          // Copia meta extra (best-effort), escludendo chiavi che Woo gestisce da sole
          $exclude_meta_keys = [
            '_sku', '_price', '_regular_price', '_sale_price', '_sale_price_dates_from', '_sale_price_dates_to',
            '_manage_stock', '_stock', '_stock_status', '_backorders',
            '_tax_status', '_tax_class', '_weight', '_length', '_width', '_height', '_downloadable', '_virtual',
            '_download_limit', '_download_expiry', '_downloadable_files',
            '_thumbnail_id',
            '_product_attributes', // le gestiamo a livello padre
            '_variation_description',
          ];

          $all_meta = get_post_meta($source->get_id());
          if (is_array($all_meta)) {
            foreach ($all_meta as $meta_key => $values) {
              if (in_array($meta_key, $exclude_meta_keys, true)) continue;
              if (strpos($meta_key, 'attribute_') === 0) continue; // evita conflitti
              foreach ((array) $values as $v) {
                // evita serializzazioni ridondanti se già serializzato
                update_post_meta($variation_id, $meta_key, maybe_unserialize($v));
              }
            }
          }

          return $variation_id;
        };

        // Crea le due varianti clonate usando gli SKU originali
        $v1_id = $create_variation_from_product($p1, $parent_id, $label1, $original_sku1);
        $v2_id = $create_variation_from_product($p2, $parent_id, $label2, $original_sku2);

        // Assicura che il prodotto variabile aggiorni i prezzi/stock aggregati
        WC_Product_Variable::sync($parent_id);
        wc_delete_product_transients($parent_id);

        // Sposta nel cestino gli originali (più sicuro del delete definitivo)
        wp_trash_post($p1->get_id());
        wp_trash_post($p2->get_id());

        return $parent_id;
      }
    }
  }


  /**
   * Attivazione plugin
   */
  public static function plugin_activation()
  {
    // Verifica requisiti
    if (!class_exists('WC_Product')) {
      deactivate_plugins(plugin_basename(__FILE__));
      wp_die(__('Questo plugin richiede WooCommerce per funzionare.', 'woo-merge-products'));
    }
  }

  /**
   * Disattivazione plugin
   */
  public static function plugin_deactivation()
  {
    // Cleanup se necessario
  }

  /**
   * Disinstallazione plugin
   */
  public static function plugin_uninstall()
  {
    // Cleanup completo se necessario
  }

  /**
   * Assets CSS e JS
   */
  public static function woo_merge_products_assets()
  {
    wp_enqueue_style('woo-merge-products-style', plugin_dir_url(__FILE__) . 'css/style.css', array(), WMP_VERSION);
    wp_enqueue_script('woo-merge-products-script', plugin_dir_url(__FILE__) . 'js/script.js', array('jquery'), WMP_VERSION, true);
  }
}
