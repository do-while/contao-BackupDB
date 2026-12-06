<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see        https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDB;

use Contao\Config;
use Contao\CoreBundle\Doctrine\Backup\BackupManagerException;
use Contao\Email;
use Softleister\BackupDB\BackupDbCommon;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

//-------------------------------------------------------------------
// AutoBackupDB.php Backup Contao-Datenbank mittels Cron-Job
//
// Copyright (c) 2007-2026 by Softleister
//-------------------------------------------------------------------

class AutoBackupDb
{
    private const MIN_INTERVAL = 60;                                // Sekunden zwischen zwei Backups per URL


    //-------------------------
    //  URL-Aufruf: nur wenn eingeschaltet, mit Token und Mindestabstand
    //-------------------------
    public function run( Request $request ): Response
    {
        $settings = BackupDbCommon::getSettings( );

        if( !$settings->get( 'url_enabled' ) || $settings->get( 'url_token' ) === '' ) {
            return new Response( 'Not found', Response::HTTP_NOT_FOUND );
        }

        if( !hash_equals( (string)$settings->get( 'url_token' ), (string)$request->query->get( 'token', '' ) ) ) {
            return new Response( 'Forbidden', Response::HTTP_FORBIDDEN );
        }

        $last = BackupDbCommon::getBackupService( )->getLastRunTime( 'cron' );

        if( $last !== null && time( ) - $last < self::MIN_INTERVAL ) {
            return new Response( 'Too many requests', Response::HTTP_TOO_MANY_REQUESTS, [ 'Retry-After' => (string)self::MIN_INTERVAL ] );
        }

        return $this->execute( 'Saved            : by direct call from IP ' . $request->getClientIp( ) );
    }


    //-------------------------
    //  Backup erstellen und ggf. Benachrichtigung senden (URL-Aufruf und Cron-Job)
    //-------------------------
    public function execute( string $savedBy ): Response
    {
        $settings = BackupDbCommon::getSettings( );
        $service  = BackupDbCommon::getBackupService( );

        @set_time_limit( 600 );

        // Nie zwei Backups gleichzeitig (URL und Cron)
        $lock = @fopen( dirname( $settings->getFile( ) ) . '/run.lock', 'c' );

        if( $lock === false || !flock( $lock, LOCK_EX | LOCK_NB ) ) {
            return new Response( 'A backup is already running', Response::HTTP_LOCKED );
        }

        $result = 'Starting BackupDB ...<br>';

        try {
            $backup = $service->createBackup( );
        }
        catch( BackupManagerException $e ) {
            return new Response( $result . 'Backup failed: ' . htmlspecialchars( $e->getMessage( ) ) . '<br>', Response::HTTP_INTERNAL_SERVER_ERROR );
        }
        finally {
            flock( $lock, LOCK_UN );
            fclose( $lock );
        }

        $result .= 'End of Backup<br>';

        //--- ZIP mit Zusatzdateien dauerhaft speichern ---
        $zip     = BackupDbCommon::getBackupZip( );
        $zipFile = null;

        if( $settings->get( 'zip_config' ) ) {
            if( $zip->getProblem( ) === null ) {
                try {
                    $zipFile = $zip->create( $service->getFilePath( $backup ), $zip->getConfigFiles( ), true );
                    $result .= 'ZIP saved<br>';
                }
                catch( \Throwable $e ) {
                    $result .= 'ZIP failed: ' . htmlspecialchars( $e->getMessage( ) ) . '<br>';
                }
            }
            else {
                $result .= 'No ZIP: ' . $zip->getProblem( ) . '<br>';
            }
        }

        // Gespeicherte ZIPs ohne Backup löschen (Aufbewahrung regelt Contao)
        $zip->cleanupArchives( array_map( static fn( $b ) => $b->getFilename( ), $service->listBackups( ) ) );

        //--- Mail-Benachrichtigung ---
        if( $settings->get( 'sendmail' ) ) {
            $admin = (string)Config::get( 'adminEmail' );

            if( $admin === '' ) {
                $result .= 'No mail sent: adminEmail is not set in the Contao settings<br>';
            }
            else {
                $objEmail = new Email();
                $objEmail->from    = $admin;
                $objEmail->subject = 'AutoBackupDB ' . BackupDbCommon::getSiteName( );
                $objEmail->text    = BackupDbCommon::getHeaderInfo( false, $savedBy );

                // Anhang nur als passwortgeschütztes ZIP, sonst Mail ohne Anhang
                if( $settings->get( 'attmail' ) ) {
                    $problem = $zip->getProblem( );

                    if( $problem === null ) {
                        try {
                            $zipFile ??= $zip->create( $service->getFilePath( $backup ) );          // gespeichertes ZIP oder nur das Backup
                            $objEmail->attachFile( $zipFile, 'application/zip' );
                        }
                        catch( \Throwable $e ) {
                            $problem = 'zip-failed';
                        }
                    }

                    if( $problem !== null ) {
                        $objEmail->text .= "\r\n# NOTE: The backup is not attached (" . $problem . "). Set BACKUPDB_ZIP_PASSWORD to receive a password protected ZIP.\r\n";
                        $result         .= 'No attachment: ' . $problem . '<br>';
                    }
                }

                $result .= $objEmail->sendTo( $admin ) ? 'Mail sent<br>' : 'Mail could not be sent (see system log)<br>';
            }
        }
        else {
            $result .= 'No mail: notification is switched off in the settings<br>';
        }

        $service->setLastRun( 'cron' );

        return new Response( $result );
    }
}

//-------------------------------------------------------------------
