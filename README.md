# CustomStatuses

Plugin per MantisBT (provato su 2.28.3) che permette di aggiungere stati dei ticket e di sceglierne i colori dalla
pagina di amministrazione, senza modificare `config_inc.php` o `custom_strings_inc.php`.

## Installazione

Copiare la cartella `CustomStatuses` in `plugins/` di Mantis e installarla da *Gestione → Plugin*. La pagina
*Stati personalizzati* richiede il livello per gestire i plugin (`manage_plugin_threshold`, di default
amministratore).

## Cosa fa

- **Aggiungere uno stato:** valore (1-999, decide l'ordine; da 80 in su conta come risolto), nome interno, nome
  visualizzato, colore. Il nome interno non si cambia dopo la creazione; nome visualizzato e colore sì.
- **Colori:** ogni stato, anche quelli già definiti nella configurazione, ha il suo selettore di colore.
- **Eliminare:** solo se nessun ticket è in quello stato.
- **Dove scrive:** `status_enum_string` e `status_colors` nella configurazione di Mantis (tabella `config`), per tutti
  i progetti e per ogni progetto che ha un proprio elenco di stati. Valore e nome vengono controllati su tutti questi
  elenchi.
- **Testi:** nome visualizzato, titolo e pulsante della pagina di cambio stato, titolo della mail. Per gli stati
  definiti solo nella configurazione e senza testi aggiunge quelli predefiniti, senza toccare quelli esistenti
  (prima la mail mostrava la chiave grezza `email_notification_title_for_status_bug_...`).
- **Flusso:** uno stato nuovo compare nelle tendine solo dopo averlo abilitato in *Gestione → Configurazione →
  Transizioni di flusso*.

## Da sapere prima di installarlo

- **Il primo salvataggio fissa l'elenco nel database.** `status_enum_string` e `status_colors` vengono scritti nella
  tabella `config` a livello di tutti i progetti; da lì in poi il database vince su `config_inc.php`, quindi una
  modifica di questi due valori in `config_inc.php` non avrà più effetto. Prima di installarlo, controllare in
  *Gestione → Configurazione → Rapporto configurazione* se sono già nel database.
- **Disinstallandolo** gli stati e i colori restano (sono nella configurazione), ma spariscono i nomi visualizzati e
  i testi aggiunti dal plugin: vanno ricopiati in `custom_strings_inc.php`.
- Gli stati dei progetti con un proprio elenco vengono aggiornati insieme: il plugin non gestisce stati diversi per
  progetto.
- Le lingue servite sono quella dell'utente, italiano, inglese e quella predefinita.

## Con StatusMapper

Uno stato creato qui si può mappare in StatusMapper come gli altri.
