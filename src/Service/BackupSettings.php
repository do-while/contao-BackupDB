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
use InvalidArgumentException;
use RuntimeException;
use Throwable;


/**
 * Einstellungen der Erweiterung in var/backupdb/settings.json
 *
 * Ist die Datei noch nicht vorhanden, werden die Werte einmalig
 * aus der localconfig.php (Contao-Einstellungen) übernommen.
 */
class BackupSettings
{
    private const FILE = 'var/backupdb/settings.json';

    // Schlüssel => Standardwert, der Typ des Standardwerts bestimmt den Typ der Einstellung
    private const DEFAULTS = [
        'blacklist'         => '',
        'url_enabled'       => false,           // URL-Aufruf /BackupDB/autobackup erlaubt
        'url_token'         => '',              // Zufallswert für den URL-Aufruf
        'sendmail'          => false,
        'attmail'           => false,
        'zip_config'        => false,           // Konfigurationsdateien ins ZIP
        'cron'              => 'off',           // off | daily | weekly
        'cron_time'         => '03:00',         // HH:MM
        'cron_weekday'      => 1,               // 1 = Montag ... 7 = Sonntag
    ];

    // Schlüssel => Name in der localconfig.php bis Version 2.x
    private const LEGACY = [
        'blacklist'         => 'backupdb_blacklist',
        'sendmail'          => 'backupdb_sendmail',
        'attmail'           => 'backupdb_attmail',
    ];

    private ?array $data = null;


    public function __construct( private readonly string $projectDir )
    {
    }


    //-------------------------
    //  Pfad der Einstellungsdatei
    //-------------------------
    public function getFile( ): string
    {
        return $this->projectDir . '/' . self::FILE;
    }


    //-------------------------
    //  Einen Wert lesen
    //-------------------------
    public function get( string $key ): string|bool|int
    {
        $all = $this->all( );

        if( !array_key_exists( $key, $all ) ) {
            throw new InvalidArgumentException( 'Unknown setting: ' . $key );
        }

        return $all[$key];
    }


    //-------------------------
    //  Alle Werte lesen
    //-------------------------
    public function all( ): array
    {
        if( $this->data === null ) {
            $this->data = $this->load( );
        }

        return $this->data;
    }


    //-------------------------
    //  Werte speichern, nicht genannte Einstellungen bleiben erhalten
    //-------------------------
    public function save( array $values ): void
    {
        $data = $this->normalize( array_merge( $this->all( ), $values ) );

        // Token beim Einschalten des URL-Aufrufs erzeugen, leerer Wert = neues Token
        if( $data['url_enabled'] && $data['url_token'] === '' ) {
            $data['url_token'] = bin2hex( random_bytes( 16 ) );
        }

        $this->write( $data );
        $this->data = $data;
    }


    //-------------------------
    //  Datei lesen, ggf. aus der localconfig übernehmen
    //-------------------------
    private function load( ): array
    {
        $file = $this->getFile( );

        if( is_file( $file ) ) {
            $content = is_readable( $file ) ? @file_get_contents( $file ) : false;

            if( $content === false ) {
                throw new RuntimeException( 'Cannot read ' . $file . ' (permission denied). Run the cron job with the same user as the web server.' );
            }

            $json = json_decode( $content, true );

            return $this->normalize( is_array( $json ) ? $json : [ ] );
        }

        $data = $this->normalize( $this->readLegacy( ) );

        try {
            $this->write( $data );
        }
        catch( RuntimeException ) {
            // Datei nicht beschreibbar: Werte gelten nur für diesen Aufruf
        }

        return $data;
    }


    //-------------------------
    //  Alte Werte aus der localconfig.php lesen
    //-------------------------
    private function readLegacy( ): array
    {
        $result = [ ];

        foreach( self::LEGACY as $key => $oldKey ) {
            try {
                $value = Config::get( $oldKey );
            }
            catch( Throwable ) {
                $value = null;
            }

            if( $value !== null ) {
                $result[$key] = $value;
            }
        }

        return $result;
    }


    //-------------------------
    //  Nur bekannte Schlüssel mit passendem Typ
    //-------------------------
    private function normalize( array $input ): array
    {
        $result = [ ];

        foreach( self::DEFAULTS as $key => $default ) {
            $value = $input[$key] ?? $default;

            if( $key === 'cron' ) {
                $result[$key] = in_array( $value, [ 'off', 'daily', 'weekly' ], true ) ? $value : $default;
                continue;
            }

            if( $key === 'cron_time' ) {
                $result[$key] = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string)$value ) ? (string)$value : $default;
                continue;
            }

            if( $key === 'cron_weekday' ) {
                $result[$key] = min( 7, max( 1, (int)$value ) );
                continue;
            }

            $result[$key] = match( true ) {
                is_bool( $default ) => filter_var( $value, FILTER_VALIDATE_BOOLEAN ),
                is_int( $default )  => max( 1, (int)$value ),
                default             => trim( (string)$value ),
            };
        }

        return $result;
    }


    //-------------------------
    //  Datei schreiben (erst temporär, dann umbenennen)
    //-------------------------
    private function write( array $data ): void
    {
        $file = $this->getFile( );
        $dir  = dirname( $file );

        if( !is_dir( $dir ) && !@mkdir( $dir, 0775, true ) && !is_dir( $dir ) ) {
            throw new RuntimeException( 'Cannot create directory ' . $dir );
        }

        $tmp  = $file . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
        $json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

        if( (@file_put_contents( $tmp, $json . "\n", LOCK_EX ) === false) || !@chmod( $tmp, 0644 ) || !@rename( $tmp, $file ) ) {
            @unlink( $tmp );
            throw new RuntimeException( 'Cannot write ' . $file );
        }
    }
}
