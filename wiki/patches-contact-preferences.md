# Patches: Preferences option of the contact list row menu

The three-dots menu of each row of the contact list has "Preferências". It opens core's preferences modal (channels Email and SMS on or off, frequency, preferred channel). A save keeps the user on the list. Do not break: the modal stays core's (same URL, form and save), and a save from the contact page stays core's.

## What it does

```json
{
  "button": "EventListener/ContactPreferencesButtonSubscriber.php (CoreEvents::VIEW_INJECT_CUSTOM_BUTTONS, location LOCATION_LIST_ACTIONS, route mautic_contact_index, priority 140). The attributes copy core's button of the contact page (Lead/lead.html.twig): data-toggle ajaxmodal, data-target #MauticSharedModal, href mautic_contact_action objectAction contactFrequency, the core keys mautic.lead.contact.frequency (label) and mautic.lead.lead.header.contact.frequency (header, %name% = primary identifier). No own translation key. Only for who has lead:leads:editown / editother on the contact (hasEntityAccess), like core. The item must be a Lead entity.",
  "what the modal saves": "A channel checkbox that is checked = the contact accepts the channel; unchecked = a Do Not Contact row (lead_donotcontact, reason 3 'manual') for it. Core's controller (LeadController::contactFrequencyAction) does the save.",
  "stay on the list": "EventListener/ContactPreferencesStayOnListSubscriber.php (KernelEvents::RESPONSE). Core answers a good save with closeModal + the contact PAGE as newContent. When the POST of contactFrequency has a Referer of /s/contacts or /s/contacts/{page}, the subscriber reads that list URL with a GET sub request (X-Requested-With XMLHttpRequest, same session and cookies, so the search and the page stay) and uses its JSON (newContent, route, ...) in place, with closeModal 1 and updateMainContent true. Core's JS then closes the modal and draws the list.",
  "not touched": "A save from the contact page (Referer /s/contacts/view/{id}), no Referer, a form with errors (no closeModal in its answer), the GET that opens the modal, another objectAction, a sub request, a request with no session, and a list that cannot be read (non 2xx or no newContent, a warning is logged with the URL and status): core's answer goes out as it is. The list path comes from the router (mautic_contact_index), not a fixed /s/contacts."
}
```

## Channels table and batch

- Both preferences modals (one contact: form lead_contact_frequency_rules; list header batch: form contact_channels) get a table Alterar | Preferido | Ativo | Canais | Frequência. EventListener/ContactPreferencesTableSubscriber.php + Resources/js/contact-preferences-table.js MOVE core's inputs into the new cells (core keeps posting and its handlers keep working); only Alterar and the Preferido box are new. The old table is hidden, not removed.
- Width = segment details modal (see ui-modal.md). Columns are fixed (Alterar 80, Preferido 100, Ativo 56, Canais 150); Frequência takes the rest and its row must not grow.
- Alterar: one contact = disabled and checked; batch = starts unchecked, any change in the row checks it.
- Batch: ContactChannelsBatchRouteSubscriber swaps the controller of core route mautic_channel_batch_contact_set for ContactChannelsBatchController (Service/ContactChannels/AlteredChannelsBatch.php). Core's batch writes EVERY channel (an unchecked one becomes Do Not Contact and loses its frequency); this one touches only channels with Alterar, and the preferred channel changes only when the user changes Preferido (hidden field preferred_touched; core's form always posts a preferred channel, so it is not trusted alone). Trap: chosen (period) and the date picker fire jQuery-only events, so the row listens through mQuery (change input dp.change), not only addEventListener.
- The header label (pt_BR) is "Alterar Preferências": override of mautic.lead.batch.channels in Resources/translation-overrides/pt_BR.

## Traps

- Core slides #frequency_* open and closed (slideToggle sets inline height / overflow / opacity); the table CSS neutralises it with !important, so do not remove those declarations.
- The modal answer with `closeModal` and WITHOUT `newContent` closes the modal and leaves the page as it is (Mautic.processModalContent). With `newContent` the page content is replaced. That is why the list's own JSON is used, not a bare close.
- The form's action is fixed by core (no way to pass "come back to the list" in it), so the Referer is the only signal. It is the URL of the page that made the ajax call.
- The option exists only on route mautic_contact_index. The contact tables of a segment or campaign (ContactsTableTrait) use other routes and get no button.
- Infection: the two priorities (140 and 0) and the host of the sub request URL escape on purpose. They do not change the result.

## Tests

- Tests/Unit/EventListener/ContactPreferencesButtonSubscriberTest, Tests/Unit/EventListener/ContactPreferencesStayOnListSubscriberTest.
- Browser spec scripts/5/e2e/tests/contact-preferences.spec.js: own contact, row menu, email off then on through the modal, the DNC read through the API, the list still on screen, both themes.
