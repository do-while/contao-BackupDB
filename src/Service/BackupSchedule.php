<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\Service;

use DateTimeImmutable;


/**
 * Berechnet den letzten planmäßigen Backup-Zeitpunkt (Termin) aus den Einstellungen.
 */
class BackupSchedule
{
    //-------------------------
    //  Letzter Termin, der $now erreicht oder überschritten hat, null = Zeitsteuerung aus
    //-------------------------
    public static function getLastSlot( array $settings, DateTimeImmutable $now ): ?DateTimeImmutable
    {
        $mode = $settings['cron'] ?? 'off';

        if( $mode !== 'daily' && $mode !== 'weekly' ) {
            return null;
        }

        [ $hour, $minute ] = array_map( 'intval', explode( ':', $settings['cron_time'] ?? '03:00' ) );

        $slot = $now->setTime( $hour, $minute, 0 );

        if( $slot > $now ) {
            $slot = $slot->modify( '-1 day' );
        }

        if( $mode === 'weekly' ) {
            $weekday = (int)( $settings['cron_weekday'] ?? 1 );

            while( (int)$slot->format( 'N' ) !== $weekday ) {
                $slot = $slot->modify( '-1 day' );
            }
        }

        return $slot;
    }
}
