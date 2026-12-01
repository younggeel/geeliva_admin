{{-- Store pickup location: map pin or the device's current location instead of typing
     coordinates. Fills the hidden .vendor_latitude / .vendor_longitude inputs that the
     page's existing validation, zone check and save code already read. --}}
<div class="form-group row width-100">
    <label class="col-3 control-label">Store location</label>
    <div class="col-9">
        <div class="alert alert-warning py-2 mb-2">
            <strong>Note:</strong> ensure this is the location of the store or restaurant where the rider will pick up orders.
        </div>
        <button type="button" class="btn btn-primary btn-sm mb-2" id="store_loc_current">
            <i class="mdi mdi-crosshairs-gps"></i> Use my current location
        </button>
        <span class="text-muted ml-2" id="store_loc_status">Or click on the map / drag the pin to the store.</span>
        <div id="store_loc_map" style="height:320px;border-radius:6px"></div>
        <input type="hidden" class="vendor_latitude">
        <input type="hidden" class="vendor_longitude">
        <div id="error3" class="err"></div>
        <div id="error4" class="err"></div>
    </div>
</div>
<script>
window.storeLocationPicker = (function () {
    var map, marker;
    var DOUALA = [4.0511, 9.7679];
    function el(sel) { return document.querySelector(sel); }
    function status(text) { el('#store_loc_status').textContent = text; }

    function set(lat, lng, zoom) {
        el('.vendor_latitude').value = lat.toFixed(7);
        el('.vendor_longitude').value = lng.toFixed(7);
        if (!map) return;
        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                var p = marker.getLatLng();
                set(p.lat, p.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }
        map.setView([lat, lng], zoom || Math.max(map.getZoom(), 16));
        status('Pin set: ' + lat.toFixed(5) + ', ' + lng.toFixed(5));
    }

    // Moves the pin to whatever is in the hidden inputs (the edit page fills them later).
    function sync() {
        var lat = parseFloat(el('.vendor_latitude').value);
        var lng = parseFloat(el('.vendor_longitude').value);
        if (!isNaN(lat) && !isNaN(lng)) set(lat, lng, 16);
    }

    function start() {
        map = L.map('store_loc_map').setView(DOUALA, 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        map.on('click', function (e) { set(e.latlng.lat, e.latlng.lng); });
        setTimeout(function () { map.invalidateSize(); sync(); }, 300);
    }

    // Pages without the admin layout (vendor sign-up) don't load Leaflet themselves.
    function withLeaflet(done) {
        if (typeof L !== 'undefined') return done();
        var css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(css);
        var js = document.createElement('script');
        js.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        js.onload = done;
        js.onerror = function () { status('Map could not load. Use your current location.'); };
        document.head.appendChild(js);
    }

    document.addEventListener('DOMContentLoaded', function () {
        withLeaflet(start);
        el('#store_loc_current').addEventListener('click', function () {
            if (!navigator.geolocation) { status('This browser cannot share its location.'); return; }
            status('Getting your location…');
            navigator.geolocation.getCurrentPosition(function (pos) {
                set(pos.coords.latitude, pos.coords.longitude, 17);
            }, function () {
                status('Location not available. Allow location access or click on the map.');
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    });

    return { sync: sync };
})();
</script>
