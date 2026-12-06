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
use Contao\Input;
use Contao\Environment;
use Softleister\BackupDB\BackupDbCommon;
use Symfony\Component\HttpFoundation\Response;

//-------------------------------------------------------------------
// AutoBackupDB.php Backup Contao-Datenbank mittels Cron-Job
//
// Copyright (c) 2007-2026 by Softleister
//-------------------------------------------------------------------

class AutoBackupDb
{
    //-------------------------
    //  Backup ausführen
    //-------------------------
    public function run( )
    {
        $settings = BackupDbCommon::getSettings( );

        // Spamming-Schutz
        if( $settings->get( 'var' ) !== '' ) {
            if( Input::get( $settings->get( 'var' ) ) === null ) {
                die( 'You cannot access this file directly!' );             // Variable nicht vorhanden => NULL
            }                                                               // Variable leer            => ''
        }

        return $this->execute( 'Saved            : by direct call from IP ' . Environment::get( 'ip' ) );
    }


    //-------------------------
    //  Backup erstellen und ggf. Benachrichtigung senden (URL-Aufruf und Cron-Job)
    //-------------------------
    public function execute( string $savedBy ): Response
    {
        $settings = BackupDbCommon::getSettings( );
        $service  = BackupDbCommon::getBackupService( );

        @set_time_limit( 600 );

        $result = 'Starting BackupDB ...<br>';

        try {
            $backup = $service->createBackup( );
        }
        catch( BackupManagerException $e ) {
            return new Response( $result . 'Backup failed: ' . htmlspecialchars( $e->getMessage( ) ) . '<br>', Response::HTTP_INTERNAL_SERVER_ERROR );
        }

        $result .= 'End of Backup<br>';

        //--- Mail-Benachrichtigung ---
        if( $settings->get( 'sendmail' ) ) {
            $admin = (string)Config::get( 'adminEmail' );

            if( $admin === '' ) {
                $result .= 'No mail sent: adminEmail is not set in the Contao settings<br>';
            }
            else {
                $objEmail = new Email();
                $objEmail->from    = $admin;
                $objEmail->subject = 'AutoBackupDB ' . Environment::get('host');
                $objEmail->text    = BackupDbCommon::getHeaderInfo( false, $savedBy );

                if( $settings->get( 'attmail' ) ) {
                    $objEmail->attachFile( $service->getFilePath( $backup ), 'application/octet-stream' );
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
