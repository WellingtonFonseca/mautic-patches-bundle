<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The CSRF rule of every state-changing POST of this plugin, in one place: the request must carry core's ajax token
 * (header X-CSRF-Token, which core's ajax calls send, or a posted `_csrf_token` field). Core checks it only for ajax requests, so a plain
 * cross-site form POST would pass without this. Needs a core controller (isCsrfTokenValid).
 */
trait CsrfGuardTrait
{
    private const CSRF_TOKEN_ID = 'mautic_ajax_post';

    /**
     * Null when the token is valid, else the 403 to send back.
     */
    private function csrfDenied(Request $request): ?Response
    {
        $token = (string) ($request->headers->get('X-CSRF-Token') ?? $request->request->get('_csrf_token', ''));

        if ('' !== $token && $this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $token)) {
            return null;
        }

        return new JsonResponse(['error' => 'invalid_csrf_token'], Response::HTTP_FORBIDDEN);
    }
}
