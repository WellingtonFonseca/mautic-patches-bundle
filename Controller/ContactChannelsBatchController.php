<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Controller;

use Mautic\CoreBundle\Controller\CommonController;
use MauticPlugin\MauticPatchesBundle\Service\ContactChannels\AlteredChannelsBatch;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Replaces core's batch of the contact list header "Alterar canais" (ChannelBundle BatchContactController::setAction, see
 * ContactChannelsBatchRouteSubscriber): same form, same answer, but only the channels with Alterar checked are changed.
 */
class ContactChannelsBatchController extends CommonController
{
    public function setAction(Request $request, AlteredChannelsBatch $batch): JsonResponse
    {
        $params = $request->get('contact_channels', []);
        $ids    = empty($params['ids']) ? [] : json_decode((string) $params['ids']);

        if ($ids && is_array($ids)) {
            $this->addFlashMessage('mautic.lead.batch_leads_affected', ['%count%' => $batch->update($ids, $params)]);
        } else {
            $this->addFlashMessage('mautic.core.error.ids.missing');
        }

        return new JsonResponse([
            'closeModal' => true,
            'flashes'    => $this->getFlashContent(),
        ]);
    }
}
