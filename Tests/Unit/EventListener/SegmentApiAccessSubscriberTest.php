<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\LeadBundle\Controller\Api\ListApiController;
use Mautic\LeadBundle\Entity\LeadList;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentApiAccessSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;

#[Group('area:segment')]
#[Group('risk:CRITICO')]
class SegmentApiAccessSubscriberTest extends TestCase
{
    /** @var array<string,bool> permissions the fake user holds */
    private array $granted = [];

    /** @var array<int,LeadList> */
    private array $segments = [];

    public function testViewOnlyUserCannotCreateASegment(): void
    {
        // Arrange
        $this->granted = ['lead:lists:viewown' => true];

        // Act
        $event = $this->dispatch('newEntityAction', 'POST');

        // Assert
        $this->assertDenied($event);
    }

    public function testViewOnlyUserCannotBatchCreateSegments(): void
    {
        $this->granted = ['lead:lists:viewown' => true];

        $event = $this->dispatch('newEntitiesAction', 'POST', [], [['name' => 'a']]);

        $this->assertDenied($event);
    }

    public function testUserWithCreateCanCreateASegment(): void
    {
        $this->granted = ['lead:lists:create' => true];

        $event = $this->dispatch('newEntityAction', 'POST');

        $this->assertAllowed($event);
    }

    public function testViewOnlyUserCannotEditAnotherUsersSegment(): void
    {
        $this->granted  = ['lead:lists:viewown' => true];
        $this->segments = [5 => $this->segment(5, 99)];

        $event = $this->dispatch('editEntityAction', 'PATCH', ['id' => 5]);

        $this->assertDenied($event);
    }

    public function testEditOwnUserCanEditOwnButNotOthersSegment(): void
    {
        $this->granted  = ['lead:lists:editown' => true];
        $this->segments = [5 => $this->segment(5, 1), 6 => $this->segment(6, 99)];

        $own   = $this->dispatch('editEntityAction', 'PATCH', ['id' => 5]);
        $other = $this->dispatch('editEntityAction', 'PATCH', ['id' => 6]);

        $this->assertAllowed($own);
        $this->assertDenied($other);
    }

    public function testEditOtherUserCanEditAnotherUsersSegment(): void
    {
        $this->granted  = ['lead:lists:editother' => true];
        $this->segments = [6 => $this->segment(6, 99)];

        $event = $this->dispatch('editEntityAction', 'PUT', ['id' => 6]);

        $this->assertAllowed($event);
    }

    public function testPutOnMissingIdNeedsCreatePermission(): void
    {
        $this->granted = ['lead:lists:editown' => true, 'lead:lists:editother' => true];

        $denied = $this->dispatch('editEntityAction', 'PUT', ['id' => 404]);
        $this->granted['lead:lists:create'] = true;
        $allowed = $this->dispatch('editEntityAction', 'PUT', ['id' => 404]);

        $this->assertDenied($denied);
        $this->assertAllowed($allowed);
    }

    public function testPatchOnMissingIdIsLeftToCoreNotFound(): void
    {
        $this->granted = ['lead:lists:viewown' => true];

        $event = $this->dispatch('editEntityAction', 'PATCH', ['id' => 404]);

        $this->assertAllowed($event);
    }

    public function testBatchEditIsRefusedWholeWhenOneItemIsNotAllowed(): void
    {
        $this->granted  = ['lead:lists:editown' => true];
        $this->segments = [5 => $this->segment(5, 1), 6 => $this->segment(6, 99)];

        $event = $this->dispatch('editEntitiesAction', 'PATCH', [], [['id' => 5, 'name' => 'a'], ['id' => 6, 'name' => 'b']]);

        $this->assertDenied($event);
    }

    public function testBatchEditOfOwnSegmentsIsAllowed(): void
    {
        $this->granted  = ['lead:lists:editown' => true];
        $this->segments = [5 => $this->segment(5, 1), 7 => $this->segment(7, 1)];

        $event = $this->dispatch('editEntitiesAction', 'PATCH', [], [['id' => 5, 'name' => 'a'], ['id' => 7, 'name' => 'b']]);

        $this->assertAllowed($event);
    }

    public function testBatchEditWithNonNumericIdIsRefused(): void
    {
        $this->granted  = ['lead:lists:editother' => true];
        $this->segments = [5 => $this->segment(5, 99)];

        $event = $this->dispatch('editEntitiesAction', 'PATCH', [], [['id' => '5 OR 1', 'name' => 'a']]);

        $this->assertDenied($event);
    }

    public function testOtherActionsAndControllersAreNotTouched(): void
    {
        $this->granted = [];

        $delete = $this->dispatch('deleteEntityAction', 'DELETE', ['id' => 5]);
        $foreign = $this->dispatch('newEntityAction', 'POST', [], [], new class { public function newEntityAction(): void {} });

        $this->assertAllowed($delete);
        $this->assertAllowed($foreign);
    }

    private function segment(int $id, int $createdBy): LeadList
    {
        $segment = new LeadList();
        $segment->setCreatedBy($createdBy);
        (new \ReflectionProperty(LeadList::class, 'id'))->setValue($segment, $id);

        return $segment;
    }

    /**
     * @param array<string,mixed> $attributes
     * @param array<int,mixed>    $body
     */
    private function dispatch(string $action, string $method, array $attributes = [], array $body = [], ?object $controllerObject = null): ControllerEvent
    {
        $granted  = $this->granted;
        $security = $this->createMock(CorePermissions::class);
        $security->method('isGranted')->willReturnCallback(static fn ($p) => $granted[$p] ?? false);
        $security->method('hasEntityAccess')->willReturnCallback(
            static fn ($own, $other, $owner) => ($granted[$other] ?? false) || (1 === (int) $owner && ($granted[$own] ?? false))
        );

        $segments = $this->segments;
        $repo     = $this->createMock(ObjectRepository::class);
        $repo->method('find')->willReturnCallback(static fn ($id) => $segments[(int) $id] ?? null);
        $repo->method('findBy')->willReturnCallback(static function (array $c) use ($segments) {
            return array_values(array_filter($segments, static fn (LeadList $s) => \in_array((string) $s->getId(), array_map('strval', (array) $c['id']), true)));
        });
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        $request = new Request([], $body, $attributes);
        $request->setMethod($method);
        $controller = $controllerObject ?? $this->createMock(ListApiController::class);
        $event      = new ControllerEvent($this->createMock(KernelInterface::class), [$controller, $action], $request, HttpKernelInterface::MAIN_REQUEST);

        (new SegmentApiAccessSubscriber($security, $em))->onController($event);

        return $event;
    }

    private function assertDenied(ControllerEvent $event): void
    {
        $response = ($event->getController())();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(403, $response->getStatusCode());
    }

    private function assertAllowed(ControllerEvent $event): void
    {
        $this->assertIsArray($event->getController(), 'controller must stay the original one');
    }
}
