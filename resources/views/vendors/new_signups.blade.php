@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <div class="d-flex top-title-section justify-content-between">
                <div class="d-flex top-title-left align-self-center">
                    <span class="icon mr-3"><img src="{{ asset('images/vendor.png') }}"></span>
                    <h3 class="mb-0">New vendor sign-ups</h3>
                    <span class="counter ml-3 total_count"></span>
                </div>
            </div>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ url('/vendors') }}">{{ trans('lang.vendor_list') }}</a></li>
                <li class="breadcrumb-item active">New sign-ups</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center mb-3" style="gap:12px">
            <label class="mb-0">Signed up in the last</label>
            <select id="ns_days" class="form-control" style="width:auto">
                <option value="7">7 days</option>
                <option value="30" selected>30 days</option>
                <option value="90">90 days</option>
            </select>
            <label class="mb-0 ml-md-3">Show</label>
            <select id="ns_filter" class="form-control" style="width:auto">
                <option value="all">Everyone</option>
                <option value="review">Documents to review</option>
                <option value="setup">Setup not finished</option>
                <option value="approved">Approved</option>
            </select>
        </div>

        <div class="row mb-3" id="ns_stats">
            <div class="col-6 col-md"><div class="card border"><div class="card-body">
                <p class="mb-1 text-dark-2">Signed up</p><h3 class="mb-0" id="ns_total">–</h3>
            </div></div></div>
            <div class="col-6 col-md"><div class="card border"><div class="card-body">
                <p class="mb-1 text-dark-2">Today</p><h3 class="mb-0" id="ns_today">–</h3>
            </div></div></div>
            <div class="col-6 col-md"><div class="card border border-primary"><div class="card-body">
                <p class="mb-1 text-dark-2">Documents to review</p><h3 class="mb-0 text-primary" id="ns_review">–</h3>
            </div></div></div>
            <div class="col-6 col-md"><div class="card border"><div class="card-body">
                <p class="mb-1 text-dark-2">Setup not finished</p><h3 class="mb-0 text-warning" id="ns_setup">–</h3>
            </div></div></div>
            <div class="col-6 col-md"><div class="card border"><div class="card-body">
                <p class="mb-1 text-dark-2">Approved</p><h3 class="mb-0 text-success" id="ns_approved">–</h3>
            </div></div></div>
        </div>

        <div class="card border">
            <div class="card-body">
                <div id="ns_message" class="text-muted mb-2">Loading…</div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Vendor</th>
                                <th>Contact</th>
                                <th>Signed up</th>
                                <th>Store</th>
                                <th>Documents</th>
                                <th>Next step</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="ns_rows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Runs on jQuery ready: the panel holds it until its Firebase admin sign-in settles.
