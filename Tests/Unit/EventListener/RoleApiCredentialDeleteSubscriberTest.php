<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\CoreBundle\Service\FlashBag;
use Mautic\UserBundle\Entity\Role;
use Mautic\UserBundle\Event\RoleEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\RoleApiCredentialDeleteSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\PreconditionRequiredHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:users-roles')]
#[Group('risk:CRITICO')]
class RoleApiCredentialDeleteSubscriberTest extends TestCase
{
    private const BATCH = 'Mautic\\UserBundle\\Controller\\RoleController::batchDeleteAction';

    /** @var MockObject&FlashBag */
    private $flash;

    private function role(int $id, string $name): Role
    {
        $r = $this->getMockBuilder(Role::class)->onlyMethods(['getId'])->getMock();
        $r->method('getId')->willReturn($id);
        $r->setName($name);

        return $r;
    }

    /**
     * @param array<int, Role>           $roles  by id
     * @param array<string, list<string>> $byName credential names by role name
     */
    private function subscriber(array $roles, array $byName, bool $granted = true): RoleApiCredentialDeleteSubscriber
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repo = $this->createMock(EntityRepository::class);
        $repo->method('find')->willReturnCallback(fn ($id) => $roles[$id] ?? null);
        $em->method('getRepository')->willReturn($repo);
        $em->method('createQueryBuilder')->willReturnCallback(function () use ($byName) {
            $current = null;
            $qb      = $this->createMock(QueryBuilder::class);
            foreach (['select', 'from', 'where', 'orderBy'] as $m) {
                $qb->method($m)->willReturnSelf();
            }
            $qb->method('setParameter')->willReturnCallback(function ($k, $role) use (&$current, $qb) {
                $current = $role->getName();

                return $qb;
            });
            $qb->method('getQuery')->willReturnCallback(function () use (&$current, $byName) {
                $q = $this->getMockBuilder(Query::class)->disableOriginalConstructor()->onlyMethods(['getSingleColumnResult'])->getMock();
                $q->method('getSingleColumnResult')->willReturn($byName[$current] ?? []);

                return $q;
            });

            return $qb;
        });

        $tr = $this->createMock(TranslatorInterface::class);
        $tr->method('trans')->willReturnCallback(fn ($id, $p) => $id.'|'.$p['%name%'].'|'.$p['%credentials%']);
        $this->flash = $this->createMock(FlashBag::class);
        $sec         = $this->createMock(CorePermissions::class);
        $sec->method('isGranted')->willReturn($granted);

        return new RoleApiCredentialDeleteSubscriber($em, $tr, $this->flash, $sec);
    }

    private function controllerEvent(Request $request): ControllerEvent
    {
        return new ControllerEvent($this->createMock(HttpKernelInterface::class), static fn () => null, $request, HttpKernelInterface::MAIN_REQUEST);
    }

    private function batchRequest(array $ids, string $controller = self::BATCH, string $method = 'POST'): Request
    {
        $req = Request::create('/s/roles/batchDelete', $method, [], [], [], [], null);
        $req->query->set('ids', json_encode($ids));
        $req->attributes->set('_controller', $controller);

        return $req;
    }

    public function testPreDeleteThrowsNamingCredentialsWhenRoleInUse(): void
    {
        $role = $this->role(7, 'Ops');
        $sub  = $this->subscriber([7 => $role], ['Ops' => ['ERP', 'Zapier']]);

        $this->expectException(PreconditionRequiredHttpException::class);
        $this->expectExceptionMessage('mautic.patches.role.error.delete_api_credentials|Ops|ERP, Zapier');
        $sub->onPreDelete(new RoleEvent($role));
    }

    public function testRoleAndCredentialNamesAreHtmlEscapedInTheErrorMessage(): void
    {
        $role = $this->role(7, '<b>Ops</b>');
        $sub  = $this->subscriber([7 => $role], ['<b>Ops</b>' => ['<script>x</script>', 'ERP']]);

        try {
            $sub->onPreDelete(new RoleEvent($role));
            $this->fail('expected PreconditionRequiredHttpException');
        } catch (PreconditionRequiredHttpException $e) {
            $this->assertStringNotContainsString('<', $e->getMessage());
            $this->assertStringContainsString('&lt;b&gt;Ops&lt;/b&gt;', $e->getMessage());
            $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;, ERP', $e->getMessage());
        }
    }

    public function testPreDeleteLetsUnusedRoleThrough(): void
    {
        $role = $this->role(7, 'Ops');
        $this->subscriber([7 => $role], [])->onPreDelete(new RoleEvent($role));
        $this->addToAssertionCount(1);
    }

    public function testBatchDeleteDropsRolesInUseAndFlashesErrorForThem(): void
    {
        $sub = $this->subscriber([1 => $this->role(1, 'Free'), 2 => $this->role(2, 'Used')], ['Used' => ['ERP']]);
        $this->flash->expects($this->once())->method('add')
            ->with('mautic.patches.role.error.delete_api_credentials|Used|ERP', [], FlashBag::LEVEL_ERROR, false);
        $req = $this->batchRequest([1, 2]);

        $sub->onController($this->controllerEvent($req));

        $this->assertSame([1], json_decode((string) $req->query->get('ids'), true));
    }

    public function testBatchDeleteWithoutPermissionIsUntouchedAndLeaksNoNames(): void
    {
        $sub = $this->subscriber([2 => $this->role(2, 'Used')], ['Used' => ['ERP']], false);
        $this->flash->expects($this->never())->method('add');
        $req = $this->batchRequest([2]);

        $sub->onController($this->controllerEvent($req));

        $this->assertSame([2], json_decode((string) $req->query->get('ids'), true));
    }

    public function testOtherControllersAndGetRequestsAreUntouched(): void
    {
        $sub = $this->subscriber([2 => $this->role(2, 'Used')], ['Used' => ['ERP']]);
        $this->flash->expects($this->never())->method('add');

        $other = $this->batchRequest([2], 'Some\\Other::action');
        $sub->onController($this->controllerEvent($other));
        $get = $this->batchRequest([2], self::BATCH, 'GET');
        $sub->onController($this->controllerEvent($get));

        $this->assertSame([2], json_decode((string) $other->query->get('ids'), true));
        $this->assertSame([2], json_decode((string) $get->query->get('ids'), true));
    }
}
