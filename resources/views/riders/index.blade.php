@extends('layouts.app')

{{-- One list of every rider, whatever section is selected: the same riders do
     store, shop, restaurant and parcel deliveries. Rules live in public/js/riders.js. --}}

@section('content')
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">Riders</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                    <li class="breadcrumb-item active">Riders</li>
                </ol>
            </div>
        </div>
        <div class="container-fluid">
            <div class="admin-top-section">
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex top-title-section pb-4 justify-content-between">
                            <div class="d-flex top-title-left align-self-center">
                                <span class="icon mr-3"><img src="{{ asset('images/driver.png') }}"></span>
                                <h3 class="mb-0">Riders</h3>
                                <span class="counter ml-3 total_count"></span>
                            </div>
                            <div class="d-flex top-title-right align-self-center">
                                <div class="select-box pl-3">
                                    <select class="form-control" id="zone_filter">
                                        <option value="">All zones</option>
                                    </select>
                                </div>
                                <div class="select-box pl-3">
                                    <select class="form-control" id="status_filter">
                                        <option value="">All statuses</option>
                                        <option value="online">Online now</option>
                                        <option value="offline">Offline</option>
                                        <option value="pending">Pending approval</option>
                                        <option value="blocked">Blocked</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if (in_array('drivers.edit', json_decode(@session('user_permissions'), true) ?: []))
                <div class="card border mb-4" id="fix_card">
                    <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h4 class="mb-1">Every rider does Delivery + Parcel</h4>
                            <p class="mb-0 text-muted" id="fix_summary">Checking riders…</p>
                        </div>
                        <button type="button" class="btn btn-primary rounded-full" id="fix_open" style="display:none;">Set up all riders for Delivery + Parcel</button>
                    </div>
                    <div class="card-body border-top" id="fix_panel" style="display:none;">
                        <div class="form-group" id="fix_section_row" style="display:none;">
                            <label for="fix_section">Parcel section for riders who don't have one yet</label>
                            <select class="form-control" id="fix_section" style="max-width:420px;"></select>
                        </div>
                        <p id="fix_preview"></p>
                        <p class="text-muted mb-3">This only adds services. No rider is taken offline, and orders and wallets are not touched. Riders that belong to one store, and cab or rental-only riders, are skipped.</p>
                        <button type="button" class="btn btn-primary mr-2" id="fix_confirm">Apply</button>
                        <button type="button" class="btn btn-default" id="fix_cancel">Cancel</button>
                        <p class="mt-3 mb-0" id="fix_result"></p>
                    </div>
                </div>
                @endif

                <div class="table-list">
                    <div class="row">
                        <div class="col-12">
                            <div class="card border">
                                <div class="card-header d-flex justify-content-between align-items-center border-0">
                                    <div class="card-header-title">
                                        <h3 class="text-dark-2 mb-2 h4">All riders</h3>
                                        <p class="mb-0 text-dark-2">Store, shop, restaurant and parcel riders in one list, whatever section is selected.</p>
                                    </div>
                                    <div class="card-header-right d-flex align-items-center">
                                        <div class="card-header-btn mr-3">
                                            <a class="btn-primary btn rounded-full" href="{!! route('drivers.create') !!}"><i class="mdi mdi-plus mr-2"></i>{{ trans('lang.drivers_create') }}</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive m-t-10">
                                        <table id="riderTable" class="display nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Rider</th>
                                                    <th>Zone</th>
                                                    <th>Does</th>
                                                    <th>Status</th>
                                                    <th>Orders</th>
                                                    <th>Wallet</th>
                                                    <th>{{ trans('lang.actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/riders.js') }}"></script>
    <script type="text/javascript">
        var R = window.GeelivaRiders;
        var riders = [];          // in-scope riders, each with .id
        var zoneNames = {};
        var parcelSections = [];
        var orderCounts = {};     // rider id -> total orders, filled per visible page
        var placeholderImage = '';

        var routes = {
            view: '{{ route('drivers.view', ':id') }}',
            edit: '{{ route('drivers.edit', ':id') }}',
            documents: '{{ route('drivers.document', ':id') }}',
            wallet: '{{ route('users.walletstransaction', ':id') }}',
        };
        var STATUS_BADGES = {
            online: '<span class="badge badge-success">Online</span>',
            offline: '<span class="badge badge-secondary">Offline</span>',
            pending: '<span class="badge badge-warning">Pending approval</span>',
            blocked: '<span class="badge badge-danger">Blocked</span>',
        };

        function esc(value) {
            return $('<div>').text(value === undefined || value === null ? '' : String(value)).html();
        }

        function link(route, id) {
            return route.replace(':id', id);
        }

        function servicesBadges(rider) {
            var list = R.services(rider);
            return [[R.DELIVERY, 'Delivery'], [R.PARCEL, 'Parcel']].map(function(pair) {
                var has = list.indexOf(pair[0]) >= 0;
                return '<span class="badge ' + (has ? 'badge-info' : 'badge-secondary') + '" style="' + (has ? '' : 'opacity:.5;') + '">' + pair[1] + '</span>';
            }).join(' ');
        }

        function row(rider) {
            var name = ((rider.firstName || '') + ' ' + (rider.lastName || '')).trim() || '-';
            var phone = ((rider.countryCode || '') + ' ' + (rider.phoneNumber || '')).trim();
            var photo = rider.profilePictureURL || placeholderImage;
            var zone = rider.zoneId ? (zoneNames[rider.zoneId] || '-') : '<span class="text-danger">No zone: gets no orders</span>';
            var wallet = Math.round(parseFloat(rider.wallet_amount) || 0).toLocaleString('en-US') + ' FCFA';
            var orders = orderCounts.hasOwnProperty(rider.id) ? orderCounts[rider.id] : '<span class="text-muted" data-orders="' + esc(rider.id) + '">…</span>';
            var actions = '<span class="action-btn">' +
                '<a href="' + link(routes.documents, rider.id) + '" title="{{ trans('lang.document') }}"><i class="fa fa-file"></i></a>' +
                '<a href="' + link(routes.wallet, 'driverID=' + rider.id) + '" title="{{ trans('lang.wallet_transaction') }}"><i class="mdi mdi-wallet"></i></a>' +
                '<a href="' + link(routes.view, rider.id) + '" title="{{ trans('lang.view') }}"><i class="mdi mdi-eye"></i></a>' +
                '<a href="' + link(routes.edit, rider.id) + '" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>' +
                '</span>';
            return [
                '<img class="rounded" style="width:40px" src="' + esc(photo) + '" onerror="this.onerror=null;this.src=\'' + esc(placeholderImage) + '\'"> ' +
                    '<a href="' + link(routes.view, rider.id) + '">' + esc(name) + '</a><br><small class="text-muted">' + esc(phone) + '</small>',
                zone,
                servicesBadges(rider),
                STATUS_BADGES[R.status(rider)],
                orders,
                wallet,
                actions,
            ];
        }

        var table = $('#riderTable').DataTable({
            pageLength: 25,
            ordering: false, // newest riders first, as loaded
            language: datatableLang,
            drawCallback: countVisibleOrders,
        });

        function filtered() {
            var zone = $('#zone_filter').val();
            var status = $('#status_filter').val();
            return riders.filter(function(r) {
                return (!zone || r.zoneId === zone) && (!status || R.status(r) === status);
            });
        }

        function render() {
            var list = filtered();
            $('.total_count').text(list.length);
            table.clear().rows.add(list.map(row)).draw();
        }

        // Store/shop/restaurant orders plus parcels, for the riders on screen only.
        function countVisibleOrders() {
            $('#riderTable [data-orders]').each(function() {
                var cell = $(this);
                var id = cell.attr('data-orders');
                Promise.all([
                    database.collection('vendor_orders').where('driverID', '==', id).get(),
                    database.collection('parcel_orders').where('driverId', '==', id).get(),
                ]).then(function(snaps) {
                    orderCounts[id] = snaps[0].size + snaps[1].size;
                    cell.replaceWith(String(orderCounts[id]));
                }).catch(function(e) {
                    console.error('Riders: order count failed for', id, e);
                    cell.replaceWith('-');
                });
            });
        }

        function riderNeedsFix(rider) {
            return R.fixUpdate(rider, 'any') !== null;
        }

        function updateFixSummary() {
            if (!$('#fix_card').length) return;
            var todo = riders.filter(riderNeedsFix).length;
            if (todo === 0) {
                $('#fix_summary').text('All ' + riders.length + ' riders already get store, shop, restaurant and parcel orders.');
                $('#fix_open').hide();
            } else {
                $('#fix_summary').text(todo + ' of ' + riders.length + ' riders are missing Delivery or Parcel, so they miss some orders.');
                $('#fix_open').show();
            }
        }

        function preview() {
            var section = $('#fix_section').val();
            var getParcel = 0, getDelivery = 0, getSection = 0, done = 0;
            riders.forEach(function(r) {
                var update = R.fixUpdate(r, section);
                if (!update) { done++; return; }
                var list = R.services(r);
                if (list.indexOf(R.PARCEL) === -1) getParcel++;
                if (list.indexOf(R.DELIVERY) === -1) getDelivery++;
                if (update.parcelSectionId) getSection++;
            });
            $('#fix_preview').html(
                '<b>' + getParcel + '</b> riders will get Parcel, <b>' + getDelivery + '</b> will get Delivery, ' +
                '<b>' + getSection + '</b> will get the parcel section. <b>' + done + '</b> are already set up.');
        }

        $('#fix_open').on('click', function() {
            $('#fix_result').text('');
            $('#fix_section').empty();
            parcelSections.forEach(function(s) {
                $('#fix_section').append($('<option>').attr('value', s.id).text(s.name || s.id));
            });
            if (parcelSections.length === 0) {
                $('#fix_preview').html('<span class="text-danger">No active parcel section found. Create or enable one under Sections first.</span>');
                $('#fix_section_row').hide();
                $('#fix_confirm').prop('disabled', true);
            } else {
                $('#fix_section_row').toggle(parcelSections.length > 1);
                $('#fix_confirm').prop('disabled', false);
                preview();
            }
            $('#fix_panel').show();
        });
        $('#fix_section').on('change', preview);
        $('#fix_cancel').on('click', function() { $('#fix_panel').hide(); });

        $('#fix_confirm').on('click', async function() {
            var section = $('#fix_section').val();
            var jobs = riders.map(function(r) { return { rider: r, update: R.fixUpdate(r, section) }; })
                .filter(function(job) { return job.update; });
            $('#fix_confirm').prop('disabled', true);
            $('#fix_result').text('Updating ' + jobs.length + ' riders…');
            var updated = 0, failed = [];
            for (var i = 0; i < jobs.length; i += 400) {
                var chunk = jobs.slice(i, i + 400);
                var batch = database.batch();
                chunk.forEach(function(job) { batch.update(database.collection('users').doc(job.rider.id), job.update); });
                try {
                    await batch.commit();
                    chunk.forEach(function(job) { Object.assign(job.rider, job.update); });
                    updated += chunk.length;
                } catch (e) {
                    console.error('Riders: batch update failed', e);
                    chunk.forEach(function(job) { failed.push(((job.rider.firstName || '') + ' ' + (job.rider.lastName || '')).trim() || job.rider.id); });
                }
            }
            $('#fix_result').html('<b>' + updated + '</b> riders updated.' +
                (failed.length ? ' <span class="text-danger">Not updated: ' + esc(failed.join(', ')) + '</span>' : ''));
            $('#fix_confirm').prop('disabled', false);
            updateFixSummary();
            render();
        });

        $('#zone_filter, #status_filter').on('change', render);

        $(document).ready(async function() {
            var preset = new URLSearchParams(window.location.search).get('status');
            if (preset) $('#status_filter').val(preset);
            jQuery('#data-table_processing').show();
            try {
                var results = await Promise.all([
                    database.collection('users').where('role', '==', 'driver').get(),
                    database.collection('zone').get(),
                    database.collection('sections').where('isActive', '==', true).get(),
                    database.collection('settings').doc('placeHolderImage').get(),
                ]);
                riders = results[0].docs.map(function(doc) {
                    var data = doc.data();
                    data.id = doc.id;
                    return data;
                }).filter(R.inScope);
                riders.sort(function(a, b) {
                    var at = a.createdAt && a.createdAt.toMillis ? a.createdAt.toMillis() : 0;
                    var bt = b.createdAt && b.createdAt.toMillis ? b.createdAt.toMillis() : 0;
                    return bt - at;
                });
                results[1].docs.forEach(function(doc) {
                    zoneNames[doc.id] = doc.data().name || doc.id;
                    $('#zone_filter').append($('<option>').attr('value', doc.id).text(doc.data().name || doc.id));
                });
                parcelSections = results[2].docs.map(function(doc) {
                    var data = doc.data();
                    data.id = doc.id;
                    return data;
                }).filter(function(s) { return s.serviceTypeFlag === R.PARCEL; });
                placeholderImage = (results[3].data() || {}).image || '';
                updateFixSummary();
                render();
            } catch (e) {
                console.error('Riders: loading failed', e);
                $('#fix_summary').text('Could not load riders. Reload the page.');
            }
            jQuery('#data-table_processing').hide();
        });
    </script>
@endsection
