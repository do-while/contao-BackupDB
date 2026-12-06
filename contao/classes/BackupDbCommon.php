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
use Softleister\BackupDbBundle\Service\BackupSettings;
use DirectoryIterator;


//-------------------------------------------------------------------
//  Backup Contao-Datenbank
//-------------------------------------------------------------------
class BackupDbCommon extends Backend
{
    // Variable für Symlink-Array
    protected static $arrSymlinks;
    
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
                . "# Contao-Website   : " . (isset($GLOBALS['TL_CONFIG']['websiteTitle']) ? $GLOBALS['TL_CONFIG']['websiteTitle'] : Environment::get('host')) . "\r\n"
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
                . "# If you save the backup in ZIP file, a file restoreSymlinks.php\r\n"
                . "# is also in the ZIP. See the file for more information\r\n"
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
    //  get_symlinks: Symlinks suchen und Datei erstellen
    //------------------------------------------------
    public static function get_symlinks( )
    {
        Self::$arrSymlinks = array();               // leeres Array
        $url = System::getContainer()->getParameter('kernel.project_dir') . '/';

        Self::iterateDir( $url );                   // Symlinks suchen
        asort( Self::$arrSymlinks );                // alphabetisch sortieren

        $links = array();
        foreach( Self::$arrSymlinks as $link ) {
            $links[] = Self::getLinkData( $link );
        }

        $script = "<?php\n\n"
                . "// This file is part of a backup, included in the zip archive.\n"
                . "// Place the restoreSymlinks.php in the /public directory of your\n"
                . "// Contao 5 and call http://domain.tld/restoreSymlinks.php\n"
                . "// After running script clear symfony-cache, e.g. with Contao Manager\n\n"
                . '$arrSymlinks = unserialize(\'' . serialize( $links ) . "');\n\n"
                . "// Check current position\n"
                . 'if( !is_dir( "../public" ) || !file_exists( "./preview.php" ) ) {' . "\n"
                . "\t" . 'die( "The file is not in the correct directory" );' . "\n"
                . "}\n\n"
                . "// detect OS\n"
                . '$windows = strtoupper(substr(PHP_OS, 0, 3)) === "WIN";      // Windows or not' . "\n\n"
                . "// get absolute path to contao\n"
                . '$rootpath = getcwd();' . "\n"
                . '$rootpath = substr( $rootpath, 0 , strlen($rootpath) - 3 );' . "\n\n"
                . "// Restore the symlinks\n"
                . '$errors = 0;' . "\n"
                . '$counter = 0;' . "\n"
                . 'foreach( $arrSymlinks as $link ) {' . "\n"
                . "\t// get linkpath\n"
                . "\t" . '$l = $rootpath . $link["link"];                         // absolute address of symlink' . "\n"
                . "\t" . 'if( $windows ) $l = str_replace( "/", "\\\\", $l );       // for windows change slashes' . "\n\n"
                . "\t// get targetpath\n"
                . "\t" . 'if( $windows ) {' ."\n"
                . "\t\t" . '$t = str_replace( "/", "\\\\", $rootpath . $link["target"] );' . "\n"
                . "\t}\n"
                . "\telse {\n"
                . "\t\t" . '$t = $link["target"];' . "\n"
                . "\t\t" . 'for( $i = 0; $i < $link["depth"]; $i++ ) {' . "\n"
                . "\t\t\t" . '$t = "../" . $t;' . "\n"
                . "\t\t}\n"
                . "\t}\n\n"
                . "\t// check if link seem to be a directory\n"
                . "\t" . 'if( file_exists( $l ) && !is_link( $l ) ) {' . "\n"
                . "\t\t" . 'rename( $l, $l . ".removed" );                      // rename directory or file' . "\n"
                . "\t}\n\n"
                . "\t// no action, if link is a symlink\n"
                . "\t" . 'if( is_link( $l ) ) continue;' . "\n\n"
                . "\t// set new symlink\n"
                . "\t" . '$counter++;' . "\n"
                . "\t" . 'if( !symlink( $t, $l ) ) {' . "\n"
                . "\t\t" . 'echo "Symlink failed: " . $l . "<br>";' . "\n"
                . "\t\t" . '$errors++;' . "\n"
                . "\t}\n"
                . "}\n\n"
                . 'echo "Program terminated with " . $errors . " errors, " . $counter . " new symlinks<br><br>PLEASE DELETE THE SCRIPT FROM THE DIRECTORY NOW!<br>CLEAR THE SYMFONY-CACHE, e.g. with Contao Manager<br>";' . "\n\n";

        return $script;
    }


    //------------------------------------------------
    //  iterateDir: rekusives Suchen nach Symlinks
    //------------------------------------------------
    public static function iterateDir( $startPath )
    {
        foreach( new DirectoryIterator( $startPath ) as $objItem ) {
            if( $objItem->isDot( ) ) {
                continue;
            }
            if( $objItem->isLink( ) ) {
                self::$arrSymlinks[] = $objItem->getPath( ) . '/' . $objItem->getFilename( );
                continue;
            }
            if( $objItem->isDir( ) ) {
                self::iterateDir( $objItem->getPathname( ) );
                continue;
            }
        }
    }

    //------------------------------------------------
    //  iterateDir: rekusives Suchen nach Symlinks
    //------------------------------------------------
    public static function getLinkData( $link )
    {
        $root = str_replace( '\\', '/', System::getContainer()->getParameter('kernel.project_dir') ) . '/';
        $sym = substr( str_replace('\\', '/', $link), strlen($root) );
        $target = str_replace('\\', '/', readlink( $link ) );
        
        if( substr($target, 0, strlen($root)) === $root ) {         // absolute path
            $target = substr($target, strlen($root));
            $depth = count(explode('/', $sym)) - 1;
        }
        else {                                                      // relative path
            $depth = 0;
            while( substr($target, 0, 3) === '../' ) {
                $target = substr($target, 3);
                $depth++;
            }
        }

        return array( 'link'=>$sym, 'target'=>trim($target, '/'), 'depth'=>$depth );        
    }
                                 
    //---------------------------------------
}
