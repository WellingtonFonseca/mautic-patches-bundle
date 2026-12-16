# Patches: bulk delete of contacts

The "Excluir em lote" page of the contact list: two tabs. Filters = the segment filter UI (the segment form, never saved). Contacts = the contact list table of what the filters match, a count, a red Excluir button and a delete that runs in batches. A wrong import can leave thousands of contacts; the list deletes 200 at a time. No filter matches every contact, so it must never be counted or deleted.

## What it does

```json
{
  "entry": "The gear (page actions) of /s/contacts has a red 'Excluir em lote' item (EventListener/ContactBulkDeleteButtonSubscriber.php, class `danger`, priority -100, plain ajax link). It opens GET /s/contacts-bulk-delete.",
  "permission": "lead:leads:deleteother (ContactBulkDeleteController::PERMISSION), one rule for the page, the endpoints and the menu item. A JSON endpoint answers 403 without it.",
  "page": "indexAction builds core's segment form (ListModel::createForm, name `leadlist`, csrf off) only for its Filters tab. Resources/views/Contact/bulk_delete.html.twig holds the markup and texts (data- attributes); Resources/js/contact-bulk-delete.js is the behavior, injected by ContactBulkDeleteScriptSubscriber. patchesContactBulkDeleteOnLoad calls core's Mautic.leadlistOnLoad (the segment tab start); SegmentFilterUiSubscriber also runs on this route (BULK_DELETE_ROUTE) so the segment filter UI assets load. contactBulkDeleteContactsOnLoad runs after EVERY load of the table.",
  "endpoints": {
    "POST /s/contacts-bulk-delete/filters": "Reads the posted leadlist[filters] through the segment form (filtersOf: the form's own transformers, nothing saved), keeps them in the session (mautic.contactBulkDelete.filters) for the table's sorting and paging, answers {filters, total}. Invalid rows: 400 invalid_filters. Needs the CSRF token.",
    "GET /s/contacts-bulk-delete/{objectId}/contacts/{page}": "The table of the contacts the session filters match (objectId is always 0). Search of the bar = filters AND search, narrowed in SQL (ContactBulkDeleter::idsSql as a subquery). A role without the permission gets an empty table.",
    "POST /s/contacts-bulk-delete/batch": "Posts the filters again (never reads the session), deletes up to 200 and answers {deleted, done}. done = the batch was not full. No filter: 400 no_filter; invalid: 400 invalid_filters. Needs the X-CSRF-Token header (or _csrf_token): else 403."
  },
  "service": "Service/ContactBulkDelete/ContactBulkDeleter: hasFilters, count, page, idsSql, deleteBatch. Contacts are found with core's segment query (ContactSegmentFilterFactory + ContactSegmentQueryBuilder, segment id 0, nothing saved), minus anonymous visitors (l.date_identified IS NOT NULL). No filter: count 0, empty page/SQL, deleteBatch throws InvalidArgumentException (second layer after the controller's 400). Deletes with LeadModel::deleteEntities (events dispatched); deleted ones leave the result, so every batch reads from 0. BATCH_SIZE is 200.",
  "table": "ContactsTableTrait with spec keys `ids` (callable start, limit, orderBy, orderByDir -> {ids, count}) and `idsSql`: the page is cut and ordered by the database, then read by id. Only a column l.xxx sorts; else l.id. Details of the trait: wiki/patches-contact-screens.md."
}
```

## The flow

```json
{
  "count": "Opening the Contacts tab (shown.bs.tab) posts the filters, then loads the table. The total of the FILTERS shows in one alert slot above the tabs (red; info when none). The search of the table only narrows the rows; the button and the count are always the filters'. No filter: info alert, no table, nothing counted.",
  "stale": "Leaving the tab or a new count bumps `sequence`; an older answer drops itself. `counted` is true only after the table answered for the filters now in the form: the only case the delete may run.",
  "delete button": "The red Excluir button is the table bar's `list_actions` (toolbarActions), part of the table's first load: it comes back off at every load; onTable turns it on when counted.",
  "confirmation": "Core's Mautic.showConfirmation, plus a box where the word of the language (EXCLUIR, DELETE) must be typed before #confirm turns on; Enter confirms. Footer comes from confirmation-footer.js.",
  "progress": "On confirm the form is hidden and the progress shows 'N de M excluídos'. The script returns to the Filters tab and posts batches until `done` (runBatches).",
  "end": "Form back, green result in the alert slot (and core's toast). A failed batch: red alert with how many were deleted; the user checks the filters and repeats."
}
```

## Traps

- Core's `.alert` sets its own `display`, which wins over the `hidden` attribute. A hidden alert stays on screen. The page has `#contact-bulk-delete-banner[hidden]{display:none!important}`.
- Padrão: [ui-modal.md](ui-modal.md) (core copies `.bottom-form-buttons` into the footer and hides the original): that is why the page does not use a modal and why a button in the table is found by id at use time.
- The delete posts the filters of the form, never the session and never the search of the table.
- No filter matches every contact. The filters endpoint (count 0), the batch endpoint (400), the service (exception) and the button (off without a counted filter) refuse it.
- The total of the progress is read once (when the table answered). Contacts that match later are deleted too, so `deleted` can pass the total.
- A batch does not count the whole search (that cost one COUNT per 200 contacts). `done` comes from the batch being short; with an exact multiple of 200 the last request deletes 0 and ends the loop.
- The controller extends CommonController: the trait needs only `security`, `translator`, `user`, `getModel`, `delegateView` and `setListFilters`.
- A contact that fails to delete stops the batch with an error; the next try starts from what is left.

## Tests

```json
{
  "unit": "Tests/Unit/Service/ContactBulkDelete/ContactBulkDeleterTest.php (batch done / not done / none, no filter never reaches the model), Tests/Unit/EventListener/ContactBulkDeleteButtonSubscriberTest.php, ContactBulkDeleteScriptSubscriberTest.php.",
  "node": "Tests/js/contact-bulk-delete.test.js: fill, foundText, percent, wordMatches, runBatches (the loop of batches: progress, done, a failure). The glue with the page is covered by the browser spec.",
  "live": "scripts/5/test-contacts-bulk-delete-access.sh: the 403 of a role without lead:leads:deleteother on the page and the batch; the table brings no total and no rows for a role without the permission; the 400 of an empty or blank search on the batch; the batch without the CSRF token deletes nothing; the real delete. Makes its own contacts and roles.",
  "browser": "scripts/5/e2e/tests/contact-bulk-delete.spec.js: the page, the bar as the search (total, alerts, button), the progress (the server's answers are faked, nothing is deleted), the answer of an older text (held) never wins, no delete without a counted search, the typed word, the real delete of 5 contacts, anonymous visitors, more than one batch (450 contacts, three requests: skipped in test-e2e, it runs ALONE as scripts/5/test-contacts-bulk-delete-volume.sh in the `first` lane, because a segment rebuild of another test meets a contact deleted a moment before and fails on a foreign key), the empty search, the gear item (red on hover, both themes). The tests that use the 5 contacts of beforeAll come BEFORE the one that deletes them.",
  "shared table": "A change to ContactsTableTrait or contacts_table.html.twig also runs scripts/5/test-contacts-tables.sh and campaign-steps-tab.spec.js."
}
```
