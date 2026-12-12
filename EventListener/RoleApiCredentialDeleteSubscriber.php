<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Mautic\ApiBundle\Entity\oAuth2\Client;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\CoreBundle\Service\FlashBag;
use Mautic\UserBundle\Entity\Role;
use Mautic\UserBundle\Event\RoleEvent;
use Mautic\UserBundle\UserEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\PreconditionRequiredHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Core only checks the users of a role before deleting it. A role still used by an API credential (oauth2_clients.role_id) then hits the
 * foreign key and the page ends in a 500. The role is kept and the error notification names the credentials, for the delete of one role
 * (the pre-delete event throws the same exception core already catches for users) and for the batch delete (the ids that are in use are
 * taken out of the request before core reads them, because core's batch delete does not catch the exception).
 */
class RoleApiCredentialDeleteSubscriber implements EventSubscriberInterface
{
    private const BATCH_CONTROLLER = 'Mautic\\UserBundle\\Controller\\RoleController::batchDeleteAction';

    public function __construct(
        private EntityManagerInterface $em,
        private TranslatorInterface $translator,
        private FlashBag $flashBag,
        private CorePermissions $security
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            UserEvents::ROLE_PRE_DELETE => ['onPreDelete', 0],
            KernelEvents::CONTROLLER    => ['onController', 0],
        ];
    }

    public function onPreDelete(RoleEvent $event): void
    {
        $role  = $event->getRole();
        $names = $this->credentialNames($role);
        if ([] !== $names) {
            throw new PreconditionRequiredHttpException($this->message($role, $names));
        }
    }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request->isMethod('POST') || self::BATCH_CONTROLLER !== $request->attributes->get('_controller')) {
            return;
        }

        // Core checks the permission only after this event; without it the credential names must not reach the flash.
        if (!$this->security->isGranted('user:roles:delete')) {
            return;
        }

        $ids = json_decode((string) $request->query->get('ids', ''), true);
        if (!is_array($ids)) {
            return;
        }

        $kept = [];
        foreach ($ids as $id) {
            $role  = $this->em->getRepository(Role::class)->find($id);
            $names = null === $role ? [] : $this->credentialNames($role);
            if ([] === $names) {
                $kept[] = $id;
                continue;
            }
            $this->flashBag->add($this->message($role, $names), [], FlashBag::LEVEL_ERROR, false);
        }
        $request->query->set('ids', json_encode($kept));
    }

    /**
     * @return list<string>
     */
    private function credentialNames(Role $role): array
    {
        $names = $this->em->createQueryBuilder()
            ->select('c.name')
            ->from(Client::class, 'c')
            ->where('c.role = :role')
            ->setParameter('role', $role)
            ->orderBy('c.name')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('strval', $names);
    }

    /**
     * @param list<string> $names
     */
    private function message(Role $role, array $names): string
    {
        return $this->translator->trans('mautic.patches.role.error.delete_api_credentials', [
            '%name%'        => htmlspecialchars((string) $role->getName(), ENT_QUOTES),
            '%credentials%' => implode(', ', array_map(static fn (string $n): string => htmlspecialchars($n, ENT_QUOTES), $names)),
        ], 'flashes');
    }
}
