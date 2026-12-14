# CustomStatuses

Plugin per MantisBT che aggiunge stati dei ticket e ne sceglie i colori dalla pagina di amministrazione, senza
modificare `config_inc.php` o `custom_strings_inc.php`.

Per mostrare ad alcuni utenti uno stato diverso da quello vero c'è il plugin
[StatusMapper](https://github.com/FedDam/StatusMapper). I due plugin sono indipendenti.

## Requisiti

MantisBT 2.0.0 o successivo. Provato su 2.0.0, 2.28.3 e 2.29.0 (PHP da 7.0 a 8.3; il codice è compatibile con PHP 5.6).

## Installazione

1. Copiare la cartella `CustomStatuses` in `plugins/` di Mantis.
2. Installarla da *Gestione → Plugin*.
3. Aprire la pagina di configurazione (serve `manage_plugin_threshold`, di default amministratore).

## Uso

- **Nuovo stato:** nome, colore, posizione ("subito dopo …") e flusso. Codice interno e valore numerico vengono
  calcolati da nome e posizione; da `bug_resolved_status_threshold` in poi gli stati contano come risolti.
- **Flusso:** se le transizioni sono configurate, nello stesso modulo si sceglie da quali stati si arriva al nuovo e
  dove si va. Se il flusso è libero (nessuna transizione), il nuovo stato compare subito ovunque.
- **Colori:** ogni stato, anche quelli della configurazione, ha il suo selettore; un solo pulsante li salva tutti.
  Gli stati con lo stesso codice interno condividono il colore in Mantis: la pagina lo segnala.
- **Eliminare:** solo se nessun ticket è in quello stato; lo stato viene tolto anche dal flusso.
- **Testi:** nome visualizzato, titolo e pulsante della pagina di cambio stato, titolo della mail. Per gli stati
  definiti solo nella configurazione e senza testi aggiunge quelli predefiniti, senza toccare quelli esistenti.

## Prima di installarlo

- `status_enum_string`, `status_colors` e `status_enum_workflow` vengono scritti nella configurazione del database
  (tutti i progetti e ogni progetto con un proprio elenco). Da lì in poi il database vince su `config_inc.php`.
  Controllare prima *Gestione → Configurazione → Rapporto configurazione*.
- Disinstallandolo, stati e colori restano (sono nella configurazione) ma spariscono i nomi visualizzati e i testi
  aggiunti dal plugin: vanno ricopiati in `custom_strings_inc.php`.

## Licenza

Vedi [LICENSE](LICENSE).
