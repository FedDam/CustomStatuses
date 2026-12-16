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

## Guida passo passo

Con le schermate di MantisBT 2.29.

### 1. Installa il plugin

1. Copia la cartella `CustomStatuses` nella cartella `plugins/` di MantisBT (oppure scompatta lì la release che hai scaricato).
2. Entra come amministratore e apri **Gestisci → Gestisci plugin**. Sotto *Plugin disponibili* premi **Installa** nella riga di **Stati personalizzati**.

![Plugin disponibili](docs/images/it/manage_plugins_available.png)

3. Il plugin compare ora tra i *Plugin installati*. Clicca sul suo nome per aprire le impostazioni.

![Plugin installati](docs/images/it/manage_plugins_installed.png)

### 2. Guarda gli stati che hai

La pagina delle impostazioni elenca ogni stato: ID, codice interno, nome come lo vedono le persone e colore. Gli stati che MantisBT ha già sono segnati "di sistema" e con **Modifica** si possono rinominare o ricolorare.

![Elenco degli stati](docs/images/it/cs_list.png)

### 3. Crea uno stato

Premi **Nuovo stato**.

1. **Nome e colore.** Scrivi il nome e scegli il colore con il quadratino accanto: la pastiglia mostra il risultato mentre lo fai.
2. **Dove va?** Scegli la posizione ("Subito dopo …"). L'ordine degli stati decide l'ordine nei menu e nei filtri; dallo stato *risolto* in poi gli stati contano come risolti. La posizione non si può cambiare dopo.
3. **Avanzate** (facoltativo): quali stati portano al nuovo e dove porta, se il tuo flusso ha delle transizioni. Con il flusso libero il nuovo stato compare dappertutto.

![Nuovo stato](docs/images/it/cs_new_status.png)

Premi **Crea stato**.

### 4. Controlla il risultato

I nuovi stati sono nell'elenco, nella posizione scelta, e nella barra dell'ordine in fondo alla pagina. Da ora sono disponibili nelle pagine dei ticket, nei menu e nei filtri.

![Elenco dopo aver creato due stati](docs/images/it/cs_list_after.png)

Per mostrare ad alcuni utenti uno stato diverso da quello vero (per esempio "In revisione" come "In corso" per i clienti) usa [StatusMapper](https://github.com/FedDam/StatusMapper).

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
