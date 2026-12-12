<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Controller;

use Mautic\CampaignBundle\Entity\Campaign;
use Mautic\CampaignBundle\Entity\Event;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use MauticPlugin\MauticPatchesBundle\Controller\CampaignWaitRecalculateController;
use MauticPlugin\MauticPatchesBundle\EventListener\RelativeWaitSubscriber;
use MauticPlugin\MauticPatchesBundle\Service\CampaignEditPermission;
use MauticPlugin\MauticPatchesBundle\Service\RelativeWait\RelativeWaitRecalculator;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The two endpoints behind the "Recalculate dates" button of the Etapas tab, for a Wait step: the simulation (reads, answers
 * what would change) and the application (writes). The simulation needs the campaign's view permission like the Etapas tab;
 * applying needs its edit permission, and only a Wait node can be recalculated.
 */
#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:CRITICO')]
#[Group('risk:FLUXO')]
class CampaignWaitRecalculateControllerTest extends TestCase
{
    /** @var RelativeWaitRecalculator&MockObject */
    private MockObject $recalculator;

    /** @var CorePermissions&MockObject */
    private MockObject $security;

    private ?Event $event;

    /** @var array<string, bool> the permissions the user has */
    private array $granted = ['campaign:campaigns:viewown' => true, 'campaign:campaigns:editown' => true];

    private const PLAN = ['rows' => [], 'summary' => ['total' => 5, 'changed' => 3, 'leaving_now' => 2, 'unchanged' => 0, 'without_date' => 0]];

    protected function setUp(): void
    {
        $this->recalculator = $this->createMock(RelativeWaitRecalculator::class);
        $this->security     = $this->createMock(CorePermissions::class);
        $this->security->method('hasEntityAccess')->willReturnCallback(fn (string $own): bool => $this->granted[$own] ?? false);
        $this->event = $this->waitEvent();
    }

    private function waitEvent(string $type = RelativeWaitSubscriber::TYPE): Event
    {
        $event = new Event();
        $event->setType($type);
        $event->setCampaign(new Campaign());

        return $event;
    }

    private function controller(): CampaignWaitRecalculateController
    {
        // core's controller needs ten services to be built: the double is made without its constructor
        $controller = (new \ReflectionClass(CampaignWaitRecalculateControllerDouble::class))->newInstanceWithoutConstructor();
        $controller->event = $this->event;
        (new \ReflectionProperty($controller, 'security'))->setValue($controller, $this->security);

        return $controller;
    }

    private function postWithToken(): Request
    {
        return Request::create('/', 'POST', [], [], [], ['HTTP_X_CSRF_TOKEN' => 'good']);
    }

    private function json(Response $response): array
    {
        return json_decode((string) $response->getContent(), true);
    }

    public function testTheSimulationAnswersWhatWouldChangeAndWritesNothing(): void
    {
        $this->recalculator->method('plan')->with($this->event)->willReturn(self::PLAN);
        $this->recalculator->expects($this->never())->method('apply');

        $response = $this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['eventId' => 42, 'summary' => self::PLAN['summary'], 'canApply' => true], $this->json($response));
    }

    public function testWithoutEditPermissionTheSimulationCannotBeApplied(): void
    {
        $this->granted = ['campaign:campaigns:viewown' => true];
        $this->recalculator->method('plan')->willReturn(self::PLAN);

        $this->assertFalse($this->json($this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42))['canApply']);
    }

    public function testNothingToChangeCannotBeApplied(): void
    {
        $this->recalculator->method('plan')->willReturn(['rows' => [], 'summary' => ['total' => 5, 'changed' => 0, 'leaving_now' => 0, 'unchanged' => 5, 'without_date' => 0]]);

        $this->assertFalse($this->json($this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42))['canApply']);
    }

    public function testApplyingPlansAgainAndWritesTheDates(): void
    {
        $this->recalculator->method('plan')->with($this->event)->willReturn(self::PLAN);
        $this->recalculator->expects($this->once())->method('apply')->with(self::PLAN)->willReturn(5);

        $response = $this->controller()->applyAction($this->postWithToken(), $this->recalculator, new CampaignEditPermission($this->security), 42);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['applied' => 5, 'summary' => self::PLAN['summary']], $this->json($response));
    }

    public function testASimulationWithMoreLogsThanTheCapCannotBeApplied(): void
    {
        $partial = ['rows' => [], 'summary' => ['total' => 5000, 'changed' => 3, 'leaving_now' => 2, 'unchanged' => 4995, 'without_date' => 0, 'pending' => 120]];
        $this->recalculator->method('plan')->willReturn($partial);

        $response = $this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42);

        $this->assertFalse($this->json($response)['canApply']);
        $this->assertSame(120, $this->json($response)['summary']['pending']);
    }

    public function testApplyingAPartialPlanIsRefusedWithAConflictAndWritesNothing(): void
    {
        $partial = ['rows' => [], 'summary' => ['total' => 5000, 'changed' => 3, 'leaving_now' => 2, 'unchanged' => 4995, 'without_date' => 0, 'pending' => 7]];
        $this->recalculator->method('plan')->willReturn($partial);
        $this->recalculator->expects($this->never())->method('apply');

        $response = $this->controller()->applyAction($this->postWithToken(), $this->recalculator, new CampaignEditPermission($this->security), 42);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame(0, $this->json($response)['applied']);
    }

    public function testApplyingNeedsTheEditPermission(): void
    {
        $this->granted = ['campaign:campaigns:viewown' => true];
        $this->recalculator->expects($this->never())->method('apply');

        $this->assertSame(403, $this->controller()->applyAction($this->postWithToken(), $this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
    }

    public function testNoViewPermissionIsA403ForTheSimulation(): void
    {
        $this->granted = [];
        $this->recalculator->expects($this->never())->method('plan');

        $this->assertSame(403, $this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
    }

    public function testAnUnknownEventIsA404(): void
    {
        $this->event = null;

        $this->assertSame(404, $this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
        $this->assertSame(404, $this->controller()->applyAction($this->postWithToken(), $this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
    }

    public function testOnlyAWaitNodeCanBeRecalculated(): void
    {
        $this->event = $this->waitEvent('email.send');
        $this->recalculator->expects($this->never())->method('plan');

        $this->assertSame(404, $this->controller()->simulateAction($this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
        $this->assertSame(404, $this->controller()->applyAction($this->postWithToken(), $this->recalculator, new CampaignEditPermission($this->security), 42)->getStatusCode());
    }
}

/**
 * The controller with what it asks of core replaced: the event is given, the answers are plain responses.
 */
class CampaignWaitRecalculateControllerDouble extends CampaignWaitRecalculateController
{
    public ?Event $event = null;

    protected function isCsrfTokenValid(string $id, #[\SensitiveParameter] ?string $token): bool
    {
        return 'mautic_ajax_post' === $id && 'good' === $token;
    }

    protected function findEvent(int $eventId): ?Event
    {
        return $this->event;
    }

    public function notFound($msg = 'mautic.core.url.error.404'): Response
    {
        return new Response('', 404);
    }

    public function accessDenied($batch = false, $msg = 'mautic.core.accessdenied'): Response
    {
        return new Response('', 403);
    }
}
