# BackupDB für Contao 6

Sicherung der Contao-Datenbank per Mausklick, zeitgesteuert oder per URL-Aufruf.
Die Erweiterung erscheint im Backend unter **System → Backup Datenbank**.

Version 3.0 · Contao ab 6.0 · PHP ab 8.4

---

## 1. Was die Erweiterung macht

* Sie erstellt ein Backup der Datenbank und bietet es zum Download an.
* Sie zeigt die vorhandenen Backups an (auch die aus dem Contao-Manager oder dem AutoBackup) und lässt jedes einzeln herunterladen.
* Sie erstellt Backups zeitgesteuert (täglich oder wöchentlich) über den Contao-Cron.
* Sie schickt nach einem automatischen Backup auf Wunsch eine Mail, optional mit dem Backup als **passwortgeschütztes ZIP**.
* Sie bietet einen abgesicherten URL-Aufruf für externe Cron-Dienste.

Die eigentliche Sicherung erledigt der **Backup-Manager von Contao**. Die Erweiterung ist die Oberfläche dazu, mit Blacklist, Zeitsteuerung und Mailversand.

---

## 2. Was sich gegenüber Version 2.x geändert hat

| Version 2.x | Version 3.0 |
|---|---|
| Backup als `.sql`, optional ZIP | Backup als `.sql.gz` (komprimiert), erstellt vom Contao-Backup-Manager |
| Backup-Dateien im Ordner `files/` | Backup-Dateien in `var/backups/` (nicht öffentlich erreichbar) |
| Einstellungen in der `localconfig.php` | Einstellungen in `var/backupdb/settings.json` (werden einmalig automatisch übernommen) |
| Zeitsteuerung mit einer Cron-Erweiterung | Zeitsteuerung im Backend, läuft über den Contao-Cron |
| URL-Aufruf immer möglich, Schutz durch einen Aufrufparameter | URL-Aufruf **standardmäßig aus**, geschützt durch ein geheimes Token |
| Mail mit unverschlüsseltem Backup | Mail mit **passwortgeschütztem ZIP**, ohne Passwort im Anhang |
| `restoreSymlinks.php` im ZIP | entfällt, die Standard-Symlinks stellt Contao selbst wieder her (siehe Abschnitt 9) |
| Website-Template für die Frontend-Ausgabe | entfällt |
| Aufbewahrung der Backups durch eigenen Zähler | Aufbewahrung durch die Contao-Einstellung `contao.backup` |

Wer bisher die Cron-Erweiterung oder den Aufrufparameter (`?variable`) benutzt hat, muss umstellen, siehe Abschnitte 7 und 8.

---

## 3. Installation

Im Contao-Manager nach **`Datenbanksicherung`** suchen und installieren.

Alternativ folgende Zeile in die composer.json eintragen:

```bash
composer require do-while/contao-backupdb-bundle
```

Voraussetzung ist PHP 8.4 mit Contao 6. Für das verschlüsselte ZIP wird die PHP-Erweiterung `zip` empfohlen; ohne sie funktioniert alles andere, nur ohne ZIP-Anhang und ZIP-Download. Außerdem installiert Composer `contao/manager-plugin` mit.


---

## 4. Die Seite „Backup Datenbank"

### Backup erstellen und herunterladen

Der Button **Backup erstellen und herunterladen** sichert die Datenbank und liefert die Datei sofort als Download aus. Die Datei bleibt außerdem im Verzeichnis `var/backups` liegen.

Ist ein ZIP-Passwort eingerichtet (siehe Abschnitt 9), gibt es daneben den Button **Als verschlüsseltes ZIP herunterladen**. Er erstellt ein neues Backup und liefert es als passwortgeschütztes ZIP. Ob Konfigurationsdateien mit ins ZIP kommen, bestimmt die Einstellung **ZIP mit Konfigurationsdateien speichern** (siehe Abschnitt 9). Ein ZIP mit Konfigurationsdateien wird zum Backup **gespeichert**.