$(function () {
    var documentUrl = @json(url('vendors/document-list')) + '/';
    var editUrl = @json(url('vendor/edit')) + '/';
    var vendors = [];

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    // Which follow-up a vendor needs, from their account, store and documents.
    function nextStep(v) {
        if (v.verified) {
            return v.storeName ? { key: 'approved', label: 'Approved', badge: 'success' }
                : { key: 'setup', label: 'Approved, no store yet', badge: 'warning' };
        }
        if (v.docs.uploaded > 0) return { key: 'review', label: 'Review documents', badge: 'primary' };
        if (v.docs.rejected > 0) return { key: 'setup', label: 'Waiting for re-upload', badge: 'danger' };
        if (v.docs.missing > 0) return { key: 'setup', label: 'Documents not uploaded', badge: 'warning' };
        if (!v.storeName) return { key: 'setup', label: 'No store yet', badge: 'warning' };
        return { key: 'review', label: 'Approve vendor', badge: 'primary' };
    }

    async function load() {
        var days = parseInt($('#ns_days').val(), 10);
        var from = new Date();
        from.setHours(0, 0, 0, 0);
        from.setDate(from.getDate() - days + 1);
        $('#ns_message').text('Loading…').show();
        $('#ns_rows').empty();

        try {
            var [usersSnap, requiredSnap] = await Promise.all([
                database.collection('users').where('role', '==', 'vendor')
                    .where('createdAt', '>=', firebase.firestore.Timestamp.fromDate(from))
                    .orderBy('createdAt', 'desc').get(),
                database.collection('documents').where('enable', '==', true).where('type', '==', 'vendor').get(),
            ]);
            var requiredIds = requiredSnap.docs.map(function (d) { return d.id; });

            vendors = await Promise.all(usersSnap.docs.map(async function (doc) {
                var u = doc.data();
                var [verifySnap, storeSnap] = await Promise.all([
                    database.collection('documents_verify').doc(doc.id).get(),
                    u.vendorID ? database.collection('vendors').doc(u.vendorID).get() : Promise.resolve(null),
                ]);
                var uploadedDocs = (verifySnap.exists && verifySnap.data().documents) || [];
                var docs = { uploaded: 0, approved: 0, rejected: 0, missing: 0 };
                requiredIds.forEach(function (id) {
                    var d = uploadedDocs.find(function (x) { return x.documentId === id; });
                    var status = d && d.status;
                    if (status === 'uploaded' || status === 'approved' || status === 'rejected') docs[status]++;
                    else docs.missing++;
                });
                return {
                    id: doc.id,
                    name: ((u.firstName || '') + ' ' + (u.lastName || '')).trim() || u.email || 'No name',
                    phone: ((u.countryCode || '') + (u.phoneNumber || '')).trim(),
                    email: u.email || '',
                    createdAt: u.createdAt && u.createdAt.toDate ? u.createdAt.toDate() : null,
                    verified: u.isDocumentVerify === true,
                    active: u.active === true,
                    storeName: storeSnap && storeSnap.exists ? (storeSnap.data().title || 'Unnamed store') : '',
                    docs: docs,
                    required: requiredIds.length,
                };
            }));
            vendors.forEach(function (v) { v.step = nextStep(v); });
            render();
        } catch (e) {
            console.error(e);
            $('#ns_message').text('Could not load sign-ups: ' + (e && e.message ? e.message : e)).show();
        }
    }

    function render() {
        var startOfToday = new Date();
        startOfToday.setHours(0, 0, 0, 0);
        var count = function (key) { return vendors.filter(function (v) { return v.step.key === key; }).length; };
        $('#ns_total').text(vendors.length);
        $('.total_count').text(vendors.length);
        $('#ns_today').text(vendors.filter(function (v) { return v.createdAt && v.createdAt >= startOfToday; }).length);
        $('#ns_review').text(count('review'));
        $('#ns_setup').text(count('setup'));
        $('#ns_approved').text(count('approved'));

        var filter = $('#ns_filter').val();
        var shown = vendors.filter(function (v) { return filter === 'all' || v.step.key === filter; });
        $('#ns_message').text(shown.length ? '' : 'No vendors here.').toggle(!shown.length);

        $('#ns_rows').html(shown.map(function (v) {
            var digits = v.phone.replace(/\D/g, '');
            var contact = [];
            if (v.phone) {
                contact.push('<a href="https://wa.me/' + digits + '" target="_blank" rel="noopener"><i class="mdi mdi-whatsapp"></i> ' + esc(v.phone) + '</a>');
                contact.push('<a href="tel:+' + digits + '">Call</a>');
            }
            if (v.email) contact.push('<a href="mailto:' + esc(v.email) + '">' + esc(v.email) + '</a>');
            var docs = v.required
                ? [v.docs.approved + '/' + v.required + ' approved',
                    v.docs.uploaded ? '<span class="text-primary">' + v.docs.uploaded + ' to review</span>' : '',
                    v.docs.rejected ? '<span class="text-danger">' + v.docs.rejected + ' rejected</span>' : '',
                    v.docs.missing ? '<span class="text-warning">' + v.docs.missing + ' missing</span>' : '']
                    .filter(Boolean).join('<br>')
                : 'None required';
            return '<tr>' +
                '<td><strong>' + esc(v.name) + '</strong>' + (v.active ? '' : '<br><small class="text-muted">Inactive</small>') + '</td>' +
                '<td>' + (contact.join('<br>') || '—') + '</td>' +
                '<td>' + (v.createdAt ? esc(moment(v.createdAt).format('D MMM YYYY, HH:mm')) + '<br><small class="text-muted">' + esc(moment(v.createdAt).fromNow()) + '</small>' : '—') + '</td>' +
                '<td>' + (v.storeName ? esc(v.storeName) : '<span class="text-muted">Not created</span>') + '</td>' +
                '<td>' + docs + '</td>' +
                '<td><span class="badge badge-' + v.step.badge + ' py-2 px-3">' + esc(v.step.label) + '</span></td>' +
                '<td class="text-nowrap"><a class="btn btn-sm btn-primary" href="' + documentUrl + encodeURIComponent(v.id) + '">Documents</a> ' +
                '<a class="btn btn-sm btn-outline-secondary" href="' + editUrl + encodeURIComponent(v.id) + '">Edit</a></td>' +
                '</tr>';
        }).join(''));
    }

    $('#ns_days').on('change', load);
    $('#ns_filter').on('change', render);
    load();
});
</script>
@endsection
