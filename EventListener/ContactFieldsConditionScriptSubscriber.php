<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\Service\RelativeDateKeywords;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Puts the script of the rows of the campaign condition "Contact fields" (Resources/js/contact-fields-condition.js) on the
 * page: the form of the condition is loaded by ajax into the campaign builder, and its widget calls
 * mauticPatchesContactFields.init() when it arrives.
 *
 * It also carries the date value builder shared with the segment filters (date-value-builder.js).
 *
 * Injected the same way as the other page scripts (CoreEvents::VIEW_INJECT_CUSTOM_CONTENT on 'page.header.left').
 */
class ContactFieldsConditionScriptSubscriber implements EventSubscriberInterface
{
    public function __construct(private ?TranslatorInterface $translator = null)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT => 'injectViewCustomContent',
        ];
    }

    public function injectViewCustomContent(CustomContentEvent $customContentEvent): void
    {
        if ('page.header.left' !== $customContentEvent->getContext()) {
            return;
        }

        $js = __DIR__.'/../Resources/js/';

        $customContentEvent->addContent(
            '<style>'.RelativeDateKeywords::STYLE.'</style><script>'.file_get_contents($js.'date-value-builder.js').file_get_contents($js.'contact-fields-condition.js')
            .';mauticPatchesContactFieldsApi.install(mQuery,'.RelativeDateKeywords::json($this->translator).');</script>'
        );
    }
}
