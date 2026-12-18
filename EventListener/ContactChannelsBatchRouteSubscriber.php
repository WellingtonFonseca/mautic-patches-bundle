<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use MauticPlugin\MauticPatchesBundle\Controller\ContactChannelsBatchController;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Points the route of core's batch "Alterar canais" (mautic_channel_batch_contact_set) at ContactChannelsBatchController, which changes
 * only the channels marked with Alterar. Runs after the router (priority 32), which is what sets `_controller`.
 */
class ContactChannelsBatchRouteSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 0]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ('mautic_channel_batch_contact_set' === $request->attributes->get('_route')) {
            $request->attributes->set('_controller', ContactChannelsBatchController::class.'::setAction');
        }
    }
}
