/*
 * Phone and tablet behaviour for the admin panel (CSS in css/admin-mobile.css).
 * Loaded once from the layout, after jQuery, DataTables and the template scripts.
 */
(function ($) {
    'use strict';
    var phone = window.matchMedia('(max-width: 767.98px)');

    // 1. Top-bar links (Customers, Zone, Settings, ...) don't fit on a phone:
    //    copy them into the side menu, where the CSS shows them only on phones.
    function copyHeaderLinksToSidebar() {
        var header = document.querySelector('.topbar .header-user-menu');
        var nav = document.getElementById('sidebarnav');
        if (!header || !nav || nav.querySelector('.mobile-only')) return;

        var items = [];
        function subtitle(text) {
            var li = document.createElement('li');
            li.className = 'nav-subtitle mobile-only';
            var span = document.createElement('span');
            span.className = 'nav-subtitle-span';
            span.textContent = text;
            li.appendChild(span);
            items.push(li);
        }
        function link(a) {
            var li = document.createElement('li');
            li.className = 'mobile-only';
            var copy = document.createElement('a');
            copy.className = 'waves-effect waves-dark';
            copy.href = a.getAttribute('href');
            var icon = a.querySelector('i');
            if (icon) copy.appendChild(icon.cloneNode(true));
            var label = document.createElement('span');
            label.className = 'hide-menu';
            label.textContent = (a.textContent || '').trim();
            copy.appendChild(label);
            li.appendChild(copy);
            items.push(li);
        }

        var groups = Array.prototype.slice.call(header.children);
        var plain = groups.filter(function (li) { return !li.querySelector('.dropdown-menu'); });
        if (plain.length) {
            subtitle('Quick links');
            plain.forEach(function (li) { var a = li.querySelector('a[href]'); if (a) link(a); });
        }
        groups.filter(function (li) { return li.querySelector('.dropdown-menu'); }).forEach(function (li) {
            var title = li.querySelector('.dropdown-toggle');
            subtitle(title ? title.textContent.trim() : 'More');
            li.querySelectorAll('.dropdown-menu a[href]').forEach(link);
        });

        // After "Dashboard", the first entry.
        var anchor = nav.firstElementChild ? nav.firstElementChild.nextSibling : null;
        items.forEach(function (li) { nav.insertBefore(li, anchor); });
    }
    copyHeaderLinksToSidebar();

    // 2. Side menu on phones: dim the page behind it, close on tap outside or
    //    after choosing a link.
    $(function () {
        var backdrop = $('<div class="mobile-sidebar-backdrop" aria-hidden="true"></div>').appendTo('body');
        function close() {
            $('body').removeClass('show-sidebar');
            $('.nav-toggler i').removeClass('mdi-close').addClass('mdi mdi-menu');
        }
        backdrop.on('click', close);
        $(document).on('click', '.left-sidebar a[href]:not([href="#"]):not([href^="javascript"])', function () {
            if (phone.matches) close();
        });
    });

    // 3. Tables. DataTables "responsive" hides every column that does not fit,
    //    which on a phone leaves only the checkbox. On phones, show all columns
    //    and let the table scroll sideways instead.
    if ($.fn.dataTable) {
        ['dataTable', 'DataTable'].forEach(function (name) {
            var original = $.fn[name];
            var wrapped = function (options) {
                if (phone.matches && options && typeof options === 'object' && options.responsive) {
                    var args = Array.prototype.slice.call(arguments);
                    args[0] = $.extend({}, options, { responsive: false, autoWidth: false });
                    return original.apply(this, args);
                }
                return original.apply(this, arguments);
            };
            $.extend(wrapped, original);
            wrapped.prototype = original.prototype;
            $.fn[name] = wrapped;
        });
    }

    // Each table gets its own sideways-scrolling box, so the page itself never
    // scrolls sideways and the search box / paging stay in place.
    function wrapForScroll(table) {
        var $t = $(table);
        if (!table || !table.parentNode || $t.closest('.mobile-table-scroll, .dataTables_scroll').length) return;
        $t.wrap('<div class="mobile-table-scroll"></div>');
    }
    $(document).on('init.dt', function (e, settings) {
        if (phone.matches && settings && settings.nTable) wrapForScroll(settings.nTable);
    });
    $(window).on('load', function () {
        if (phone.matches) $('.page-wrapper table').each(function () { wrapForScroll(this); });
    });
})(jQuery);
