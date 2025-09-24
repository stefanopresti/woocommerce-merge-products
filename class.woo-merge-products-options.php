<?php

namespace WMP;

// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Classe per la gestione delle opzioni admin del plugin
 */
class Woo_Merge_Products_Options
{

  /**
   * Inizializza la pagina admin
   */
  public static function init()
  {
    // Aggiungi menu admin
    add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
    
    // Gestisci le richieste AJAX
    add_action('wp_ajax_wmp_merge_products', array(__CLASS__, 'handle_ajax_merge'));

    // Aggiungi assets admin
    add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_assets'));
  }

  /**
   * Aggiunge il menu admin
   */
  public static function add_admin_menu()
  {
    add_submenu_page(
      'edit.php?post_type=product',        // Parent slug (menu Prodotti)
      __('Merge Products', 'woo-merge-products'),  // Page title
      __('Merge Products', 'woo-merge-products'),  // Menu title
      'manage_woocommerce',                // Richiede capacità WooCommerce
      'woo-merge-products-options',        // Menu slug
      array(__CLASS__, 'woo_merge_products_options_content') // Callback function
    );
  }

  /**
   * Contenuto della pagina admin
   */
  public static function woo_merge_products_options_content()
  {
    include_once(WMP_PLUGIN_PATH . 'views/admin-woo-merge-products-options.php');
  }

  /**
   * Gestisce la richiesta AJAX per il merge
   */
  public static function handle_ajax_merge()
  {
    // Verifica nonce per sicurezza
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wmp_merge_nonce')) {
      wp_die(__('Errore di sicurezza.', 'woo-merge-products'));
    }

    // Verifica permessi
    if (!current_user_can('manage_woocommerce')) {
      wp_send_json_error(__('Permessi insufficienti.', 'woo-merge-products'));
    }

    // Recupera i dati dal POST
    $sku1 = sanitize_text_field($_POST['sku1']);
    $sku2 = sanitize_text_field($_POST['sku2']);
    $parent_sku = sanitize_text_field($_POST['parent_sku']);
    $parent_name = sanitize_text_field($_POST['parent_name']);
    
    // Recupera le opzioni aggiuntive
    $options = array();
    
    // Categorie
    if (isset($_POST['categories']) && is_array($_POST['categories'])) {
      $options['categories'] = array_map('intval', $_POST['categories']);
    }
    
    // Immagine principale
    if (isset($_POST['featured_image'])) {
      $featured_image = sanitize_text_field($_POST['featured_image']);
      if (in_array($featured_image, array('product1', 'product2', 'none'))) {
        $options['featured_image'] = $featured_image;
      }
    }
    
    // Galleria immagini
    if (isset($_POST['gallery_images'])) {
      $gallery_images = sanitize_text_field($_POST['gallery_images']);
      if (in_array($gallery_images, array('product1', 'product2', 'both', 'none'))) {
        $options['gallery_images'] = $gallery_images;
      }
    }
    
    // Descrizione prodotto
    if (isset($_POST['description_source'])) {
      $description_source = sanitize_text_field($_POST['description_source']);
      if (in_array($description_source, array('product1', 'product2', 'combine', 'custom'))) {
        $options['description_source'] = $description_source;
        
        // Se è personalizzata, aggiungi il testo
        if ($description_source === 'custom' && isset($_POST['custom_description'])) {
          $options['custom_description'] = wp_kses_post($_POST['custom_description']);
        }
      }
    }
    
    // Descrizione breve
    if (isset($_POST['short_description_source'])) {
      $short_description_source = sanitize_text_field($_POST['short_description_source']);
      if (in_array($short_description_source, array('product1', 'product2', 'combine', 'custom', 'none'))) {
        $options['short_description_source'] = $short_description_source;
        
        // Se è personalizzata, aggiungi il testo
        if ($short_description_source === 'custom' && isset($_POST['custom_short_description'])) {
          $options['custom_short_description'] = wp_kses_post($_POST['custom_short_description']);
        }
      }
    }

    // Esegui il merge
    $result = wmp_make_variable_from_skus($sku1, $sku2, $parent_sku, $parent_name, $options);

    if (is_wp_error($result)) {
      wp_send_json_error($result->get_error_message());
    } else {
      $edit_url = admin_url('post.php?post=' . $result . '&action=edit');
      wp_send_json_success(array(
        'message' => sprintf(
          __('Prodotto variabile creato con successo! <a href="%s" target="_blank">Visualizza prodotto #%d</a>', 'woo-merge-products'),
          $edit_url,
          $result
        ),
        'product_id' => $result,
        'edit_url' => $edit_url
      ));
    }
  }

  /**
   * Carica assets per l'admin
   */
  public static function enqueue_admin_assets($hook)
  {
    // Carica solo sulla nostra pagina (ora è un submenu di Prodotti)
    if ($hook !== 'product_page_woo-merge-products-options') {
      return;
    }

    wp_enqueue_style('wmp-admin-style', plugin_dir_url(__FILE__) . 'css/admin-style.css', array(), WMP_VERSION);
    wp_enqueue_script('wmp-admin-script', plugin_dir_url(__FILE__) . 'js/admin-script.js', array('jquery'), WMP_VERSION, true);

    // Localizza script per AJAX
    wp_localize_script('wmp-admin-script', 'wmp_ajax', array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('wmp_merge_nonce'),
      'messages' => array(
        'processing' => __('Elaborazione in corso...', 'woo-merge-products'),
        'error' => __('Si è verificato un errore:', 'woo-merge-products'),
        'success' => __('Operazione completata con successo!', 'woo-merge-products'),
        'confirm' => __('Sei sicuro di voler procedere? I prodotti originali verranno spostati nel cestino.', 'woo-merge-products')
      )
    ));
  }
}
