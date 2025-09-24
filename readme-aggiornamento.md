# Aggiornamento Plugin WooCommerce Merge Products

## Nuove Funzionalità Aggiunte

### 1. Selezione Categorie
- Aggiunto campo per selezionare una o più categorie da assegnare al prodotto variabile
- Interfaccia con menu a selezione multipla che mostra tutte le categorie prodotto disponibili
- Supporto per Ctrl/Cmd + click per selezione multipla

### 2. Gestione Immagine Principale
- Opzioni per scegliere l'immagine principale del prodotto variabile:
  - **Eredita dal primo prodotto** (default)
  - **Eredita dal secondo prodotto**
  - **Nessuna immagine principale**

### 3. Gestione Galleria Immagini
- Opzioni per gestire la galleria del prodotto variabile:
  - **Combina gallerie di entrambi i prodotti** (default) - unisce le immagini eliminando duplicati
  - **Solo galleria del primo prodotto**
  - **Solo galleria del secondo prodotto**
  - **Nessuna galleria**

### 4. ⭐ NUOVO: Gestione Descrizione Prodotto
- Opzioni per la descrizione principale del prodotto variabile:
  - **Eredita dal primo prodotto** (default)
  - **Eredita dal secondo prodotto**
  - **Combina descrizioni di entrambi** - unisce con separatore HR
  - **Scrivi descrizione personalizzata** - editor TinyMCE integrato

### 5. ⭐ NUOVO: Gestione Descrizione Breve
- Opzioni per la descrizione breve del prodotto variabile:
  - **Eredita dal primo prodotto** (default)
  - **Eredita dal secondo prodotto**
  - **Combina descrizioni brevi** - unisce con separatore "|"
  - **Scrivi descrizione breve personalizzata** - campo textarea con contatore caratteri
  - **Nessuna descrizione breve**

### 6. 🔥 NUOVO: Preservazione SKU Originali
- **Le variazioni mantengono gli SKU originali** dei prodotti di partenza
- **Gli SKU dei prodotti originali vengono modificati** aggiungendo suffisso "-old"
- **Gestione conflitti automatica** con contatori progressivi se necessario
- **Tracciabilità completa** tra prodotti originali e variazioni

## Modifiche Tecniche

### Preservazione SKU Originali (NOVITÀ IMPORTANTE)
Prima della creazione delle variazioni:
1. **Salvataggio SKU originali**: `$original_sku1` e `$original_sku2`  
2. **Modifica prodotti originali**: SKU diventano `original-sku-old`
3. **Gestione conflitti**: Contatori automatici se SKU esistono già
4. **Assegnazione variazioni**: Le variazioni ricevono gli SKU originali

### Flusso SKU
```
Prodotto 1: SKU "ABC-001" → diventa "ABC-001-old"
Prodotto 2: SKU "ABC-002" → diventa "ABC-002-old"
Variazione 1: SKU "ABC-001" (mantiene originale)
Variazione 2: SKU "ABC-002" (mantiene originale)
```

### Firma Funzione
La funzione `wmp_make_variable_from_skus` ora accetta un parametro opzionale `$options`:

```php
function wmp_make_variable_from_skus($sku1, $sku2, $parent_sku, $parent_name, $options = array())
```

### Struttura Options Completa
```php
$options = array(
    'categories' => array(12, 15, 23),                    // Array di ID categorie
    'featured_image' => 'product1',                       // 'product1', 'product2', 'none'
    'gallery_images' => 'both',                           // 'product1', 'product2', 'both', 'none'
    'description_source' => 'product1',                   // 'product1', 'product2', 'combine', 'custom'
    'custom_description' => '<p>Descrizione HTML...</p>', // HTML per descrizione personalizzata
    'short_description_source' => 'product1',            // 'product1', 'product2', 'combine', 'custom', 'none'
    'custom_short_description' => 'Testo breve...'       // Testo per descrizione breve personalizzata
);
```

## File Modificati

1. **class.woo-merge-products.php**
   - **NOVITÀ**: Logica preservazione SKU originali per variazioni
   - **NOVITÀ**: Modifica automatica SKU prodotti originali (aggiunge "-old")  
   - **NOVITÀ**: Gestione conflitti SKU con contatori progressivi
   - Aggiornata funzione principale per gestire descrizioni
   - Aggiunta logica per combinare descrizioni con separatori appropriati
   - Gestione descrizioni personalizzate con validazione HTML
   - Supporto per `set_description()` e `set_short_description()`

2. **views/admin-woo-merge-products-options.php**
   - Aggiunti campi per gestione descrizioni
   - Editor TinyMCE integrato per descrizione personalizzata
   - Textarea con contatore caratteri per descrizione breve
   - Show/hide dinamico per campi personalizzati
   - CSS migliorato per i nuovi elementi

3. **class.woo-merge-products-options.php**
   - Gestione AJAX per nuovi parametri descrizioni
   - Validazione con `wp_kses_post()` per contenuti HTML sicuri
   - Sanitizzazione dati di input

4. **js/admin-script.js**
   - Gestione dinamica show/hide per campi personalizzati
   - Integrazione con TinyMCE editor
   - Contatore caratteri per descrizione breve
   - Validazione lunghezza con indicatori visivi
   - Gestione disabilitazione editor durante elaborazione

### Interfaccia Utente
- **NUOVO**: Menu spostato come **sottovoce di Prodotti** (Prodotti → Merge Products)
- **Hook aggiornato**: Da `toplevel_page_woo-merge-products-options` a `product_page_woo-merge-products-options`
- **UX migliorata**: Posizionamento più logico nel menu amministrativo

## Funzionalità Interfaccia Utente

