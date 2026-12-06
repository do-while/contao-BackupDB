<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDB;

use Contao\Backend;
use Contao\CoreBundle\Exception\ResponseException;
use Softleister\BackupDB\BackupDbCommon;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class BackupDbRun
 */
class BackupDbRun extends Backend
{
    //-------------------------
    //  Backup erstellen und als Download senden
    //-------------------------
    public static function run( ): void
    {
        @set_time_limit( 600 );

        $service = BackupDbCommon::getBackupService( );
        $backup  = $service->createBackup( );
        $service->setLastRun( 'run' );

        $stream   = $service->readStream( $backup );
        $response = new StreamedResponse( static function( ) use ( $stream ): void
                                          {
                                              fpassthru( $stream );
                                              fclose( $stream );
                                          } );

        $response->headers->set( 'Content-Type', 'application/gzip' );
        $response->headers->set( 'Content-Disposition', HeaderUtils::makeDisposition( HeaderUtils::DISPOSITION_ATTACHMENT, $backup->getFilename( ) ) );
        $response->headers->set( 'Cache-Control', 'private, no-store' );

        throw new ResponseException( $response );                   // Contao sendet die Antwort und beendet den Aufruf
    }
}
