<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

$GLOBALS['TL_LANG']['tl_backupdb']['download']      = 'Download MySQL Backup';
$GLOBALS['TL_LANG']['tl_backupdb']['create']        = 'Create database backup and download';
$GLOBALS['TL_LANG']['tl_backupdb']['database']      = 'Database';
$GLOBALS['TL_LANG']['tl_backupdb']['backupdesc']    = 'The data backup can be used to restore the installation at a later date.';
$GLOBALS['TL_LANG']['tl_backupdb']['backuplast']    = 'Last backup download on';

$GLOBALS['TL_LANG']['tl_backupdb']['listhead']      = 'Existing backups';
$GLOBALS['TL_LANG']['tl_backupdb']['listnote']      = 'from the Contao Manager or the AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['listempty']     = 'There are no backups yet.';
$GLOBALS['TL_LANG']['tl_backupdb']['colname']       = 'File';
$GLOBALS['TL_LANG']['tl_backupdb']['coldate']       = 'Created on';
$GLOBALS['TL_LANG']['tl_backupdb']['colsize']       = 'Size';
$GLOBALS['TL_LANG']['tl_backupdb']['listdownload']  = 'Download';
$GLOBALS['TL_LANG']['tl_backupdb']['listhint']      = 'The files are compressed with gzip (.sql.gz) and stored in the directory var/backups. The Contao setting contao.backup (keep_max, keep_intervals) defines how many backups are kept.';

$GLOBALS['TL_LANG']['tl_backupdb']['autohead']      = 'AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['autoinfo']      = 'For an automatic backup call the following URL';
$GLOBALS['TL_LANG']['tl_backupdb']['cronlast']      = 'Last AutoBackup on';

$GLOBALS['TL_LANG']['tl_backupdb']['settingshead']  = 'Settings';
$GLOBALS['TL_LANG']['tl_backupdb']['blacklist_label'] = 'Blacklist for backups';
$GLOBALS['TL_LANG']['tl_backupdb']['blacklist_help']  = 'Comma-separated list of tables that are <strong>NOT</strong> backed up (neither structure nor data). If the field is empty, the Contao core default applies, e.g. <em>tl_log, tl_search, tl_search_index</em>.';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_label']  = 'E-mail notification after AutoBackup';
$GLOBALS['TL_LANG']['tl_backupdb']['sendmail_help']   = 'Sends a mail after a successful backup to the administrator.';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_label']   = 'Attach backup as encrypted ZIP';
$GLOBALS['TL_LANG']['tl_backupdb']['attmail_help']    = 'Attaches the backup as a password protected ZIP (AES-256) to the mail. The password is set in the environment variable BACKUPDB_ZIP_PASSWORD (e.g. .env.local). Without a password nothing is attached.';
$GLOBALS['TL_LANG']['tl_backupdb']['save']          = 'Save';
$GLOBALS['TL_LANG']['tl_backupdb']['saved']         = 'The settings have been saved.';

$GLOBALS['TL_LANG']['tl_backupdb']['failed']        = 'The backup failed:';
$GLOBALS['TL_LANG']['tl_backupdb']['notfound']      = 'The backup file was not found.';

$GLOBALS['TL_LANG']['tl_backupdb']['cron_label'] = 'Scheduled backup';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_off'] = 'Off';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_daily'] = 'Daily';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_weekly'] = 'Weekly';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_help'] = 'Runs via the Contao cron. A missed run is made up at the next cron run. The backup is stored in var/backups.';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_time_label'] = 'Time';
$GLOBALS['TL_LANG']['tl_backupdb']['cron_weekday_label'] = 'Weekday';
$GLOBALS['TL_LANG']['tl_backupdb']['nocron'] = 'Attention: The schedule is switched on, but Contao does not detect a real cron job running every minute (contao:cron). Without it no scheduled backups are created.';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_1'] = 'Monday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_2'] = 'Tuesday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_3'] = 'Wednesday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_4'] = 'Thursday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_5'] = 'Friday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_6'] = 'Saturday';
$GLOBALS['TL_LANG']['tl_backupdb']['weekday_7'] = 'Sunday';
$GLOBALS['TL_LANG']['tl_backupdb']['urloff'] = 'The URL call is switched off. The schedule runs independently via the Contao cron.';
$GLOBALS['TL_LANG']['tl_backupdb']['url_enabled_label'] = 'Allow URL call';
$GLOBALS['TL_LANG']['tl_backupdb']['url_enabled_help'] = 'Allows a backup call via URL, e.g. by an external cron service. The call is protected by a secret token and possible only every 60 seconds. Off by default.';
$GLOBALS['TL_LANG']['tl_backupdb']['url_newtoken_label'] = 'Generate new token';
$GLOBALS['TL_LANG']['tl_backupdb']['url_newtoken_help'] = 'Generates a new token on save. The previous URL becomes invalid.';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_password'] = 'The mail attachment is switched on, but the environment variable BACKUPDB_ZIP_PASSWORD is not set. Without a password no backup is attached (the mail contains only the notification).';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_weak'] = 'The password in BACKUPDB_ZIP_PASSWORD is shorter than 12 characters. It protects the backup (and possibly your configuration files) in the ZIP. Please use a longer, random password.';
$GLOBALS['TL_LANG']['tl_backupdb']['zip_extension'] = 'The mail attachment is switched on, but the PHP extension "zip" is missing. No backup is attached.';
$GLOBALS['TL_LANG']['tl_backupdb']['cronnow'] = 'Schedule';
$GLOBALS['TL_LANG']['tl_backupdb']['zipconfig_label'] = 'Save ZIP with configuration files';
$GLOBALS['TL_LANG']['tl_backupdb']['zipconfig_help'] = 'Creates an additional encrypted ZIP with every AutoBackup and every manual ZIP download, containing the backup and the files config/config.yaml, .env, .env.local, system/config/localconfig.php, composer.json and composer.lock (if present), and stores it with the backup. A mail attachment uses this ZIP. Attention: These files may contain credentials.';
$GLOBALS['TL_LANG']['tl_backupdb']['createzip'] = 'Download as encrypted ZIP';
$GLOBALS['TL_LANG']['tl_backupdb']['zipfailed'] = 'The ZIP could not be created:';
$GLOBALS['TL_LANG']['tl_backupdb']['listzip'] = 'as ZIP';