### Editor Descrizione Personalizzata
- **TinyMCE integrato** con toolbar essenziali
- **Formattazione:** grassetto, corsivo, sottolineato
- **Allineamento:** sinistra, centro, destra  
- **Link:** inserimento e rimozione
- **Undo/Redo** per correzioni rapide
- **Disabilitazione automatica** durante elaborazione

### Campo Descrizione Breve
- **Textarea responsive** con ridimensionamento verticale
- **Contatore caratteri** in tempo reale (limite consigliato: 300)
- **Indicatori colorati:**
  - Verde: sotto i 250 caratteri
  - Giallo: 250-300 caratteri  
  - Rosso: oltre 300 caratteri
- **Placeholder** informativo

### Comportamento Dinamico
- **Show/Hide automatico** dei campi personalizzati
- **Animazioni smooth** (fade in/out)
- **Focus automatico** sui campi dopo l'animazione
- **Validazione client-side** in tempo reale

## 🎯 Comportamento SKU (Novità Importante)

### Prima del Merge
```
Prodotto Semplice A: SKU "PROD-001"  
Prodotto Semplice B: SKU "PROD-002"
```

### Processo di Merge
1. **Salvataggio SKU originali** in memoria
2. **Modifica prodotti originali**:
   - Prodotto A: `PROD-001` → `PROD-001-old`
   - Prodotto B: `PROD-002` → `PROD-002-old` 
3. **Creazione prodotto variabile** con nome e SKU specificati
4. **Creazione variazioni**:
   - Variazione A: SKU `PROD-001` (originale)
   - Variazione B: SKU `PROD-002` (originale)

### Dopo il Merge
```
Prodotto Variabile: SKU "PROD-VAR"
├── Variazione A: SKU "PROD-001" (mantiene originale)
├── Variazione B: SKU "PROD-002" (mantiene originale)

Cestino:
├── Prodotto A: SKU "PROD-001-old" 
└── Prodotto B: SKU "PROD-002-old"
```

### Vantaggi
- ✅ **Continuità commerciale**: I clienti possono ancora cercare i vecchi SKU
- ✅ **Integrazione sistemi**: API e integrazioni continuano a funzionare
- ✅ **SEO preservation**: URL e link esistenti rimangono validi
- ✅ **Tracciabilità**: Prodotti originali rimangono nel cestino per riferimento

### Gestione Conflitti
Se un SKU con suffisso "-old" esiste già, il sistema aggiunge contatori:
- `PROD-001-old-1`
- `PROD-001-old-2`  
- etc.

## Logica di Combinazione

### Descrizioni Principali (Combine)
```
Descrizione Prodotto 1

<hr>

Descrizione Prodotto 2
```

### Descrizioni Brevi (Combine)
```
Descrizione breve 1 | Descrizione breve 2
```

## Backward Compatibility

Il plugin mantiene **completa compatibilità** con le chiamate esistenti:
- ✅ Chiamate senza parametro `$options` funzioneranno normalmente
- ✅ Valori di default sicuri per tutte le nuove opzioni
- ✅ Nessuna breaking change per codice esistente
- ✅ Database e struttura dati invariati

## Come Testare

1. Accedi all'admin di WordPress
2. Vai su **Prodotti → Merge Products** nel menu (ora è una sottovoce del menu Prodotti)
3. Compila i campi SKU esistenti
4. Seleziona categorie dal menu dropdown
5. Scegli immagine principale e galleria
6. **NUOVO**: Scegli gestione descrizione principale:
   - Test "Eredita" da prodotti esistenti
   - Test "Combina" per vedere separatore HR
   - Test "Personalizzata" con editor TinyMCE
7. **NUOVO**: Scegli gestione descrizione breve:
   - Test "Combina" per vedere separatore "|"
   - Test "Personalizzata" con contatore caratteri
   - Test "Nessuna" per omettere descrizione breve
8. Clicca "Crea Prodotto Variabile"

### Scenari di Test Consigliati

1. **Test Base**: SKU senza descrizioni → Verificare prodotto variabile senza descrizioni
2. **Test Eredità**: Un prodotto con descrizione, uno senza → Verificare eredità corretta
3. **Test Combinazione**: Entrambi con descrizioni → Verificare separatori HR e "|"
4. **Test Personalizzata**: Descrizione custom con HTML → Verificare formattazione
5. **Test Validazione**: Descrizione breve > 300 caratteri → Verificare warnings
6. **Test Editor**: Formattazione TinyMCE → Verificare HTML generato
7. **🔥 Test SKU**: Verificare che le variazioni mantengano gli SKU originali
8. **🔥 Test Conflitti**: Testare con SKU che potrebbero causare conflitti

## Note di Implementazione

### Sicurezza
- **wp_kses_post()** per sanitizzazione HTML sicura
- **Escape delle output** per prevenire XSS
- **Nonce verification** per AJAX requests
- **User capability check** per accesso admin

### Performance
- **Lazy loading** dei campi personalizzati
- **Debounced validation** per contatore caratteri
- **Ottimizzazione query** per categorie prodotto
- **Caching descrizioni** durante elaborazione

### UX/UI
- **Animazioni smooth** per transizioni
- **Indicatori visivi** per validazione
- **Tooltips informativi** per guidance
- **Responsive design** per mobile

## Prossimi Sviluppi Possibili

- **Preview in tempo reale** delle descrizioni combinate
- **Template personalizzabili** per separatori
- **Import descrizioni** da prodotti esistenti via SKU
- **Bulk edit descrizioni** per prodotti variabili esistenti
- **Integrazione AI** per generazione descrizioni automatiche
- **Versioning descrizioni** per rollback modifiche