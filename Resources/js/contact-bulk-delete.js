/*
 * The page "Excluir em lote" of the contact list (ContactBulkDeleteController, Resources/views/Contact/bulk_delete.html.twig holds the
 * markup and the texts as data- attributes). Two tabs: Filtros, the filters of a segment (the form of core's segment screen, drawn by
 * segment-filter-ui.js; nothing is saved), and Contatos, the contact list table of the contacts the filters match. Opening Contatos sends the
 * filters to the server (kept in the session for the table's sorting and paging), which answers their total, and loads the table. The
 * search of the table only narrows what is shown (filters AND search); the red Excluir button and its count are always the filters'. The delete posts the filters, one batch at a time until the server says it is
 * done, behind core's confirmation modal with a box for the word of the language.
 *
 * The first part is plain functions (tested with node: Tests/js/contact-bulk-delete.test.js); `install` is the glue with the page, covered
 * by the browser spec (scripts/<version>/e2e/tests/contact-bulk-delete.spec.js).
 */
(function (root) {
    'use strict';

    function fill(text, vars) {
        Object.keys(vars).forEach(function (key) { text = text.replace('%' + key + '%', vars[key]); });

        return text;
    }

    /** texts: {none, one, many}; many has %count%. */
    function foundText(texts, count) {
        if (count === 0) { return texts.none; }

        return count === 1 ? texts.one : fill(texts.many, {count: count});
    }

    /** The percent of the bar: capped at 100, because contacts that match later are deleted too and `done` can pass the total. */
    function percent(done, total) {
        return total > 0 ? Math.min(100, Math.round(done / total * 100)) : 100;
    }

    /** The word of the language, case and the spaces at the ends ignored. */
    function wordMatches(typed, word) {
        return typed.trim().toUpperCase() === word.toUpperCase();
    }

    /**
     * Posts batches until the server says `done`. post() gives a promise of {deleted, done}; onProgress(deletedSoFar) runs after every
     * batch that is not the last. Resolves with the number deleted; rejects with {done: deletedSoFar, error}.
     */
    function runBatches(post, onProgress) {
        return new Promise(function (resolve, reject) {
            var deleted = 0;

            function next() {
                post().then(function (data) {
                    deleted += data.deleted;
                    if (data.done) { return resolve(deleted); }
                    onProgress(deleted);
                    next();
                }, function (error) { reject({done: deleted, error: error}); });
            }

            next();
        });
    }

    function install($, Mautic) {
        var total = 0;       // the total of the filters that were counted
        var counted = false; // true when the table answered for the filters now in the form: the only case the delete may run

        function el(id) { return document.getElementById(id); }

        // the button is part of the table, which is loaded again at the end: always looked up when used
        function runBtn() { return el('contact-bulk-delete-run'); }

        function setRunEnabled(enabled) {
            if (runBtn()) { runBtn().disabled = !enabled; }
        }

        // The one alert slot, above the tabs: the count (red, to catch the eye), a failure, the result of the delete.
        function showBanner(type, text) {
            var banner = el('contact-bulk-delete-banner');
            banner.className = 'alert alert-' + type;
            banner.textContent = text;
            banner.hidden = false;
        }

        function hideBanner() { el('contact-bulk-delete-banner').hidden = true; }

        function text(name) { return el('contact-bulk-delete').getAttribute('data-' + name); }

        /** The filters of the form (leadlist[filters][n][...]): the only part of the page the server reads. */
        function filtersBody() {
            return $('form[name="leadlist"]').serializeArray()
                .filter(function (field) { return field.name.indexOf('leadlist[filters]') === 0; })
                .map(function (field) { return encodeURIComponent(field.name) + '=' + encodeURIComponent(field.value); })
                .join('&');
        }

        function post(url, body) {
            var options = {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': window.mauticAjaxCsrf, // core's ajax calls send it; the server refuses a POST without it
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: body
            };

            return fetch(url, options).then(function (response) {
                if (!response.ok) { throw new Error(response.status); }

                return response.json();
            });
        }

        // each leaving of a tab or new count bumps it: an answer of an older count finds another number and drops itself
        var sequence = 0;

        function reset() {
            sequence++;
            setRunEnabled(false);
            counted = false;
        }

        // The Contatos tab: the filters go to the server first (the table reads them from the session), then the table loads.
        function showContacts() {
            reset();
            var token = sequence;
            hideBanner();
            $('#contact-bulk-delete-result').empty();
            post(text('filters-url'), filtersBody()).then(function (data) {
                if (token !== sequence) { return; } // the tab was left (or counted again) meanwhile: this answer is stale
                if (!data.filters) { showBanner('info', text('no-filter')); return; }
                // the total is the one of the FILTERS: what the delete takes. The search of the table only narrows what is shown.
                total = Number(data.total);
                counted = true;
                showBanner(total > 0 ? 'danger' : 'info', foundText({none: text('found-none'), one: text('found-one'), many: text('found')}, total));
                $.get(text('table-url'), {search: ''}, function (response) {
                    if (token !== sequence) { return; }
                    response.target = '#contact-bulk-delete-result';
                    Mautic.processPageContent(response);
                }).fail(function (request, status, error) { Mautic.processAjaxError(request, status, error); });
            }, function () { if (token === sequence) { showBanner('danger', text('error-load')); } });
        }

        // Core calls this after every load of the table (mauticContent contactBulkDeleteContacts): the button is part of the table, so it
        // comes back off; it is on for the total of the filters, whatever the search of the table shows.
        function onTable() {
            if (!el('contact-bulk-delete') || !counted || !runBtn()) { return; }
            $(runBtn()).data('message', fill(text('confirm'), {count: total}));
            setRunEnabled(total > 0);
        }

        function setProgress(done) {
            var value = percent(done, total);
            var bar = el('contact-bulk-delete-bar');
            bar.style.width = value + '%';
            bar.setAttribute('aria-valuenow', value);
            bar.textContent = value + '%';
            el('contact-bulk-delete-count').textContent = fill(text('progress'), {done: done, total: total});
        }

        function stop(type, message) {
            el('contact-bulk-delete-progress').hidden = true;
            el('contact-bulk-delete-form').hidden = false;
            $('#contact-bulk-delete-result').empty();
            $('a[href="#filters"]').tab('show'); // back to the filters, to look again and repeat
            showBanner(type, message);
        }

        function run() {
            var body = filtersBody();
            reset();
            // the form (tabs, table with its button) gives its place to the progress: the eye has one thing to follow
            hideBanner();
            el('contact-bulk-delete-form').hidden = true;
            el('contact-bulk-delete-progress').hidden = false;
            setProgress(0);

            runBatches(function () { return post(text('batch-url'), body); }, setProgress).then(function (deleted) {
                var message = fill(text('done'), {count: deleted});
                stop('success', message);
                Mautic.setFlashes(Mautic.addInfoFlashMessage(message));
            }, function (failure) { stop('danger', fill(text('error'), {done: failure.done})); });
        }

        // the confirm button of core's confirmation modal calls this by name
        Mautic.patchesBulkDeleteRun = function () {
            Mautic.dismissConfirmation();
            if (counted) { run(); }
        };

        // core's modal has the question and the buttons; the box goes between them and keeps the confirm button off until the word is typed
        function askTheWord() {
            Mautic.showConfirmation(runBtn());
            var content = $('.confirmation-modal').last().find('.modal-content').first();
            var confirmBtn = content.find('#confirm');
            var typed = $('<input type="text" class="form-control" autocomplete="off" id="contact-bulk-delete-word">');
            var group = $('<div class="form-group pa-md mb-0 text-left" />')
                .append($('<label class="control-label" for="contact-bulk-delete-word" />').text(text('confirm-type')))
                .append(typed);
            content.children('.modal-header').after(group);
            confirmBtn.prop('disabled', true);
            typed.on('input', function () { confirmBtn.prop('disabled', !wordMatches(typed.val(), text('confirm-word'))); });
            typed.on('keydown', function (event) {
                if (event.key === 'Enter' && !confirmBtn.prop('disabled')) { confirmBtn.click(); }
            });
            typed.trigger('focus');
        }

        // core calls this when the page itself has loaded (mauticContent patchesContactBulkDelete)
        Mautic.patchesContactBulkDeleteOnLoad = function (container, response) {
            var box = el('contact-bulk-delete');
            if (!box) { return; }
            total = 0;
            counted = false;
            // the Filters tab is the one of the segment screen: core's own start of it (add a filter, sort, events of each row)
            if (typeof Mautic.leadlistOnLoad === 'function') { Mautic.leadlistOnLoad(container, response); }
            // Enter in a field must not submit the segment form
            $('form[name="leadlist"]').on('submit', function () { return false; });
            $(box).on('click', '#contact-bulk-delete-run', askTheWord);
            $(box).on('shown.bs.tab', '#contact-bulk-delete-contacts-tab', showContacts);
            $(box).on('shown.bs.tab', 'a[href="#filters"]', function () { reset(); hideBanner(); });
        };

        // core calls this after every load of the table (mauticContent contactBulkDeleteContacts), with the response
        Mautic.contactBulkDeleteContactsOnLoad = function () { onTable(); };
    }

    var api = {fill: fill, foundText: foundText, percent: percent, wordMatches: wordMatches, runBatches: runBatches, install: install};

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = api;
    } else {
        root.mauticPatchesContactBulkDeleteApi = api;
    }
})(typeof window !== 'undefined' ? window : this);
