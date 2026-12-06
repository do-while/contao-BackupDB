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
use InvalidArgumentException;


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
    //  Inhalt des Backups lesen (.sql.gz)
    //-------------------------
    public function readStream( Backup $backup )
    {
        return $this->manager->readStream( $backup );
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
