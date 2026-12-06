# contao-BackupDB
**Sicherung der Contao-Datenbank, automatisches Backup**


Dieses Modul erweitert den Systembereich im Backend.


für Contao 6 bitte Version **^3.0** eintragen<br>
für Contao 5 bitte Version **^2.1** eintragen


___


Deutsches Handbuch siehe<br>
[BackupDB für Contao 6](docs/BackupDB-6-DE.md)


English Manual see<br>
[BackupDB for Contao 6](docs/BackupDB-6-EN.md)


**Version:**<br>
* 3.0 - 2026-12-06<br>1) Umarbeitung für Contao 6.x, neue Backend-Seite<br>2) Backups über den Contao-Backup-Manager (.sql.gz in var/backups)<br>3) Zeitsteuerung über den Contao-Cron<br>4) URL-Aufruf abgesichert (Token, standardmäßig aus)<br>5) Mailanhang nur als passwortgeschütztes ZIP (BACKUPDB_ZIP_PASSWORD), optional mit Konfigurationsdateien<br>6) Einstellungen in var/backupdb/settings.json statt in der localconfig.php<br>7) Entfernung des Website-Template-Bereichs
* 2.1 - 2025-03-23<br>1) Anpassungen für Contao >= 5.4 (Routing)
* 2.0 - 2024-05-20<br>1) Freigabe ab Contao 5.3
* 1.6 - 2024-03-23<br>1) doctrine-Schema_filter werden beachtet<br>2) Sicherung ergänzt um config.yml und parameters.yml 
* 1.5 - 2022-02-22<br>1) Anpassungen für PHP 8<br>2) Kompatibel mit Symfony 5
* 1.4 - 2019-05-26<br>1) Additions for Contao 4.7<br>2) localconfig.php added to the restore infos (ZIP)
* 1.3 - 2019-02-24<br>Anpassungen für Contao 4.7
* 1.3 - 2018-09-05<br>Abhängigkeit nachgetragen, notwendig für Contao 4.4.24
* 1.2 - 2017-09-17<br>Individueller Aufrufparameter als Spam-Schutz
* 1.1 - 2017-08-05<br>Verbesserte Liste der installierten Erweiterungen mit Version<br>Script restoreSymlinks.php jetzt Windows/Linux kompatibel
* 1.0 - 2017-07-13<br>Version für Contao ab Version 4.4 LTS


**Problem melden | Report Problem:**<br>
https://github.com/do-while/contao-BackupDB/issues



___
Softleister - 2026-12-06

Dank an **[BugBuster](https://github.com/BugBuster1701)** für die Unterstützung bei der Überführung der Erweiterung von Contao 3 auf Contao 4<br>
Dank an **[fritzmg](https://github.com/fritzmg)** für die Arbeit an der Kompatibilität bei Contao 4.13