### Vorhandene Backups

Die Liste zeigt alle Backups in `var/backups`. Jedes lässt sich mit dem Download-Button (Pfeil-Icon) laden. Gibt es zu einem Backup ein gespeichertes ZIP (mit Konfigurationsdateien), erscheint daneben der ZIP-Button. Die Beschriftung der Buttons steht als Tooltip, wenn man mit der Maus darüber fährt.

Wie viele Backups aufbewahrt werden, bestimmt Contao (siehe Abschnitt 6).

### Das Format `.sql.gz` und wie man es öffnet

Das Backup ist eine mit **gzip** komprimierte SQL-Datei. Nach dem Entpacken bleibt eine normale `.sql`-Datei, die sich mit jedem Texteditor lesen lässt.

| System | So geht es |
|---|---|
| **Windows** | [7-Zip](https://www.7-zip.org/): Rechtsklick auf die Datei → *7-Zip* → *Hier entpacken* |
| **macOS** | Doppelklick auf die Datei (Archivdienstprogramm) |
| **Linux** | `gunzip backup__20261206124813.sql.gz` |

### Wiederherstellen

Die Wiederherstellung übernimmt Contao selbst, auf der Konsole:

```bash
php vendor/bin/contao-console contao:backup:restore
```

Ohne weitere Angabe fragt der Befehl, welches Backup eingespielt werden soll. Die Vorgabe ist das neueste. Einen Dateinamen aus `var/backups` kann man auch direkt angeben:

```bash
php vendor/bin/contao-console contao:backup:restore backup__20261206124813.sql.gz
```

Der Befehl spielt nur Backups ein, die Contao selbst erzeugt hat. Für andere Dateien, zum Beispiel ältere `.sql`-Backups aus Version 2.x, muss man die Option `--force` angeben (nach vorherigem Entpacken und Ablegen der Datei in `var/backups`).

Nach dem Restore muss eine Datenbank-Migration aufgerufen werden, um die Tabellen anzulegen, die im Backup nicht enthalten sind.

```
php vendor/bin/contao-console contao:migrate
```

---

## 5. Einstellungen

Die Einstellungen liegen im aufklappbaren Bereich **Einstellungen**.

### Blacklist

Kommagetrennte Liste von Tabellen, die **nicht** gesichert werden. Weder Struktur noch Daten dieser Tabellen landen im Backup. Beispiel:

```
tl_log, tl_search, tl_search_index, tl_search_term, tl_undo, tl_version
```

Bleibt das Feld leer, gilt die Vorgabe von Contao (`contao.backup.ignore_tables`, vorbelegt mit u. a. `tl_log`, `tl_search`, `tl_search_index`).

---

## 6. Aufbewahrung der Backups

Die Erweiterung löscht keine Backups selbst. Nach jedem Backup räumt der Contao-Backup-Manager nach seinen eigenen Regeln auf. Die Regeln legst du in der `config/config.yaml` fest:

```yaml
contao:
    backup:
        keep_max: 5
        keep_intervals: ['1D', '7D', '14D', '1M']
```

* `keep_max` ist die größte Zahl von Backups, die bleiben.
* `keep_intervals` legt fest, in welchem Abstand ältere Backups aufgehoben werden (hier: das neueste, eines pro Tag, pro Woche, pro 14 Tage, pro Monat).

Die Werte oben sind die Vorgaben von Contao. Nach einer Änderung den Cache leeren.

---

## 7. Zeitgesteuertes Backup

Die Zeitsteuerung läuft über den **Contao-Cron**. Dafür muss auf dem Server der echte Cron von Contao laufen, jede Minute:

```
* * * * * php /pfad/zur/installation/vendor/bin/contao-console contao:cron
```

### Einstellungen

Im Bereich **Einstellungen**:

* **Zeitgesteuertes Backup:** Aus, Täglich oder Wöchentlich
* **Uhrzeit:** wann das Backup laufen soll
* **Wochentag:** nur bei „Wöchentlich" sichtbar

Wichtig: nach der Änderung **Speichern** klicken.

### Verhalten

* Der Job läuft nur über den Cron auf der Konsole, nie bei einem Seitenaufruf im Frontend.
* Ein **verpasster Termin wird nachgeholt**, sobald der Cron wieder läuft.
* Pro Termin gibt es genau ein Backup.
* Schlägt ein Backup fehl, wartet der Job 30 Minuten, bevor er es erneut versucht. Der Fehler steht im Contao-System-Log.
* Es läuft nie mehr als ein Backup gleichzeitig.

Erkennt Contao keinen Cron, der jede Minute läuft, steht im Abschnitt **AutoBackup** eine rote Warnung.

### Hinweise zum Cron-Benutzer

Der Cron sollte **unter demselben Benutzer** laufen wie der Webserver (PHP). Läuft er unter einem anderen Benutzer, kann er Dateien nicht lesen oder schreiben, die der Webserver angelegt hat. Die Erweiterung legt ihre Dateien in `var/backupdb/` deshalb lesbar an. Ein Fehler steht sonst im System-Log, zum Beispiel „Cannot read … permission denied".

### Hinweise zu Aufgabenplanern (z. B. Synology)

Ein Lauf von `contao:cron` dauert **etwa eine Minute**, weil Contao in dieser Zeit seine Worker überwacht. Aufgabenplaner, die einen Task nicht starten, solange der vorige noch läuft, überspringen dann jeden zweiten Start. Startet man den Befehl im Hintergrund, endet der Task sofort:

```bash
nohup php /pfad/zur/installation/vendor/bin/contao-console contao:cron > /dev/null 2>&1 &
```

Mehrere gleichzeitige Läufe sind bei Contao zulässig. Jeder Job vermerkt seinen Start in der Datenbank, sodass er nicht doppelt läuft.

---

## 8. URL-Aufruf (optional)

Für externe Cron-Dienste gibt es einen URL-Aufruf. Er ist **standardmäßig ausgeschaltet** (die URL antwortet mit **404 (Not found)**).

1. In den Einstellungen **URL-Aufruf erlauben** ankreuzen und speichern.
2. Im Bereich **AutoBackup** erscheint die URL mit einem geheimen Token:

```
https://domain.tld/BackupDB/autobackup?token=…
```

* Ein falsches Token liefert **403 (Forbidden)**.
* Zwischen zwei Aufrufen müssen mindestens 60 Sekunden liegen, sonst **429 (Too Many Requests)**.
* Läuft schon ein Backup, kommt **423 (Locked)**.
* Das Häkchen **Neues Token erzeugen** erneuert das Token beim Speichern. Die alte URL wird damit ungültig.

Das Token steht in der URL und damit in Server-Logs. Behandle es wie ein Passwort.

Der alte Aufrufparameter aus Version 2.x (`?variable`) entfällt.

---

## 9. Mail nach dem AutoBackup

Im Bereich **Einstellungen**:

* **E-Mail-Benachrichtigung nach AutoBackup:** sendet nach jedem automatischen Backup (Zeitsteuerung oder URL) eine Mail an die Administrator-E-Mail aus den Contao-Einstellungen.
* **Backup als verschlüsseltes ZIP anhängen:** hängt das Backup an die Mail an.
* **ZIP mit Konfigurationsdateien speichern:** erstellt bei jedem AutoBackup und beim manuellen ZIP-Download zusätzlich ein verschlüsseltes ZIP mit eigenen Konfigurationsdateien und speichert es zum Backup (siehe unten). Standardmäßig abgeschaltet.

### Das Passwort für das ZIP

Das Backup wird nur als **AES-256-verschlüsseltes ZIP** angehängt. Das Passwort legst du auf dem Server in der Umgebungsvariablen `BACKUPDB_ZIP_PASSWORD` fest, zum Beispiel in der `.env.local` der Installation:

```
BACKUPDB_ZIP_PASSWORD="dein-langes-zufaelliges-passwort"
```

Danach den Cache leeren. Das Passwort steht bewusst **nicht** im Backend. Gib es deinem Empfänger auf einem anderen Weg als die Mail, zum Beispiel mündlich oder per Passwortmanager.

Das Passwort sollte mindestens **12 Zeichen** lang und zufällig sein. Ist es kürzer, erscheint im Backend eine rote Warnung (das ZIP wird trotzdem erstellt).

Ohne Passwort wird **kein Backup angehängt**. Die Mail enthält dann nur die Benachrichtigung, und im Backend erscheint ein Hinweis. Dasselbe gilt, wenn der Server die PHP-Erweiterung `zip` nicht installiert hat.

Im ZIP liegt:

* das Backup (`backup__….sql.gz`)
* auf Wunsch zusätzlich diese Dateien, soweit vorhanden (Einstellung **ZIP mit Konfigurationsdateien speichern**, gilt für AutoBackup und manuelles ZIP). Es sind die Dateien **zum Zeitpunkt des Backups**:
  `config/config.yaml`, `.env`, `.env.local`, `localconfig.php` (aus `system/config/`, im ZIP ohne Pfad), `composer.json` und `composer.lock`

**Achtung:** Die Konfigurationsdateien können Zugangsdaten enthalten, zum Beispiel das Datenbankpasswort und den App-Secret. Verwende die Option nur mit dem verschlüsselten ZIP und einem starken Passwort. Die `.env.local` enthält außerdem das ZIP-Passwort selbst.

### Name der Website in der Mail

Im Betreff der Mail und in der Kopfzeile des Backups steht der Name der Website. Beim Cron gibt es keinen Aufruf im Browser, deshalb wird die Domain der Startseite verwendet (die Standard-Startseite zuerst, dann nach Sortierung). Hat keine Startseite eine Domain, steht der Name des Projektordners da. Trage am besten bei der Startseite eine Domain ein. Bei mehreren Startpunkten ist es der 1. Startpunkt mit gesetzem Fallback.

### Gespeicherte ZIPs

ZIPs mit Konfigurationsdateien werden im Verzeichnis `var/backupdb/archives/` gespeichert, mit dem Namen des Backups (`backup__….zip`). In der Liste der Backups erscheint dafür der Button **als ZIP**. Die Aufbewahrung folgt dem Backup: Löscht Contao ein Backup (siehe Abschnitt 6), wird das zugehörige ZIP mitgelöscht.

Ein AutoBackup-Mail-Anhang nutzt dieses gespeicherte ZIP. Ist die Einstellung aus, besteht der Anhang nur aus dem Datenbank-Backup und wird nicht dauerhaft gespeichert.

### Symlinks

Die Symlinks einer Installation sichert die Erweiterung nicht. Die Standard-Symlinks (zum Beispiel `public/files`, `public/assets`, `public/bundles`) stellt Contao selbst wieder her:

```bash
php vendor/bin/contao-console contao:symlinks
```

Eigene, zusätzliche Symlinks musst du nach einer Wiederherstellung selbst neu anlegen.

### ZIP öffnen

AES-verschlüsselte ZIP-Dateien kann nicht jedes Programm öffnen.

| System | Programm |
|---|---|
| **Windows** | [7-Zip](https://www.7-zip.org/) |
| **macOS** | [Keka](https://www.keka.io/) oder The Unarchiver. Das Archivdienstprogramm von macOS kann AES-ZIPs **nicht** öffnen. |
| **Linux** | `7z x backup.zip` (Paket `p7zip-full`). Das klassische `unzip` kann AES nicht. |

Die entpackte `.sql.gz`-Datei lässt sich wie in Abschnitt 4 beschrieben weiter entpacken.

### Wenn die Mail nicht ankommt

* Contao verschickt Mails **asynchron** über den Messenger. Der Versand erfolgt erst, wenn der Worker läuft, also nach dem nächsten Cron-Lauf (bis zu etwa zwei Minuten).
* Der Worker muss die ZIP-Datei in `var/backupdb/tmp` lesen können. Die Erweiterung legt sie deshalb lesbar an.
* Ob die Mail verschickt wurde, zeigt das Contao-System-Log.
* Manche Mailserver blockieren verschlüsselte Archive. Prüf Spam und Quarantäne beim Provider.

---

## 10. Dateien und Verzeichnisse

| Pfad | Inhalt |
|---|---|
| `var/backups/` | die Backups (`backup__JJJJMMTTHHMMSS.sql.gz`), verwaltet vom Contao-Backup-Manager |
| `var/backupdb/settings.json` | die Einstellungen der Erweiterung |
| `var/backupdb/*.last`, `*.time`, `*.attempt` | Merker für den letzten Lauf |
| `var/backupdb/run.lock` | verhindert zwei gleichzeitige Backups |
| `var/backupdb/archives/` | gespeicherte ZIPs mit Konfigurationsdateien (`backup__….zip`) |
| `var/backupdb/tmp/` | kurzlebige ZIP-Dateien für Mail-Anhang und Download |

Alle diese Verzeichnisse liegen außerhalb des öffentlichen Web-Verzeichnisses.

---

## 11. Umstieg von Version 2.x

* Die Einstellungen aus der `localconfig.php` werden beim ersten Aufruf automatisch nach `var/backupdb/settings.json` übernommen. Danach kannst du die alten Einträge (`backupdb_*`) aus der `localconfig.php` entfernen.
* Die Cron-Erweiterung wird für das Backup nicht mehr gebraucht. Stell die Zeitsteuerung unter **Einstellungen** ein und sorge dafür, dass `contao:cron` jede Minute läuft.
* Externe Aufrufe der URL `/BackupDB/autobackup?variable` funktionieren nicht mehr. Schalte den URL-Aufruf ein und trage die neue URL mit Token ein.
* Alte Backups im Ordner `files/` bleiben dort liegen. Die Erweiterung benutzt sie nicht mehr. Verschiebe oder lösche sie von Hand.
* Das Website-Template zum Einbinden im Frontend gibt es nicht mehr.
* Das Skript `restoreSymlinks.php` gibt es nicht mehr. Die Standard-Symlinks stellt `contao:symlinks` wieder her.

---

## 12. Fehlersuche

| Beobachtung | Mögliche Ursache |
|---|---|
| Seite „Backup Datenbank" fehlt im Menü | Cache nicht geleert, oder der Benutzer ist kein Administrator |
| Zeitgesteuertes Backup startet nicht | `contao:cron` läuft nicht jede Minute (rote Warnung beachten); im System-Log nach Fehlern suchen |
| Fehler „permission denied" im Log | Cron und Webserver laufen unter verschiedenen Benutzern |
| Mail kommt ohne Anhang | `BACKUPDB_ZIP_PASSWORD` fehlt oder `zip`-Erweiterung fehlt (Hinweis im Backend) |
| Rote Warnung zum ZIP-Passwort | Passwort kürzer als 12 Zeichen: längeres, zufälliges Passwort wählen |
| Mail kommt gar nicht | Messenger-Worker läuft nicht oder Mailserver filtert; System-Log prüfen |
| URL-Aufruf liefert 404 | URL-Aufruf ist nicht eingeschaltet |
| URL-Aufruf liefert 403 | Token falsch (Token in der URL prüfen) |
| URL-Aufruf liefert 429 | Weniger als 60 Sekunden seit dem letzten Backup |

---

Probleme bitte melden unter https://github.com/do-while/contao-BackupDB/issues
