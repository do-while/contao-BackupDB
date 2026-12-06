<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\Cron;

use Contao\CoreBundle\Cron\Cron;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Contao\CoreBundle\Exception\CronExecutionSkippedException;
use Contao\CoreBundle\Framework\ContaoFramework;
use DateTimeImmutable;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Softleister\BackupDbBundle\Service\BackupSchedule;
use Softleister\BackupDbBundle\Service\BackupService;
use Softleister\BackupDbBundle\Service\BackupSettings;


/**
 * Zeitgesteuertes Backup über den Contao-Cron.
 *
 * Der Job wird jede Minute geprüft, ein Backup läuft nur, wenn der in den
 * Einstellungen gewählte Termin erreicht und seither kein Backup erstellt wurde.
 * Ein verpasster Termin wird beim nächsten Lauf nachgeholt.
 */
#[AsCronJob( '* * * * *' )]
class BackupCronJob
{
    private const RETRY_SECONDS = 1800;                         // Pause nach einem Startversuch


    public function __construct( private readonly BackupSettings $settings,
                                 private readonly BackupService $service,
                                 private readonly ContaoFramework $framework )
    {
    }


    public function __invoke( string $scope ): void
    {
        // Nur über den echten Cron (CLI), nicht bei Seitenaufrufen im Frontend
        if( $scope !== Cron::SCOPE_CLI ) {
            throw new CronExecutionSkippedException( );
        }

        $now  = new DateTimeImmutable( );
        $slot = BackupSchedule::getLastSlot( $this->settings->all( ), $now );

        if( $slot === null ) {
            throw new CronExecutionSkippedException( );         // Zeitsteuerung aus
        }

        $last    = $this->service->getLastRunTime( 'cron' );
        $attempt = $this->service->getLastAttempt( );

        if( ($last !== null && $last >= $slot->getTimestamp( )) || ($attempt !== null && $now->getTimestamp( ) - $attempt < self::RETRY_SECONDS && $attempt >= $slot->getTimestamp( )) ) {
            throw new CronExecutionSkippedException( );         // schon erledigt oder gerade versucht
        }

        // Kann der Startversuch nicht vermerkt werden (z. B. falscher Benutzer), würde das Backup jede Minute starten
        if( !$this->service->setLastAttempt( ) ) {
            throw new RuntimeException( 'Cannot write to var/backupdb (permission denied). Run the cron job with the same user as the web server.' );
        }

        $this->framework->initialize( );

        $response = ( new \Softleister\BackupDB\AutoBackupDb( ) )->execute( 'Saved by Contao cron' );

        if( $response->getStatusCode( ) === Response::HTTP_LOCKED ) {
            throw new CronExecutionSkippedException( );         // ein anderes Backup läuft noch
        }

        if( $response->getStatusCode( ) >= 400 ) {
            throw new RuntimeException( strip_tags( str_replace( '<br>', ' ', (string)$response->getContent( ) ) ) );
        }
    }
}
