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
use Contao\Environment;
use Contao\System;
use Contao\CoreBundle\ContaoCoreBundle;
use Composer\InstalledVersions;
use Softleister\BackupDB\ComposerPackages;
use Softleister\BackupDbBundle\Service\BackupService;
use Softleister\BackupDbBundle\Service\BackupZip;
use Softleister\BackupDbBundle\Service\BackupSettings;


//-------------------------------------------------------------------
//  Backup Contao-Datenbank
//-------------------------------------------------------------------
class BackupDbCommon extends Backend
{
    //Core-Module + backupdb herausnehmen
    protected static $arrExclude = ['contao/calendar-bundle',
                                    'contao/comments-bundle',
                                    'contao/faq-bundle',
                                    'contao/listing-bundle',
                                    'contao/manager-bundle',
                                    'contao/news-bundle',
                                    'contao/newsletter-bundle',
                                    'contao/conflicts',
                                    'do-while/contao-backupdb-bundle'
                                   ];

    //---------------------------------------
    // Extension-Versions-Info
    //---------------------------------------
    public static function getHeaderInfo( $sql_mode, $savedby = 'Saved by Cron' )
    {
        $bundles = [];

        $result = "#================================================================================\r\n"
                . "# Contao-Website   : " . self::getSiteName( ) . "\r\n"
                . "# Contao-Database  : " . System::getContainer()->get('database_connection')->getParams()['dbname'] . "\r\n"
                . "# " . $savedby . "\r\n"
                . "# Time stamp       : " . date( "Y-m-d" ) . " at " . date( "H:i:s" ) . "\r\n"
                . "#\r\n"
                . "# Contao Extension : BackupDbBundle, Version " . InstalledVersions::getPrettyVersion('do-while/contao-backupdb-bundle') . "\r\n"
                . "# Copyright        : Softleister (www.softleister.de)\r\n"
                . "# Licence          : LGPL\r\n"
                . "#\r\n"
                . "# Visit https://github.com/do-while/contao-BackupDB for more information\r\n"
                . "#\r\n"

                //--- Installierte Pakete auflisten ---
                . "#-----------------------------------------------------\r\n"
                . "# A backup attached to a mail is a password protected ZIP file\r\n"
                . "#-----------------------------------------------------\r\n"
                . "# Contao Version " . ContaoCoreBundle::getVersion() . "\r\n"
                . "# The following packages must be installed:\r\n"
                . "#\r\n";

        //--- installierte Pakete ---
        $rootDir = System::getContainer()->getParameter('kernel.project_dir');          // TL_ROOT
        $objComposerPackages = new ComposerPackages($rootDir);
        
        if( (true === $objComposerPackages->parseComposerJson()) && (true === $objComposerPackages->parseComposerLock()) ) {
            $bundles = $objComposerPackages->getPackages( self::$arrExclude );
        }
        ksort( $bundles );                                                   // sortieren nach name (key)

        if( empty( $bundles ) ) {
          $result .= "#   == none ==\r\n";
        }
        else {
          foreach( $bundles as $ext => $ver ) 
              $result .= "#   - $ext : $ver\r\n";
        }

        $result .= "#\r\n"
                . "#================================================================================\r\n"
                . "\r\n";
        if( $sql_mode ) {
            $result .= 'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";' . "\r\n"
                    . 'SET time_zone = "+00:00";' . "\r\n"
                    . "\r\n"
                    . "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\r\n"
                    . "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\r\n"
                    . "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\r\n"
                    . "/*!40101 SET NAMES utf8 */;\r\n";
        }

        return $result;
    }



    //------------------------------------------------
    //  getSiteName: Domain der Website, auch im Cron (ohne Request)
    //  Reihenfolge: aktueller Host, Domain der Startseite (Standard zuerst), Projektordner
    //------------------------------------------------
    public static function getSiteName( ): string
    {
        $host = trim( (string)Environment::get( 'host' ), ':' );         // im Cron liefert Contao nur ":"

        if( $host !== '' && $host !== 'localhost' ) {
            return $host;
        }

        try {
            $dns = System::getContainer( )->get( 'database_connection' )
                         ->fetchOne( "SELECT dns FROM tl_page WHERE type = 'root' AND dns != '' ORDER BY fallback DESC, sorting LIMIT 1" );
        }
        catch( \Throwable ) {
            $dns = false;
        }

        if( is_string( $dns ) && $dns !== '' ) {
            return $dns;
        }

        return basename( (string)System::getContainer( )->getParameter( 'kernel.project_dir' ) );
    }


    //------------------------------------------------
    //  getSettings: Liefert die Einstellungen der Erweiterung
    //------------------------------------------------
    public static function getSettings( ): BackupSettings
    {
        return System::getContainer( )->get( BackupSettings::class );
    }


    //------------------------------------------------
    //  getBackupService: Liefert den Service zum Erstellen der Backups
    //------------------------------------------------
    public static function getBackupService( ): BackupService
    {
        return System::getContainer( )->get( BackupService::class );
    }


    //------------------------------------------------
    //  getBackupZip: Liefert den Service für das passwortgeschützte ZIP
    //------------------------------------------------
    public static function getBackupZip( ): BackupZip
    {
        return System::getContainer( )->get( BackupZip::class );
    }


    //---------------------------------------
}
