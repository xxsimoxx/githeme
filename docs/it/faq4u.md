# Integrazione facoltativa con Faq4u

Se Faq4u è attivo, aggiungi `[faq4u]` a una pagina nell’editor classico. GiTheme applica automaticamente alla toolbar, alle categorie, alle domande e alle risposte delle FAQ la palette e la tipografia configurate nel Customizer. Un blocco FAQ inserito direttamente nel contenuto della pagina si allinea al titolo e rispetta la larghezza del contenuto impostata. Dentro un altro layout, il blocco segue la larghezza disponibile in quel layout.

Faq4u continua a gestire il markup, l’apertura delle domande, la ricerca e i filtri di categoria. L’integrazione mantiene visibile il focus da tastiera e conserva i controlli nativi dell’accordion. Gli effetti hover si applicano sui dispositivi che li supportano e gli stili dei controlli rispettano la preferenza di movimento ridotto.

## Caricamento degli asset

`githeme_enqueue_faq4u_style()` in `inc/setup.php` verifica se Faq4u ha accodato il proprio foglio frontend durante il rendering. In tal caso GiTheme accoda `assets/css/faq4u.css`, con `githeme-style` e `faq4u-styles` come dipendenze, prima che il footer stampi gli stili accodati tardi. Nelle pagine in cui Faq4u non accoda il proprio foglio, anche il foglio di compatibilità è assente. GiTheme non aggiunge JavaScript e non richiede impostazioni dedicate nel Customizer.
