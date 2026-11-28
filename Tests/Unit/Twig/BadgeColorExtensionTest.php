<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Twig;

use MauticPlugin\MauticPatchesBundle\Twig\BadgeColorExtension;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[Group('area:appearance')]
#[Group('risk:UI')]
class BadgeColorExtensionTest extends TestCase
{
    private function render(string $template, array $vars = []): string
    {
        $twig = new Environment(new ArrayLoader(['t' => $template]));
        $twig->addExtension(new BadgeColorExtension());

        return $twig->render('t', $vars);
    }

    public function testTheFilterTurnsAMeaningIntoItsBadgeClass(): void
    {
        $this->assertSame('mp-badge badge-green', $this->render('mp-badge {{ s|badge_color }}', ['s' => 'production']));
        $this->assertSame('badge-purple', $this->render('{{ "test"|badge_color }}'));
    }

    public function testAnUnknownMeaningIsGray(): void
    {
        $this->assertSame('badge-gray', $this->render('{{ s|badge_color }}', ['s' => 'whatever']));
    }

    public function testTheFilterIsTheOnlyOneTheExtensionAdds(): void
    {
        $names = array_map(static fn ($f) => $f->getName(), (new BadgeColorExtension())->getFilters());
        $this->assertSame(['badge_color'], $names);
    }
}
