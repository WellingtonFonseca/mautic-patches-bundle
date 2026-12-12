<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Form\Type;

use MauticPlugin\MauticPatchesBundle\Form\Type\ContactFieldsCriterionType;
use MauticPlugin\MauticPatchesBundle\Service\ContactFields\ContactFieldsCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:contacts')]
#[Group('area:campaign')]
#[Group('risk:FLUXO')]
class ContactFieldsCriterionTypeTest extends TestCase
{
    /**
     * @param array<string, string> $submitted
     */
    private function submit(array $submitted): \Symfony\Component\Form\FormInterface
    {
        $catalog = $this->createMock(ContactFieldsCatalog::class);
        $catalog->method('fields')->willReturn([
            'email' => ['label' => 'Email', 'object' => 'lead', 'type' => 'email', 'options' => [], 'operators' => ['eq' => 'equals', 'like' => 'contains']],
            'score' => ['label' => 'Score', 'object' => 'lead', 'type' => 'number', 'options' => [], 'operators' => ['gt' => 'greater', 'lt' => 'less']],
        ]);
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $k): string => $k);

        $form = Forms::createFormFactoryBuilder()
            ->addType(new ContactFieldsCriterionType($catalog, $translator))->getFormFactory()
            ->create(ContactFieldsCriterionType::class, null, ['data' => []]);
        $form->submit($submitted);

        return $form;
    }

    public function testOperatorOfTheChosenFieldIsAccepted(): void
    {
        $form = $this->submit(['field' => 'score', 'operator' => 'gt', 'value' => '5']);

        $this->assertCount(0, $form->get('operator')->getErrors());
        $this->assertSame('gt', $form->getData()['operator']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function foreignOperators(): iterable
    {
        yield 'operator of another field' => ['score', 'like'];
        yield 'unknown operator' => ['email', 'DROP'];
        yield 'empty operator' => ['email', ''];
    }

    #[DataProvider('foreignOperators')]
    public function testOperatorOutsideTheChosenFieldIsRejected(string $field, string $operator): void
    {
        $form = $this->submit(['field' => $field, 'operator' => $operator, 'value' => 'x']);

        $this->assertGreaterThan(0, count($form->get('operator')->getErrors()));
        $this->assertSame('mautic.patches.condition.contact_fields.operator_invalid', $form->get('operator')->getErrors()[0]->getMessage());
    }
}
