<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
  exit;
}
?>

<div class="wrap wmp-admin-wrap">
  <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
  
  <div class="wmp-description">
    <p><?php _e('Questo strumento ti permette di creare un prodotto variabile da due prodotti esistenti. I prodotti originali verranno convertiti in varianti e poi spostati nel cestino.', 'woo-merge-products'); ?></p>
    <p><strong><?php _e('Attenzione:', 'woo-merge-products'); ?></strong> <?php _e('Questa operazione non è reversibile. Assicurati di fare un backup prima di procedere.', 'woo-merge-products'); ?></p>
  </div>

  <!-- Modulo per il merge -->
  <div class="wmp-form-container">
    <div class="card">
      <h2><?php _e('Crea Prodotto Variabile da SKU', 'woo-merge-products'); ?></h2>
      
      <form id="wmp-merge-form" method="post">
        <?php wp_nonce_field('wmp_merge_nonce', 'wmp_nonce'); ?>
        
        <table class="form-table" role="presentation">
          <tbody>
            <tr>
              <th scope="row">
                <label for="sku1"><?php _e('SKU Primo Prodotto', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <input type="text" id="sku1" name="sku1" class="regular-text" required 
                       placeholder="<?php _e('es: ABC-001', 'woo-merge-products'); ?>">
                <p class="description">
                  <?php _e('SKU del primo prodotto esistente da convertire in variante.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>
            
            <tr>
              <th scope="row">
                <label for="sku2"><?php _e('SKU Secondo Prodotto', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <input type="text" id="sku2" name="sku2" class="regular-text" required 
                       placeholder="<?php _e('es: ABC-002', 'woo-merge-products'); ?>">
                <p class="description">
                  <?php _e('SKU del secondo prodotto esistente da convertire in variante.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>
            
            <tr>
              <th scope="row">
                <label for="parent_sku"><?php _e('SKU Prodotto Variabile', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <input type="text" id="parent_sku" name="parent_sku" class="regular-text" required 
                       placeholder="<?php _e('es: ABC-VAR', 'woo-merge-products'); ?>">
                <p class="description">
                  <?php _e('SKU del nuovo prodotto variabile che verrà creato. Deve essere univoco.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>
            
            <tr>
              <th scope="row">
                <label for="parent_name"><?php _e('Nome Prodotto Variabile', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <input type="text" id="parent_name" name="parent_name" class="regular-text" required 
                       placeholder="<?php _e('es: Il Mio Prodotto Variabile', 'woo-merge-products'); ?>">
                <p class="description">
                  <?php _e('Nome che avrà il nuovo prodotto variabile.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>

            <tr>
              <th scope="row">
                <label for="categories"><?php _e('Categorie', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <?php
                $categories = get_terms(array(
                  'taxonomy' => 'product_cat',
                  'hide_empty' => false,
                ));
                if (!empty($categories) && !is_wp_error($categories)) :
                ?>
                  <select id="categories" name="categories[]" multiple class="wmp-categories-select" style="width: 100%; max-width: 400px; height: 120px;">
                    <option value=""><?php _e('-- Seleziona categorie --', 'woo-merge-products'); ?></option>
                    <?php foreach ($categories as $category) : ?>
                      <option value="<?php echo esc_attr($category->term_id); ?>">
                        <?php echo esc_html($category->name); ?> (<?php echo $category->count; ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <p class="description">
                    <?php _e('Seleziona una o più categorie da assegnare al prodotto variabile (tieni premuto Ctrl/Cmd per selezione multipla).', 'woo-merge-products'); ?>
                  </p>
                <?php else : ?>
                  <p><?php _e('Nessuna categoria prodotto trovata.', 'woo-merge-products'); ?></p>
                <?php endif; ?>
              </td>
            </tr>

            <tr>
              <th scope="row">
                <label><?php _e('Immagine Principale', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <fieldset>
                  <legend class="screen-reader-text">
                    <span><?php _e('Selezione immagine principale', 'woo-merge-products'); ?></span>
                  </legend>
                  <label for="featured_image_product1">
                    <input type="radio" id="featured_image_product1" name="featured_image" value="product1" checked>
                    <?php _e('Eredita dal primo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="featured_image_product2">
                    <input type="radio" id="featured_image_product2" name="featured_image" value="product2">
                    <?php _e('Eredita dal secondo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="featured_image_none">
                    <input type="radio" id="featured_image_none" name="featured_image" value="none">
                    <?php _e('Nessuna immagine principale', 'woo-merge-products'); ?>
                  </label>
                  <p class="description">
                    <?php _e('Scegli da quale prodotto ereditare l\'immagine principale.', 'woo-merge-products'); ?>
                  </p>
                </fieldset>
              </td>
            </tr>

            <tr>
              <th scope="row">
                <label><?php _e('Galleria Immagini', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <fieldset>
                  <legend class="screen-reader-text">
                    <span><?php _e('Selezione galleria immagini', 'woo-merge-products'); ?></span>
                  </legend>
                  <label for="gallery_images_both">
                    <input type="radio" id="gallery_images_both" name="gallery_images" value="both" checked>
                    <?php _e('Combina gallerie di entrambi i prodotti', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="gallery_images_product1">
                    <input type="radio" id="gallery_images_product1" name="gallery_images" value="product1">
                    <?php _e('Solo galleria del primo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="gallery_images_product2">
                    <input type="radio" id="gallery_images_product2" name="gallery_images" value="product2">
                    <?php _e('Solo galleria del secondo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="gallery_images_none">
                    <input type="radio" id="gallery_images_none" name="gallery_images" value="none">
                    <?php _e('Nessuna galleria', 'woo-merge-products'); ?>
                  </label>
                  <p class="description">
                    <?php _e('Scegli come gestire le immagini della galleria del prodotto variabile.', 'woo-merge-products'); ?>
                  </p>
                </fieldset>
              </td>
            </tr>

            <tr>
              <th scope="row">
                <label><?php _e('Descrizione Prodotto', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <fieldset>
                  <legend class="screen-reader-text">
                    <span><?php _e('Selezione descrizione prodotto', 'woo-merge-products'); ?></span>
                  </legend>
                  <label for="description_product1">
                    <input type="radio" id="description_product1" name="description_source" value="product1" checked>
                    <?php _e('Eredita dal primo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="description_product2">
                    <input type="radio" id="description_product2" name="description_source" value="product2">
                    <?php _e('Eredita dal secondo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="description_combine">
                    <input type="radio" id="description_combine" name="description_source" value="combine">
                    <?php _e('Combina descrizioni di entrambi', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="description_custom">
                    <input type="radio" id="description_custom" name="description_source" value="custom">
                    <?php _e('Scrivi descrizione personalizzata', 'woo-merge-products'); ?>
                  </label>
                  <p class="description">
                    <?php _e('Scegli da dove prendere la descrizione del prodotto variabile.', 'woo-merge-products'); ?>
                  </p>
                </fieldset>
              </td>
            </tr>

            <tr id="custom_description_row" style="display: none;">
              <th scope="row">
                <label for="custom_description"><?php _e('Descrizione Personalizzata', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <?php
                $editor_settings = array(
                  'textarea_name' => 'custom_description',
                  'textarea_rows' => 8,
                  'teeny' => true,
                  'media_buttons' => false,
                  'tinymce' => array(
                    'toolbar1' => 'bold,italic,underline,separator,alignleft,aligncenter,alignright,separator,link,unlink,undo,redo',
                    'toolbar2' => '',
                    'toolbar3' => ''
                  )
                );
                wp_editor('', 'custom_description', $editor_settings);
                ?>
                <p class="description">
                  <?php _e('Inserisci una descrizione personalizzata per il prodotto variabile. Supporta HTML di base.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>

            <tr>
              <th scope="row">
                <label><?php _e('Descrizione Breve', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <fieldset>
                  <legend class="screen-reader-text">
                    <span><?php _e('Selezione descrizione breve', 'woo-merge-products'); ?></span>
                  </legend>
                  <label for="short_description_product1">
                    <input type="radio" id="short_description_product1" name="short_description_source" value="product1" checked>
                    <?php _e('Eredita dal primo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="short_description_product2">
                    <input type="radio" id="short_description_product2" name="short_description_source" value="product2">
                    <?php _e('Eredita dal secondo prodotto', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="short_description_combine">
                    <input type="radio" id="short_description_combine" name="short_description_source" value="combine">
                    <?php _e('Combina descrizioni brevi', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="short_description_custom">
                    <input type="radio" id="short_description_custom" name="short_description_source" value="custom">
                    <?php _e('Scrivi descrizione breve personalizzata', 'woo-merge-products'); ?>
                  </label><br>
                  <label for="short_description_none">
                    <input type="radio" id="short_description_none" name="short_description_source" value="none">
                    <?php _e('Nessuna descrizione breve', 'woo-merge-products'); ?>
                  </label>
                  <p class="description">
                    <?php _e('Scegli da dove prendere la descrizione breve del prodotto variabile.', 'woo-merge-products'); ?>
                  </p>
                </fieldset>
              </td>
            </tr>

            <tr id="custom_short_description_row" style="display: none;">
              <th scope="row">
                <label for="custom_short_description"><?php _e('Descrizione Breve Personalizzata', 'woo-merge-products'); ?></label>
              </th>
              <td>
                <textarea id="custom_short_description" name="custom_short_description" class="large-text" rows="4" 
                         placeholder="<?php _e('Inserisci la descrizione breve personalizzata...', 'woo-merge-products'); ?>"></textarea>
                <p class="description">
                  <?php _e('Inserisci una descrizione breve personalizzata. Supporta HTML di base.', 'woo-merge-products'); ?>
                </p>
              </td>
            </tr>
          </tbody>
        </table>
        
        <p class="submit">
          <button type="submit" class="button button-primary button-large" id="wmp-submit-btn">
            <?php _e('Crea Prodotto Variabile', 'woo-merge-products'); ?>
          </button>
          <span class="spinner" id="wmp-spinner"></span>
        </p>
      </form>
      
      <!-- Area risultati -->
      <div id="wmp-result" class="wmp-result" style="display: none;">
        <div id="wmp-result-content"></div>
      </div>
    </div>
  </div>

  <!-- Sezione informazioni aggiuntive -->
  <div class="wmp-info-section">
    <div class="card">
      <h2><?php _e('Informazioni sull\'operazione', 'woo-merge-products'); ?></h2>
      <ul>
        <li><?php _e('Verrà creato un nuovo prodotto variabile con l\'attributo "Versione"', 'woo-merge-products'); ?></li>
        <li><?php _e('I due prodotti originali verranno convertiti in varianti del prodotto principale', 'woo-merge-products'); ?></li>
        <li><strong><?php _e('IMPORTANTE:', 'woo-merge-products'); ?></strong> <?php _e('Le variazioni manterranno gli SKU originali dei prodotti di partenza', 'woo-merge-products'); ?></li>
        <li><?php _e('Gli SKU dei prodotti originali verranno modificati aggiungendo "-old" prima di spostarli nel cestino', 'woo-merge-products'); ?></li>
        <li><?php _e('Tutti i dati (prezzi, stock, immagini, meta) verranno copiati nelle varianti', 'woo-merge-products'); ?></li>
        <li><?php _e('È possibile scegliere le categorie da assegnare al prodotto variabile', 'woo-merge-products'); ?></li>
        <li><?php _e('È possibile scegliere da quale prodotto ereditare l\'immagine principale', 'woo-merge-products'); ?></li>
        <li><?php _e('È possibile scegliere come gestire la galleria immagini (combinare o prendere da un solo prodotto)', 'woo-merge-products'); ?></li>
        <li><strong><?php _e('NUOVO:', 'woo-merge-products'); ?></strong> <?php _e('È possibile scegliere la descrizione del prodotto (eredita, combina o personalizzata)', 'woo-merge-products'); ?></li>
        <li><strong><?php _e('NUOVO:', 'woo-merge-products'); ?></strong> <?php _e('È possibile gestire la descrizione breve (eredita, combina, personalizzata o nessuna)', 'woo-merge-products'); ?></li>
        <li><?php _e('I prodotti originali verranno spostati nel cestino (non eliminati definitivamente)', 'woo-merge-products'); ?></li>
        <li><?php _e('Le etichette delle varianti saranno basate sui nomi dei prodotti o sui loro SKU', 'woo-merge-products'); ?></li>
      </ul>
    </div>
  </div>

  <!-- Sezione WP-CLI -->
  <div class="wmp-cli-section">
    <div class="card">
      <h2><?php _e('Comando WP-CLI', 'woo-merge-products'); ?></h2>
      <p><?php _e('Puoi anche utilizzare questo comando da terminale:', 'woo-merge-products'); ?></p>
      <code class="wmp-cli-command">
        wp wmp make-variable-from-skus SKU1 SKU2 SKU_PADRE "Nome Prodotto"
      </code>
      <p class="description">
        <?php _e('Esempio:', 'woo-merge-products'); ?> 
        <code>wp wmp make-variable-from-skus ABC-001 ABC-002 ABC-VAR "Il Mio Prodotto Variabile"</code>
      </p>
    </div>
  </div>
</div>

<style>
.wmp-admin-wrap .card {
  max-width: 800px;
  margin: 20px 0;
}

.wmp-description {
  margin: 20px 0;
  padding: 15px;
  background: #f0f6fc;
  border: 1px solid #c3c4c7;
  border-radius: 4px;
}

.wmp-result {
  margin-top: 20px;
  padding: 15px;
  border-radius: 4px;
}

.wmp-result.success {
  background: #d1eddb;
  border: 1px solid #00a32a;
  color: #00a32a;
}

.wmp-result.error {
  background: #f8d7da;
  border: 1px solid #d63638;
  color: #d63638;
}

.wmp-cli-command {
  display: block;
  background: #f6f7f7;
  padding: 10px;
  margin: 10px 0;
  border-radius: 4px;
  font-family: Consolas, Monaco, monospace;
}

.wmp-info-section ul {
  list-style-type: disc;
  padding-left: 20px;
}

.wmp-info-section li {
  margin: 5px 0;
}

#wmp-spinner {
  float: none;
  margin-left: 10px;
  visibility: hidden;
}

#wmp-spinner.is-active {
  visibility: visible;
}

.wmp-form-container .form-table th {
  width: 200px;
}

.wmp-categories-select {
  font-family: inherit;
  font-size: 13px;
  line-height: 1.5;
  border: 1px solid #8c8f94;
  border-radius: 4px;
  padding: 6px 8px;
  background-color: #fff;
}

.wmp-categories-select:focus {
  border-color: #2271b1;
  box-shadow: 0 0 0 1px #2271b1;
  outline: 2px solid transparent;
}

fieldset {
  border: none;
  padding: 0;
  margin: 0;
}

fieldset label {
  display: block;
  margin: 5px 0;
  font-weight: normal;
}

fieldset input[type="radio"] {
  margin-right: 8px;
}

#custom_description_row,
#custom_short_description_row {
  transition: opacity 0.3s ease-in-out;
}

#custom_description_row.fade-out,
#custom_short_description_row.fade-out {
  opacity: 0;
}

.wp-editor-wrap {
  border: 1px solid #8c8f94;
  border-radius: 4px;
}

.wp-editor-wrap:focus-within {
  border-color: #2271b1;
  box-shadow: 0 0 0 1px #2271b1;
}

#custom_short_description {
  resize: vertical;
  min-height: 80px;
}

.character-counter {
  font-size: 12px;
  color: #666;
  text-align: right;
  margin-top: 5px;
  font-style: italic;
}

.description-section {
  margin-top: 10px;
  padding-top: 15px;
  border-top: 1px solid #e1e1e1;
}
</style>