<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Mautic\ApiBundle\Helper\BatchIdToEntityHelper;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\LeadBundle\Controller\Api\ListApiController;
use Mautic\LeadBundle\Entity\LeadList;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Core's segment API (ListApiController) lets any user with lead:lists:viewown create a segment and edit
 * anyone's segment: its checkEntityAccess only asks for viewown on create and edit. This subscriber, before
 * the controller runs, asks for the real permission: lead:lists:create to create (new, batch new, and a PUT
 * edit that creates a missing id), lead:lists:editown / editother to edit (by who created the segment).
 * A batch is refused whole when one item is not allowed, so nothing is half saved.
 */
class SegmentApiAccessSubscriber implements EventSubscriberInterface
{
    private const CREATE = 'lead:lists:create';
    private const OWN    = 'lead:lists:editown';
    private const OTHER  = 'lead:lists:editother';

    public function __construct(private CorePermissions $security, private EntityManagerInterface $em)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER => ['onController', 0]];
    }

    public function onController(ControllerEvent $event): void
    {
        $controller = $event->getController();

        if (!\is_array($controller) || !$controller[0] instanceof ListApiController) {
            return;
        }

        $request = $event->getRequest();
        $allowed = match ($controller[1]) {
            'newEntityAction'    => $this->security->isGranted(self::CREATE),
            'newEntitiesAction'  => $this->security->isGranted(self::CREATE),
            'editEntityAction'   => $this->canEdit($request, (int) $request->attributes->get('id'), 'PUT' === $request->getMethod()),
            'editEntitiesAction' => $this->canEditBatch($request),
            default              => true,
        };

        if ($allowed) {
            return;
        }

        $event->setController(static fn (): JsonResponse => new JsonResponse([
            'errors' => [[
                'code'    => 403,
                'message' => 'You do not have access to the requested area of Mautic.',
                'details' => [],
                'type'    => 'access_denied',
            ]],
        ], 403));
    }

    private function canEdit(Request $request, int $id, bool $createsWhenMissing): bool
    {
        $segment = $id > 0 ? $this->em->getRepository(LeadList::class)->find($id) : null;

        if (!$segment instanceof LeadList) {
            // Core answers 404 on PATCH; a PUT creates the segment, so it needs the create permission.
            return !$createsWhenMissing || $this->security->isGranted(self::CREATE);
        }

        return (bool) $this->security->hasEntityAccess(self::OWN, self::OTHER, $segment->getCreatedBy());
    }

    private function canEditBatch(Request $request): bool
    {
        $items = $request->request->all();
        $isPut = 'PUT' === $request->getMethod();

        // Mirror core (FetchCommonApiController::getBatchEntities + editEntitiesAction): same id extraction,
        // same entity lookup, same key mapping, so the item we check is the entity core will edit.
        $helper = new BatchIdToEntityHelper($items);
        $ids    = $helper->getIds();
        $found  = [];

        if ($helper->hasIds()) {
            foreach ($ids as $id) {
                // fail closed: core binds ids as strings, so only canonical positive ints may reach findBy
                if (!(\is_int($id) && $id > 0) && !(\is_string($id) && 1 === preg_match('/^[1-9][0-9]*$/', $id))) {
                    return false;
                }
            }

            $found = $this->em->getRepository(LeadList::class)->findBy(['id' => $ids]);
        }

        $helper->setIsAssociative(true);
        $map = $helper->orderByOriginalKey($found);

        foreach ($items as $key => $_) {
            $segment = $map[$key] ?? null;

            if ($segment instanceof LeadList) {
                if (!$this->security->hasEntityAccess(self::OWN, self::OTHER, $segment->getCreatedBy())) {
                    return false;
                }

                continue;
            }

            // Core answers 404 on PATCH; a PUT creates the segment, so it needs the create permission.
            if ($isPut && !$this->security->isGranted(self::CREATE)) {
                return false;
            }
        }

        return true;
    }
}
