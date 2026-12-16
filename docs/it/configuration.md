# Configurazione

Usa questa guida per configurare GiTheme. Vedi [Architettura](architecture.md) per integrazioni ed editor e [Accessibilità](accessibility.md) per interazione e contrasto.

## Preset grafici

Apri **Aspetto → Personalizza → Preset** per vedere la descrizione e la palette di ciascun preset.

- **Classico** ripristina le impostazioni predefinite di GiTheme.
- **Editoriale** abbina Source Serif 4, tonalità calde della carta, accenti verde scuro e navigazione sottolineata.
- **Alto contrasto** usa Atkinson Hyperlegible Next, testo più grande, una colonna di lettura più stretta, accenti bordeaux e navigazione con riempimento.
- **Vivace** abbina Source Sans 3 ad accenti viola e mandarino, una colonna di lettura più ampia, navigazione con riempimento e testata persistente su desktop.
- **Scuro** usa Source Sans 3, superfici color caffè, accenti rame e navigazione sottolineata.

Seleziona un preset e scegli **Applica preset** per aggiornare i controlli e l’anteprima. L’applicazione sostituisce le impostazioni grafiche e strutturali di GiTheme, comprese quelle di colori, tipografia, larghezze, testata e navigazione. Il preset può ripristinare un valore predefinito o un colore ereditato. Conserva titolo, motto e relativa visibilità, loghi, icona del sito, immagine della testata, menu assegnati, widget, CSS personalizzato e contenuti.

Puoi regolare i singoli controlli prima di usare **Pubblica** nel Customizer. Dopo la pubblicazione puoi riaprire il Customizer e continuare a modificare le impostazioni.

## Impostazioni globali

Le sezioni Colors, Typography, Widths and layout e Header utilizzano `theme_mod`. Identità del sito conserva i controlli nativi e le due opzioni di visibilità del tema. Registrazione: `githeme_customize_register()`; registrazione della testata persistente: `githeme_customize_sticky_header()`; predefiniti: `githeme_defaults()`.

| Impostazione | Predefinito | Valori consentiti |
|---|---|---|
| Primario | `#14569a` | Colore esadecimale |
| Secondario | `#4b5563` | Colore esadecimale |
| Testo | `#202833` | Colore esadecimale |
| Sfondo | `#ffffff` | Colore esadecimale |
| Link | `#14569a` | Colore esadecimale |
| Sfondo header | `#ffffff` | Colore esadecimale |
| Colore del testo della testata | Ereditato dal testo globale | Colore esadecimale o campo vuoto |
| Colore dei link della testata | Ereditato dai link globali | Colore esadecimale o campo vuoto |
| Sfondo footer | `#ffffff` | Colore esadecimale |
| Colore del testo del piè di pagina | Ereditato dal testo globale | Colore esadecimale o campo vuoto |
| Colore dei link del piè di pagina | Ereditato dai link globali | Colore esadecimale o campo vuoto |
| Mostra titolo | Visibile | Booleano; sempre visibile senza logo |
| Mostra motto | Nascosto sulle nuove attivazioni | Booleano indipendente dal logo |
| Font | Stack di sistema | Sistema, Source Sans 3, Source Serif 4, Atkinson Hyperlegible Next |
| Dimensione base | `1rem` | `1–1,375rem`, passo `0,0625` |
| Scala titoli | `1,25` | `1,125`, `1,2`, `1,25`, `1,333` |
| Larghezza contenuto | `46rem` | `36–60rem`, passo `1` |
| Larghezza estesa | `68rem` | `48–90rem`, passo `1` |
| Layout massimo | `76rem` | `60–100rem`, passo `1` |
| Altezza massima logo | `5rem` | `2–8rem`, passo `0,25` |
| Disposizione della testata | Identità a sinistra, menu a destra | In linea oppure identità centrata con menu sotto |
| Stile di navigazione | Classico | Classico, Sottolineato, Con riempimento |
| Comportamento della testata | Standard | Standard, Persistente, Persistente compatta |
| Testata persistente sui dispositivi mobili | Disabilitata | Booleano; visibile in Persistente e Persistente compatta |
| Logo compatto | Nessuno | Immagine facoltativa della libreria; visibile solo in Persistente compatta |
| Altezza massima del logo compatto | `2,5rem` | `1–7,5rem`, passo `0,25`; visibile solo in Persistente compatta |

