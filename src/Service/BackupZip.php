<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\Service;

use RuntimeException;
use ZipArchive;


/**
 * Erzeugt das passwortgeschützte ZIP (AES-256) für den Mailanhang.
 *
 * Das Passwort kommt ausschließlich aus der Umgebungsvariablen
 * BACKUPDB_ZIP_PASSWORD (z. B. in der .env.local), nie aus den Einstellungen.
 */
class BackupZip
{
    // Dateien mit eigenen Konfigurationen (relativ zum Projektverzeichnis), werden nur auf Wunsch ins ZIP gelegt
    // Ohne Schlüssel gilt der Pfad auch als Name im ZIP, sonst Pfad => Name im ZIP
    public const CONFIG_FILES = [
        'config/config.yaml',
        '.env',
        '.env.local',
        'system/config/localconfig.php' => 'localconfig.php',                // ohne Pfad im ZIP
        'composer.json',
        'composer.lock',
    ];


    public function __construct( private readonly ?string $password,
                                 private readonly string $workDir,
                                 private readonly string $projectDir,
                                 private readonly string $archiveDir )
    {
    }


    //-------------------------
    //  Gespeichertes ZIP zu einem Backup (Dateiname des .sql.gz), sonst null
    //-------------------------
    public function getArchive( string $backupName ): ?string
    {
        $path = $this->archiveDir . '/' . basename( $backupName, '.sql.gz' ) . '.zip';

        return is_file( $path ) ? $path : null;
    }


    //-------------------------
    //  Gespeicherte ZIPs löschen, deren Backup nicht mehr existiert (Aufbewahrung regelt Contao)
    //-------------------------
    public function cleanupArchives( array $backupNames ): void
    {
        $keep = array_map( static fn( string $name ): string => basename( $name, '.sql.gz' ) . '.zip', $backupNames );

        foreach( glob( $this->archiveDir . '/*.zip' ) ?: [ ] as $file ) {
            if( !in_array( basename( $file ), $keep, true ) ) {
                @unlink( $file );
            }
        }
    }


    //-------------------------
    //  Vorhandene Konfigurationsdateien: Name im ZIP => Pfad
    //-------------------------
    public function getConfigFiles( ): array
    {
        $files = [ ];

        foreach( self::CONFIG_FILES as $key => $value ) {
            $rel  = is_string( $key ) ? $key : $value;
            $path = $this->projectDir . '/' . $rel;

            if( is_file( $path ) && is_readable( $path ) ) {
                $files[$value] = $path;
            }
        }

        return $files;
    }


    //-------------------------
    //  Passwort gesetzt, aber kürzer als 12 Zeichen
    //-------------------------
    public function isPasswordWeak( ): bool
    {
        return $this->password !== null && $this->password !== '' && mb_strlen( $this->password ) < 12;
    }


    //-------------------------
    //  Grund, warum kein ZIP erstellt werden kann, sonst null
    //-------------------------
    public function getProblem( ): ?string
    {
        if( !class_exists( ZipArchive::class ) ) {
            return 'zip-extension';
        }

        if( $this->password === null || $this->password === '' ) {
            return 'password';
        }

        return null;
    }


    //-------------------------
    //  ZIP mit Backup und ggf. weiteren Dateien (Name im ZIP => Pfad) erstellen, Rückgabe: Pfad der ZIP-Datei
    //  $persist: dauerhaft im Archiv-Verzeichnis speichern, sonst kurzlebig im Arbeitsverzeichnis
    //-------------------------
    public function create( string $backupFile, array $extraFiles = [ ], bool $persist = false ): string
    {
        if( $this->getProblem( ) !== null ) {
            throw new RuntimeException( 'ZIP not available: ' . $this->getProblem( ) );
        }

        $dir = $persist ? $this->archiveDir : $this->workDir;

        if( !is_dir( $dir ) && !@mkdir( $dir, 0775, true ) && !is_dir( $dir ) ) {
            throw new RuntimeException( 'Cannot create directory ' . $dir );
        }

        // Alte ZIP-Dateien aufräumen (die aktuelle bleibt, bis die Mail sicher versendet ist)
        foreach( glob( $this->workDir . '/*.zip' ) ?: [ ] as $old ) {
            if( filemtime( $old ) < time( ) - 3600 ) {
                @unlink( $old );
            }
        }

        $target = $dir . '/' . basename( $backupFile, '.sql.gz' ) . '.zip';
        @unlink( $target );

        $zip = new ZipArchive( );

        if( $zip->open( $target, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
            throw new RuntimeException( 'Cannot create ' . $target );
        }

        $name = basename( $backupFile );
        $zip->setPassword( $this->password );
        $zip->addFile( $backupFile, $name );
        $zip->setEncryptionName( $name, ZipArchive::EM_AES_256 );

        foreach( $extraFiles as $zipName => $path ) {
            $zip->addFile( $path, $zipName );
            $zip->setEncryptionName( $zipName, ZipArchive::EM_AES_256 );
        }

        if( !$zip->close( ) ) {
            @unlink( $target );
            throw new RuntimeException( 'Cannot write ' . $target );
        }

        @chmod( $target, 0644 );                                     // der Mail-Worker läuft evtl. unter einem anderen Benutzer

        return $target;
    }
}
