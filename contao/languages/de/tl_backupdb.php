<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

$GLOBALS['TL_LANG']['tl_backupdb']['download']      = 'Download MySQL-Backup';
$GLOBALS['TL_LANG']['tl_backupdb']['create']        = 'Datenbank-Backup erstellen und herunterladen';
$GLOBALS['TL_LANG']['tl_backupdb']['database']      = 'Datenbank';
$GLOBALS['TL_LANG']['tl_backupdb']['backupdesc']    = 'Die Datensicherung ist geeignet zur späteren Wiederherstellung der Installation.';
$GLOBALS['TL_LANG']['tl_backupdb']['backuplast']    = 'Letzter Backup-Download am';

$GLOBALS['TL_LANG']['tl_backupdb']['listhead']      = 'Vorhandene Backups';
$GLOBALS['TL_LANG']['tl_backupdb']['listnote']      = 'aus Contao-Manager oder dem AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['listempty']     = 'Es sind noch keine Backups vorhanden.';
$GLOBALS['TL_LANG']['tl_backupdb']['colname']       = 'Datei';
$GLOBALS['TL_LANG']['tl_backupdb']['coldate']       = 'Erstellt am';
$GLOBALS['TL_LANG']['tl_backupdb']['colsize']       = 'Größe';
$GLOBALS['TL_LANG']['tl_backupdb']['listdownload']  = 'Download';
$GLOBALS['TL_LANG']['tl_backupdb']['listhint']      = 'Die Dateien sind mit gzip komprimiert (.sql.gz) und liegen im Verzeichnis var/backups. Wie viele Backups aufbewahrt werden, legt die Contao-Einstellung contao.backup (keep_max, keep_intervals) fest.';

$GLOBALS['TL_LANG']['tl_backupdb']['autohead']      = 'AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['autoinfo']      = 'Für ein automatisches Backup folgende URL aufrufen';
$GLOBALS['TL_LANG']['tl_backupdb']['cronlast']      = 'Letztes AutoBackup am';

$GLOBALS['TL_LANG']['tl_backupdb']['settingshead']  = 'Einstellungen';
$GLOBALS['TL_LANG']['tl_backupdb']['blacklist_label'] = 'Blacklist für Backups';
$GLOBALS['TL_LANG']['tl_backupdb']['blacklist_help']  = 'Kommagetrennte Liste der Tabellen, die <strong>nicht</strong> gesichert werden (weder Struktur noch Daten). Bleibt das Feld leer, gilt die Vorgabe des Contao-Core, z. B. <em>tl_log, tl_search, tl_search_index</em>.';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_label']  = 'E-Mail-Benachrichtigung nach AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_help']   = 'Sendet nach erfolgreichem Backup eine Mail an den Systemadministrator.';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_label']   = 'Backup als verschlüsseltes ZIP anhängen';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_help']    = 'Hängt das Backup als passwortgeschütztes ZIP (AES-256) an die Mail an. Das Passwort wird in der Umgebungsvariablen BACKUPDB_ZIP_PASSWORD (z. B. .env.local) festgelegt. Ohne Passwort wird nichts angehängt.';
$GLOBALS['TL_LANG']['tl_backupdb']['save']          = 'Speichern';
$GLOBALS['TL_LANG']['tl_backupdb']['saved']         = 'Die Einstellungen wurden gespeichert.';

$GLOBALS['TL_LANG']['tl_backupdb']['failed']        = 'Das Backup ist fehlgeschlagen:';
$GLOBALS['TL_LANG']['tl_backupdb']['notfound']      = 'Die Backup-Datei wurde nicht gefunden.';

$GLOBALS['TL_LANG']['tl_backupdb']['cron_label'] = 'Zeitgesteuertes Backup';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_off'] = 'Aus';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_daily'] = 'Täglich';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_weekly'] = 'Wöchentlich';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_help'] = 'Läuft über den Contao-Cron. Ein verpasster Termin wird beim nächsten Cron-Lauf nachgeholt. Das Backup wird in var/backups abgelegt.';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_time_label'] = 'Uhrzeit';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_weekday_label'] = 'Wochentag';
$GLOBALS['TL_LANG']['tl_backupdb']['nocron'] = 'Achtung: Die Zeitsteuerung ist eingeschaltet, aber Contao erkennt keinen echten Cron-Job, der jede Minute läuft (contao:cron). Ohne ihn werden keine zeitgesteuerten Backups erstellt.';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_1'] = 'Montag';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_2'] = 'Dienstag';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_3'] = 'Mittwoch';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_4'] = 'Donnerstag';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_5'] = 'Freitag';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_6'] = 'Samstag';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_7'] = 'Sonntag';
$GLOBALS['TL_LANG']['tl_backupdb']['urloff'] = 'Der URL-Aufruf ist ausgeschaltet. Die Zeitsteuerung läuft unabhängig davon über den Contao-Cron.';
$GLOBALS['TL_LANG']['tl_backupdb']['url_enabled_label'] = 'URL-Aufruf erlauben';
$GLOBALS['TL_LANG']['tl_backupdb']['url_enabled_help'] = 'Erlaubt einen Backup-Aufruf per URL, z. B. durch einen externen Cron-Dienst. Der Aufruf ist durch ein geheimes Token geschützt und nur alle 60 Sekunden möglich. Standardmäßig aus.';
$GLOBALS['TL_LANG']['tl_backupdb']['url_newtoken_label'] = 'Neues Token erzeugen';
$GLOBALS['TL_LANG']['tl_backupdb']['url_newtoken_help'] = 'Erzeugt beim Speichern ein neues Token. Die bisherige URL wird damit ungültig.';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_password'] = 'Der Mail-Anhang ist eingeschaltet, aber die Umgebungsvariable BACKUPDB_ZIP_PASSWORD ist nicht gesetzt. Ohne Passwort wird kein Backup angehängt (die Mail enthält nur die Benachrichtigung).';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_weak'] = 'Das Passwort in BACKUPDB_ZIP_PASSWORD hat weniger als 12 Zeichen. Es schützt das Backup (und ggf. die Konfigurationsdateien) im ZIP. Bitte ein längeres, zufälliges Passwort verwenden.';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_extension'] = 'Der Mail-Anhang ist eingeschaltet, aber die PHP-Erweiterung "zip" fehlt. Es wird kein Backup angehängt.';
$GLOBALS['TL_LANG']['tl_backupdb']['cronnow'] = 'Zeitsteuerung';
$GLOBALS['TL_LANG']['tl_backupdb']['zipconfig_label'] = 'ZIP mit Konfigurationsdateien speichern';
$GLOBALS['TL_LANG']['tl_backupdb']['zipconfig_help'] = 'Erstellt bei jedem AutoBackup und beim manuellen ZIP-Download zusätzlich ein verschlüsseltes ZIP mit dem Backup und den Dateien config/config.yaml, .env, .env.local, system/config/localconfig.php, composer.json und composer.lock (soweit vorhanden) und speichert es zum Backup. Ein Mail-Anhang nutzt dieses ZIP. Achtung: Diese Dateien können Zugangsdaten enthalten.';
$GLOBALS['TL_LANG']['tl_backupdb']['createzip'] = 'Als verschlüsseltes ZIP herunterladen';
$GLOBALS['TL_LANG']['tl_backupdb']['zipfailed'] = 'Das ZIP konnte nicht erstellt werden:';
$GLOBALS['TL_LANG']['tl_backupdb']['listzip'] = 'als ZIP';