Le dimensioni restano relative alle preferenze del browser; lo zoom non è limitato. La scala dei titoli usa rapporti coerenti per tutti i livelli, condivisi con l'editor classico. Le larghezze sono massime, non dimensioni fisse: `contenuto ≤ estesa ≤ layout`. Gli elementi diretti del contenuto con classe `alignwide` o `alignfull` possono utilizzare rispettivamente la larghezza estesa o quella disponibile nel layout.

Valori incoerenti delle larghezze generano errori di validazione nel Customizer, anche quando più impostazioni cambiano insieme. Valori preesistenti non validi sono limitati soltanto nel rendering, segnalati nella sezione e nella schermata Temi e **mai riscritti automaticamente**.

## Stile di navigazione

In **Customizer → Testata → Stile di navigazione** puoi scegliere come il menu principale evidenzia la pagina corrente.

- **Classico** è lo stile predefinito e conserva la resa delle installazioni esistenti. La voce corrente ha una parentesi laterale nel colore primario e uno sfondo tenue. Al passaggio del puntatore compare una tinta derivata dal colore del link.
- **Sottolineato** identifica la voce corrente con una linea di 2 px nel colore primario. Al passaggio del puntatore, le altre voci ricevono una linea più sottile di 1 px e lo sfondo resta trasparente. La voce corrente conserva la linea più spessa durante l’hover e il focus da tastiera.
- **Con riempimento** usa il colore primario per lo sfondo della voce corrente e il colore del testo dei pulsanti per l’etichetta. Entrambi i colori restano visibili durante l’hover e il focus. Le altre voci mantengono l’hover dello stile Classico.

Lo stesso stile si applica al menu desktop e mobile, inclusi i sottomenu, con testata standard, persistente e persistente compatta. Tutti e tre gli stili conservano il contorno del focus da tastiera e il maggior peso tipografico degli antenati della voce corrente. L’anteprima si ricarica al cambio di stile.

## Testata persistente

In **Customizer → Testata → Comportamento della testata**, **Standard** conserva la testata originale e non carica asset frontend aggiuntivi. **Persistente** mantiene visibile la testata espansa durante lo scorrimento. **Persistente compatta** riduce anche padding e altezza del logo dopo circa 96 px CSS di scorrimento; conserva nel flusso lo spazio della testata espansa, evitando di spostare il contenuto successivo durante la contrazione.

