<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Controller;

use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\LeadBundle\Entity\LeadList;
use Mautic\LeadBundle\Model\ListModel;
use MauticPlugin\MauticPatchesBundle\Controller\SegmentContactsController;
use MauticPlugin\MauticPatchesBundle\Controller\SegmentFilterValuesController;
use MauticPlugin\MauticPatchesBundle\Service\SegmentFilterValues;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Owner scope (audit MAU-422 RC-B): a user with viewown only never gets the contact list of a segment of someone else
 * (unless the segment is global), and the filter-value suggestions are limited to the records the user owns.
 */
#[Group('area:segment')]
#[Group('risk:CRITICO')]
#[Group('risk:DADOS')]
class SegmentOwnerScopeTest extends TestCase
{
    private function contactsController(?LeadList $segment, bool $entityAccess): SegmentContactsController
    {
        $security = $this->createMock(CorePermissions::class);
        $security->method('hasEntityAccess')->willReturn($entityAccess);
        $model = $this->createMock(ListModel::class);
        $model->method('getEntity')->willReturn($segment);

        $c = new class($model) extends SegmentContactsController {
            public function __construct(private ListModel $model)
            {
            }

            public function setSecurity(object $s): void
            {
                $this->security = $s;
            }

            public function getModel($modelNameKey)
            {
                return $this->model;
            }

            public function notFound($msg = 'x')
            {
                return new Response('', 404);
            }

            public function accessDenied($batch = false, $msg = 'x')
            {
                return new Response('', 403);
            }
        };
        $c->setSecurity($security);

        return $c;
    }

    private function segment(bool $global): LeadList
    {
        $s = new LeadList();
        $s->setIsGlobal($global);
        $s->setCreatedBy(99);

        return $s;
    }

    /** Past the guard the action needs a session: the missing one proves the guard let the request through. */
    private function passesGuard(SegmentContactsController $c): bool
    {
        try {
            $c->contactsAction(Request::create('/'), $this->createMock(\Mautic\CoreBundle\Factory\PageHelperFactoryInterface::class), 5);
        } catch (\LogicException) {
            return true;
        }

        return false;
    }

    public function testMissingSegmentIs404(): void
    {
        $r = $this->contactsController(null, true)->contactsAction(Request::create('/'), $this->createMock(\Mautic\CoreBundle\Factory\PageHelperFactoryInterface::class), 5);
        $this->assertSame(404, $r->getStatusCode());
    }

    public function testSegmentOfAnotherUserIsDeniedWithoutAccess(): void
    {
        $r = $this->contactsController($this->segment(false), false)->contactsAction(Request::create('/'), $this->createMock(\Mautic\CoreBundle\Factory\PageHelperFactoryInterface::class), 5);
        $this->assertSame(403, $r->getStatusCode());
    }

    public function testGlobalSegmentIsVisibleEvenWithoutEntityAccess(): void
    {
        $this->assertTrue($this->passesGuard($this->contactsController($this->segment(true), false)));
    }

    public function testSegmentWithEntityAccessPassesTheGuard(): void
    {
        $this->assertTrue($this->passesGuard($this->contactsController($this->segment(false), true)));
    }

    /**
     * @return array{0: SegmentFilterValuesController, 1: SegmentFilterValues&\PHPUnit\Framework\MockObject\MockObject}
     */
    private function valuesController(array $granted, int $userId = 7): array
    {
        $security = $this->createMock(CorePermissions::class);
        $security->method('isGranted')->willReturnCallback(static fn ($p) => is_array($p) ? true : in_array($p, $granted, true));

        $c = new class($userId) extends SegmentFilterValuesController {
            public function __construct(private int $uid)
            {
            }

            public function setSecurity(object $s): void
            {
                $this->security = $s;
            }

            public function getUser(): ?\Symfony\Component\Security\Core\User\UserInterface
            {
                $u = new \Mautic\UserBundle\Entity\User();
                (new \ReflectionProperty($u, 'id'))->setValue($u, $this->uid);

                return $u;
            }
        };
        $c->setSecurity($security);

        return [$c, $this->createMock(SegmentFilterValues::class)];
    }

    public function testViewOwnOnlyFiltersByTheUserId(): void
    {
        [$c, $values] = $this->valuesController(['lead:leads:viewown'], 7);
        $values->expects($this->once())->method('find')->with('lead', 'city', 'ab', 20, 7)->willReturn(['abc']);

        $r = $c->valuesAction(Request::create('/', 'GET', ['object' => 'lead', 'field' => 'city', 'q' => 'ab']), $values);
        $this->assertSame(['values' => ['abc']], json_decode((string) $r->getContent(), true));
    }

    public function testViewOtherSeesEverything(): void
    {
        [$c, $values] = $this->valuesController(['lead:leads:viewown', 'lead:leads:viewother'], 7);
        $values->expects($this->once())->method('find')->with('lead', 'city', 'ab', 20, null)->willReturn([]);

        $c->valuesAction(Request::create('/', 'GET', ['object' => 'lead', 'field' => 'city', 'q' => 'ab']), $values);
    }
}
