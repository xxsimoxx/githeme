# Architettura

Tema classico PHP per ClassicPress, senza framework, build obbligatoria, Gutenberg o dipendenze obbligatorie da plugin. I contenuti appartengono alle pagine e agli articoli; le opzioni globali di presentazione al Customizer. Non sono presenti page builder interni, ordinamenti proprietari delle sezioni o varianti specifiche per singoli siti.

## Organizzazione e rendering

| Percorso | Responsabilità |
|---|---|
| `functions.php` | Carica impostazioni, setup, Customizer, testata persistente facoltativa, gallerie, categorie, controllo del titolo e widget. |
| `inc/setup.php` | Supporti del tema, menu, asset e registrazione delle aree widget. |
| `inc/settings.php` | Valori validati, contrasto, font, proprietà CSS ed editor classico. |
| `inc/customizer.php` | Registrazione, validazione, avvisi e asset informativi. |
| `inc/sticky-header.php`, `assets/css/sticky-header.css`, `assets/js/sticky-header.js` | Impostazioni facoltative della testata, superficie persistente e stato compatto. |
| `assets/js/customizer-header.js` | Visibilità immediata dei tre controlli dipendenti della testata. |
| `inc/presets.php` | Definizioni PHP dei preset e registrazione della sezione nel Customizer. |
| `inc/class-githeme-presets-control.php`, `assets/css/customizer-presets.css`, `assets/js/customizer-presets.js` | Selettore dei preset, stili del pannello e applicazione tramite i controlli esistenti. |
| `inc/class-githeme-*-control.php` | Controlli Customizer con markup proprio e binding pubblico. |
| `inc/gallery.php`, `assets/js/gallery-slider.js` | Wrapper opzionale della galleria nativa e navigazione progressiva. |
| `inc/category.php`, `category.php` | Query principale delle categorie e griglia dedicata. |
| `template-parts/content-category-card.php` | Card condivise fra archivi e Featured Posts. |
| `inc/page-title.php` | Meta box e preferenza del titolo delle sole pagine. |
| `inc/class-githeme-*-widget.php` | Widget nativi Featured Posts e Gallery Slider. |
| `inc/gallery-selection.php` | Selezione condivisa degli allegati per i renderer delle gallerie. |
| `header.php`, `footer.php` | Header/footer condivisi e inserimento condizionale delle aree homepage. |
| `page.php`, `single.php` | Rendering dei contenuti singoli tramite `template-parts/content-singular.php`. |
| `index.php`, `404.php`, `comments.php` | Elenchi, archivi/ricerca, pagina mancante e commenti. |
| `template-parts/homepage-widgets.php` | Rendering riutilizzato delle aree homepage attive, senza contenitori vuoti. |
| `style.css`, `assets/` | CSS, script vanilla e font locali. |
| `tests/` | Verifiche del checkout di sviluppo. |

Non esistono `front-page.php` o `home.php`: resta valida la gerarchia nativa. La homepage statica mostra il normale contenuto della pagina e, facoltativamente, le aree descritte in [Configurazione](configuration.md). Una pagina creata con un plugin facoltativo resta possibile senza rendere quel plugin necessario al tema.

## CSS e variabili

`githeme_custom_properties_css()` genera proprietà su `:root` da valori validati, senza utilizzare stringhe CSS arbitrarie provenienti dai controlli. `githeme_rendered_widths()` applica limiti difensivi senza riscrivere i valori salvati. CSS Grid, Flexbox e dimensioni relative mantengono il layout responsive.