Le impostazioni sono `githeme_header_mode` (`standard`, `sticky`, `compact`), `githeme_sticky_mobile` (booleano), `githeme_compact_logo` (ID di un'immagine allegata oppure `0`) e `githeme_compact_logo_height` (numero in rem). Entrambe le disposizioni mantengono un'unica testata e un unico menu. La persistenza fino a `48rem` di larghezza richiede l'abilitazione sui dispositivi mobili. Con altezza della viewport fino a `30rem`, la testata torna nel flusso normale; JavaScript disattiva inoltre la persistenza quando la testata espansa occupa almeno il 65% dell'altezza disponibile. Gli offset della barra di amministrazione seguono i 32/46 px nativi desktop/mobile, compreso lo scorrimento della barra fuori vista sotto 600 px.

La checkbox mobile appare solo in Persistente e Persistente compatta. Logo e altezza compatti appaiono solo in Persistente compatta. La visibilità cambia immediatamente al cambio di modalità; i controlli nascosti non vengono azzerati né disabilitati. L'anteprima utilizza il trasporto `refresh` già adottato dal tema; nascondere un controllo non cancella il valore salvato.

Il logo compatto facoltativo si seleziona dalla libreria multimediale; in sua assenza viene ridimensionato il logo principale. Alternative non valide o eliminate lasciano il logo principale. Senza logo principale, l'alternativa valida appare solo nello stato compatto e il titolo del sito rimane disponibile. Le proporzioni sono conservate. L'altezza compatta è un massimo, limitato anche dall'altezza massima configurata per il logo principale; non impone un ingrandimento. `2.5rem` corrisponde a 40 px con un font radice di 16 px e a 50 px con una radice di 20 px. I rem dipendono dalla dimensione radice del browser, non dalla dimensione del testo del corpo impostata nel Customizer.

Senza JavaScript, o senza IntersectionObserver per la contrazione, la testata persistente resta espansa, nel rispetto delle regole mobile e delle viewport basse. La contrazione non ha animazioni. Per focus, confini implementativi e verifiche manuali vedere [Architettura](architecture.md#testata-persistente-facoltativa) e [Accessibilità](accessibility.md#testata-persistente-e-focus).

## Proprietà CSS personalizzate pubbliche

GiTheme espone **28 proprietà CSS personalizzate pubbliche** per colori, tipografia e layout. Sono destinate a child theme, CSS personalizzato e integrazioni di terze parti. Nomi e significato costituiscono l'interfaccia CSS supportata dal tema; le proprietà specifiche dei componenti e quelle interne sono dettagli implementativi e possono cambiare tra le versioni.

`githeme_custom_properties_css()` genera i valori dalle impostazioni validate del tema e li dichiara su `:root`. Le proprietà sono disponibili anche nell'editor classico tramite `content_style`. Il Customizer resta la fonte delle impostazioni: è preferibile utilizzare queste proprietà anziché duplicare valori `theme_mod` o calcoli della palette.

| Proprietà | Valore e utilizzo previsto |
|---|---|
| `--color-primary` | Colore primario del Customizer; accenti e azioni principali. |
| `--color-secondary` | Colore secondario del Customizer; accenti secondari e stati hover. |
| `--color-text` | Colore globale del testo. |
| `--color-background` | Colore globale dello sfondo. |
| `--color-link` | Colore globale dei link. |
| `--color-header-background` | Colore indipendente dello sfondo dell'header. |
| `--color-footer-background` | Colore indipendente dello sfondo del footer. |
| `--color-header-text` | Colore effettivo del testo della testata. |
| `--color-header-link` | Colore effettivo dei link della testata. |
| `--color-footer-text` | Colore effettivo del testo del piè di pagina. |
| `--color-footer-link` | Colore effettivo dei link del piè di pagina. |
| `--color-surface` | Superficie tenue derivata dalla miscela 6% secondario e 94% sfondo. |
| `--color-muted` | Testo secondario derivato da testo e sfondo; torna al colore del testo se il contrasto è insufficiente. |
| `--color-border` | Colore dei bordi derivato da testo e sfondo. |
| `--color-button-text` | Testo bianco o nero scelto automaticamente sullo sfondo primario dei pulsanti. |
| `--color-button-hover-text` | Testo bianco o nero scelto automaticamente sullo sfondo secondario/hover dei pulsanti. |
| `--font-body` | Stack della famiglia tipografica selezionata, compresa l'opzione di sistema. |
| `--font-size-base` | Dimensione base configurata, espressa in `rem`. |
| `--heading-scale` | Rapporto della scala dei titoli, senza unità. |
| `--heading-1` … `--heading-6` | Sei **fattori di scala senza unità**, non dimensioni del font; `--heading-6` vale `1` e ogni livello precedente applica un ulteriore passo della scala. |
| `--width-content` | Larghezza massima dei contenuti editoriali in `rem`. |
| `--width-wide` | Larghezza massima dei contenuti estesi in `rem`. |
| `--width-layout` | Larghezza massima del layout complessivo in `rem`. |

Le larghezze sono massime e non fisse; dopo le protezioni applicate al rendering rispettano `contenuto ≤ estesa ≤ layout`. I fattori dei titoli devono essere combinati con una lunghezza, ad esempio `calc(var(--font-size-base) * var(--heading-3))`: usare soltanto `var(--heading-3)` come `font-size` non è valido.

Esempio per un componente personalizzato:

```css
.custom-card {
    max-width: var(--width-content);
    padding: 1rem;
    background: var(--color-surface);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.custom-card h3 {
    font-family: var(--font-body);
    font-size: calc(var(--font-size-base) * var(--heading-3));
}
```

Le **proprietà generate specifiche dei componenti** sono disponibili ma *non* fanno parte di questa interfaccia pubblica generale: `--color-navigation-focus`, `--color-navigation-submenu-focus`, `--color-social-link`, `--color-social-focus`, `--color-header-muted`, `--logo-max-height` e `--compact-logo-height` (massimo del logo compatto, in rem, limitato a `.githeme-sticky-header`). Implementano componenti particolari del tema, anche con scelte di contrasto dipendenti dal contesto, e possono cambiare insieme ai componenti.

Le **proprietà interne** come `--submenu-offset`, `--with-sidebar`, `--space`, `--githeme-prose-h1` … `--githeme-prose-h3`, `--githeme-heading-after` e `--githeme-gallery-*` non sono punti di estensione supportati. La loro presenza nei fogli di stile non le rende un'API stabile. La testata persistente non aggiunge proprietà CSS pubbliche: `--sticky-top`, `--sticky-reserved-height`, `--sticky-surface-height` e `--githeme-sticky-obstruction` sono offset e misure interni, non override supportati. Riutilizza le proprietà pubbliche `--color-header-background` e `--color-border`. L'elenco pubblico non comprende le variabili dei plugin o dell'interfaccia di amministrazione di ClassicPress.

## Font ed editor classico

I font WOFF2 sono locali e non modificati, con licenze SIL OFL 1.1 e provenienza documentata in [assets/fonts/SOURCES.md](../../assets/fonts/SOURCES.md). Il tema dichiara solo le due varianti variabili, normale e corsiva, della famiglia selezionata: il browser scarica i file quando il contenuto li usa. Nessun preload forzato e nessun font caricato dal tema con lo stack di sistema. I plugin possono avere impostazioni font proprie, indipendenti dal tema.

L'editor classico riceve famiglia, dimensione, scala, colori e larghezza tramite `tiny_mce_before_init` / `teeny_mce_before_init` e il foglio editor locale. Eventuali stili inline nei contenuti o impostazioni dei plugin possono prevalere.

## Header, footer e identità

In **Colors**, sfondo, testo e link si configurano separatamente per header e footer. Gli sfondi sono bianchi per impostazione predefinita. Il testo e i link seguono i rispettivi colori globali quando il campo è vuoto e mostra **Ereditato**. Imposta un colore esplicito per rendere indipendente quel ruolo. Per ripristinare l’ereditarietà, cancella il colore con il selettore o svuota il campo. Il valore resta vuoto, quindi le successive modifiche al colore globale si riflettono anche in quella sezione. Le configurazioni esistenti continuano a usare i propri colori globali finché non viene scelto un colore locale.

Il titolo del sito usa il colore del testo dell’header. Il motto usa una variante attenuata derivata dal testo dell’header e dal suo sfondo. Il menu usa il colore dei link dell’header anche nelle modalità sticky e compatta. Testo e link dei widget del footer seguono i colori del footer, mentre i componenti con una superficie propria conservano le proprie coppie. Le icone social usano il colore dei link del footer quando offre contrasto sufficiente e passano al bianco o al nero altrimenti.

L’anteprima si ricarica al cambio dei colori. Il pannello informativo confronta i colori effettivi di testo e link, ereditati o espliciti, con lo sfondo della rispettiva sezione. Gli avvisi di contrasto consentono comunque il salvataggio.

In Site Identity, «Show site title» e «Show tagline» sono indipendenti. Il titolo è
visibile per default ed è sempre mostrato quando non c’è un logo; il motto è nascosto
per default sulle nuove attivazioni. Una configurazione esistente con motto valorizzato
mantiene il motto visibile: la sua scelta viene inizializzata una sola volta nelle
impostazioni del tema durante l’amministrazione/attivazione, senza riscrivere blogname
o blogdescription. Per nasconderlo occorre togliere la spunta e pubblicare; salvare un
altro controllo non lo nasconde. Il valore esplicito salvato ha sempre precedenza.
Un motto vuoto non produce un contenitore vuoto.

Il flag del motto viene inizializzato da `githeme_initialize_identity_visibility()` su `admin_init` e `after_switch_theme`; `githeme_initial_tagline_visibility()` distingue la nuova attivazione dalla configurazione preesistente. `githeme_identity_visible()` applica il fallback di lettura senza modificare titolo o motto.

## Configurazione essenziale

1. Attivare githeme da Aspetto → Temi.
2. Assegnare il menu alla posizione “Primary menu” e configurare eventualmente il logo in Identità del sito.
3. Per una homepage statica scegliere una normale pagina nelle impostazioni di lettura.
4. L'area “Footer” è facoltativa e configurabile tramite le normali API widget; l'ID stabile resta `footer-experimental`. Senza output dei widget non viene generata una fascia vuota né vengono aggiunti crediti automatici.

## Menu Social

Oltre alla posizione «Primary menu», GiTheme registra la posizione facoltativa «Social». Assegnare un menu da **Aspetto → Menu** per mostrare i collegamenti nel footer. I servizi riconosciuti ricevono automaticamente un’icona SVG locale e un’etichetta accessibile; i collegamenti non riconosciuti conservano il testo originale. Il menu non richiede JavaScript sul frontend. Per i servizi supportati, il filtro di estensione e le icone personalizzate vedere [Menu Social](social-menu.md).

## Homepage statica e widget

1. Creare o scegliere una pagina pubblicata, con i contenuti nell’editor classico o, facoltativamente, con FX Builder.
2. In Impostazioni → Lettura selezionare una pagina iniziale statica e assegnare quella pagina; scegliere eventualmente una pagina distinta per gli articoli.
3. In Aspetto → Widget, oppure nelle aree widget del Customizer, aggiungere widget a **Homepage Hero** e/o **Homepage Content**.

L’ordine è header, Homepage Hero, contenuto della pagina, Homepage Content, footer. Le due aree sono indipendenti e opzionali: senza widget non producono contenitori vuoti. La homepage continua a mostrare il normale contenuto della pagina; il titolo del template è visibile per default e può essere nascosto con “Hide page title” nell’editor della singola pagina. Usare titoli di livello 2 per i widget e una gerarchia coerente nei loro contenuti.

Hero dispone dell’intera larghezza della viewport; il widget decide il proprio layout interno. Homepage Content rispetta la larghezza massima del layout configurata nel tema. Colori, tipografia e larghezze continuano a usare le impostazioni globali. Contenuti di terze parti possono richiedere propri accorgimenti responsive.

Gli ID stabili delle aree sono `homepage-hero` e `homepage-content`. Funzionano tramite `register_sidebar()` e `dynamic_sidebar()`, senza API specifiche dei plugin. Non appaiono nella homepage con gli ultimi articoli, nella pagina separata degli articoli, nelle pagine interne o negli articoli singoli.

Non viene aggiunto `front-page.php`: restano valide la gerarchia nativa e i template assegnati alle pagine che utilizzano header e footer standard del tema. Template esterni che sostituiscono completamente header/footer devono gestire autonomamente il rendering. Non sono introdotti ordinamenti proprietari, nuove opzioni Customizer o sistemi di sezioni.

## Widget Articoli in evidenza

Aggiungi **GiTheme – Articoli in evidenza** da **Aspetto → Widget** a Homepage Hero, Homepage Content, Footer o a un’altra area registrata. Il titolo è facoltativo. Il widget riusa le schede degli archivi categoria e dispone fino a tre colonne secondo la larghezza disponibile. Funziona senza plugin o impostazioni grafiche dedicate.

| Selezione | Comportamento |
|---|---|
| **Ultimi articoli pubblicati** | Mostra gli articoli pubblicati più recenti. Il numero predefinito è 3 e l’intervallo è 1–50. |
| **Articoli di una categoria** | Include le sottocategorie. Si applica lo stesso numero di articoli. |
| **ID degli articoli selezionati manualmente** | Usa gli ID separati da virgole nell’ordine indicato. Il conteggio automatico viene ignorato. |

Sono mostrati solo gli articoli pubblicati. ID duplicati, mancanti, non pubblicati o riferiti ad altri tipi di contenuto vengono ignorati. Una selezione vuota non produce output. In modalità categoria, l’etichetta della scheda usa la categoria assegnata più profonda nel ramo selezionato, o la categoria selezionata se necessario. Nelle altre modalità usa la categoria assegnata più profonda in assoluto. A parità di profondità si usa l’ID di termine più basso. Le schede mantengono il riassunto nativo e omettono l’area immagine se manca un’immagine in evidenza.

## Archivi di categoria

Gli archivi di categoria usano schede responsive, in genere su tre colonne su desktop, due su tablet e una su mobile, in base alla larghezza disponibile. Ogni scheda mostra titolo, immagine in evidenza in formato 16:9 quando presente e riassunto nativo, con precedenza per quello manuale. Se manca l’immagine, la relativa area viene omessa.

Sull’immagine compare la sottocategoria assegnata più specifica nell’archivio corrente, o la categoria corrente in sua assenza. Colori e tipografia seguono le impostazioni del tema. La paginazione nativa centrata mostra 12 articoli per pagina. Gli altri tipi di archivio mantengono la loro presentazione.

## Visibilità del titolo per pagina

Nell’editor della pagina, seleziona **Nascondi il titolo della pagina** nel riquadro **Titolo della pagina** per omettere il titolo del template. I titoli sono visibili per impostazione predefinita. L’opzione riguarda solo le pagine e lascia intatti il titolo salvato, quello del browser e i titoli del contenuto o del builder. Autosalvataggi e revisioni preservano la preferenza. Il tema la memorizza nel metadato `_githeme_hide_page_title`.

## Galleria nativa a scorrimento

Nell’editor classico o in un widget **Testo** nativo, anche in Homepage Hero, usa:

```text
[gallery layout="slider" ids="12,34,56"]
```

Sostituisci gli ID di esempio con quelli degli allegati immagine. Il widget nativo **Galleria** mostra una galleria standard. Per lo slider usa un widget Testo o [GiTheme – Galleria a scorrimento](#widget-galleria-a-scorrimento). La dimensione predefinita è `large`. I valori espliciti come `size="medium"` e `size="full"` sono rispettati. Le gallerie standard usano il valore nativo `thumbnail`.

Se tutte le dimensioni native sono disponibili e il browser supporta le unità dei container CSS, le immagini condividono un’altezza responsive, con larghezze proporzionali e senza ritagli. L’immagine sorgente più piccola limita l’altezza comune, quindi una foto a bassa risoluzione può ridurre l’altezza di tutta la galleria. Con dimensioni mancanti o senza supporto per le unità dei container, le immagini mantengono le altezze naturali.

Lo slider usa lo scorrimento orizzontale e CSS Scroll Snap. Lo script viene caricato una sola volta per pagina quando una galleria usa lo slider. I pulsanti Precedente e Successiva appaiono quando occorre scorrere e lo script porta in vista i link delle immagini che ricevono il focus. Usa Tab e Maiusc+Tab per link e pulsanti, le frecce nell’area di scorrimento focalizzabile, oppure touch, trackpad o barra nativa. Lo scorrimento da pulsante è fluido salvo la preferenza di movimento ridotto. Le correzioni del focus sono immediate e non c’è riproduzione automatica. Senza JavaScript l’area resta utilizzabile e può servire scorrere a mano per portare completamente in vista l’immagine focalizzata.

Il layout richiede l’estensione DOM di PHP e markup riconoscibile. Gallerie vuote, immagini singole, feed e markup sostitutivo incompatibile mantengono l’output nativo.

## Widget Galleria a scorrimento

Aggiungi **GiTheme – Galleria a scorrimento** a qualsiasi area registrata da **Aspetto → Widget** o dal Customizer. Imposta un titolo facoltativo e scegli **Selezione**. Il widget può essere usato insieme a FX Builder Widgets.

| Modalità | Impostazioni e comportamento |
|---|---|
| **ID degli allegati immagine (manuale)** | Inserisci gli ID separati da virgole nell’ordine desiderato. Gli allegati duplicati, mancanti, eliminati o diversi dalle immagini vengono ignorati. |
| **Immagini di una categoria** | Seleziona una **Categoria media** della libreria di ClassicPress. Il widget include tutti gli allegati immagine idonei della categoria e delle sue sottocategorie. La galleria si aggiorna automaticamente quando si aggiungono o si rimuovono immagini. |

In modalità categoria puoi scegliere **Titolo crescente** (predefinito), **Titolo decrescente**, **Data crescente** e **Data decrescente**. A parità di titolo o di data, gli allegati sono ordinati per ID crescente.

I widget esistenti e quelli con una modalità non riconosciuta usano la modalità manuale con gli ID già salvati. Non serve alcuna migrazione. Cambiando modalità, i campi nascosti conservano i valori. Il **Nome della galleria** compare solo quando **Attiva lightbox** è selezionato.

Una selezione vuota o una categoria eliminata non produce output. Lo stesso vale se è selezionata la modalità categoria ma le categorie media di ClassicPress non sono disponibili. La modalità manuale resta disponibile. Una sola immagine idonea rimane una galleria statica e può comunque usare il lightbox. Queste impostazioni si applicano al widget. Gli attributi dello shortcode gallery restano invariati.

## Galleria Masonry

Usa lo shortcode nativo in un articolo, in una pagina o in un widget Testo:

```text
[gallery ids="12,34,56,78" layout="masonry" columns="3"]
```

| Attributo | Comportamento |
|---|---|
| `layout="masonry"` | Attiva il layout Masonry. |
| `ids` | ID degli allegati immagine separati da virgole. La galleria nativa gestisce selezione e ordine, tenendo conto anche degli altri attributi nativi pertinenti. |
| `columns` | Numero massimo di colonne. Il valore predefinito è 3 e gli interi sono limitati all’intervallo 1–6. I contenitori stretti usano meno colonne. |
| `size` | Dimensione dell’immagine, `large` per impostazione predefinita. I valori espliciti vengono passati a ClassicPress. |
| `link` | Modalità nativa di collegamento. Usa `file` per i link ai file multimediali o `none` per immagini senza link. I link alla pagina dell’allegato mantengono il comportamento nativo. |
| `lightbox`, `name` | [Lightbox condiviso](#lightbox-delle-gallerie) e nome semantico facoltativi per le integrazioni. |

In **GiTheme – Galleria Masonry**, imposta un **Titolo** facoltativo e scegli **Selezione**. La modalità manuale usa gli **ID degli allegati immagine** nell’ordine inserito. **Immagini di una categoria** usa la **Categoria media** scelta, comprese le sottocategorie. **Ordinamento delle immagini** permette di scegliere titolo o data, in ordine crescente o decrescente. L’impostazione predefinita è per titolo crescente. A parità di titolo o di data si usa l’ID crescente. **Numero massimo di colonne** offre valori da uno a sei, con tre preselezionato. **Attiva lightbox** è disattivato per impostazione predefinita e mostra il campo facoltativo **Nome della galleria**. Per la selezione e le categorie vuote, vedi [Widget Galleria a scorrimento](#widget-galleria-a-scorrimento), che condivide gli stessi controlli.

Multi-column funziona senza JavaScript. I browser compatibili passano automaticamente a Grid Lanes. Le immagini mantengono le proporzioni originali e non vengono ingrandite oltre le dimensioni intrinseche. Una sola immagine o una galleria priva di dimensioni affidabili conserva il layout nativo. Vedi [Accessibilità della galleria Masonry](accessibility.md#galleria-masonry) e [Architettura della galleria](architecture.md#galleria-masonry).

## Lightbox delle gallerie

Attiva il visualizzatore per una singola galleria con `[gallery ids="12,34,56" lightbox="true" name="my-gallery"]`. L’attributo `lightbox` è disattivato per impostazione predefinita e funziona con la griglia nativa, `layout="slider"` e `layout="masonry"`. Quando il lightbox è attivo e `link` è omesso, lo shortcode collega le immagini ai file multimediali. Anche `link="file"` funziona. I link espliciti alla pagina dell’allegato e `link="none"` mantengono il comportamento nativo. Il lightbox si applica ai soli link ai file di immagini che ClassicPress riesce a ricondurre a un allegato.

Nel widget **GiTheme – Gallery Slider**, seleziona **Attiva lightbox** e inserisci, se necessario, un **Nome della galleria**. L’attributo `name` e il campo del widget forniscono lo stesso nome semantico alle integrazioni. I nomi possono essere omessi o ripetuti. Precedente e Successiva operano all’interno della galleria che ha aperto il visualizzatore.

Il visualizzatore eredita automaticamente palette, tipografia e stili dei pulsanti di GiTheme. Il Customizer non ha impostazioni dedicate al lightbox. Durante la modifica, l’anteprima del Customizer può intercettare i clic sulla galleria o lasciare il visualizzatore non interattivo. Verifica apertura e navigazione sul frontend. Con JavaScript disattivato o senza supporto per il dialogo nativo, i link originali ai file restano disponibili.

### Layout del lightbox

L’altezza del dialogo è limitata dalla viewport. I controlli e l’area dell’immagine restano stabili durante la navigazione, anche mentre l’immagine si carica e quando il contatore aggiunge una cifra. L’immagine è centrata senza ritagli né ingrandimenti. L’area editoriale riservata scorre in modo indipendente quando la didascalia o il [contenuto personalizzato](#contenuto-personalizzato-del-lightbox) sono lunghi.

Per cambiare le altezze relative in un tema child, usa il selettore `.githeme-lightbox[open]`. Le tre righe della griglia sono la barra dei controlli, `.githeme-lightbox__stage` per l’immagine e `.githeme-lightbox__content` per l’area editoriale a scorrimento indipendente. Il valore predefinito è `auto minmax(0, 3fr) minmax(0, 1fr)`. Per esempio, applica questa regola dopo gli stili del lightbox per dare più spazio all’area editoriale:

```css
.githeme-lightbox[open] {
  grid-template-rows: auto minmax(0, 2fr) minmax(0, 1fr);
}
```

Questi selettori appartengono al componente. Il lightbox non aggiunge variabili CSS pubbliche o impostazioni nel Customizer.

### Contenuto personalizzato del lightbox

Il filtro pubblico viene eseguito lato server per ogni immagine idonea.

```php
apply_filters( 'githeme_lightbox_content', $content, $attachment_id, $gallery_name )
```

| Parametro | Significato |
|---|---|
| `$content` | Stringa HTML inizializzata con la didascalia dell’allegato o vuota se la didascalia manca. Restituisci una stringa HTML per integrare o sostituire il contenuto. |
| `$attachment_id` | ID intero dell’allegato immagine. |
| `$gallery_name` | Nome semantico sanitizzato proveniente dallo shortcode o dal widget, oppure stringa vuota se omesso. |

GiTheme sanitizza il risultato con `wp_kses()` e un elenco esplicito di elementi e attributi ammessi. Sono consentiti paragrafi, titoli da `h2` a `h4`, enfasi nel testo, elenchi, citazioni, link e pulsanti. Gli elementi ammessi possono avere classi CSS. I link possono includere `href` e `download`. Script, gestori di eventi e stili inline, moduli, immagini e contenuti incorporati vengono rimossi, così come gli schemi URL non sicuri. Un risultato diverso da una stringa lascia vuota l’area del contenuto. Per scaricare un file, usa un link con l’attributo `download`. Il browser e il server determinano comunque se scaricare o aprire il file.

L’esempio aggiunge un link di download a una galleria identificata dal nome. Inseriscilo in un plugin del sito o in un tema child.

```php
add_filter( 'githeme_lightbox_content', static function ( $content, $attachment_id, $gallery_name ) {
	if ( 'my-gallery' !== $gallery_name ) {
		return $content;
	}
	$url = wp_get_attachment_url( $attachment_id );
	if ( ! $url ) {
		return $content;
	}
	return $content . '<p><a href="' . esc_url( $url ) . '" download>Scarica immagine</a></p>';
}, 10, 3 );
```

Vedi [Architettura](architecture.md#lightbox-delle-gallerie) e [Accessibilità](accessibility.md#lightbox-delle-gallerie) per i dettagli sul rendering e sull’interazione.
