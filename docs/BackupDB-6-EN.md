# BackupDB for Contao 6

Back up the Contao database with one click, on a schedule, or via URL call.
The extension appears in the back end under **System → Backup Datenbank**.

Version 3.0 · Contao 6.0 or later · PHP 8.4 or later

---

## 1. What the extension does

* It creates a backup of the database and offers it for download.
* It lists the existing backups (including those from the Contao Manager or the AutoBackup) and lets you download each one.
* It creates backups on a schedule (daily or weekly) via the Contao cron.
* After an automatic backup it can send a mail, optionally with the backup as a **password protected ZIP**.
* It offers a secured URL call for external cron services.

The actual backup is done by the **Contao backup manager**. The extension is the user interface for it, with blacklist, schedule and mail dispatch.

---

## 2. What changed compared to version 2.x

| Version 2.x | Version 3.0 |
|---|---|
| Backup as `.sql`, optionally ZIP | Backup as `.sql.gz` (compressed), created by the Contao backup manager |
| Backup files in the `files/` folder | Backup files in `var/backups/` (not publicly accessible) |
| Settings in `localconfig.php` | Settings in `var/backupdb/settings.json` (migrated automatically once) |
| Schedule with a cron extension | Schedule in the back end, runs via the Contao cron |
| URL call always possible, protected by a call parameter | URL call **off by default**, protected by a secret token |
| Mail with unencrypted backup | Mail with **password protected ZIP**, without password no attachment |
| `restoreSymlinks.php` in the ZIP | removed, Contao restores the standard symlinks itself (see section 9) |
| Website template for front end output | removed |
| Retention by its own counter | Retention by the Contao setting `contao.backup` |

If you used the cron extension or the call parameter (`?variable`) so far, you have to switch, see sections 7 and 8.

---

## 3. Installation

Search for **`Datenbanksicherung`** in the Contao Manager and install it.

Alternatively run the following command:

```bash
composer require do-while/contao-backupdb-bundle
```

Requirements are PHP 8.4 and Contao 6. The PHP extension `zip` is recommended for the encrypted ZIP; without it everything else works, but there is no ZIP attachment and no ZIP download. Composer also installs `contao/manager-plugin`.


---

## 4. The page "Backup Datenbank"

### Create and download a database backup

The button **Create database backup and download** backs up the database and delivers the file as a download at once. The file also stays in the directory `var/backups`.

If a ZIP password is set up (see section 9), there is also the button **Download as encrypted ZIP**. It creates a new backup and delivers it as a password protected ZIP. Whether configuration files go into the ZIP is decided by the setting **Save ZIP with configuration files** (see section 9). A ZIP with configuration files is **stored** with the backup.

### Existing backups

The list shows all backups in `var/backups`. Each one can be loaded with the download button (arrow icon). If a stored ZIP (with configuration files) exists for a backup, the ZIP button appears next to it. The label of each button is shown as a tooltip when you hover over it.

How many backups are kept is decided by Contao (see section 6).

### The format `.sql.gz` and how to open it

The backup is an SQL file compressed with **gzip**. After unpacking you get a normal `.sql` file that any text editor can read.

