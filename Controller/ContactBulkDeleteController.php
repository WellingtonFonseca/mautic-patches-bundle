<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Controller;

use Mautic\CoreBundle\Controller\CommonController;
use Mautic\CoreBundle\Factory\PageHelperFactoryInterface;
use Mautic\LeadBundle\Entity\LeadList;
use Mautic\LeadBundle\Model\ListModel;
use MauticPlugin\MauticPatchesBundle\Service\ContactBulkDelete\ContactBulkDeleter;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Delete many contacts at once: the page (the Filters tab of the segment form, the Contacts tab with the table), the table of the contacts
 * the filters match, and one batch per POST. The page script repeats the POST until nothing is left. Only for who may delete other users'
 * contacts, and a request without a filter never reaches the delete (no filter would match every contact).
 */
class ContactBulkDeleteController extends CommonController
{
    use ContactsTableTrait;
    use CsrfGuardTrait;

    /** One rule for the pages and for the menu entry. */
    public const PERMISSION = 'lead:leads:deleteother';

    private const SESSION_FILTERS = 'mautic.contactBulkDelete.filters';

    public function indexAction(Request $request, ListModel $listModel, FormFactoryInterface $formFactory): Response
    {
        if (!$this->security->isGranted(self::PERMISSION)) {
            return $this->accessDenied();
        }

        $request->getSession()->remove(self::SESSION_FILTERS);

        // The form of the segment, only for its Filters tab: it brings the fields, the prototype of a filter and the widgets (core's
        // own screen), and nothing of it is saved.
        $form = $listModel->createForm(new LeadList(), $formFactory, $this->generateUrl('mautic_patches_contact_bulk_delete'), ['csrf_protection' => false]);

        return $this->delegateView([
            'viewParameters'  => ['form' => $form->createView()],
            'contentTemplate' => '@MauticPatches/Contact/bulk_delete.html.twig',
            'passthroughVars' => [
                'activeLink'    => '#mautic_contact_index',
                'mauticContent' => 'patchesContactBulkDelete',
                'route'         => $this->generateUrl('mautic_patches_contact_bulk_delete'),
            ],
        ]);
    }

    /**
     * POST: keeps the filters of the page (the form of the Filters tab) in the session for the table, and answers how many contacts they
     * match. The table's own requests (sorting, paging) read the filters from there.
     */
    public function filtersAction(Request $request, ListModel $listModel, FormFactoryInterface $formFactory, ContactBulkDeleter $deleter): Response
    {
        $denied = $this->guard($request);

        if (null !== $denied) {
            return $denied;
        }

        $filters = $this->filtersOf($request, $listModel, $formFactory);

        if (null === $filters) {
            return new JsonResponse(['error' => 'invalid_filters'], Response::HTTP_BAD_REQUEST);
        }

        $request->getSession()->set(self::SESSION_FILTERS, $filters);

        return new JsonResponse(['filters' => count($filters), 'total' => $deleter->count($filters)]);
    }

    /**
     * The contacts the filters match as the contact list table (see ContactsTableTrait), what "Excluir" will delete. The filters are the ones
     * of the last filtersAction.
     *
     * The route has an `objectId` (always 0) because the table's pagination builds its links from it; this action does not need it.
     *
     * @param int|string $page
     */
    public function contactsAction(Request $request, PageHelperFactoryInterface $pageHelperFactory, ContactBulkDeleter $deleter, $page = 1): Response
    {
        $filters = (array) $request->getSession()->get(self::SESSION_FILTERS, []);

        return $this->contactsTable($request, $pageHelperFactory, [
            'entityId'       => 0,
            'page'           => (int) $page,
            'sessionVar'     => 'contactBulkDelete',
            'route'          => 'mautic_patches_contact_bulk_delete_contacts',
            'container'      => '#contact-bulk-delete-result',
            'permission'     => self::PERMISSION,
            'orderBy'        => 'l.id',
            'orderByDir'     => 'ASC',
            'ids'            => static fn (int $start, int $limit, string $orderBy, string $orderByDir): array => $deleter->page($filters, $start, $limit, $orderBy, $orderByDir),
            'idsSql'         => static fn (): string => $deleter->idsSql($filters),
            'toolbarActions' => $this->renderView('@MauticPatches/Contact/bulk_delete_button.html.twig'),
        ]);
    }

    public function deleteAction(Request $request, ListModel $listModel, FormFactoryInterface $formFactory, ContactBulkDeleter $deleter): Response
    {
        $denied = $this->guard($request);

        if (null !== $denied) {
            return $denied;
        }

        $filters = $this->filtersOf($request, $listModel, $formFactory);

        if (null === $filters) {
            return new JsonResponse(['error' => 'invalid_filters'], Response::HTTP_BAD_REQUEST);
        }

        if (!$deleter->hasFilters($filters)) {
            return new JsonResponse(['error' => 'no_filter'], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($deleter->deleteBatch($filters));
    }

    private function guard(Request $request): ?Response
    {
        if (!$this->security->isGranted(self::PERMISSION)) {
            return new JsonResponse(['error' => 'access_denied'], Response::HTTP_FORBIDDEN);
        }

        return $this->csrfDenied($request);
    }

    /**
     * The filters the form of the Filters tab posted (leadlist[filters][n][...]), read as core reads them to save a segment (the form's
     * own transformers), without saving anything.
     *
     * @return array<int, array<string, mixed>>|null null when the form does not accept the filters (an incomplete or invalid row)
     */
    private function filtersOf(Request $request, ListModel $listModel, FormFactoryInterface $formFactory): ?array
    {
        $segment = new LeadList();
        $form    = $listModel->createForm($segment, $formFactory, null, ['csrf_protection' => false]);
        $data    = $request->request->all('leadlist');
        $form->submit(['filters' => $data['filters'] ?? []], false);

        // only the filters count: the other fields of the segment form (name...) are not posted here
        if (!$form->get('filters')->isValid()) {
            return null;
        }

        return array_values($segment->getFilters());
    }
}
