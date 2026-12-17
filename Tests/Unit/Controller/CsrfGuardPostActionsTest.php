<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Controller;

use MauticPlugin\MauticPatchesBundle\Controller\CampaignRebuildController;
use MauticPlugin\MauticPatchesBundle\Controller\ContactBulkDeleteController;
use MauticPlugin\MauticPatchesBundle\Controller\SegmentRebuildController;
use MauticPlugin\MauticPatchesBundle\Service\CampaignRebuilder;
use MauticPlugin\MauticPatchesBundle\Service\ContactBulkDelete\ContactBulkDeleter;
use MauticPlugin\MauticPatchesBundle\Service\SegmentRebuilder;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\LeadBundle\Model\ListModel;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * The state-changing POSTs of the plugin refuse a request without core's ajax CSRF token (header X-CSRF-Token or posted
 * `_csrf_token`): a cross-site form POST must not rebuild a segment/campaign nor delete contacts. The service behind never runs.
 */
#[Group('area:segment')]
#[Group('area:campaign')]
#[Group('area:contacts')]
#[Group('risk:CRITICO')]
#[Group('risk:FLUXO')]
class CsrfGuardPostActionsTest extends TestCase
{
    /**
     * @return iterable<string, array{string, array<string, string>, array<string, string>, bool}>
     */
    public static function tokens(): iterable
    {
        yield 'valid header' => ['header', ['HTTP_X_CSRF_TOKEN' => 'good'], [], true];
        yield 'valid posted field' => ['field', [], ['_csrf_token' => 'good'], true];
        yield 'missing' => ['none', [], [], false];
        yield 'empty header' => ['empty', ['HTTP_X_CSRF_TOKEN' => ''], [], false];
        yield 'invalid header' => ['bad', ['HTTP_X_CSRF_TOKEN' => 'bad'], [], false];
        yield 'invalid posted field' => ['badfield', [], ['_csrf_token' => 'bad'], false];
    }

    private function request(array $server, array $post): Request
    {
        return Request::create('/', 'POST', $post + ['search' => 'email:x'], [], [], $server);
    }

    private function assertDenied(\Symfony\Component\HttpFoundation\Response $r): void
    {
        $this->assertSame(403, $r->getStatusCode());
        $this->assertSame('{"error":"invalid_csrf_token"}', $r->getContent());
    }

    #[DataProvider('tokens')]
    public function testSegmentRebuild(string $case, array $server, array $post, bool $valid): void
    {
        $rebuilder = $this->createMock(SegmentRebuilder::class);
        $rebuilder->expects($valid ? $this->once() : $this->never())->method('request')->with(7)->willThrowException(new \RuntimeException('past guard'));
        $c = (new \ReflectionClass(SegmentRebuildControllerCsrfDouble::class))->newInstanceWithoutConstructor();

        try {
            $r = $c->rebuildAction($this->request($server, $post), $rebuilder, 7);
        } catch (\RuntimeException $e) {
            $this->assertTrue($valid, 'guard let an invalid token through: '.$case);

            return;
        }

        $this->assertFalse($valid);
        $this->assertDenied($r);
    }

    #[DataProvider('tokens')]
    public function testCampaignRebuild(string $case, array $server, array $post, bool $valid): void
    {
        $rebuilder = $this->createMock(CampaignRebuilder::class);
        $rebuilder->expects($valid ? $this->once() : $this->never())->method('request')->with(7)->willThrowException(new \RuntimeException('past guard'));
        $c = (new \ReflectionClass(CampaignRebuildControllerCsrfDouble::class))->newInstanceWithoutConstructor();

        try {
            $r = $c->rebuildAction($this->request($server, $post), $rebuilder, 7);
        } catch (\RuntimeException $e) {
            $this->assertTrue($valid, 'guard let an invalid token through: '.$case);

            return;
        }

        $this->assertFalse($valid);
        $this->assertDenied($r);
    }

    #[DataProvider('tokens')]
    public function testBulkDelete(string $case, array $server, array $post, bool $valid): void
    {
        $deleter = $this->createMock(ContactBulkDeleter::class);
        $deleter->expects($valid ? $this->once() : $this->never())->method('deleteBatch')->with([])->willReturn(['deleted' => 1]);
        $deleter->method('hasFilters')->willReturn(true);
        $filtersForm = $this->createMock(FormInterface::class);
        $filtersForm->method('isValid')->willReturn(true);
        $form = $this->createMock(FormInterface::class);
        $form->method('get')->willReturn($filtersForm);
        $listModel = $this->createMock(ListModel::class);
        $listModel->method('createForm')->willReturn($form);
        $security = $this->createMock(CorePermissions::class);
        $security->method('isGranted')->willReturn(true);
        $c = (new \ReflectionClass(ContactBulkDeleteControllerCsrfDouble::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($c, 'security'))->setValue($c, $security);

        $r = $c->deleteAction($this->request($server, $post), $listModel, $this->createMock(FormFactoryInterface::class), $deleter);

        if ($valid) {
            $this->assertSame(200, $r->getStatusCode());
        } else {
            $this->assertDenied($r);
        }
    }

    public function testBulkDeleteWithoutPermissionStaysDeniedBeforeAnyToken(): void
    {
        $deleter = $this->createMock(ContactBulkDeleter::class);
        $deleter->expects($this->never())->method('deleteBatch');
        $security = $this->createMock(CorePermissions::class);
        $security->method('isGranted')->willReturn(false);
        $c = (new \ReflectionClass(ContactBulkDeleteControllerCsrfDouble::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($c, 'security'))->setValue($c, $security);

        $r = $c->deleteAction($this->request(['HTTP_X_CSRF_TOKEN' => 'good'], []), $this->createMock(ListModel::class), $this->createMock(FormFactoryInterface::class), $deleter);

        $this->assertSame('{"error":"access_denied"}', $r->getContent());
    }
}

class SegmentRebuildControllerCsrfDouble extends SegmentRebuildController
{
    protected function isCsrfTokenValid(string $id, #[\SensitiveParameter] ?string $token): bool
    {
        return 'mautic_ajax_post' === $id && 'good' === $token;
    }
}

class CampaignRebuildControllerCsrfDouble extends CampaignRebuildController
{
    protected function isCsrfTokenValid(string $id, #[\SensitiveParameter] ?string $token): bool
    {
        return 'mautic_ajax_post' === $id && 'good' === $token;
    }
}

class ContactBulkDeleteControllerCsrfDouble extends ContactBulkDeleteController
{
    protected function isCsrfTokenValid(string $id, #[\SensitiveParameter] ?string $token): bool
    {
        return 'mautic_ajax_post' === $id && 'good' === $token;
    }
}
