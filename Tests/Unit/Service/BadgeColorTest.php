<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service;

use MauticPlugin\MauticPatchesBundle\Service\BadgeColor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class BadgeColorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function meanings(): iterable
    {
        yield 'production is green' => ['production', 'green'];
        yield 'failed is red' => ['failed', 'red'];
        yield 'unpublished is red' => ['unpublished', 'red'];
        yield 'paused is orange' => ['paused', 'orange'];
        yield 'test is purple, not a color of its own name' => ['test', 'purple'];
        yield 'translation stays the common blue' => ['translation', 'blue'];
        yield 'emailtype is teal' => ['emailtype', 'teal'];
        yield 'locked is gray' => ['locked', 'gray'];
        yield 'draft is cool-gray' => ['draft', 'cool-gray'];
        yield 'unknown falls back to gray' => ['never-heard-of', 'gray'];
        yield 'empty falls back to gray' => ['', 'gray'];
        yield 'the lookup is exact' => ['Production', 'gray'];
    }

    #[DataProvider('meanings')]
    public function testOfGivesTheColorOfTheMeaning(string $meaning, string $color): void
    {
        $this->assertSame($color, BadgeColor::of($meaning));
    }

    #[DataProvider('meanings')]
    public function testCssClassIsTheColorWithTheBadgePrefix(string $meaning, string $color): void
    {
        $this->assertSame('badge-'.$color, BadgeColor::cssClass($meaning));
    }

    public function testTheMapIsTheSameAsTheOneOfTheScriptsTwin(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 3).'/Assets/js/badge-color.js');
        $this->assertSame(1, preg_match('/var MAP = \{(.*?)\n    \};/s', $js, $block), 'the MAP block of badge-color.js');

        $fromJs = [];
        preg_match_all("/'?([a-z-]+)'?: \[([^\]]*)\]/", $block[1], $rows, PREG_SET_ORDER);
        foreach ($rows as $row) {
            foreach (explode(',', $row[2]) as $meaning) {
                $fromJs[trim($meaning, " '")] = $row[1];
            }
        }

        $this->assertGreaterThan(30, count($fromJs));
        foreach ($fromJs as $meaning => $color) {
            $this->assertSame($color, BadgeColor::of((string) $meaning), 'the meaning "'.$meaning.'" differs between the PHP and the JS map');
        }
    }
}
