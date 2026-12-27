<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?> dir="rtl" <?php } ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('images/logo-light-icon.png') }}">
    @php
        // Local assets carry their modification time, so browsers can cache them
        // for long and still pick up a new version right after a deploy.
        $v = function ($path) { return asset($path) . '?v=' . @filemtime(public_path($path)); };
        // Heavy libraries are only sent to pages whose own markup/scripts use them
        // (the page's sections are already rendered when the layout runs).
        $pageSource = $__env->yieldContent('content') . $__env->yieldContent('scripts');
        $uses = function ($pattern) use ($pageSource) { return (bool) preg_match($pattern, $pageSource); };
        $needs = [
            'maps' => $uses('/google\.maps|InitializeGodsEyeMap|\bmapType\b|\bL\.[A-Za-z]|default_latitude/'),
            'editor' => $uses('/summernote/'),
            'dates' => $uses('/daterangepicker|daterange/'),
            'export' => $uses('/exportData\s*\(|jsPDF|jspdf|XLSX|autoTable|Html5|\bbuttons\s*:/'),
            'timepicker' => $uses('/timepicker/'),
            'tags' => $uses('/tagsinput/'),
            'chosen' => $uses('/chosen/'),
            'geofire' => $uses('/GeoFire\b|geofire\./'),
            'resize' => $uses('/resizeImg/'),
        ];
        $isRtl = str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true';
    @endphp
    <!-- Connections the page needs first -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://www.gstatic.com">
    <link rel="preconnect" href="https://cdn.datatables.net">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://firestore.googleapis.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://ajax.googleapis.com">
    <!-- Fonts: one request, text visible while they load -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <!-- Styles -->
    <link href="{{ $v('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @if ($isRtl)
        <link href="{{ $v('assets/plugins/bootstrap/css/bootstrap-rtl.min.css') }}" rel="stylesheet">
    @endif
    <link href="{{ $v('css/style.css') }}" rel="stylesheet">
    @if ($isRtl)
        <link href="{{ $v('css/style_rtl.css') }}" rel="stylesheet">
    @endif
    <!-- Icon fonts (were chained @imports inside style.css) -->
    <link href="{{ $v('css/icons/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
    <link href="{{ $v('scss/icons/material-design-iconic-font/css/materialdesignicons.min.css') }}" rel="stylesheet">
    <link href="{{ $v('scss/icons/remixicon-fonts/css/remixicon.css') }}" rel="stylesheet">
    <link href="{{ $v('scss/icons/themify-icons/themify-icons.css') }}" rel="stylesheet">
    <link href="{{ $v('scss/icons/flag-icon-css/flag-icon.min.css') }}" rel="stylesheet">
    <link href="{{ $v('assets/plugins/toast-master/css/jquery.toast.css') }}" rel="stylesheet">
    <link href="{{ $v('css/colors/blue.css') }}" rel="stylesheet">
    @if ($needs['timepicker'])
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/css/bootstrap-timepicker.min.css">
    @endif
    @if ($needs['chosen'])
        <link href="{{ $v('css/chosen.css') }}" rel="stylesheet">
    @endif
    @if ($needs['tags'])
        <link href="{{ $v('css/bootstrap-tagsinput.css') }}" rel="stylesheet">
    @endif
    @if ($needs['editor'])
        <link href="{{ $v('assets/plugins/summernote/summernote-bs4.css') }}" rel="stylesheet">
    @endif
    @if ($needs['dates'])
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker@4.0.2/daterangepicker.css">
    @endif
    <!-- Datatable css -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    @if ($needs['export'])
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css">
    @endif
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="{{ $v('assets/plugins/select2/dist/css/select2.min.css') }}">
    @if ($needs['maps'])
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
        <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css">
    @endif

    <script>
        function setCookie(cname, cvalue, exdays) {
            const d = new Date();
            d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
            let expires = "expires=" + d.toUTCString();
            document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
        }

        function getCookie(cname) {
            let name = cname + "=";
            let ca = document.cookie.split(';');
            for (let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0) == ' ') {
                    c = c.substring(1);
                }
                if (c.indexOf(name) == 0) {
                    return c.substring(name.length, c.length);
                }
            }
            return "";
        }
        let admin_panel_color = getCookie("admin_panel_color");
        if (admin_panel_color) {
            document.documentElement.style.setProperty('--admin-panel-color', admin_panel_color);
        }
    </script>

    <!-- @yield('style') -->
     
     <style>
        :root {
            --admin-panel-color: "#000000";
        }
    </style>

    <link rel="stylesheet" href="{{ $v('css/admin.css') }}">
    <link rel="stylesheet" href="{{ $v('css/admin-mobile.css') }}">
    <style>
        #admin-fcm-snackbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 99999;
            pointer-events: none;
            transform: translateY(-110%);
            transition: transform 0.25s ease;
        }
        #admin-fcm-snackbar.is-visible {
            transform: translateY(0);
            pointer-events: auto;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-inner {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 auto;
            padding: 14px 18px;
            background: linear-gradient(90deg, #1b5e20 0%, #2e7d32 55%, #43a047 100%);
            color: #fff;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            cursor: pointer;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-text {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-title {
            font-size: 15px;
            font-weight: 700;
            line-height: 1.2;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-body {
            font-size: 13px;
            opacity: 0.95;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-open {
            border: 1px solid rgba(255,255,255,0.7);
            background: rgba(255,255,255,0.15);
            color: #fff;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        #admin-fcm-snackbar .admin-fcm-snackbar-close {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 22px;
            line-height: 1;
            padding: 0 4px;
            opacity: 0.85;
        }
        #admin-fcm-enable-banner {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 99998;
            width: min(420px, calc(100% - 24px));
            transform: translateY(140%);
            opacity: 0;
            transition: transform 0.25s ease, opacity 0.25s ease;
            pointer-events: none;
        }
        #admin-fcm-enable-banner.is-visible {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }
        #admin-fcm-enable-banner .admin-fcm-enable-inner {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #0f172a;
            color: #fff;
            border-radius: 10px;
            padding: 12px 14px;
            box-shadow: 0 12px 28px rgba(0,0,0,.28);
        }
        #admin-fcm-enable-banner .admin-fcm-enable-text {
            flex: 1;
            font-size: 13px;
            line-height: 1.35;
        }
        #admin-fcm-enable-banner .admin-fcm-enable-btn {
            border: 0;
            background: #2563eb;
            color: #fff;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        #admin-fcm-enable-banner .admin-fcm-enable-dismiss {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            opacity: .75;
        }
    </style>
