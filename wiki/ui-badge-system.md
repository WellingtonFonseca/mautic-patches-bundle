categoria: ui
regras:
- Every badge is `mp-badge` + a color by NAME (`badge-green|red|orange|blue|purple|teal|gray|cool-gray`). Never name a class by meaning (a test badge is `badge-purple`, not `badge-test`). The old `patches-badge*` classes are gone.
- Meaning -> color has ONE map: `Service/BadgeColor.php` (Twig filter `|badge_color`) and its twin `Assets/js/badge-color.js` (`mpBadgeColor`). Keep both in step (a PHP/JS parity test guards it). An unknown meaning is gray.
- Shape: `badge-icon` + `badge-sm|md|lg`; the word is `badge-text`; `badge-left` opens to the left; `badge-soft` is the translucent variant; `badge-empty` is a zero counter.
- Motion: `badge-pulse` (working) and `badge-ping`. `--badge-motion` is 50ms in every plugin (CSS and the JS fallback); there is NO reduced-motion rule on purpose (Wellington). After changing the plugin CSS run `mautic:assets:generate` (app.css bundles badges.css). Spin is core's `ri-spin` only.
- The CSS (`Assets/css/badges.css`) is loaded on every admin page by `BadgeAssetsSubscriber`. Each plugin keeps its own copy (each works alone); `scripts/check-badges.py` compares the copies.
- TRAP: `mpBadgeColor` looks up a plain object, so `mpBadgeColor('constructor')` returns a function. Harmless for real data; do not pass user text.
