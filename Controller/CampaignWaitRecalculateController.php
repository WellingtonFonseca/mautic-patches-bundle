<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Controller;

use Mautic\CampaignBundle\Entity\Event;
use Mautic\CoreBundle\Controller\CommonController;
use MauticPlugin\MauticPatchesBundle\Service\CampaignEditPermission;
use MauticPlugin\MauticPatchesBundle\Service\RelativeWait\RelativeWaitRecalculator;
use MauticPlugin\MauticPatchesBundle\Service\Wait\WaitTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The two endpoints of the "Recalculate dates" box of a Wait step ("Etapas" tab of the campaign page):
 *  - GET  /s/campaign-wait/{eventId}/recalculate/simulate: what the current rule would do to the contacts that wait (reads only);
 *  - POST /s/campaign-wait/{eventId}/recalculate/apply:    writes those dates.
 * The simulation has the access rule of the campaign page (view the campaign); applying needs the campaign's edit permission. Only a Wait
 * step (patches.wait_relative) has this: any other event is a 404.
 */
class CampaignWaitRecalculateController extends CommonController
{
    use CampaignEventAccessTrait;
    use CsrfGuardTrait;

    public function simulateAction(RelativeWaitRecalculator $recalculator, CampaignEditPermission $editPermission, int $eventId): Response
    {
        $event = $this->waitEventOrDeny($eventId);

        if ($event instanceof Response) {
            return $event;
        }

        $summary = $recalculator->plan($event)['summary'];

        return new JsonResponse([
            'eventId'  => $eventId,
            'summary'  => $summary,
            'canApply' => $editPermission->allows($event->getCampaign()) && 0 === ($summary['pending'] ?? 0) && $summary['changed'] + $summary['leaving_now'] > 0,
        ]);
    }

    public function applyAction(Request $request, RelativeWaitRecalculator $recalculator, CampaignEditPermission $editPermission, int $eventId): Response
    {
        $denied = $this->csrfDenied($request);

        if (null !== $denied) {
            return $denied;
        }

        $event = $this->waitEventOrDeny($eventId);

        if ($event instanceof Response) {
            return $event;
        }

        if (!$editPermission->allows($event->getCampaign())) {
            return $this->accessDenied();
        }

        $plan = $recalculator->plan($event);

        // more waiting logs than one web run handles: a partial apply would restart at the first ones every time; the CLI does it all
        if (($plan['summary']['pending'] ?? 0) > 0) {
            return new JsonResponse(['applied' => 0, 'eventId' => $eventId, 'summary' => $plan['summary']], Response::HTTP_CONFLICT);
        }

        return new JsonResponse(['applied' => $recalculator->apply($plan), 'summary' => $plan['summary']]);
    }

    private function waitEventOrDeny(int $eventId): Event|Response
    {
        $event = $this->eventOrDeny($eventId);

        if ($event instanceof Event && !WaitTypes::isWait($event)) {
            return $this->notFound();
        }

        return $event;
    }
}
