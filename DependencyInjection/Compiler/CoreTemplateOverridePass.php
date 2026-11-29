<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Puts a plugin folder first in core's "MauticCampaign" Twig namespace, so a template there wins over core's.
 * The folder holds only wrappers: each one includes core's original through "@!MauticCampaign" and changes its output.
 * The "MauticApi" folder holds a full copy of core's OAuth consent page (authorize.html.twig) with the
 * name placeholder fixed ("%name%"): core passes "name" without the percent signs, so the text shows "%App%".
 */
class CoreTemplateOverridePass implements CompilerPassInterface
{
    public const NAMESPACE = 'MauticCampaign';

    public const FOLDER = __DIR__.'/../../Resources/views/CoreOverride/MauticCampaign';

    public const API_NAMESPACE = 'MauticApi';

    public const API_FOLDER = __DIR__.'/../../Resources/views/CoreOverride/MauticApi';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }

        $container->getDefinition('twig.loader.native_filesystem')
            ->addMethodCall('prependPath', [(string) realpath(self::FOLDER), self::NAMESPACE])
            ->addMethodCall('prependPath', [(string) realpath(self::API_FOLDER), self::API_NAMESPACE]);
    }
}
