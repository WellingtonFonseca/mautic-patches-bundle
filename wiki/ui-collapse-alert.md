categoria: ui
regras:
- The collapsible auto-close alert is opt-in: markup `.alert.alert-info.mp-collapse-alert > .mp-ca-text + .mp-ca-bar`. Own CSS/JS (Assets/css/collapse-alert.css, Assets/js/collapse-alert.js, `window.mpCollapseAlert.init(root)`), loaded by BadgeAssetsSubscriber. Core's alert is never changed.
- Closed size is fixed at 55x50 px (Wellington decision). Open width = its column; open height is measured from the text and re-measured on window or column resize: no other fixed sizes.
- Behaviour: click opens, auto-closes after 2s, mouse over keeps it open (bar full), mouse out counts 2s again, click closes at once.
- Colors and icon come from Mautic alert classes (info / warning / danger, dark theme included).
- The script can be injected twice (segment page + ajax navigation): `init` is safe to repeat and wires an alert once.
- Alerts that arrive later (ajax tabs, modal bodies set with innerHTML, where inline scripts do not run) are wired automatically by a MutationObserver in collapse-alert.js; no manual `init` call needed. Re-measured on `shown.bs.modal` too.
