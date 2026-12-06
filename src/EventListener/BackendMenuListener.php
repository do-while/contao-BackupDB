<?php

/**
 * @copyright  Softleister 2007-2026
 * @author     Softleister <info@softleister.de>
 * @package    BackupDB - Database backup
 * @license    LGPL
 * @see	       https://github.com/do-while/contao-BackupDB
 */

namespace Softleister\BackupDbBundle\EventListener;

use Contao\CoreBundle\Event\MenuEvent;
use Softleister\BackupDbBundle\Controller\Backend\BackupDbBackendController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;


/**
 * Hängt die Seite "Backup Datenbank" in den Systembereich des Backend-Menüs.
 */
#[AsEventListener]
class BackendMenuListener
{
    public function __construct( private readonly Security $security,
                                 private readonly RouterInterface $router,
                                 private readonly RequestStack $requestStack,
                                 private readonly TranslatorInterface $translator )
    {
    }


    public function __invoke( MenuEvent $event ): void
    {
        if( !$this->security->isGranted( 'ROLE_ADMIN' ) ) {
            return;
        }

        if( $event->getTree( )->getName( ) !== 'mainMenu' ) {
            return;
        }

        $category = $event->getTree( )->getChild( 'system' );
        $request  = $this->requestStack->getCurrentRequest( );

        if( !$category || !$request ) {
            return;
        }

        $node = $event->getFactory( )
                      ->createItem( 'backupdb' )
                      ->setLabel( 'MOD.BackupDB.0' )
                      ->setExtra( 'translation_domain', 'contao_modules' )
                      ->setUri( $this->router->generate( 'softleister_backupdb' ) )
                      ->setLinkAttribute( 'class', 'navigation backupdb' )
                      ->setLinkAttribute( 'title', $this->translator->trans( 'MOD.BackupDB.1', [ ], 'contao_modules' ) )
                      ->setLinkAttribute( 'data-contao--tooltips-target', 'tooltip' )
                      ->setCurrent( $request->attributes->get( '_controller' ) === BackupDbBackendController::class );

        $category->addChild( $node );
    }
}