Le **28 proprietà CSS pubbliche supportate** comprendono palette globale, colori derivati, tipografia e larghezze massime del layout. Il riferimento completo, gli esempi e i confini di compatibilità sono in [Configurazione — Proprietà CSS personalizzate pubbliche](configuration.md#proprietà-css-personalizzate-pubbliche).

Le altre proprietà generate, tra cui colori del focus di navigazione e menu Social, testo attenuato dell'header e altezza del logo, sono specifiche dei componenti e non costituiscono un'API pubblica generale. Le variabili locali dei fogli di stile per menu, testi editoriali, gallerie e layout sono dettagli implementativi.

La superficie derivata usa secondario e sfondo (6%/94%). Il footer utilizza invece il proprio colore indipendente. Il testo attenuato usa una miscela testo/sfondo e torna al testo originale se la miscela non raggiunge la soglia normale; ciò non corregge una palette originale insufficiente. `githeme_palette()` risolve i colori indipendenti di testo e link di header e footer. Un valore vuoto segue il corrispondente colore globale.

## Asset ed editor

`githeme_enqueue_assets()` usa le API native. CSS frontend, navigazione, foglio dell'editor classico e fogli delle integrazioni facoltative usano la versione di `style.css` per la cache; gli asset informativi del Customizer usano `filemtime()`. Anche lo script dello slider usa la versione del tema ed è accodato solo dal rendering di una galleria effettivamente migliorata, senza duplicazioni fra shortcode e widget.

`githeme_editor_settings()` aggiunge font e proprietà a `content_style` tramite `tiny_mce_before_init` e `teeny_mce_before_init`, conservando l'eventuale stile precedente. Il CSS generato usa virgolette singole per i nomi delle famiglie di font aggiunti a `content_style`. Il foglio `assets/css/editor.css` non carica il layout del frontend nell'editor.

## Navigazione e progressive enhancement

Il menu conserva un unico elenco nel DOM, il pulsante nativo con `aria-expanded` e `aria-controls`, e i sottomenu disponibili con mouse e tastiera. Su desktop i pannelli sono fuori dal flusso: soltanto le voci principali determinano lo spazio necessario, non la larghezza dei sottomenu aperti. Escape chiude anche un pannello desktop e riporta il focus al collegamento genitore quando proviene dal pannello. I livelli ulteriori restano annidati nel pannello, senza flyout fuori schermo. L’indicatore passa da hamburger a chiusura senza modificare il nome accessibile “Menu”. Escape chiude la navigazione compatta e riporta il focus al pulsante. Il layout centrato con menu sotto considera disponibile l’intera riga; quello in linea considera anche lo spazio dell’identità del sito. Senza JavaScript il menu può andare a capo e tutti i collegamenti restano utilizzabili.

I ricalcoli sono raggruppati tramite `requestAnimationFrame`: `ResizeObserver` osserva header, identità e menu, mentre le variazioni delle classi di layout e delle variabili inline vengono rilevate separatamente. Il completamento del caricamento dei font locali richiede un nuovo controllo anche dopo il rendering iniziale. Non vengono osservati gli attributi che lo script stesso modifica nel menu.

Il theme_mod `githeme_navigation_style` seleziona Classico, Sottolineato o Con riempimento. Una classe sullo stesso elemento `nav` sceglie la variante CSS. Classico mantiene la parentesi laterale della voce corrente, Sottolineato usa una linea inferiore e Con riempimento usa il colore primario con il testo dei pulsanti. Tutte le varianti condividono markup, geometria e gestione del focus.

## Preset grafici

`githeme_presets()` combina i valori dei preset definiti in PHP con le impostazioni grafiche e strutturali selezionate da `githeme_defaults()`. Classico usa direttamente questi valori predefiniti. Applica preset aggiorna i controlli esistenti e ne emette gli eventi DOM. Il Customizer gestisce il refresh dell’anteprima e la pubblicazione. Vengono salvate solo le singole impostazioni, mentre la scelta del preset resta temporanea nel pannello.

## Testata persistente facoltativa

`githeme_enqueue_sticky_header()` termina subito in Standard. Le altre modalità accodano CSS e JavaScript separati con la versione del tema; lo script dipende dall'handle di navigazione esistente. Solo Persistente compatta riceve il limite inline in rem e i dati dell'eventuale immagine alternativa. `header.php` inserisce una sola `.githeme-header-surface` nell'header esistente soltanto nelle modalità persistenti; non duplica identità o menu. L'alternativa sostituisce gli attributi sorgente della stessa immagine, conservando il nome accessibile del collegamento principale.

Il CSS fornisce `position: sticky`. Lo script dello stato compatto usa un marcatore assoluto a 96 px nel documento e IntersectionObserver: la contrazione non può spostare la propria soglia. L'header esterno riserva l'altezza espansa misurata; la superficie interna può ridursi senza cambiare la posizione documentale del contenuto successivo. Lo spazio trasparente riservato non intercetta i puntatori. ResizeObserver e requestAnimationFrame aggiornano la geometria; non ci sono listener continui di scroll né animazioni di contrazione. Protezioni responsive e fallback sono descritti in [Configurazione](configuration.md#testata-persistente).

`githeme_customize_sticky_header()` registra impostazioni con refresh e callback PHP di attivazione. `githeme_enqueue_header_controls()`, limitata al pannello, carica `customizer-header.js`: delega gli eventi change nativi del campo modalità e modifica soltanto la visibilità dei contenitori con ID stabili dei controlli registrati. Non azzera, disabilita, ricrea o salva impostazioni e non dipende dal proxy del Customizer. Le altezze salvate in pixel (interi 16–120) sono interpretate in rem da `githeme_compact_logo_height_rem()` in lettura, dividendole per 16 senza riscrivere i dati salvati; i valori rem attuali usano validazione numerica e limiti di rendering condivisi.

Il Selective Refresh del menu principale rimane gestito dal core. La navigazione riacquisisce l'elenco sostituito; la superficie persistente rimane presente e il suo script programma una misura su `partial-content-rendered`, senza aggiungere altri handler di navigazione. L'interfaccia CSS pubblica non cambia: l'altezza compatta è specifica del componente, mentre le proprietà di altezza riservata e ostruzione sono misure interne. Vedere [Configurazione — Proprietà CSS personalizzate pubbliche](configuration.md#proprietà-css-personalizzate-pubbliche).

## Menu Social

La posizione facoltativa `social` utilizza il sistema di menu nativo di ClassicPress e viene renderizzata in una riga dedicata del footer. I collegamenti riconosciuti mostrano icone SVG locali e mantengono un nome accessibile; quelli non riconosciuti mantengono l’etichetta visibile. Il riconoscimento è estendibile tramite `githeme_social_links_icons`. Per configurazione, regole e SVG nei child theme vedere [Menu Social](social-menu.md).

## Controlli e confini del Customizer

API pubbliche PHP, controlli standard ove possibile, una impostazione per controllo, sanitizzazione e validazione. Le impostazioni globali del tema usano `refresh`. Per i menu GiTheme utilizza invece il Selective Refresh nativo di ClassicPress, senza registrare partial personalizzati. Dopo la sostituzione del markup, lo script di navigazione riacquisisce il menu e riallinea pulsante, sottomenu e osservatori. I controlli informativi del tema usano eventi DOM standard sui campi che il tema genera. Vedere [Accessibilità](accessibility.md) e [Sviluppo](development.md).

Le checkbox usano WP_Customize_Control, il contenitore nativo
`customize-inside-control-row`, etichette for/id e descrizioni aria-describedby; il
valore HTML resta 1 anche da disattivate. Nessun override CSS o API JavaScript interna.
Il test mirato `tests/header-surfaces.php` usa solo override in memoria per le otto
combinazioni logo/titolo/motto e la validazione delle nuove impostazioni.

## Plugin facoltativi

Il tema usa `the_content()` e le normali API widget; funziona senza FX Builder, FX Shortcodes, FX Builder Widgets e Faq4u. Non richiama direttamente le loro API. I contenuti creati con un plugin possono comunque dipendere dal plugin per il rendering.

I fogli dedicati coprono cinque componenti di [FX Shortcodes](fx-shortcodes.md) e gli accordion di [Faq4u](faq4u.md). Le righe di FX Builder possono usare la larghezza di layout del tema tramite la classe documentata.

## Licenze

Il codice è GPL-3.0-or-later, come indicato in [LICENSE](../../LICENSE). I font mantengono SIL OFL 1.1, con licenze nelle rispettive directory e [provenienza documentata](../../assets/fonts/SOURCES.md).

## Componenti condivisi

Featured Posts usa lo stesso template e gli stessi stili delle categorie; soltanto query, ID e livello del titolo della card dipendono dal contesto. Gallery Slider invoca una volta il normale shortcode gallery, senza una seconda implementazione. Il filtro `shortcode_atts_gallery` fornisce `large` alle gallerie slider e Masonry prive di `size`; `do_shortcode_tag` conserva l'HTML nativo e lo avvolge soltanto se riconoscibile. In assenza di DOM o con output incompatibile resta il rendering nativo.

La tipografia editoriale ha un blocco CSS condiviso fra frontend ed editor, con breakpoint a 48rem e valori derivati dalle variabili esistenti; titoli di widget e componenti mantengono le proprie regole. `githeme-wide` amplia solo i contenitori con righe Default esplicitamente abilitate e conserva la larghezza editoriale delle altre righe. Non vengono introdotte API JavaScript del Customizer o dipendenze dai plugin.

## Selezione degli allegati della galleria

`githeme_gallery_attachment_ids( array $settings )` in `inc/gallery-selection.php` restituisce un elenco ordinato di ID degli allegati immagine. Accetta `mode`, `ids`, `category` e `order`. La modalità manuale rispetta l’ordine degli ID forniti. La modalità categoria interroga la tassonomia gerarchica `media_category` di ClassicPress includendo le sottocategorie. La query restituisce tutti i risultati e usa l’ID crescente dell’allegato per risolvere le parità. Se la tassonomia non è disponibile o il termine non è valido, in modalità categoria il resolver restituisce un elenco vuoto.

Gallery Slider e Galleria Masonry condividono il resolver, il form del widget e il percorso dello shortcode. La visibilità dei campi è gestita dai form generati lato server e da uno script caricato solo nella schermata Widget e nel pannello del Customizer. Vedi [Widget Galleria a scorrimento](configuration.md#widget-galleria-a-scorrimento) per le impostazioni e i valori predefiniti.

## Galleria Masonry

`inc/gallery.php` racchiude il markup riconoscibile della galleria nativa in un contenitore solo quando viene richiesto `layout="masonry"`, sono presenti almeno due immagini e tutte dichiarano le dimensioni intrinseche. Il contenitore imposta il massimo di colonne validato. Il frammento nativo conserva l’ordine degli allegati, le didascalie, i link e gli attributi delle immagini per il rendering responsive e il caricamento.

`assets/css/gallery-masonry.css` viene accodato una sola volta quando almeno una galleria usa il layout. Multi-column usa uno spazio di 1 rem e una larghezza minima indicativa di 11,5 rem per colonna. Una regola `@supports (display: grid-lanes)` azzera le proprietà di Multi-column e passa a Grid Lanes nativo. Entrambi i layout funzionano senza JavaScript. Dimensioni mancanti, markup incompatibile o estensione DOM di PHP indisponibile lasciano la galleria nel layout nativo.

## Lightbox delle gallerie

L’adattatore della galleria nativa in `inc/gallery.php` conserva il frammento della galleria e passa gli URL dei file verificati e gli ID degli allegati al renderer condiviso in `inc/lightbox.php`. Gallery Slider e Galleria Masonry usano lo stesso percorso dello shortcode. Ogni contenitore delimita i propri link e template HTML inerti. Il nome facoltativo viene passato al [filtro pubblico del contenuto](configuration.md#contenuto-personalizzato-del-lightbox). Un futuro renderer di gallerie può riutilizzare lo stesso contenitore con i propri link alle immagini e la propria associazione agli allegati.

Sul frontend, una galleria idonea accoda un solo foglio CSS e un solo script JavaScript vanilla. Un gestore delegato apre un solo dialogo nativo per pagina e carica l’immagine a piena risoluzione quando viene mostrata. I template sanitizzati e renderizzati lato server forniscono il contenuto senza una richiesta AJAX separata. Se la preview del Customizer si apre senza gallerie idonee, può caricare le risorse quando un aggiornamento parziale ne aggiunge una. La preview può comunque intercettare i clic, quindi la verifica funzionale va eseguita sul frontend.
