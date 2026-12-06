<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\Controller\Backend;

use Contao\Config;
use Contao\CoreBundle\Controller\Backend\AbstractBackendController;
use Contao\CoreBundle\Cron\Cron;
use Contao\CoreBundle\Doctrine\Backup\Backup;
use Contao\CoreBundle\Doctrine\Backup\BackupManagerException;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Softleister\BackupDbBundle\Service\BackupService;
use Softleister\BackupDbBundle\Service\BackupSettings;
use Softleister\BackupDbBundle\Service\BackupZip;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;


/**
 * Back end page: create and download backups, settings.
 */
#[IsGranted( 'ROLE_ADMIN', message: 'Access restricted to administrators.' )]
class BackupDbBackendController extends AbstractBackendController
{
    private const DOMAIN = 'contao_tl_backupdb';


    public function __construct( private readonly BackupService $service,
                                 private readonly BackupSettings $settings,
                                 private readonly BackupZip $zip,
                                 private readonly Connection $connection,
                                 private readonly TranslatorInterface $translator,
                                 #[Autowire( service: 'contao.cron' )] private readonly Cron $cron )
    {
    }


    #[Route( '/%contao.backend.route_prefix%/backupdb',
             name: 'softleister_backupdb',
             defaults: ['_scope' => 'backend'],
             methods: ['GET', 'POST'] )]
    public function __invoke( Request $request ): Response
    {
        if( $request->isMethod( 'POST' ) ) {
            // Ajax von Contao: Zustand (auf-/zugeklappt) eines Accordions merken
            if( $request->request->getString( 'action' ) === 'toggleFieldset' ) {
                return $this->saveFieldsetState( $request );
            }

            // Das REQUEST_TOKEN der POST-Anfrage prüft Contao selbst
            return $this->handlePost( $request ) ?? $this->redirectToRoute( 'softleister_backupdb' );
        }

        $flashes = $request->getSession( )->getFlashBag( );

        return $this->render( '@Contao/backend/backupdb/index.html.twig',
                              [
                                  'zipavailable' => $this->zip->getProblem( ) === null,
                                  'zipweak'  => ( $this->settings->get( 'attmail' ) || $this->settings->get( 'zip_config' ) ) && $this->zip->isPasswordWeak( ),
                                  'zipproblem' => $this->settings->get( 'attmail' ) ? $this->zip->getProblem( ) : null,
                                  'nocron'   => $this->settings->get( 'cron' ) !== 'off' && !$this->cron->hasMinutelyCliCron( ),
                                  'settingsopen' => $this->getFieldsetState( 'settings' ),
                                  'confirm'  => $flashes->get( 'backupdb.confirm' ),
                                  'error'    => implode( ' ', $flashes->get( 'backupdb.error' ) ),
                                  'title'    => $this->trans( 'MOD.BackupDB.0', 'contao_modules' ),
                                  'headline' => $this->trans( 'MOD.BackupDB.0', 'contao_modules' ),
                                  'database' => $this->connection->getParams( )['dbname'] ?? '',
                                  'lastrun'  => $this->service->getLastRun( 'run' ),
                                  'lastcron' => $this->service->getLastRun( 'cron' ),
                                  'autourl'  => $this->settings->get( 'url_enabled' ) ? $request->getSchemeAndHttpHost( ) . '/BackupDB/autobackup?token=' . $this->settings->get( 'url_token' ) : '',
                                  'backups'  => $this->getBackupList( ),
                                  'settings' => $this->settings->all( ),
                              ] );
    }


    //-------------------------
    //  POST-Aktionen: Antwort (Download) oder null (zurück zur Seite)
    //-------------------------
    private function handlePost( Request $request ): ?Response
    {
        switch( $request->request->getString( 'FORM_SUBMIT' ) ) {
            case 'backupdb_create':
                try {
                    $backup = $this->service->createBackup( );
                    $this->service->setLastRun( 'run' );

                    if( $request->request->has( 'zip' ) ) {
                        $response = $this->createZipResponse( $backup, (bool)$this->settings->get( 'zip_config' ) );
                        $this->zip->cleanupArchives( array_map( static fn( $b ) => $b->getFilename( ), $this->service->listBackups( ) ) );

                        return $response;
                    }

                    return $this->service->createDownloadResponse( $backup );
                }
                catch( BackupManagerException $e ) {
                    $this->addFlash( 'backupdb.error', $this->trans( 'tl_backupdb.failed' ) . ' ' . $e->getMessage( ) );
                }
                break;

            case 'backupdb_download':
                $asZip  = $request->request->has( 'backup_zip' );
                $backup = $this->service->getBackup( $request->request->getString( $asZip ? 'backup_zip' : 'backup' ) );

                if( $backup === null ) {
                    $this->addFlash( 'backupdb.error', $this->trans( 'tl_backupdb.notfound' ) );
                    break;
                }

                if( $asZip ) {
                    return $this->createArchiveResponse( $backup );
                }

                return $this->service->createDownloadResponse( $backup );

            case 'backupdb_settings':
                $this->settings->save( [
                                           'blacklist' => $request->request->getString( 'blacklist' ),
                                           'url_enabled' => $request->request->getBoolean( 'url_enabled' ),
                                           'url_token'   => $request->request->getBoolean( 'url_newtoken' ) ? '' : $this->settings->get( 'url_token' ),
                                           'sendmail'  => $request->request->getBoolean( 'sendmail' ),
                                           'attmail'   => $request->request->getBoolean( 'attmail' ),
                                           'zip_config' => $request->request->getBoolean( 'zip_config' ),
                                           'cron'         => $request->request->getString( 'cron' ),
                                           'cron_time'    => $request->request->getString( 'cron_time' ),
                                           'cron_weekday' => $request->request->getInt( 'cron_weekday' ),
                                       ] );
                $this->addFlash( 'backupdb.confirm', $this->trans( 'tl_backupdb.saved' ) );
                break;
        }

        return null;
    }


    //-------------------------
    //  Download des neuen Backups als passwortgeschütztes ZIP (Antwort oder null bei Fehler)
    //-------------------------
    private function createZipResponse( Backup $backup, bool $withConfig ): ?Response
    {
        try {
            $extra = $withConfig ? $this->zip->getConfigFiles( ) : [ ];
            $path  = $this->zip->create( $this->service->getFilePath( $backup ), $extra, $withConfig );
        }
        catch( \Throwable $e ) {
            $this->addFlash( 'backupdb.error', $this->trans( 'tl_backupdb.zipfailed' ) . ' ' . $e->getMessage( ) );

            return null;
        }

        $response = new BinaryFileResponse( $path );
        $response->setContentDisposition( HeaderUtils::DISPOSITION_ATTACHMENT, basename( $path ) );
        $response->headers->set( 'Cache-Control', 'private, no-store' );
        $response->deleteFileAfterSend( !$withConfig );                      // ZIPs mit Zusatzdateien bleiben gespeichert

        return $response;
    }


    //-------------------------
    //  Download des gespeicherten ZIPs zu einem Backup
    //-------------------------
    private function createArchiveResponse( Backup $backup ): ?Response
    {
        $path = $this->zip->getArchive( $backup->getFilename( ) );

        if( $path === null ) {
            $this->addFlash( 'backupdb.error', $this->trans( 'tl_backupdb.notfound' ) );

            return null;
        }

        $response = new BinaryFileResponse( $path );
        $response->setContentDisposition( HeaderUtils::DISPOSITION_ATTACHMENT, basename( $path ) );
        $response->headers->set( 'Cache-Control', 'private, no-store' );

        return $response;
    }


    //-------------------------
    //  Accordion-Zustand in der Contao-Backend-Session (wie bei den DCA-Seiten)
    //-------------------------
    private function saveFieldsetState( Request $request ): Response
    {
        $bag = $this->getBackendSessionBag( );

        if( $bag !== null && $request->request->getString( 'table' ) === 'tl_backupdb' ) {
            $states = $bag->get( 'fieldset_states' ) ?: [ ];
            $states['tl_backupdb'][ $request->request->getString( 'id' ) ] = $request->request->getInt( 'state' );
            $bag->set( 'fieldset_states', $states );
        }

        return new Response( '', Response::HTTP_NO_CONTENT );
    }


    private function getFieldsetState( string $id ): bool
    {
        $states = $this->getBackendSessionBag( )?->get( 'fieldset_states' ) ?: [ ];

        return (bool)( $states['tl_backupdb'][ $id ] ?? false );
    }


    //-------------------------
    //  Vorhandene Backups für die Anzeige
    //-------------------------
    private function getBackupList( ): array
    {
        $format = Config::get( 'datimFormat' ) ?: 'd.m.Y H:i';
        $zone   = new DateTimeZone( date_default_timezone_get( ) );
        $list   = [ ];

        foreach( $this->service->listBackups( ) as $backup ) {
            $list[] = [
                'name' => $backup->getFilename( ),
                'date' => DateTimeImmutable::createFromInterface( $backup->getCreatedAt( ) )->setTimezone( $zone )->format( $format ),
                'size' => $this->formatSize( $backup->getSize( ) ),
                'zip'  => $this->zip->getArchive( $backup->getFilename( ) ) !== null,
            ];
        }

        return $list;
    }


    private function formatSize( int $bytes ): string
    {
        if( $bytes >= 1048576 ) {
            return number_format( $bytes / 1048576, 1, ',', '.' ) . ' MB';
        }

        return number_format( max( 1, $bytes / 1024 ), 0, ',', '.' ) . ' KB';
    }


    private function trans( string $key, string $domain = self::DOMAIN ): string
    {
        return $this->translator->trans( $key, [ ], $domain );
    }
}