</head>

<body>
    <div id="app" class="fix-header fix-sidebar card-no-border">
        <div id="main-wrapper">
            <div id="data-table_processing" class="page-overlay" style="display:none;">
                <div class="overlay-text">
                    <img src="{{asset('images/spinner.gif')}}">
                </div>
            </div>
            <header class="topbar non-printable">
                <nav class="navbar top-navbar navbar-expand-md navbar-light">
                    @include('layouts.header')
                </nav>
            </header>
            <aside class="left-sidebar non-printable">
                <div class="scroll-sidebar">
                    @include('layouts.menu')
                </div>
            </aside>
        </div>
        <main class="py-4">
            @yield('content')
        </main>
    </div>
    {{-- Library versions are pinned: an unpinned CDN link runs whatever is published next, with full admin access. --}}
    @if ($needs['maps'])
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-editable/0.7.3/leaflet.editable.min.js"></script>
    <script src="https://unpkg.com/leaflet-draw@0.4.14/dist/leaflet.draw-src.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    @endif
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="{{ $v('assets/plugins/bootstrap/js/popper.min.js') }}"></script>
    <script src="{{ $v('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ $v('js/jquery.slimscroll.js') }}"></script>
    <script src="{{ $v('js/waves.js') }}"></script>
    <script src="{{ $v('js/sidebarmenu.js') }}"></script>
    <script src="{{ $v('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js') }}"></script>
    <script src="{{ $v('assets/plugins/sparkline/jquery.sparkline.min.js') }}"></script>
    <script src="{{ $v('js/custom.min.js') }}"></script>
    @if ($needs['editor'])
    <script src="{{ $v('assets/plugins/summernote/summernote-bs4.js') }}"></script>
    @endif
    <script src="https://www.gstatic.com/firebasejs/8.0.0/firebase-app.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.0.0/firebase-firestore.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.0.0/firebase-storage.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.0.0/firebase-auth.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.0.0/firebase-messaging.js"></script>
    <script src="https://unpkg.com/geofirestore@5.2.0/dist/geofirestore.js"></script>
    @if ($needs['geofire'])
    <script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js"></script>
    @if ($needs['chosen'])
    <script src="{{ $v('js/chosen.jquery.js') }}"></script>
    @endif
    @if ($needs['resize'])
    <script src="{{ $v('js/jquery.resizeImg.js') }}"></script>
    @endif
    @if ($needs['tags'])
    <script src="{{ $v('js/bootstrap-tagsinput.js') }}"></script>
    @endif
    <script src="{{ $v('js/crypto-js.js') }}"></script>
    <script src="{{ $v('js/jquery.cookie.js') }}"></script>
    <script src="{{ $v('js/jquery.validate.js') }}"></script>
    <script src="{{ $v('js/admin-safety.js') }}"></script>
    <script src="{{ $v('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
    <script src="{{ $v('js/jquery.masking.js') }}"></script>
    <!-- Datatable script -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
    @if ($needs['timepicker'])
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
    @endif
    @if ($needs['export'])
    <script charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.24/jspdf.plugin.autotable.min.js"></script>
    <script charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
    <script charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/moment@2.18.1/min/moment.min.js"></script>
    @if ($needs['dates'])
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker@4.0.2/daterangepicker.min.js"></script>
    @endif
    <script src="{{ $v('js/admin-mobile.js') }}"></script>
    <script type="text/javascript">
        jQuery(window).scroll(function () {
            var scroll = jQuery(window).scrollTop();
            if (scroll <= 60) {
                jQuery("body").removeClass("sticky");
            } else {
                jQuery("body").addClass("sticky");
            }
        });
        const datatableLang = {
            "decimal":        "",
            "emptyTable":     "{{ trans('lang.no_record_found') }}",
            "info":           "{{ trans('lang.datatable_info') }}", 
            "infoEmpty":      "{{ trans('lang.datatable_info_empty') }}", 
            "infoFiltered":   "{{ trans('lang.datatable_info_filtered') }}", 
            "lengthMenu":     "{{ trans('lang.datatable_length_menu') }}",
            "loadingRecords": "{{ trans('lang.loading') }}",
            "processing":     "{{ trans('lang.processing') }}",
            "search":         "{{ trans('lang.search') }}",
            "zeroRecords":    "{{ trans('lang.no_record_found') }}",
            "paginate": {
                "first":      "{{ trans('lang.first') }}",
                "last":       "{{ trans('lang.last') }}",
                "next":       "{{ trans('lang.next') }}",
                "previous":   "{{ trans('lang.previous') }}"
            },
            "aria": {
                "sortAscending":  ": {{ trans('lang.sort_asc') }}",
                "sortDescending": ": {{ trans('lang.sort_desc') }}"
            }
        };
    </script>
    <script type="text/javascript">

        var languages_list_main = [];
        var database = firebase.firestore();

        // The adminDeleteUser Cloud Function (removes a deleted user's sign-in)
        // only accepts calls carrying the admin's Firebase token.
        var adminIdToken = null;
        firebase.auth().onIdTokenChanged(function (user) {
            adminIdToken = null;
            if (user) user.getIdToken().then(function (token) { adminIdToken = token; });
        });
        jQuery.ajaxPrefilter(function (options, originalOptions, xhr) {
            if (adminIdToken && options.url && options.url.indexOf('.cloudfunctions.net/adminDeleteUser') !== -1) {
                xhr.setRequestHeader('Authorization', 'Bearer ' + adminIdToken);
            }
        });
        var geoFirestore = new GeoFirestore(database);
        var createdAtman = firebase.firestore.Timestamp.fromDate(new Date());
        var createdAt = { _nanoseconds: createdAtman.nanoseconds, _seconds: createdAtman.seconds };
        var mapType = 'ONLINE';

        var sosInitialized = false; 
        database.collection('SOS').onSnapshot((snapshot) => {
            if (!sosInitialized) {               
                sosInitialized = true;
                return;
            }

            snapshot.docChanges().forEach((change) => {
                if (change.type === "added") {
                    var data = change.doc.data();
                    Swal.fire({
                        icon: 'warning',
                        title: 'SOS Alert!',
                        html: `New SOS initiated<br>`,
                        confirmButtonText: 'View Details',
                        confirmButtonColor: '#d33',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '/sos/edit/' + change.doc.id;
                        }
                    });
                }
            });
        });
        
        // Header settings rarely change: keep them for 5 minutes in this tab instead
        // of reading them from Firestore on every page. Resolves to the doc's data.
        function cachedSetting(docId) {
            var key = 'admin_setting_' + docId;
            try {
                var hit = JSON.parse(sessionStorage.getItem(key) || 'null');
                if (hit && Date.now() - hit.at < 5 * 60 * 1000) return Promise.resolve(hit.data);
            } catch (e) {}
            return database.collection('settings').doc(docId).get().then(function (snap) {
                var data = snap.exists ? snap.data() : undefined;
                try { sessionStorage.setItem(key, JSON.stringify({at: Date.now(), data: data})); } catch (e) {}
                return data;
            });
        }
        function escapeHtml(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
            });
        }

        cachedSetting('globalSettings').then(function (globalSettings) {
            if (!globalSettings) return;
            $("#app_name").text(globalSettings.applicationName || '');
            if (globalSettings.appLogo) $("#logo_web").attr('src', globalSettings.appLogo);
            if (globalSettings.admin_panel_color) document.documentElement.style.setProperty('--admin-panel-color', globalSettings.admin_panel_color);
        });

        var placeholderImage = '';
        cachedSetting('placeHolderImage').then(function (placeholderImageData) {
            placeholderImage = placeholderImageData && placeholderImageData.image ? placeholderImageData.image : '';
        });
        
        $(document).ready(async function () {
            getServiceSections();
            $(document).on('click', '.service-list-box', function() {
                let sectionUrl = $(this).data('section-url');
                let sectionId = $(this).data('section-id');
                let sectionType = $(this).data('section-type');
                if(sectionId && sectionType){
                    setCookie('section_id', sectionId, 1);
                    setCookie('service_type', sectionType, 1);
                }
                window.location.href = sectionUrl;
                /*window.location.reload();*/
            });
        });
        
        var langcount = 0;
        cachedSetting('languages').then(function (snapshotslang) {
            if (snapshotslang != undefined && Array.isArray(snapshotslang.list)) {
                snapshotslang = snapshotslang.list;
                languages_list_main = snapshotslang;
                snapshotslang.forEach((data) => {
                    if (data.isActive == true) {
                        langcount++;
                        $('#language_dropdown').append($("<option></option>").attr("value", data.slug).text(data.title));
                    }
                });
                if (langcount > 1) {
                    $("#language_dropdown_box").css('visibility', 'visible');
                }
                @if (session()->get('locale'))
                    $("#language_dropdown").val(@json(session()->get('locale')));
                @endif
            }
        });

        var url = "{{ route('changeLang') }}";
        $(".changeLang").change(function () {
            var slug = $(this).val();
            languages_list_main.forEach((data) => {
                if (slug == data.slug) {
                    if (data.is_rtl == undefined) {
                        setCookie('is_rtl', 'false', 365);
                    } else {
                        setCookie('is_rtl', data.is_rtl.toString(), 365);
                    }
                    window.location.href = url + "?lang=" + slug;
                }
            });
        });

        if (document.querySelector('.web_version')) {
            cachedSetting('Version').then(function (version_data) {
                if (version_data && version_data.web_version) {
                    $('.web_version').text("V:" + version_data.web_version);
                }
            });
        }
        
        // Resolves true whether or not the mail went out: callers must never
        // stall on a mail server failure (await $.ajax rejects on HTTP errors).
        async function sendEmail(url, subject, message, recipients) {
            var checkFlag = false;
            try {
                await $.ajax({
                    type: 'POST',
                    data: {
                        subject: subject,
                        message: btoa(unescape(encodeURIComponent(message))),
                        recipients: recipients
                    },
                    url: url,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (data) {
                        checkFlag = true;
                    },
                    error: function (xhr, status, error) {
                        checkFlag = true;
                    }
                });
            } catch (e) {
                console.warn('sendEmail failed', e && e.status, e && e.responseText);
                checkFlag = true;
            }
            return checkFlag;
        }

        // Manual wallet top-up from a profile page (customer, driver, owner, store).
        // The button is locked on the first click, balance and history entry are
        // written in one transaction, and the page always reloads on success, even
        // when the confirmation email cannot be sent. Prevents double top-ups.
        async function adminWalletTopUp(btn, userId, transactionUser) {
            if (btn.prop('disabled')) return;
            var errorBox = $('#user_account_not_found_error');
            $('#wallet_error').text('');
            errorBox.css('color', '').text('');
            if (!userId) {
                errorBox.text('{{trans("lang.user_detail_not_found")}}');
                return;
            }
            var amount = Math.round(parseFloat($('#amount').val()) * 100) / 100;
            if (!(amount > 0)) {
                $('#wallet_error').text('{{trans("lang.add_wallet_amount_error")}}');
                return;
            }
            var note = $.trim($('#note').val() || '');
            var btnText = btn.text();
            btn.prop('disabled', true).text('Adding…');

            var userRef = database.collection('users').doc(userId);
            var txRef = database.collection('wallet').doc();
            var data, newWalletAmount;
            try {
                await database.runTransaction(async function (t) {
                    var snap = await t.get(userRef);
                    if (!snap.exists) throw new Error('{{trans("lang.user_detail_not_found")}}');
                    data = snap.data();
                    var balance = parseFloat(data.wallet_amount) || 0;
                    newWalletAmount = Math.round((balance + amount) * 100) / 100;
                    t.update(userRef, {'wallet_amount': newWalletAmount});
                    t.set(txRef, {
                        'amount': amount,
                        'date': firebase.firestore.FieldValue.serverTimestamp(),
                        'isTopUp': true,
                        'id': txRef.id,
                        'order_id': '',
                        'payment_method': 'Wallet',
                        'payment_status': 'success',
                        'user_id': userId,
                        'note': note,
                        'transactionUser': transactionUser,
                    });
                });
            } catch (e) {
                errorBox.css('color', '').text('Top-up failed, nothing was added: ' + (e && e.message ? e.message : e));
                btn.prop('disabled', false).text(btnText);
                return;
            }

            errorBox.css('color', 'green').text('Wallet topped up. New balance: ' + newWalletAmount + '. Refreshing…');
            try {
                var tpl = (typeof emailTemplatesData !== 'undefined') ? emailTemplatesData : null;
                if (tpl && tpl.message && data.email) {
                    var digits = (typeof decimal_degits !== 'undefined') ? decimal_degits : 0;
                    var cur = (typeof currentCurrency !== 'undefined') ? currentCurrency : '';
                    var right = (typeof currencyAtRight !== 'undefined') && currencyAtRight;
                    var fmt = function (v) {
                        var n = parseFloat(v).toFixed(digits);
                        return right ? n + cur : cur + n;
                    };
                    var d = new Date();
                    var dateText = ('0' + d.getDate()).slice(-2) + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + d.getFullYear();
                    var message = tpl.message
                        .replace(/{username}/g, (data.firstName || '') + ' ' + (data.lastName || ''))
                        .replace(/{date}/g, dateText)
                        .replace(/{amount}/g, fmt(amount))
                        .replace(/{paymentmethod}/g, 'Wallet')
                        .replace(/{transactionid}/g, txRef.id)
                        .replace(/{newwalletbalance}/g, fmt(newWalletAmount));
                    await sendEmail("{{url('send-email')}}", tpl.subject, message, [data.email]);
                }
            } catch (e) {
                console.warn('Top-up email not sent', e);
            }
            window.location.reload();
        }

        @if ($needs['maps'])
        database.collection('settings').doc('DriverNearBy').get().then(async function (snapshots) {
            var data = snapshots.data();
            if (data && data.selectedMapType && data.selectedMapType == "osm") {
                mapType = "OFFLINE"
            }
        });
        @endif

        // Active sections for the header switcher, kept 5 minutes in this tab.
        async function getServiceSections() {
            var key = 'admin_sections';
            var list = null;
            try {
                var hit = JSON.parse(sessionStorage.getItem(key) || 'null');
                if (hit && Date.now() - hit.at < 5 * 60 * 1000) list = hit.list;
            } catch (e) {}
            if (!list) {
                const sectionsSnapshot = await database.collection('sections').where('isActive', '==', true).orderBy('name', 'asc').get();
                list = sectionsSnapshot.docs.map(doc => ({id: doc.id, data: doc.data()}));
                try { sessionStorage.setItem(key, JSON.stringify({at: Date.now(), list: list})); } catch (e) {}
            }
            // Cab and rental services are switched off for now.
            const disabledServices = ['cab-service', 'rental-service'];
            const visible = list.filter(s => disabledServices.indexOf(s.data.serviceTypeFlag) === -1);
            const sectionsContainer = document.getElementById('sections_header');
            if (sectionsContainer) sectionsContainer.innerHTML = await buildServiceSectionsHTML(visible);
        }

        async function buildServiceSectionsHTML(sections) {
            let html = '';
            var addSectionRoute = "{{ route('section.create') }}";
            var idSecActive = getCookie('section_id') || '';
            var typeSecActive = getCookie('service_type') || '';
            sections.forEach(section => {
                var data = section.data;
                var sectionName = data.name || 'Unnamed Section';
                var sectionDescription = data.description || '';
                var sectionImage = data.sectionImage || placeholderImage;
                var sectionId = section.id;
                var sectionRoute = `{{ route('dashboard') }}/${encodeURIComponent(sectionId)}/${encodeURIComponent(data.serviceTypeFlag || '')}`;
                var isSelected = (sectionId === idSecActive && (data.serviceTypeFlag || '') === typeSecActive);
                var selectedClass = isSelected ? 'selected-section' : '';
                if (isSelected) {
                    $('#activeSectionLogo').attr('src', sectionImage || placeholderImage);
                    $('#activeSectionName').text(sectionName);
                }
                html += `
                <div class="col-md-4">
                    <div class="service-list-box ${selectedClass}" data-section-url="${escapeHtml(sectionRoute)}" data-section-id="${escapeHtml(data.id)}" data-section-type="${escapeHtml(data.serviceTypeFlag)}">
                        <img src="${escapeHtml(sectionImage)}" alt="" loading="lazy" onerror="this.onerror=null;this.src=placeholderImage">
                        <h3>${escapeHtml(sectionName)}</h3>
                        <p>${escapeHtml(sectionDescription)}</p>
                    </div>
                </div>
                `;
            });
            html += `
                <div class="col-md-12">
                    <div class="service-list-box" data-section-url="${addSectionRoute}" data-section-id="" data-section-type="">
                        <img src="{{ asset('images/add_more.png') }}">
                        <h3>{{trans('lang.add_more')}}</h3>
                        <p>{{trans('lang.expand_by_adding_new_modules_as_your_business_grows')}}</p>
                    </div>
                </div>
                `;
            html = `<div class="dropdown-service-list"><div class="row">${html}</div></div>`;
            return html;
        }

        async function loadGoogleMapsScript() {
            var googleMapKeySnapshotsHeader = await database.collection('settings').doc("googleMapKey").get();
            var placeholderImageHeaderData = googleMapKeySnapshotsHeader.data();
            googleMapKey = placeholderImageHeaderData.key;
            const script = document.createElement('script');
            if (mapType == "OFFLINE") {
                script.src = "https://unpkg.com/leaflet@1.7.1/dist/leaflet.js";
                script.src = "https://unpkg.com/leaflet-draw/dist/leaflet.draw.js";
                script.src = "https://cdnjs.cloudflare.com/ajax/libs/leaflet-editable/0.7.3/leaflet.editable.min.js";
                script.src = "https://unpkg.com/leaflet-draw@0.4.14/dist/leaflet.draw-src.js";
                script.src = "https://unpkg.com/leaflet-ajax/dist/leaflet.ajax.min.js";
                script.src = "https://unpkg.com/leaflet-geojson-layer/src/leaflet.geojson.js";
                script.src = "https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js";
            } else {
                script.src = "https://maps.googleapis.com/maps/api/js?key=" + googleMapKey + "&libraries=places,drawing";
            }
            script.onload = function () {
                navigator.geolocation.getCurrentPosition(GeolocationSuccessCallback, GeolocationErrorCallback);
                if (typeof window['InitializeGodsEyeMap'] === 'function') {
                    InitializeGodsEyeMap();
                }
            };
            document.head.appendChild(script);
        }

        const GeolocationSuccessCallback = (position) => {
            if (position.coords != undefined) {
                default_latitude = position.coords.latitude
                default_longitude = position.coords.longitude
                setCookie('default_latitude', default_latitude, 365);
                setCookie('default_longitude', default_longitude, 365);
            }
        };
        const GeolocationErrorCallback = (error) => {
            console.log('Error: You denied for your default Geolocation', error.message);
            setCookie('default_latitude', '23.022505', 365);
            setCookie('default_longitude', '72.571365', 365);
        };

        // Google Maps (paid per load) and the location prompt only on map pages.
        @if ($needs['maps'])
        loadGoogleMapsScript();
        @endif

        // The server keeps its own copy of the Firebase service file; it only
        // needs the link once, so this runs once per browser session, not per page.
        if (!sessionStorage.getItem('admin_service_file_synced')) {
            database.collection('settings').doc("notification_setting").get().then(function (snapshots) {
                var data = snapshots.data() || {};
                var serviceJson = data.serviceJson;
                if (serviceJson != '' && serviceJson != null) {
                    $.ajax({
                        type: 'POST',
                        data: {
                            serviceJson: btoa(serviceJson),
                        },
                        url: "{{ route('store-firebase-service') }}",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        complete: function () {
                            try { sessionStorage.setItem('admin_service_file_synced', '1'); } catch (e) {}
                        }
                    });
                }
            });
        }

        //On delete item delete image also from bucket general code
        const deleteDocumentWithImage = async (collection, id, singleImageField, arrayImageField, profileImageField, carProofPictureURL, driverProofPictureURL) => {
            // Reference to the Firestore document
            const docRef = database.collection(collection).doc(id);
            try {
                const doc = await docRef.get();
                if (!doc.exists) {
                    console.log("No document found for deletion");
                    return;
                }
                const data = doc.data();
                // Handle single image deletion
                // Deleting single image field
                if (singleImageField) {
                    if (Array.isArray(singleImageField)) {
                        for (const field of singleImageField) {
                            const imageUrl = data[field];
                            if (imageUrl) await deleteImageFromBucket(imageUrl, id);
                        }
                    } else {
                        const imageUrl = data[singleImageField];
                        if (imageUrl) await deleteImageFromBucket(imageUrl, id);
                    }
                }
                // Deleting array image field
                if (arrayImageField) {
                    if (Array.isArray(arrayImageField)) {
                        for (const field of arrayImageField) {
                            const arrayImages = data[field];
                            if (arrayImages && Array.isArray(arrayImages)) {
                                for (const imageUrl of arrayImages) {
                                    if (imageUrl) await deleteImageFromBucket(imageUrl, id);
                                }
                            }
                        }
                    } else {
                        const arrayImages = data[arrayImageField];
                        if (arrayImages && Array.isArray(arrayImages)) {
                            for (const imageUrl of arrayImages) {
                                if (imageUrl) await deleteImageFromBucket(imageUrl, id);
                            }
                        }
                    }
                }
                // Handle variant images deletion
                const item_attribute = data.item_attribute || {};  // Access item_attribute
                const variants = item_attribute.variants || [];    // Access variants array inside item_attribute
                if (variants.length > 0) {
                    for (let i = 0; i < variants.length; i++) {
                        const variantImageUrl = variants[i].variant_image;
                        if (variantImageUrl) {
                            await deleteImageFromBucket(variantImageUrl, id);
                        }
                    }
                }
                // Handle profile_file_name image deletion
                const profile_file_name = data[profileImageField] || '';  // profile image field
                if (profile_file_name) {
                    await deleteImageFromBucket(profile_file_name, id);
                }
                // Handle carproof_file_name image deletion
                const carproof_file_name = data[carProofPictureURL] || '';  // carproof image field
                if (carproof_file_name) {
                    await deleteImageFromBucket(carproof_file_name, id);
                }
                // Handle driverproof_file_name image deletion
                const driverproof_file_name = data[driverProofPictureURL] || '';  // driverproof image field
                if (driverproof_file_name) {
                    await deleteImageFromBucket(driverproof_file_name, id);
                }
                // Optionally delete the Firestore document after image deletion
                await docRef.delete();
                console.log("Document and images deleted successfully.");
            } catch (error) {
                console.error("Error deleting document and images:", error);
            }
        };

        // A photo file can be shared: a menu copied to another branch, or one picture used
        // for several dishes. Removing it from one dish or store must not blank the others,
        // so a file is only deleted when no other dish or store still points to it.
        const PHOTO_REFERENCES = [
            ['vendor_products', 'photo', '=='],
            ['vendor_products', 'photos', 'array-contains'],
            ['vendors', 'photo', '=='],
            ['vendors', 'photos', 'array-contains'],
            ['vendors', 'restaurantMenuPhotos', 'array-contains'],
        ];
        // ownerId: the dish or store the photo is being removed from, which may still hold it.
        const isPhotoUsedElsewhere = async (imageUrl, ownerId) => {
            try {
                for (const [collection, field, op] of PHOTO_REFERENCES) {
                    const snap = await database.collection(collection).where(field, op, imageUrl).limit(2).get();
                    if (snap.docs.some(doc => doc.id !== ownerId)) return true;
                }
                return false;
            } catch (error) {
                // If we can't tell, keep the file: an unused file costs little, a missing one breaks a page.
                return true;
            }
        };

        const deleteImageFromBucket = async (imageUrl, ownerId) => {
            try {
                if (await isPhotoUsedElsewhere(imageUrl, ownerId)) {
                    console.log("Image kept: still used by another dish or store.");
                    return;
                }
                const storageRef = firebase.storage().ref();
                // Check if the imageUrl is a full URL or just a child path
                let oldImageUrlRef;
                if (imageUrl.includes('https://')) {
                    // Full URL
                    oldImageUrlRef = storageRef.storage.refFromURL(imageUrl);
                } else {
                    // Child path, use ref instead of refFromURL
                    oldImageUrlRef = storageRef.storage.ref(imageUrl);
                }
                var envBucket = "<?php echo env('FIREBASE_STORAGE_BUCKET'); ?>";
                var imageBucket = oldImageUrlRef.bucket;
                // Check if the bucket name matches
                if (imageBucket === envBucket) {
                    // Delete the image
                    await oldImageUrlRef.delete();
                    console.log("Image deleted successfully.");
                }
            } catch (error) {
            }
        };

        function exportData(dt, format, config) {
            const {
                columns,
                fileName = 'Export',
            } = config;
            const filteredRecords = dt.ajax.json().filteredData;
            const fieldTypes = {};
            const dataMapper = (record) => {
                return columns.map((col) => {
                    const value = record[col.key];
                    if (!fieldTypes[col.key]) {
                        if (value === true || value === false) {
                            fieldTypes[col.key] = 'boolean';
                        } else if (value && typeof value === 'object' && value.seconds) {
                            fieldTypes[col.key] = 'date';
                        } else if (typeof value === 'number') {
                            fieldTypes[col.key] = 'number';
                        } else if (typeof value === 'string') {
                            fieldTypes[col.key] = 'string';
                        } else {
                            fieldTypes[col.key] = 'string';
                        }
                    }
                    switch (fieldTypes[col.key]) {
                        case 'boolean':
                            return value ? 'Yes' : 'No';
                       /*  case 'date':
                            return value ? new Date(value.seconds * 1000).toLocaleString() : '-'; */
                        case 'date':
                            return value?.toDate ? value.toDate().toLocaleString() :
                                (value.seconds ? new Date(value.seconds * 1000).toLocaleString() : '-');
                        case 'number':
                            return typeof value === 'number' ? value : 0;
                        case 'string':
                        default:
                            // Firestore text arrives HTML-escaped (admin-safety.js); files get the real characters.
                            return typeof value === 'string' && window.adminSafety ? (adminSafety.decodeText(value) || '-') : (value || '-');
                    }
                });
            };
            const tableData = filteredRecords.map(dataMapper);
            const data = [columns.map(col => col.header), ...tableData];
            const columnWidths = columns.map((_, colIndex) =>
                Math.max(...data.map(row => row[colIndex]?.toString().length || 0))
            );
            if (format === 'csv') {
                const csv = data.map(row => row.map(cell => {
                    if (typeof cell === 'string' && (cell.includes(',') || cell.includes('\n') || cell.includes('"'))) {
                        return `"${cell.replace(/"/g, '""')}"`;
                    }
                    return cell;
                }).join(',')).join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                saveAs(blob, `${fileName}.csv`);
            } else if (format === 'excel') {
                const ws = XLSX.utils.aoa_to_sheet(data, { cellDates: true });
                ws['!cols'] = columnWidths.map(width => ({ wch: Math.min(width + 5, 30) }));
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Data');
                XLSX.writeFile(wb, `${fileName}.xlsx`);
            } else if (format === 'pdf') {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('l', 'mm', 'a4');
                doc.setFontSize(12);
                doc.text(fileName, 14, 16);
                doc.autoTable({
                    head: [columns.map(col => col.header)],
                    body: tableData,
                    startY: 20,
                    theme: 'striped',
                    styles: {
                        cellPadding: 1,
                        fontSize: 8,
                        overflow: 'linebreak',
                    },
                    columnStyles: {
                        0: { cellWidth: 'auto' },
                    },
                    margin: { top: 30, bottom: 30 },
                    pageBreak: 'auto',
                });
                doc.save(`${fileName}.pdf`);
            } else {
                console.error('Unsupported format');
            }
        }

        function showError(msg) {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append(`<p>${msg}</p>`);
            window.scrollTo(0, 0);
            return false;
        }

        function encodeGeohash(latitude, longitude, precision = 10) {

            const BASE32 = "0123456789bcdefghjkmnpqrstuvwxyz";
            let idx = 0;
            let bit = 0;
            let even = true;
            let geohash = "";

            let latMin = -90, latMax = 90;
            let lonMin = -180, lonMax = 180;

            while (geohash.length < precision) {
                if (even) {
                    let mid = (lonMin + lonMax) / 2;
                    if (longitude > mid) {
                        idx = idx * 2 + 1;
                        lonMin = mid;
                    } else {
                        idx = idx * 2;
                        lonMax = mid;
                    }
                } else {
                    let mid = (latMin + latMax) / 2;
                    if (latitude > mid) {
                        idx = idx * 2 + 1;
                        latMin = mid;
                    } else {
                        idx = idx * 2;
                        latMax = mid;
                    }
                }
                even = !even;

                if (++bit == 5) {
                    geohash += BASE32.charAt(idx);
                    bit = 0;
                    idx = 0;
                }
            }

            return geohash;
        }
        
    </script>

    @auth
    <script>
        window.ADMIN_FCM_CONFIG = {
            userId: @json(isset($admin_auth_user) ? ($admin_auth_user['id'] ?? '') : ''),
            email: @json(isset($admin_auth_user) ? ($admin_auth_user['email'] ?? '') : ''),
            name: @json(isset($admin_auth_user) ? ($admin_auth_user['name'] ?? '') : ''),
            vapidKey: @json($firebase_vapid_key ?? ''),
            soundUrl: @json(asset('sounds/admin_notify.wav')),
            saveUrl: @json(url('/admin/fcm-token')),
            csrfToken: @json(csrf_token())
        };
    </script>
    <script src="{{ asset('js/admin-fcm.js') }}?v={{ @filemtime(public_path('js/admin-fcm.js')) }}"></script>
    @include('partials.new_vendor_bell')
    @endauth

    @yield('scripts')

</body>
</html>