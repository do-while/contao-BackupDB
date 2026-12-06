<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

$GLOBALS['TL_LANG']['tl_backupdb']['download']      = 'Download MySQL-Backup';
$GLOBALS['TL_LANG']['tl_backupdb']['create']        = 'Backup erstellen und herunterladen';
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
$GLOBALS['TL_LANG']['tl_backupdb']['var_label']       = 'Individueller Aufrufparameter';
$GLOBALS['TL_LANG']['tl_backupdb']['var_help']        = 'Um den AutoBackup-Aufruf vor Spamming zu schützen, kann hier eine Variable angegeben werden. Ist die Variable nicht im Aufruf enthalten, findet kein Backup statt. Aufruf mit Variablenübergabe: www.domain.tld/BackupDB/autobackup?variable';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_label']  = 'E-Mail-Benachrichtigung nach AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_help']   = 'Sendet nach erfolgreichem Backup eine Mail an den Systemadministrator.';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_label']   = 'AutoBackup-Datei anhängen';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_help']    = 'Hängt die Backupdatei an die Benachrichtigungsmail an.';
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
