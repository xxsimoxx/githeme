# Sviluppo e verifiche

Questa guida spiega come preparare un checkout di sviluppo, eseguire i test e verificare le modifiche in un’installazione di prova.

## Ambiente e compatibilità

I requisiti minimi sono ClassicPress 2.7 e PHP 8.2. Usa un’installazione ClassicPress temporanea per i test funzionali. La copertura di browser e plugin dipende dalla suite e dall’ambiente.

Salvo diversa indicazione, i comandi partono dalla radice di un checkout ClassicPress con sorgenti in `src/` e tema in `src/wp-content/themes/githeme/`. Adatta `--path` e il percorso del tema in altre configurazioni.

## Checkout, ZIP e controlli del progetto

Usa un checkout completo del [repository GiTheme](https://github.com/xxsimoxx/githeme) e gli strumenti richiesti da ogni suite. I test di integrazione PHP usano WP-CLI. I test JavaScript usano Node.js, quelli browser usano Python, Selenium, Firefox e WebDriver BiDi.

Il workflow di release crea lo ZIP installabile con `git archive`. L’archivio include componenti runtime, README, screenshot e licenze incluse. Le esclusioni in `.gitattributes` comprendono test, guide, workflow e istruzioni per i contributori.

Il workflow CPCS esegue i ClassicPress Directory Coding Standards su push e pull request, escludendo `tests/`. Esegui separatamente i test funzionali.

## Test browser: prerequisiti e sicurezza

Usa un profilo Firefox dedicato e un sito di prova locale. Imposta `BROWSER_TOOLS` sulla directory del runner, carica il relativo `env.sh` per configurare `CODEX_BROWSER_ROOT` e `TMPDIR`, e imposta `TEST_URL` sull’URL HTTPS locale dove accettato. Alcuni script richiedono percorsi fissi per gli artifact, uno specifico driver o un host particolare. Controlla i prerequisiti di ogni script. I dettagli del runner locale sono in [AGENTS.md](../../AGENTS.md#ambiente-locale-per-i-test-browser).

Per i test autenticati usa una sessione separata e autorizzata. Tieni credenziali e cookie di sessione fuori dalle acquisizioni. Per test che scrivono opzioni o menu, usa un sito temporaneo o acquisisci snapshot completi di esistenza, valori, tipi, chiavi e autoload. Ripristina con una procedura indipendente e verifica in un nuovo processo WP-CLI. Tieni le operazioni essenziali di test e ripristino fuori dai controlli Python `assert`. Conserva screenshot, log e snapshot fuori dal repository. Prepara le fixture senza alterare i contenuti esistenti.

## Test delle impostazioni

Con ClassicPress caricato e PHP 8.2, dalla radice del progetto:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/global-settings.php
```

Il test usa le API reali e valori sovrascritti soltanto in memoria: non salva impostazioni e non crea contenuti. Verifica valori limite, ordine delle larghezze, input invalidi, avvisi non bloccanti, font selezionati, CSS dell'editor e classi header. La verifica di anteprima/pubblicazione del Customizer e delle richieste font effettive usa separatamente un browser autenticato.

Per i limiti delle verifiche di accessibilità, vedi [Accessibilità](accessibility.md).

## Test della homepage

Dalla radice ClassicPress:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/homepage-widgets.php
wp --path=src --skip-plugins eval-file src/wp-content/themes/githeme/tests/homepage-widgets.php
```

Il test PHP non scrive nel database: verifica registrazione, aree vuote/popolate e contesti ammessi, comprese callback widget senza output.

Il test browser richiede l’ambiente Selenium esterno già disponibile e autorizzazione alle modifiche temporanee delle sole opzioni elencate nello script. Utilizza pagine/articoli di prova **già pubblicati**, senza modificarne il contenuto. Prima dell’esecuzione impostare le variabili degli ID su contenuti pubblicati già esistenti nel sito di test:

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/homepage-widgets-browser.py \
  --url "$TEST_URL" --wp-path src \
  --front-page-id "$FRONT_PAGE_ID" --posts-page-id "$POSTS_PAGE_ID" \
  --internal-page-id "$INTERNAL_PAGE_ID" --post-id "$POST_ID"
```

Gli argomenti `--fx-content-id` e `--fx-page-id` sono facoltativi e si riferiscono ai fixture locali con i marcatori `githeme-test-*`; ometterli dove non disponibili. Il test usa esplicitamente il profilo Firefox dedicato, esegue screenshot e osservazioni BiDi senza registrare credenziali. Salva snapshot privati delle opzioni nell’area artifacts dell’ambiente esterno e ripristina valori, tipi, assenza e autoload, verificandoli anche in un nuovo processo WP-CLI. Controlla inoltre che i contenuti dei fixture e l’attivazione dei plugin rimangano invariati. Le viewport headless strette verificano il responsive, non emulano completamente uno smartphone.

## Test del contrasto

Dalla radice ClassicPress, con WP-CLI, PHP e Node già disponibili:

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/contrast.php
node src/wp-content/themes/githeme/tests/contrast.js
```

I test coprono coppie identiche, bianco/nero, soglie, valori intermedi, input invalidi, foreground automatico, markup PHP di fallback e parità tra i linguaggi. Non scrivono nel database.

Il test browser richiede Selenium già installato, un ambiente esterno con `CODEX_BROWSER_ROOT`/`TMPDIR` configurati e una sessione autorizzata nel profilo dedicato. Non usa il launcher anonimo e non raccoglie credenziali. Eseguire solo con autorizzazione a modifiche temporanee dei theme_mod, poiché verifica anche la pubblicazione; conserva snapshot completi dei theme_mod e dei transient Site Health interessati, elimina i propri changeset temporanei e verifica il ripristino in un nuovo processo WP-CLI:

```sh
"$CODEX_BROWSER_ROOT/venv/bin/python" tests/customizer-contrast-browser.py --url https://sito-locale:porta --wp-path /percorso/ClassicPress/src
```

Il percorso dello script è relativo alla directory del tema. Screenshot e risultati vengono salvati nell’area artifacts dell’ambiente esterno, fuori dai repository. Il test server-fallback analizza HTML senza eseguirne gli script; non equivale a una verifica completa del Customizer con JavaScript disattivato. Gli annunci sono verificati come mutazioni DOM, non come parlato di VoiceOver.

## Test della navigazione

Il test browser richiede Selenium già disponibile, il profilo dedicato e autorizzazione alle modifiche temporanee dei menu:

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/navigation-browser.py \
  --url "$TEST_URL" --wp-path src
```

Crea due menu temporanei usando pagine pubblicate esistenti, senza modificarle. Verifica menu assente, semplice e annidato, etichette lunghe, entrambi gli header, mouse, Tab/Shift+Tab, Enter/Space, Escape, focus al cambio di larghezza e viewport strette. A viewport costante prova variazioni di logo, contenitore, disposizione, famiglia tipografica e caricamento tardivo di un font locale; campiona il layout su più frame per verificare stabilità e ritorno alla modalità orizzontale. Queste variazioni avvengono soltanto nel DOM e vengono eliminate ricaricando la pagina. La prova senza JavaScript usa una preferenza del solo profilo dedicato; al termine ripristina e verifica la preferenza JavaScript originale del profilo. Rimuove esclusivamente i menu creati dal test e ripristina le opzioni originali, verificando anche tipi, assenza e autoload in un nuovo processo WP-CLI. Screenshot, snapshot e risultati restano negli artifact dell’ambiente esterno.

Sono test di viewport e tastiera in Firefox desktop, non prove su smartphone reali o certificazioni di accessibilità; resta necessaria la verifica con screen reader.

## Verifica della navigazione senza scritture al sito

`tests/navigation-readonly-browser.py` verifica il menu realmente assegnato a 1440, 1280,
768, 390 e 320 CSS px con mouse, Tab/Shift+Tab, Escape, Enter/Space e controllo del focus.
Menu breve, piatto, annidato, troppo lungo e assente sono fixture in un iframe isolato,
con lo stesso CSS/JavaScript: non vengono cambiati menu, contenuti o assegnazioni nel DB.
Sono verificati anche fallback senza script, variazioni dello spazio senza resize e
stabilità degli osservatori. Le fixture non sostituiscono una verifica autenticata delle
schermate di assegnazione menu. Profili anonimi temporanei e risultati rimangono nell’ambiente esterno;
nessuna configurazione degli strumenti viene modificata.

```sh
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" src/wp-content/themes/githeme/tests/navigation-readonly-browser.py
```

Usare questo test quando non è autorizzata alcuna modifica al database; il precedente
`navigation-browser.py` crea invece fixture native e richiede autorizzazione esplicita.

## Verifiche della testata persistente

Dalla radice ClassicPress eseguire `wp --path=src eval-file src/wp-content/themes/githeme/tests/sticky-header.php`. Verifica registrazione nativa, callback condizionali, default/intervalli rem, input non validi, conversione dei valori precedenti in pixel, fallback del logo e caricamento condizionale degli asset con soli override in memoria. Un argomento facoltativo con la directory di output genera fixture PHP di testata e controlli fuori dal repository; la directory deve già esistere.

`tests/sticky-header-browser.py` controlla sul frontend Standard l'assenza degli asset aggiuntivi e i sorgenti serviti, oltre alle fixture DOM per modalità persistenti, disposizioni inline/stacked, larghezze desktop/mobile, RTL, offset della barra, sostituzioni ripetute del menu, focus, JavaScript disabilitato e movimento ridotto. `tests/customizer-header-browser.py` verifica visibilità sincrona, conservazione di checkbox/logo/altezza, inserimento tardivo del campo modalità e dimensioni rem con font radice di 16/20 px. Incorpora i font del tema soltanto nel documento di prova, evitando errori CORS dei font dovuti all'origine opaca delle fixture.

I runner Python usano l'ambiente esterno esistente e percorsi degli artefatti fissati nei sorgenti. Generare le fixture corrispondenti con lo script PHP prima di ogni test browser; non presumere percorsi arbitrari né installare nuovi strumenti. Gli eventi simulati di Selective Refresh sono distinti dalla sostituzione AJAX nativa su un'installazione autenticata. Le fixture non dimostrano pubblicazione o persistenza dopo salvataggio/ricaricamento. La verifica manuale deve comprendere scelta del logo alternativo, pubblicazione e riapertura delle impostazioni, sostituzione del menu, touch/zoom reali e testate senza script eccezionalmente alte. Conservare report/screenshot all'esterno; un confronto Lighthouse non dimostra le prestazioni dell'intero sito.

## Altri controlli mirati

```sh
wp --path=src eval-file src/wp-content/themes/githeme/tests/header-surfaces.php
wp --path=src eval-file src/wp-content/themes/githeme/tests/fx-shortcodes.php
wp --path=src --skip-plugins eval-file src/wp-content/themes/githeme/tests/fx-shortcodes.php
```

Il primo copre le otto combinazioni logo/titolo/motto, sfondi e controlli con override in memoria. Il test FX verifica dipendenza opzionale e contrasto senza salvare opzioni. Usare anche lint PHP 8.2, `node --check` per gli script JavaScript, parsing/sintassi Python senza artefatti nel repository e `git diff --check`. Non dichiarare superato un controllo non eseguito.

Per la regressione frontend includere homepage, pagina e articolo, cinque componenti FX, viewport 1440/1280/768/390/320, assenza di overflow, tastiera, focus, menu senza JS, console/rete e nuovi errori PHP. Il test del solo contrasto non copre tutti i controlli del Customizer: verificare separatamente anteprima/pubblicazione/persistenza di font, larghezze, header e identità. Le verifiche manuali residue sono in [Accessibilità](accessibility.md).

## Verifiche dei componenti

Le suite PHP `tests/gallery-slider.php`, `tests/gallery-widget.php`, `tests/featured-posts.php`, `tests/category-archives.php`, `tests/footer.php` e `tests/page-title-integration.php` si eseguono con `wp eval-file` nel checkout ClassicPress. Usano letture e fixture in memoria; richiedono contenuti locali esistenti secondo gli script. `tests/page-title.php` è invece un test isolato eseguibile direttamente con PHP.

Per slider, galleria Masonry e lightbox, esporta le fixture con WP-CLI e avvia la suite Selenium corrispondente. Imposta `ARTIFACTS` su una directory esterna esistente accettata dal runner. Le esportazioni richiedono allegati immagine già presenti.

```sh
THEME=src/wp-content/themes/githeme
wp --path=src eval-file "$THEME/tests/gallery-slider.php" json > "$ARTIFACTS/slider.json"
wp --path=src eval-file "$THEME/tests/gallery-masonry.php"
wp --path=src eval-file "$THEME/tests/lightbox.php" json masonry > "$ARTIFACTS/lightbox.json"
. "$BROWSER_TOOLS/env.sh"
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/gallery-slider-browser.py" --fixtures "$ARTIFACTS/slider.json" --javascript
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/lightbox-browser.py" "$ARTIFACTS/lightbox.json"
"$CODEX_BROWSER_ROOT/venv/bin/python" "$THEME/tests/lightbox-browser.py" --grid-lanes "$ARTIFACTS/lightbox.json"
```

Ometti `masonry` dall’esportazione del lightbox per verificare gallerie native e slider. L’opzione `--grid-lanes` modifica solo il profilo Firefox temporaneo e richiede una build compatibile. Senza `--javascript`, la suite dello slider esegue la prova senza script.

Per verificare le categorie e i form dei widget, esegui `wp eval-file tests/gallery-category.php json` con il tema attivo in un’installazione temporanea che definisce `GITHEME_DISPOSABLE_GALLERY_TEST` nella configurazione. Esporta lo standard output in `category.json` e passalo a `tests/gallery-category-browser.py`. Aggiungi `--masonry` per verificare il form Masonry. La suite PHP crea e rimuove record di allegati e termini temporanei.

Le fixture DOM verificano presentazione e interazione. Per verificare la persistenza modifica un widget in amministrazione, salva, ricarica e controlla l’output sul frontend. Al termine ripristina le eventuali impostazioni originali.

## Verifiche manuali dei preset e degli stili di navigazione

Esegui le prove in un Customizer di test. Per la pubblicazione e la persistenza usa un sito isolato.

1. Seleziona ognuno dei cinque preset e verifica che la selezione lasci intatti i valori fino ad **Applica preset**. Controlla anteprima, controlli e indicazioni sul contrasto. Passa da Scuro a Classico per verificare il ripristino dei default e dei colori ereditati. Controlla che identità del sito, menu e widget siano conservati.
2. Modifica un controllo dopo l’applicazione, pubblica e riapri il Customizer per verificare la persistenza. In una seconda prova, abbandona le modifiche e verifica che resti la configurazione pubblicata.
3. Prova Classico, Sottolineato e Con riempimento su desktop e mobile, con testata standard e persistente, sottomenu ed etichette lunghe. Controlla voce corrente, antenati, hover e focus da tastiera con palette chiare e scure. Verifica anteprima e persistenza e confronta Classico con l’impostazione assente.

Queste verifiche sono manuali. I test di navigazione elencati sopra coprono i comportamenti condivisi del menu.

## Compatibilità del Customizer

Le impostazioni globali del tema usano il trasporto `refresh`. I menu già presenti in anteprima usano il Selective Refresh nativo di ClassicPress. La navigazione si riallinea dopo la sostituzione del markup. La prima assegnazione o la rimozione di un menu può richiedere un aggiornamento completo. Verifica anteprima, pubblicazione e valori salvati sull’installazione di destinazione.

## Verifiche delle integrazioni facoltative

Controllare CSS e formattazione FX Builder, parser FX Shortcodes nei diversi contesti e aggiornamento dei widget nel Customizer. Verifica le combinazioni di plugin usate sul sito di destinazione. FX Builder Widgets può esporre pubblicamente il proprio tipo di contenuto e archivio: verificarne l’uso e la pubblicazione nel sito di destinazione, senza introdurre dipendenze nel tema.

## Criteri per i contributori

Preservare API native, escaping contestuale e validazione; niente dipendenze obbligatorie o personalizzazioni per singoli siti. Correzioni circoscritte e test pertinenti, senza refactoring soltanto estetici. Non cambiare ambiente, plugin, dati o workflow per far passare un test senza autorizzazione. I limiti del core o degli strumenti devono essere distinti dai difetti del tema e conservati nei rapporti.

## Changelog di sviluppo

### 1.3.0 (17 dicembre 2026)

- Aggiunti il supporto grafico facoltativo per Faq4u, i colori indipendenti di testo e link di header e footer, tre stili di navigazione e cinque preset grafici.
- Migliorati lo stato hover della navigazione, le verifiche di contrasto sui colori effettivi e la gestione delle risorse e del Selective Refresh del Gallery Slider. Corretto l’aggiornamento del report di contrasto con il selettore colore legacy.
- Aggiornati lo screenshot, la documentazione bilingue e le traduzioni. Vedi le [note di rilascio complete in inglese](../releases/1.3.0.md).
