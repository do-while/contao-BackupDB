<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\Service;

use Contao\Config;
use Contao\CoreBundle\Doctrine\Backup\Backup;
use Contao\CoreBundle\Doctrine\Backup\BackupManager;
use Contao\CoreBundle\Doctrine\Backup\BackupManagerException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;


/**
 * Erstellt Datenbank-Backups mit dem Backup-Manager des Contao-Core.
 *
 * Die Backups liegen in var/backups, die Aufbewahrung (Anzahl, Intervalle)
 * regelt der Core mit contao.backup.keep_max und contao.backup.keep_intervals.
 */
class BackupService
{
    private const LAST_FILES = [
        'run'  => 'RunBackupDB.last',           // Backup-Download im Backend
        'cron' => 'AutoBackupDB.last',          // zeitgesteuertes Backup / URL-Aufruf
    ];

    private const NEVER = '--.--.---- --:--';


    public function __construct( private readonly BackupManager $manager,
                                 private readonly BackupSettings $settings,
                                 private readonly string $projectDir )
    {
    }


    //-------------------------
    //  Backup erstellen
    //-------------------------
    public function createBackup( ): Backup
    {
        $config    = $this->manager->createCreateConfig( );
        $blacklist = $this->getBlacklist( );

        if( count( $blacklist ) > 0 ) {
            $config = $config->withTablesToIgnore( $blacklist );        // eigene Liste statt der Core-Vorgabe
        }

        $this->manager->create( $config );

        return $config->getBackup( );
    }


    //-------------------------
    //  Alle vorhandenen Backups, neuestes zuerst
    //-------------------------
    public function listBackups( ): array
    {
        return $this->manager->listBackups( );
    }


    //-------------------------
    //  Vorhandenes Backup anhand des Dateinamens, sonst null
    //-------------------------
    public function getBackup( string $name ): ?Backup
    {
        try {
            return $this->manager->getBackupByName( $name );
        }
        catch( BackupManagerException ) {
            return null;                                                // ungültiger Dateiname
        }
    }


    //-------------------------
    //  Inhalt des Backups lesen (.sql.gz)
    //-------------------------
    public function readStream( Backup $backup )
    {
        return $this->manager->readStream( $backup );
    }


    //-------------------------
    //  Antwort für den Download einer Backupdatei
    //-------------------------
    public function createDownloadResponse( Backup $backup ): StreamedResponse
    {
        $stream   = $this->readStream( $backup );
        $response = new StreamedResponse( static function( ) use ( $stream ): void
                                          {
                                              fpassthru( $stream );
                                              fclose( $stream );
                                          } );

        $response->headers->set( 'Content-Type', 'application/gzip' );
        $response->headers->set( 'Content-Disposition', HeaderUtils::makeDisposition( HeaderUtils::DISPOSITION_ATTACHMENT, $backup->getFilename( ) ) );
        $response->headers->set( 'Cache-Control', 'private, no-store' );

        return $response;
    }


    //-------------------------
    //  Pfad der Backupdatei im Dateisystem (Core-Ablage var/backups)
    //-------------------------
    public function getFilePath( Backup $backup ): string
    {
        return $this->projectDir . '/var/backups/' . $backup->getFilename( );
    }


    //-------------------------
    //  Tabellen, die nicht gesichert werden
    //-------------------------
    public function getBlacklist( ): array
    {
        $list = explode( ',', strtolower( $this->settings->get( 'blacklist' ) ) );

        return array_values( array_filter( array_map( 'trim', $list ), static fn( string $table ): bool => $table !== '' ) );
    }


    //-------------------------
    //  Zeitpunkt des letzten Backups merken ('run' oder 'cron')
    //-------------------------
    public function setLastRun( string $type ): void
    {
        $file = $this->getLastFile( $type );

        if( !is_dir( dirname( $file ) ) ) {
            @mkdir( dirname( $file ), 0775, true );
        }

        @file_put_contents( $file, date( Config::get( 'datimFormat' ) ?: 'd.m.Y H:i' ) );
        @file_put_contents( $file . '.time', (string)time( ) );
    }


    //-------------------------
    //  Zeitpunkt des letzten Backups als Unix-Zeitstempel, null = noch nie
    //-------------------------
    public function getLastRunTime( string $type ): ?int
    {
        $file = $this->getLastFile( $type ) . '.time';

        return is_file( $file ) ? (int)file_get_contents( $file ) : null;
    }


    //-------------------------
    //  Letzter Startversuch des Cron-Jobs (verhindert Dauerschleifen bei Fehlern)
    //-------------------------
    public function setLastAttempt( ): bool
    {
        $file = dirname( $this->settings->getFile( ) ) . '/AutoBackupDB.attempt';

        return @file_put_contents( $file, (string)time( ) ) !== false;
    }


    public function getLastAttempt( ): ?int
    {
        $file = dirname( $this->settings->getFile( ) ) . '/AutoBackupDB.attempt';

        return is_file( $file ) ? (int)file_get_contents( $file ) : null;
    }


    //-------------------------
    //  Zeitpunkt des letzten Backups lesen
    //-------------------------
    public function getLastRun( string $type ): string
    {
        $file = $this->getLastFile( $type );

        return is_file( $file ) ? trim( (string)file_get_contents( $file ) ) : self::NEVER;
    }


    private function getLastFile( string $type ): string
    {
        if( !isset( self::LAST_FILES[$type] ) ) {
            throw new InvalidArgumentException( 'Unknown backup type: ' . $type );
        }

        return dirname( $this->settings->getFile( ) ) . '/' . self::LAST_FILES[$type];
    }
}
