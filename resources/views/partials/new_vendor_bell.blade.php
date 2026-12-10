{{-- Header bell: newest vendor accounts, live. The badge counts sign-ups since
     this browser last opened the bell (first visit: the last 7 days). --}}
<script>
// Runs on jQuery ready: the panel holds it until its Firebase admin sign-in settles.
$(function () {
    var bell = document.getElementById('new_vendor_bell');
    if (!bell || typeof database === 'undefined') return;

    var SEEN_KEY = 'newVendorBellSeenAt';
    var signupsUrl = @json(url('vendors/new-signups'));
    var latest = [];

    function lastSeen() {
        try {
            var saved = parseInt(localStorage.getItem(SEEN_KEY), 10);
            if (saved) return saved;
        } catch (e) {}
        return Date.now() - 7 * 24 * 3600 * 1000;
    }

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function render() {
        var seen = lastSeen();
        var unseen = latest.filter(function (v) { return v.at && v.at > seen; }).length;
        $('#new_vendor_bell_count').text(unseen >= latest.length && latest.length >= 8 ? '8+' : unseen).toggle(unseen > 0);
        $('#new_vendor_bell_list').html(latest.length ? latest.map(function (v) {
            return '<a class="dropdown-item" style="white-space:normal" href="' + signupsUrl + '">' +
                (v.at && v.at > seen ? '<span class="badge badge-danger mr-1">new</span>' : '') +
                '<strong>' + esc(v.name) + '</strong>' +
                (v.verified ? ' <span class="text-success">✓</span>' : '') +
                '<br><small class="text-muted">' + esc(v.phone || v.email) +
                (v.at ? ' · ' + esc(moment(v.at).fromNow()) : '') + '</small></a>';
        }).join('') : '<div class="dropdown-item text-muted">No vendors yet.</div>');
    }

    database.collection('users').where('role', '==', 'vendor')
        .orderBy('createdAt', 'desc').limit(8)
        .onSnapshot(function (snap) {
            latest = snap.docs.map(function (doc) {
                var u = doc.data();
                return {
                    name: ((u.firstName || '') + ' ' + (u.lastName || '')).trim() || u.email || 'New vendor',
                    phone: ((u.countryCode || '') + (u.phoneNumber || '')).trim(),
                    email: u.email || '',
                    at: u.createdAt && u.createdAt.toMillis ? u.createdAt.toMillis() : 0,
                    verified: u.isDocumentVerify === true,
                };
            });
            render();
        }, function (error) {
            console.warn('New vendor bell:', error);
            $('#new_vendor_bell_list').html('<div class="dropdown-item text-muted">Could not load sign-ups.</div>');
        });

    // Opening the bell marks everything in it as seen.
    $(bell).on('shown.bs.dropdown', function () {
        try { localStorage.setItem(SEEN_KEY, String(Date.now())); } catch (e) {}
        setTimeout(render, 3000);
    });
});
</script>
