jQuery(document).ready(function($) {
    'use strict';

    // Gestisce l'invio del form
    $('#wmp-merge-form').on('submit', function(e) {
        e.preventDefault();

        // Mostra conferma prima di procedere
        if (!confirm(wmp_ajax.messages.confirm)) {
            return false;
        }

        var $form = $(this);
        var $submitBtn = $('#wmp-submit-btn');
        var $spinner = $('#wmp-spinner');
        var $result = $('#wmp-result');

        // Disabilita il form durante l'elaborazione
        $form.find('input, select, textarea').prop('disabled', true);
        $submitBtn.prop('disabled', true).text(wmp_ajax.messages.processing);
        $spinner.addClass('is-active');
        $result.hide();
        
        // Disabilita anche TinyMCE se presente
        if (typeof tinymce !== 'undefined' && tinymce.get('custom_description')) {
            tinymce.get('custom_description').setMode('readonly');
        }

        // Prepara i dati per AJAX
        var formData = {
            action: 'wmp_merge_products',
            nonce: $('#wmp_nonce').val(),
            sku1: $('#sku1').val().trim(),
            sku2: $('#sku2').val().trim(),
            parent_sku: $('#parent_sku').val().trim(),
            parent_name: $('#parent_name').val().trim(),
            categories: $('#categories').val() || [],
            featured_image: $('input[name="featured_image"]:checked').val(),
            gallery_images: $('input[name="gallery_images"]:checked').val(),
            description_source: $('input[name="description_source"]:checked').val(),
            custom_description: $('#custom_description').val(),
            short_description_source: $('input[name="short_description_source"]:checked').val(),
            custom_short_description: $('#custom_short_description').val()
        };

        // Validazione lato client
        var errors = [];
        if (!formData.sku1) errors.push('SKU primo prodotto è obbligatorio');
        if (!formData.sku2) errors.push('SKU secondo prodotto è obbligatorio');
        if (!formData.parent_sku) errors.push('SKU prodotto variabile è obbligatorio');
        if (!formData.parent_name) errors.push('Nome prodotto variabile è obbligatorio');
        
        if (formData.sku1 === formData.sku2) {
            errors.push('Gli SKU dei due prodotti non possono essere uguali');
        }

        if (errors.length > 0) {
            showResult('error', errors.join('<br>'));
            resetForm();
            return;
        }

        // Invia richiesta AJAX
        $.post(wmp_ajax.ajax_url, formData)
            .done(function(response) {
                if (response.success) {
                    showResult('success', response.data.message);
                    // Reset form dopo successo
                    $form[0].reset();
                } else {
                    showResult('error', wmp_ajax.messages.error + ' ' + response.data);
                }
            })
            .fail(function(xhr, status, error) {
                var errorMsg = 'Errore nella comunicazione: ';
                if (xhr.responseJSON && xhr.responseJSON.data) {
                    errorMsg += xhr.responseJSON.data;
                } else {
                    errorMsg += error || status || 'Errore sconosciuto';
                }
                showResult('error', errorMsg);
            })
            .always(function() {
                resetForm();
            });
    });

    // Funzione per mostrare i risultati
    function showResult(type, message) {
        var $result = $('#wmp-result');
        var $content = $('#wmp-result-content');
        
        $result.removeClass('success error').addClass(type);
        $content.html(message);
        $result.show();

        // Scroll verso il risultato
        $('html, body').animate({
            scrollTop: $result.offset().top - 100
        }, 500);
    }

    // Funzione per ripristinare il form
    function resetForm() {
        var $form = $('#wmp-merge-form');
        var $submitBtn = $('#wmp-submit-btn');
        var $spinner = $('#wmp-spinner');

        $form.find('input, select, textarea').prop('disabled', false);
        $submitBtn.prop('disabled', false).text($submitBtn.data('original-text') || 'Crea Prodotto Variabile');
        $spinner.removeClass('is-active');
        
        // Riabilita anche TinyMCE se presente
        if (typeof tinymce !== 'undefined' && tinymce.get('custom_description')) {
            tinymce.get('custom_description').setMode('design');
        }
    }

    // Salva il testo originale del bottone
    var $submitBtn = $('#wmp-submit-btn');
    $submitBtn.data('original-text', $submitBtn.text());

    // Validazione in tempo reale sui campi SKU
    $('input[name^="sku"], input[name="parent_sku"]').on('input', function() {
        var $this = $(this);
        var val = $this.val().trim().toUpperCase();
        $this.val(val);

        // Rimuove caratteri non validi per SKU (mantiene solo lettere, numeri, trattini e underscore)
        if (val !== val.replace(/[^A-Z0-9\-_]/g, '')) {
            $this.val(val.replace(/[^A-Z0-9\-_]/g, ''));
        }
    });

    // Suggerimento automatico per SKU padre basato sui primi due
    $('#sku1, #sku2').on('input', function() {
        var sku1 = $('#sku1').val().trim();
        var sku2 = $('#sku2').val().trim();
        var $parentSku = $('#parent_sku');

        if (sku1 && sku2 && !$parentSku.val().trim()) {
            // Trova il prefisso comune
            var commonPrefix = '';
            var minLength = Math.min(sku1.length, sku2.length);
            
            for (var i = 0; i < minLength; i++) {
                if (sku1[i] === sku2[i]) {
                    commonPrefix += sku1[i];
                } else {
                    break;
                }
            }
            
            if (commonPrefix.length > 2) {
                // Rimuove trattini finali
                commonPrefix = commonPrefix.replace(/-+$/, '');
                $parentSku.val(commonPrefix + '-VAR');
            }
        }
    });

    // Suggerimento per nome prodotto
    $('#parent_sku').on('input', function() {
        var sku = $(this).val().trim();
        var $parentName = $('#parent_name');
        
        if (sku && !$parentName.val().trim()) {
            // Converte SKU in nome leggibile
            var name = sku.replace(/[-_]/g, ' ')
                          .toLowerCase()
                          .replace(/\b\w/g, function(l) { return l.toUpperCase(); });
            $parentName.val(name);
        }
    });

    // Gestione visualizzazione campi descrizione personalizzata
    $('input[name="description_source"]').on('change', function() {
        var selectedValue = $(this).val();
        var $customRow = $('#custom_description_row');
        
        if (selectedValue === 'custom') {
            $customRow.fadeIn(300);
            // Focus sull'editor dopo l'animazione
            setTimeout(function() {
                if (typeof tinymce !== 'undefined' && tinymce.get('custom_description')) {
                    tinymce.get('custom_description').focus();
                }
            }, 350);
        } else {
            $customRow.fadeOut(200);
        }
    });

    // Gestione visualizzazione campo descrizione breve personalizzata
    $('input[name="short_description_source"]').on('change', function() {
        var selectedValue = $(this).val();
        var $customRow = $('#custom_short_description_row');
        
        if (selectedValue === 'custom') {
            $customRow.fadeIn(300);
            // Focus sul campo dopo l'animazione
            setTimeout(function() {
                $('#custom_short_description').focus();
            }, 350);
        } else {
            $customRow.fadeOut(200);
        }
    });

    // Validazione lunghezza descrizione breve
    $('#custom_short_description').on('input', function() {
        var text = $(this).val();
        var maxLength = 300; // Lunghezza raccomandata per descrizioni brevi
        var $counter = $(this).siblings('.character-counter');
        
        if ($counter.length === 0) {
            $(this).after('<div class="character-counter" style="font-size: 12px; color: #666; text-align: right; margin-top: 5px;"></div>');
            $counter = $(this).siblings('.character-counter');
        }
        
        var remaining = maxLength - text.length;
        var counterText = text.length + '/' + maxLength + ' caratteri';
        
        if (remaining < 0) {
            $counter.css('color', '#d63638').text(counterText + ' (troppo lungo)');
        } else if (remaining < 50) {
            $counter.css('color', '#dba617').text(counterText);
        } else {
            $counter.css('color', '#666').text(counterText);
        }
    });
});