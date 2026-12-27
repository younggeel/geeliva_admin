@extends('layouts.app')

{{-- The running message and the slide show at the top of the customer app. Saved in
     settings/home_highlights, which the app follows live. Rules live in public/js/app-home.js. --}}

@section('content')
    <style>
        .ah-running { background: #FF6839; color: #1b1b1b; font-weight: 600; border-radius: 6px; overflow: hidden; white-space: nowrap; padding: 8px 0; }
        .ah-running span { display: inline-block; padding-left: 100%; animation: ah-run 14s linear infinite; }
        @keyframes ah-run { to { transform: translateX(-100%); } }
        .ah-photo { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; background: #eee; }
        .ah-list { max-height: 460px; overflow-y: auto; }
        .ah-row { display: flex; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee; }
        .ah-row .ah-name { flex: 1; min-width: 0; padding: 0 12px; }
        .ah-row .btn { margin-left: 4px; }
        .ah-no-add .btn { display: none; }
    </style>
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">App home screen</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                    <li class="breadcrumb-item active">App home screen</li>
                </ol>
            </div>
        </div>
        <div class="container-fluid">
            <div class="alert alert-danger" id="ah_error" style="display:none;"></div>

            <div class="card border mb-4">
                <div class="card-body">
                    <h4 class="mb-1">Running message</h4>
                    <p class="text-muted">Runs across the top of the customer app. Customers who have the app open see it right away.</p>
                    <p>Now: <span class="badge badge-secondary" id="ah_status">Loading…</span></p>
                    <div class="form-group">
                        <label for="ah_text">Message</label>
                        <input type="text" class="form-control" id="ah_text" maxlength="200" placeholder="Free delivery in Buea this weekend">
                    </div>
                    <div class="form-group">
                        <label for="ah_text_fr">Message in French (optional; French customers see the one above if this is empty)</label>
                        <input type="text" class="form-control" id="ah_text_fr" maxlength="200" placeholder="Livraison gratuite à Buea ce week-end">
                    </div>
                    <div class="ah-running mb-3" id="ah_preview" style="display:none;"><span></span></div>
                    <button type="button" class="btn btn-primary" id="ah_send" disabled>Send to the app</button>
                    <button type="button" class="btn btn-default" id="ah_off" disabled>Take the message down</button>
                    <span class="ml-2" id="ah_message_result"></span>
                </div>
            </div>

            <div class="card border mb-4">
                <div class="card-body">
                    <h4 class="mb-1">Delivery banner</h4>
                    <p class="text-muted">The picture under the search bar, now "Fast &amp; Reliable Delivery". Upload your own pictures in App banners: with more than one, they slide. Keep the current one as an example, or remove it there.</p>
                    <p class="text-muted">Best size: 1410 &times; 300 pixels (4.7 to 1), under 300 KB. Keep words away from the edges, which are rounded.</p>
                    <a href="{{ route('settings.app.banners') }}" class="btn btn-default">Open App banners</a>
                </div>
            </div>

            <div class="card border mb-4">
                <div class="card-body">
                    <h4 class="mb-1">Most ordered, on the app home</h4>
                    <p class="text-muted">Shown two side by side, in this order; every few seconds the next two slide in. Each customer only sees stores that are open and deliver to them, so choose some for every zone.</p>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="ah_mode" id="ah_mode_picked" value="picked">
                            <label class="form-check-label" for="ah_mode_picked">Pick myself, from the lists below</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="ah_mode" id="ah_mode_auto" value="auto">
                            <label class="form-check-label" for="ah_mode_auto">Most bought, automatic: the 12 dishes and items bought most in each zone, updated every night</label>
                        </div>
                        <span id="ah_mode_result"></span>
                    </div>
                    <div id="ah_auto" style="display:none;"></div>
                    <div id="ah_picks"></div>
                    <button type="button" class="btn btn-primary mt-3" id="ah_save" disabled>Save</button>
                    <span class="ml-2" id="ah_save_result"></span>
                </div>
            </div>

            <div class="card border">
                <div class="card-body">
                    <h4 class="mb-1">Orders in the last 90 days</h4>
                    <p class="text-muted"> Rejected and cancelled orders are not counted.</p>
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <h5>Restaurants and stores</h5>
                            <input type="text" class="form-control mb-2" id="ah_store_search" placeholder="Search stores" aria-label="Search stores">
                            <div class="ah-list" id="ah_stores"></div>
                        </div>
                        <div class="col-lg-6 mb-4">
                            <h5>Food and items</h5>
                            <div class="d-flex mb-2">
                                <input type="text" class="form-control mr-2" id="ah_food_search" placeholder="Search food" aria-label="Search food">
                                <select class="form-control" id="ah_food_store" aria-label="Show food from">
                                    <option value="">Most ordered, all stores</option>
                                </select>
                            </div>
                            <div class="ah-list" id="ah_foods"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/app-home.js') }}?v={{ @filemtime(public_path('js/app-home.js')) }}"></script>
    <script type="text/javascript">
        var H = window.GeelivaAppHome;
        var highlightsRef = database.collection('settings').doc('home_highlights');
        var stores = {};      // id -> {id, name, photo, zone}
        var foods = {};       // id -> {id, name, photo, storeId, published}
        var counts = { stores: {}, foods: {} };
        var topFoods = [];    // ids of the most ordered dishes
        var picks = [];
        var savedPicks = '[]';
        var mode = 'picked';  // or 'auto': the most bought, see H.autoList
        var autoPicks = [];
        var autoUpdatedAt = null;

        // Names come from stores: only ever set as text, never as HTML.
        function showError(text, e) {
            console.error('App home screen:', text, e);
            $('#ah_error').text(text).show();
        }

        function toStore(doc, zoneNames) {
            var d = doc.data();
            return { id: doc.id, name: String(d.title || doc.id), photo: d.photo || '', zoneId: d.zoneId || '', zone: zoneNames[d.zoneId] || 'No zone' };
        }

        function toFood(doc) {
            var d = doc.data();
            var quantity = Number(d.quantity);
            // As in the app: listed for delivery and in stock (-1 is unlimited).
            var sellable = d.publish === true && d.takeawayOption !== true && (quantity === -1 || quantity >= 1);
            return { id: doc.id, name: String(d.name || doc.id), photo: d.photo || '', storeId: d.vendorID, published: d.publish === true, sellable: sellable };
        }

        /** The dishes with these ids that still exist (Firestore takes 10 ids at a time). */
        async function loadFoods(ids) {
            var missing = ids.filter(function(id) { return !foods[id]; });
            var jobs = [];
            for (var i = 0; i < missing.length; i += 10) {
                jobs.push(database.collection('vendor_products')
                    .where(firebase.firestore.FieldPath.documentId(), 'in', missing.slice(i, i + 10)).get());
            }
            (await Promise.all(jobs)).forEach(function(snap) {
                snap.docs.forEach(function(doc) { foods[doc.id] = toFood(doc); });
            });
        }

        function itemRow(item, detail, buttons) {
            var row = $('<div class="ah-row">');
            row.append($('<img class="ah-photo" alt="">').attr('src', item.photo).on('error', function() { this.style.visibility = 'hidden'; }));
            row.append($('<div class="ah-name">')
                .append($('<div class="font-weight-bold text-truncate">').text(item.name))
                .append($('<small class="text-muted">').text(detail)));
            return row.append(buttons);
        }

        function button(label, title, onClick, disabled) {
            return $('<button type="button" class="btn btn-sm">').addClass(label === 'Add' ? 'btn-primary' : 'btn-default').text(label).attr({ title: title, 'aria-label': title })
                .prop('disabled', !!disabled).on('click', onClick);
        }

        function foodDetail(food) {
            var store = stores[food.storeId];
            return store ? store.name + ' · ' + store.zone : 'Store not found';
        }

        function renderPicks() {
            var box = $('#ah_picks').empty();
            if (!picks.length) box.append($('<p class="mb-0">').text('Nothing chosen yet, so the app shows nothing here. Add stores and food from the lists below.'));
            picks.forEach(function(pick, i) {
                var item = (pick.type === 'store' ? stores : foods)[pick.id];
                var detail = !item ? 'No longer exists: remove it' : pick.type === 'store' ? 'Store · ' + item.zone :
                    'Food · ' + foodDetail(item) + (item.published ? '' : ' · Not published: customers do not see it');
                box.append(itemRow(item || { name: pick.id, photo: '' }, (i + 1) + '. ' + detail, [
                    button('↑', 'Move up', function() { setPicks(H.move(picks, i, -1)); }, i === 0),
                    button('↓', 'Move down', function() { setPicks(H.move(picks, i, 1)); }, i === picks.length - 1),
                    button('Remove', 'Remove from the app home', function() { setPicks(picks.filter(function(_, n) { return n !== i; })); }),
                ]));
            });
            var changed = JSON.stringify(picks) !== savedPicks;
            $('#ah_save').prop('disabled', !changed);
            if (changed) $('#ah_save_result').text('Not saved yet');
        }

        function renderMode() {
            var auto = mode === 'auto';
            $('#ah_mode_' + mode).prop('checked', true);
            $('#ah_picks, #ah_save, #ah_save_result').toggle(!auto);
            $('#ah_stores, #ah_foods').toggleClass('ah-no-add', auto);
            $('#ah_auto').toggle(auto);
            if (!auto) return;
            var box = $('#ah_auto').empty();
            box.append($('<p class="text-muted">').text(autoUpdatedAt ? 'Updated ' + autoUpdatedAt.toLocaleString() + '. Each customer sees the ones from their zone, from stores that are open.' : 'Not updated yet.'));
            if (!autoPicks.length) box.append($('<p class="mb-0">').text('Nothing has been bought yet in the last 90 days, so the app shows nothing here.'));
            autoPicks.forEach(function(pick, i) {
                var item = foods[pick.id];
                var n = counts.foods[pick.id] || 0;
                box.append(itemRow(item || { name: pick.id, photo: '' }, (i + 1) + '. ' + (item ? foodDetail(item) : 'Not found') + ' · ' + n + (n === 1 ? ' order' : ' orders'), []));
            });
        }

        async function setMode(next) {
            var data = { mode: next };
            if (next === 'auto') {
                autoPicks = H.autoList(counts.foods, foods, stores);
                data.auto = autoPicks;
                data.autoUpdatedAt = firebase.firestore.FieldValue.serverTimestamp();
            }
            $('input[name=ah_mode]').prop('disabled', true);
            $('#ah_mode_result').text('Saving…');
            try {
                await highlightsRef.set(data, { merge: true });
                mode = next;
                if (next === 'auto') autoUpdatedAt = new Date();
                $('#ah_mode_result').text('Saved. Customers see it now.');
            } catch (e) {
                console.error('App home screen: choice not saved', e);
                $('#ah_mode_result').text('Not saved. Check your connection and try again.');
            }
            $('input[name=ah_mode]').prop('disabled', false);
            renderMode();
        }

        function setPicks(next) {
            picks = next;
            renderPicks();
            renderStores();
            renderFoods();
        }

        function renderList(box, type, items, itemCounts, detailOf) {
            box.empty();
            if (!items.length) box.append($('<p>').text('Nothing found.'));
            items.forEach(function(item) {
                var n = itemCounts[item.id] || 0;
                var chosen = H.indexOf(picks, type, item.id) !== -1;
                box.append(itemRow(item, n + (n === 1 ? ' order' : ' orders') + ' · ' + detailOf(item),
                    button(chosen ? 'Added' : 'Add', 'Add to the app home', function() {
                        if (picks.length >= H.MAX_PICKS) {
                            $('#ah_save_result').text('The list is full (' + H.MAX_PICKS + '). Remove one first.');
                            document.getElementById('ah_picks').scrollIntoView({ behavior: 'smooth' });
                            return;
                        }
                        setPicks(H.add(picks, type, item.id));
                    }, chosen)));
            });
        }

        function renderStores() {
            renderList($('#ah_stores'), 'store', H.rank(Object.values(stores), counts.stores, $('#ah_store_search').val()), counts.stores,
                function(store) { return store.zone; });
        }

        function renderFoods() {
            var storeId = $('#ah_food_store').val();
            var list = storeId ? Object.values(foods).filter(function(f) { return f.storeId === storeId; }) :
                topFoods.map(function(id) { return foods[id]; }).filter(Boolean);
            list = list.filter(function(f) { return f.published && stores[f.storeId]; });
            renderList($('#ah_foods'), 'food', H.rank(list, counts.foods, $('#ah_food_search').val()), counts.foods, foodDetail);
        }

        function renderMessage(message) {
            var on = message.enabled === true && !!message.text;
            $('#ah_status').text(on ? 'Showing in the app' : 'No message showing').toggleClass('badge-success', on).toggleClass('badge-secondary', !on);
            $('#ah_off').prop('disabled', !on);
        }

        function preview() {
            var text = $('#ah_text').val().trim();
            $('#ah_preview').toggle(!!text).find('span').text(text);
            $('#ah_send').prop('disabled', !text);
        }

        async function saveMessage(enabled, done) {
            var message = { enabled: enabled, text: $('#ah_text').val().trim(), textFr: $('#ah_text_fr').val().trim() };
            $('#ah_send, #ah_off').prop('disabled', true);
            $('#ah_message_result').text('Saving…');
            try {
                await highlightsRef.set({ message: message }, { merge: true });
                renderMessage(message);
                $('#ah_message_result').text(done);
            } catch (e) {
                console.error('App home screen: message not saved', e);
                $('#ah_message_result').text('Not saved. Check your connection and try again.');
                $('#ah_off').prop('disabled', false);
            }
            preview();
        }

        $('#ah_text').on('input', preview);
        $('#ah_send').on('click', function() { saveMessage(true, 'Sent. Customers see it now.'); });
        $('#ah_off').on('click', function() { saveMessage(false, 'Message taken down.'); });
        $('input[name=ah_mode]').on('change', function() { setMode(this.value); });
        $('#ah_store_search').on('input', renderStores);
        $('#ah_food_search').on('input', renderFoods);

        $('#ah_food_store').on('change', async function() {
            var storeId = $(this).val();
            if (storeId) {
                $('#ah_foods').text('Loading…');
                try {
                    var snap = await database.collection('vendor_products').where('vendorID', '==', storeId).get();
                    snap.docs.forEach(function(doc) { foods[doc.id] = toFood(doc); });
                } catch (e) {
                    showError('Could not load the food of this store. Try again.', e);
                }
                if ($('#ah_food_store').val() !== storeId) return; // another store was chosen meanwhile
            }
            renderFoods();
        });

        $('#ah_save').on('click', async function() {
            var saving = picks;
            $('#ah_save').prop('disabled', true);
            $('#ah_save_result').text('Saving…');
            try {
                await highlightsRef.set({ featured: saving }, { merge: true });
                savedPicks = JSON.stringify(saving);
                $('#ah_save_result').text('Saved. Customers see it now.');
            } catch (e) {
                console.error('App home screen: slide show not saved', e);
                $('#ah_save_result').text('Not saved. Check your connection and try again.');
                $('#ah_save').prop('disabled', false);
                return;
            }
            renderPicks();
        });

        $(document).ready(async function() {
            jQuery('#data-table_processing').show();
            try {
                var since = firebase.firestore.Timestamp.fromMillis(Date.now() - 90 * 24 * 3600 * 1000);
                var results = await Promise.all([
                    highlightsRef.get(),
                    database.collection('zone').get(),
                    database.collection('sections').where('isActive', '==', true).get(),
                    database.collection('vendors').get(),
                    database.collection('vendor_orders').where('createdAt', '>=', since).orderBy('createdAt', 'desc').limit(2000).get(),
                ]);
                var saved = results[0].data() || {};
                var zoneNames = {}, activeSections = {};
                results[1].docs.forEach(function(doc) { zoneNames[doc.id] = doc.data().name || doc.id; });
                results[2].docs.forEach(function(doc) { activeSections[doc.id] = true; });
                results[3].docs.forEach(function(doc) {
                    if (activeSections[doc.data().section_id]) stores[doc.id] = toStore(doc, zoneNames);
                });
                counts = H.countOrders(results[4].docs.map(function(doc) { return doc.data(); }));
                topFoods = H.mostOrdered(counts.foods, 60);
                picks = (Array.isArray(saved.featured) ? saved.featured : []).map(function(p) { return { type: p.type, id: p.id }; });
                savedPicks = JSON.stringify(picks);
                mode = saved.mode === 'auto' ? 'auto' : 'picked';
                autoPicks = Array.isArray(saved.auto) ? saved.auto : [];
                autoUpdatedAt = saved.autoUpdatedAt && saved.autoUpdatedAt.toDate ? saved.autoUpdatedAt.toDate() : null;
                await loadFoods(topFoods.concat(picks.concat(autoPicks).filter(function(p) { return p.type === 'food'; }).map(function(p) { return p.id; })));

                var message = saved.message || {};
                $('#ah_text').val(message.text || '');
                $('#ah_text_fr').val(message.textFr || '');
                renderMessage(message);
                preview();
                H.rank(Object.values(stores), {}, '').forEach(function(store) {
                    $('#ah_food_store').append($('<option>').val(store.id).text(store.name));
                });
                setPicks(picks);
                renderMode();
            } catch (e) {
                showError('Could not load this page. Reload it to try again.', e);
            }
            jQuery('#data-table_processing').hide();
        });
    </script>
@endsection