| System | How |
|---|---|
| **Windows** | [7-Zip](https://www.7-zip.org/): right click the file → *7-Zip* → *Extract Here* |
| **macOS** | double click the file (Archive Utility) |
| **Linux** | `gunzip backup__20261206124813.sql.gz` |

### Restore

Contao itself restores backups, on the console:

```bash
php vendor/bin/contao-console contao:backup:restore
```

Without further input the command asks which backup to restore. The default is the latest one. You can also give a file name from `var/backups` directly:

```bash
php vendor/bin/contao-console contao:backup:restore backup__20261206124813.sql.gz
```

The command only restores backups that Contao created itself. For other files, for example older `.sql` backups from version 2.x, you have to use the option `--force` (after unpacking and placing the file in `var/backups`).

After the restore you have to run a database migration to create the tables that are not included in the backup.

```
php vendor/bin/contao-console contao:migrate
```

---

## 5. Settings

The settings are in the collapsible section **Settings**.

### Blacklist

Comma-separated list of tables that are **not** backed up. Neither structure nor data of these tables end up in the backup. Example:

```
tl_log, tl_search, tl_search_index, tl_search_term, tl_undo, tl_version
```

If the field is empty, the Contao default applies (`contao.backup.ignore_tables`, preset with e.g. `tl_log`, `tl_search`, `tl_search_index`).

---

## 6. Retention of backups

The extension does not delete backups itself. After every backup the Contao backup manager cleans up by its own rules. You define the rules in `config/config.yaml`:

```yaml
contao:
    backup:
        keep_max: 5
        keep_intervals: ['1D', '7D', '14D', '1M']
```

* `keep_max` is the maximum number of backups that are kept.
* `keep_intervals` defines at which intervals older backups are kept (here: the latest, one per day, per week, per 14 days, per month).

The values above are the Contao defaults. Clear the cache after a change.

---

## 7. Scheduled backup

The schedule runs via the **Contao cron**. For this the real Contao cron has to run on the server, every minute:

```
* * * * * php /path/to/installation/vendor/bin/contao-console contao:cron
```

### Settings

In the section **Settings**:

* **Scheduled backup:** Off, Daily or Weekly
* **Time:** when the backup should run
* **Weekday:** visible only for "Weekly"

Important: click **Save** after a change.

### Behavior

* The job runs only via the cron on the console, never on a front end page request.
* A **missed run is made up** as soon as the cron runs again.
* There is exactly one backup per scheduled time.
* If a backup fails, the job waits 30 minutes before it tries again. The error is in the Contao system log.
* Never more than one backup runs at the same time.

If Contao does not detect a cron running every minute, a red warning appears in the section **AutoBackup**.

### Note on the cron user

The cron should run **as the same user** as the web server (PHP). If it runs as a different user, it cannot read or write files created by the web server. The extension therefore creates its files in `var/backupdb/` readable for others. Otherwise an error appears in the system log, for example "Cannot read … permission denied".

### Note on task schedulers (e.g. Synology)

A run of `contao:cron` takes **about one minute**, because Contao supervises its workers during that time. Task schedulers that do not start a task while the previous one is still running then skip every second start. If you start the command in the background, the task ends at once:

```bash
nohup php /path/to/installation/vendor/bin/contao-console contao:cron > /dev/null 2>&1 &
```

Contao allows several simultaneous runs. Each job records its start in the database, so it does not run twice.

---

## 8. URL call (optional)

There is a URL call for external cron services. It is **switched off by default** (the URL answers with **404 (Not found)**).

1. In the settings tick **Allow URL call** and save.
2. In the section **AutoBackup** the URL with a secret token appears:

```
https://domain.tld/BackupDB/autobackup?token=…
```

* A wrong token returns **403 (Forbidden)**.
* At least 60 seconds must pass between two calls, otherwise **429 (Too Many Requests)**.
* If a backup is already running, **423 (Locked)** is returned.
* The checkbox **Generate new token** renews the token on save. The old URL becomes invalid.

The token is part of the URL and therefore appears in server logs. Treat it like a password.

The old call parameter from version 2.x (`?variable`) no longer exists.

---

## 9. Mail after the AutoBackup

In the section **Settings**:

* **E-mail notification after AutoBackup:** sends a mail to the administrator e-mail from the Contao settings after every automatic backup (schedule or URL).
* **Attach backup as encrypted ZIP:** attaches the backup to the mail.
* **Save ZIP with configuration files:** creates an additional encrypted ZIP with your own configuration files with every AutoBackup and every manual ZIP download and stores it with the backup (see below). Off by default.

### The password for the ZIP

The backup is attached only as an **AES-256 encrypted ZIP**. You set the password on the server in the environment variable `BACKUPDB_ZIP_PASSWORD`, for example in the `.env.local` of the installation:

```
BACKUPDB_ZIP_PASSWORD="your-long-random-password"
```

Clear the cache afterwards. The password is deliberately **not** in the back end. Give it to your recipient by another route than the mail, for example by word of mouth or a password manager.

The password should be at least **12 characters** long and random. If it is shorter, a red warning appears in the back end (the ZIP is still created).

Without a password **no backup is attached**. The mail then contains the notification only, and a hint appears in the back end. The same applies if the server does not have the PHP extension `zip` installed.

The ZIP contains:

* the backup (`backup__….sql.gz`)
* on request also these files, if present (setting **Save ZIP with configuration files**, applies to AutoBackup and manual ZIP). They are the files **at the time of the backup**:
  `config/config.yaml`, `.env`, `.env.local`, `localconfig.php` (from `system/config/`, without path in the ZIP), `composer.json` and `composer.lock`

**Attention:** The configuration files may contain credentials, for example the database password and the app secret. Use the option only with the encrypted ZIP and a strong password. `.env.local` also contains the ZIP password itself.

### Website name in the mail

The subject of the mail and the header of the backup contain the name of the website. A cron run has no browser request, so the domain of the root page is used (the default root page first, then by sorting). If no root page has a domain, the name of the project folder is used. It is best to enter a domain in the root page. With several root pages it is the first root page that has the fallback option set.

### Stored ZIPs

ZIPs with configuration files are stored in the directory `var/backupdb/archives/`, named like the backup (`backup__….zip`). The list of backups shows the ZIP button for them. Retention follows the backup: when Contao deletes a backup (see section 6), the matching ZIP is deleted too.

An AutoBackup mail attachment uses this stored ZIP. If the setting is off, the attachment consists of the database backup only and is not stored permanently.

### Symlinks

The extension does not back up the symlinks of an installation. Contao restores the standard symlinks (for example `public/files`, `public/assets`, `public/bundles`) itself:

```bash
php vendor/bin/contao-console contao:symlinks
```

You have to recreate your own additional symlinks yourself after a restore.

### Opening the ZIP

Not every program can open AES encrypted ZIP files.

| System | Program |
|---|---|
| **Windows** | [7-Zip](https://www.7-zip.org/) |
| **macOS** | [Keka](https://www.keka.io/) or The Unarchiver. The macOS Archive Utility **cannot** open AES ZIPs. |
| **Linux** | `7z x backup.zip` (package `p7zip-full`). The classic `unzip` cannot do AES. |

The unpacked `.sql.gz` file can be unpacked further as described in section 4.

### If the mail does not arrive

* Contao sends mails **asynchronously** via the messenger. The mail is sent only when the worker runs, i.e. after the next cron run (up to about two minutes).
* The worker has to read the ZIP file in `var/backupdb/tmp`. The extension therefore creates it readable for others.
* The Contao system log shows whether the mail was sent.
* Some mail servers block encrypted archives. Check spam and quarantine at your provider.

---

## 10. Files and directories

| Path | Content |
|---|---|
| `var/backups/` | the backups (`backup__YYYYMMDDHHMMSS.sql.gz`), managed by the Contao backup manager |
| `var/backupdb/settings.json` | the settings of the extension |
| `var/backupdb/*.last`, `*.time`, `*.attempt` | markers for the last run |
| `var/backupdb/run.lock` | prevents two simultaneous backups |
| `var/backupdb/archives/` | stored ZIPs with configuration files (`backup__….zip`) |
| `var/backupdb/tmp/` | short-lived ZIP files for mail attachment and download |

All these directories are outside the public web directory.

---

## 11. Upgrading from version 2.x

* The settings from `localconfig.php` are migrated automatically to `var/backupdb/settings.json` on the first call. After that you can remove the old entries (`backupdb_*`) from `localconfig.php`.
* The cron extension is no longer needed for the backup. Set the schedule under **Settings** and make sure that `contao:cron` runs every minute.
* External calls of the URL `/BackupDB/autobackup?variable` no longer work. Switch on the URL call and enter the new URL with token.
* Old backups in the folder `files/` stay there. The extension no longer uses them. Move or delete them by hand.
* The website template for the front end no longer exists.
* The script `restoreSymlinks.php` no longer exists. `contao:symlinks` restores the standard symlinks.

---

## 12. Troubleshooting

| Observation | Possible cause |
|---|---|
| Page "Backup Datenbank" missing in the menu | Cache not cleared, or the user is not an administrator |
| Scheduled backup does not start | `contao:cron` does not run every minute (note the red warning); look for errors in the system log |
| Error "permission denied" in the log | Cron and web server run as different users |
| Mail arrives without attachment | `BACKUPDB_ZIP_PASSWORD` missing or `zip` extension missing (hint in the back end) |
| Red warning about the ZIP password | Password shorter than 12 characters: use a longer, random password |
| Mail does not arrive at all | Messenger worker is not running or mail server filters; check the system log |
| URL call returns 404 | URL call is not switched on |
| URL call returns 403 | Wrong token (check the token in the URL) |
| URL call returns 429 | Less than 60 seconds since the last backup |

---

Please report problems at https://github.com/do-while/contao-BackupDB/issues
