<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Form\Type;

use MauticPlugin\MauticPatchesBundle\Form\Type\RelativeWaitType;
use MauticPlugin\MauticPatchesBundle\Service\RelativeWait\RelativeWaitFieldCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Validation;

#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:FLUXO')]
class RelativeWaitTypeTest extends TestCase
{
    /**
     * @param array<string, mixed> $submitted
     */
    private function submit(array $submitted): FormInterface
    {
        $catalog = $this->createMock(RelativeWaitFieldCatalog::class);
        $catalog->method('choices')->willReturn(['Attribution Date' => 'contact:attribution_date']);
        $form = Forms::createFormFactoryBuilder()
            ->addExtension(new \Symfony\Component\Form\Extension\Validator\ValidatorExtension(Validation::createValidator()))
            ->addType(new RelativeWaitType($catalog))->getFormFactory()
            ->create(RelativeWaitType::class, null, ['data' => []]);
        $form->submit($submitted);

        return $form;
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge(['dateField' => 'contact:attribution_date', 'amount' => '8', 'unit' => 'd', 'direction' => 'before'], $override);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function offsetDirections(): iterable
    {
        yield 'before' => ['before'];
        yield 'after' => ['after'];
    }

    #[DataProvider('offsetDirections')]
    public function testANegativeAmountIsRefused(string $direction): void
    {
        $form = $this->submit($this->data(['amount' => '-3', 'direction' => $direction]));

        $this->assertFalse($form->isValid());
        $this->assertSame('mautic.patches.wait_relative.amount.negative', $form->get('amount')->getErrors()[0]->getMessage());
    }

    #[DataProvider('offsetDirections')]
    public function testZeroIsRefusedForBeforeAndAfter(string $direction): void
    {
        $this->assertFalse($this->submit($this->data(['amount' => '0', 'direction' => $direction]))->isValid());
    }

    #[DataProvider('offsetDirections')]
    public function testAPositiveAmountIsAccepted(string $direction): void
    {
        $form = $this->submit($this->data(['direction' => $direction]));

        $this->assertTrue($form->isValid());
        $this->assertSame(8, $form->get('amount')->getData());
    }

    public function testOnAcceptsTheDateWithoutAnAmount(): void
    {
        $form = $this->submit($this->data(['direction' => 'on', 'amount' => '']));

        $this->assertTrue($form->isValid());
        $this->assertSame('on', $form->get('direction')->getData());
    }

    public function testOnIsNotBlockedByAHiddenNegativeAmount(): void
    {
        $this->assertTrue($this->submit($this->data(['direction' => 'on', 'amount' => '-4']))->isValid());
    }

    public function testAnUnknownDirectionIsRefused(): void
    {
        $this->assertFalse($this->submit($this->data(['direction' => 'during']))->isValid());
    }
}
