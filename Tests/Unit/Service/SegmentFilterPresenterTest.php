<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service;

use MauticPlugin\MauticPatchesBundle\Service\SegmentFilterPresenter;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:segment')]
#[Group('risk:FLUXO')]
#[Group('risk:UI')]
class SegmentFilterPresenterTest extends TestCase
{
    private const CHOICES = [
        'lead' => [
            'email' => ['label' => 'Email', 'operators' => ['é igual a' => '=', 'está vazio' => 'empty']],
            'estado' => ['label' => 'Estado', 'operators' => ['inclui' => 'in'], 'properties' => ['list' => ['sp' => 'São Paulo', 'rj' => 'Rio de Janeiro']]],
            'nivel' => ['label' => 'Nível', 'operators' => ['é igual a' => '='], 'properties' => ['list' => [['value' => '1', 'label' => 'Básico']]]],
        ],
        'custom_object' => [
            'cmf_13' => ['label' => 'disciplinas : fim', 'operators' => ['menor que' => 'lt']],
        ],
    ];

    private function presenter(): SegmentFilterPresenter
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(fn (string $key): string => 'T('.$key.')');

        return new SegmentFilterPresenter($translator);
    }

    public function testWritesFieldOperatorAndValue(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '=', 'properties' => ['filter' => 'a@b.com']],
        ], self::CHOICES);

        $this->assertSame([['glue' => 'and', 'object' => 'lead', 'field' => 'Email', 'operator' => 'é igual a', 'value' => 'a@b.com', 'values' => []]], $rows);
    }

    public function testNoValueForEmptyOperators(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => 'empty', 'properties' => ['filter' => 'ignored']],
        ], self::CHOICES);

        $this->assertSame('', $rows[0]['value']);
        $this->assertSame('está vazio', $rows[0]['operator']);
    }

    public function testListValuesAreWrittenAsTheirLabels(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'estado', 'operator' => 'in', 'properties' => ['filter' => ['sp', 'rj']]],
            ['glue' => 'or', 'object' => 'lead', 'field' => 'nivel', 'operator' => '=', 'properties' => ['filter' => '1']],
        ], self::CHOICES);

        $this->assertSame('São Paulo, Rio de Janeiro', $rows[0]['value']);
        $this->assertSame('Básico', $rows[1]['value']);
        $this->assertSame('or', $rows[1]['glue']);
    }

    public function testRelativeDatesAreTranslated(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'custom_object', 'field' => 'cmf_13', 'operator' => 'lt', 'properties' => ['filter' => 'today']],
        ], self::CHOICES);

        $this->assertSame('disciplinas : fim', $rows[0]['field']);
        $this->assertSame('menor que', $rows[0]['operator']);
        $this->assertSame('T(mautic.lead.list.today)', $rows[0]['value']);
    }

    public function testDisplayWinsOverTheStoredValue(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '=', 'display' => 'Fulano', 'properties' => ['filter' => '10']],
        ], self::CHOICES);

        $this->assertSame('Fulano', $rows[0]['value']);
    }

    public function testUnknownFieldAndOperatorShowTheirAlias(): void
    {
        $rows = $this->presenter()->present([
            ['object' => 'lead', 'field' => 'gone', 'operator' => 'zzz', 'filter' => 'x'],
        ], self::CHOICES);

        $this->assertSame([['glue' => 'and', 'object' => 'lead', 'field' => 'gone', 'operator' => 'zzz', 'value' => 'x', 'values' => []]], $rows);
    }

    public function testRowKeepsTheObjectOwnerOfTheField(): void
    {
        // Arrange
        $filters = [
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '=', 'properties' => ['filter' => 'a@b.com']],
            ['glue' => 'and', 'object' => 'custom_object', 'field' => 'cmf_13', 'operator' => 'lt', 'properties' => ['filter' => 'today']],
        ];

        // Act
        $rows = $this->presenter()->present($filters, self::CHOICES);

        // Assert
        $this->assertSame(['lead', 'custom_object'], array_column($rows, 'object'));
    }

    public function testNoFiltersNoRows(): void
    {
        $this->assertSame([], $this->presenter()->present([], self::CHOICES));
    }

    public function testIncludingWithSeveralValuesGivesOneEntryPerValue(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'custom_object', 'field' => 'cmf_14', 'operator' => 'in', 'properties' => ['filter' => 'Disciplina 01.1 (C)|Disciplina 01.2 (F)|teste']],
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '!in', 'properties' => ['filter' => 'a@b.com|c@d.com']],
        ], self::CHOICES);

        $this->assertSame(['Disciplina 01.1 (C)', 'Disciplina 01.2 (F)', 'teste'], $rows[0]['values']);
        $this->assertSame(['a@b.com', 'c@d.com'], $rows[1]['values']);
        $this->assertSame('Disciplina 01.1 (C)|Disciplina 01.2 (F)|teste', $rows[0]['value'], 'the text stays as it was');
    }

    public function testEmptyPartsAndRepeatsAreDroppedAndSpacesTrimmed(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => 'in', 'properties' => ['filter' => ' A ||B|A| ']],
        ], self::CHOICES);

        $this->assertSame(['A', 'B'], $rows[0]['values']);
    }

    public function testAListOfOptionsGivesOneEntryPerLabel(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'estado', 'operator' => 'in', 'properties' => ['filter' => ['sp', 'rj']]],
        ], self::CHOICES);

        $this->assertSame(['São Paulo', 'Rio de Janeiro'], $rows[0]['values']);
    }

    public function testTextValuesOfAnIncludingOnAListAreWrittenAsTheirLabels(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'estado', 'operator' => 'in', 'properties' => ['filter' => 'sp|rj']],
        ], self::CHOICES);

        $this->assertSame(['São Paulo', 'Rio de Janeiro'], $rows[0]['values']);
    }

    public function testOtherOperatorsHaveNoEntries(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '=', 'properties' => ['filter' => 'a|b']],
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => 'regexp', 'properties' => ['filter' => '^(a|b)$']],
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => 'empty', 'properties' => ['filter' => 'a|b']],
        ], self::CHOICES);

        $this->assertSame([], $rows[0]['values'], 'a | in an equals is part of the text');
        $this->assertSame([], $rows[1]['values'], 'a | in a regexp is part of the expression');
        $this->assertSame([], $rows[2]['values']);
    }

    public function testADisplayedValueIsNotSplit(): void
    {
        $rows = $this->presenter()->present([
            ['glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => 'in', 'display' => 'Maria | João', 'properties' => ['filter' => '1|2']],
        ], self::CHOICES);

        $this->assertSame([], $rows[0]['values']);
        $this->assertSame('Maria | João', $rows[0]['value']);
    }

    public function testWhenTheStoredValueAndTheDisplayAreInBothPlacesThePropertiesWinForTheValueAndTheTopLevelForTheDisplay(): void
    {
        $both = [
            'glue' => 'and', 'object' => 'lead', 'field' => 'email', 'operator' => '=',
            'filter' => 'top-value', 'properties' => ['filter' => 'properties-value'],
        ];
        $rows = $this->presenter()->present([$both], self::CHOICES);
        $this->assertSame('properties-value', $rows[0]['value']);

        $withDisplay = $both + ['display' => 'top-display'];
        $withDisplay['properties']['display'] = 'properties-display';
        $this->assertSame('top-display', $this->presenter()->present([$withDisplay], self::CHOICES)[0]['value']);

        $including = ['operator' => 'in', 'field' => 'estado'] + $both;
        $including['filter'] = 'rj';
        $including['properties']['filter'] = 'sp';
        $this->assertSame(['São Paulo'], $this->presenter()->present([$including], self::CHOICES)[0]['values']);

        $including['display'] = 'top-display';
        $including['properties']['display'] = '';
        $this->assertSame([], $this->presenter()->present([$including], self::CHOICES)[0]['values'], 'the top-level display decides');
    }

    public function testAnOptionOfAListWithoutValueAndLabelIsSkipped(): void
    {
        $choices = ['lead' => ['nivel' => ['label' => 'Nível', 'operators' => [], 'properties' => ['list' => [['foo' => 1], ['value' => '1', 'label' => 'Básico']]]]]];
        $rows    = $this->presenter()->present([['object' => 'lead', 'field' => 'nivel', 'operator' => '=', 'properties' => ['filter' => '1']]], $choices);

        $this->assertSame('Básico', $rows[0]['value']);
    }

    public function testAnIncludingFilterWithTheValueOnlyAtTheTopLevelStillGivesItsEntries(): void
    {
        $rows = $this->presenter()->present([['object' => 'lead', 'field' => 'estado', 'operator' => 'in', 'filter' => 'sp|rj']], self::CHOICES);

        $this->assertSame(['São Paulo', 'Rio de Janeiro'], $rows[0]['values']);
    }
}
