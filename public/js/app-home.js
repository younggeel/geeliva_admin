// Rules for the admin's "App home screen" page: which stores and dishes are
// ordered most, and the list saved for the app's slide show. Used by
// resources/views/app_home/index.blade.php and tested in tests/js/app-home.test.js.
(function (root) {
    // The app's slide show is built for up to 12 slides.
    var MAX_PICKS = 12;
    var NOT_ORDERED = ['Order Rejected', 'Order Cancelled'];

    /** Orders per store and per dish, ignoring rejected and cancelled orders. A dish counts once per order. */
    function countOrders(orders) {
        var stores = {}, foods = {};
        orders.forEach(function (order) {
            if (NOT_ORDERED.indexOf(order.status) !== -1) return;
            if (order.vendorID) stores[order.vendorID] = (stores[order.vendorID] || 0) + 1;
            var seen = {};
            (Array.isArray(order.products) ? order.products : []).forEach(function (product) {
                // A dish with options is saved as "dish~option".
                var id = String((product && product.id) || '').split('~')[0];
                if (!id || seen[id]) return;
                seen[id] = true;
                foods[id] = (foods[id] || 0) + 1;
            });
        });
        return { stores: stores, foods: foods };
    }

    /** Ids with the most orders first. */
    function mostOrdered(counts, limit) {
        return Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; }).slice(0, limit);
    }

    /** Most orders first, then by name; only names containing the search. */
    function rank(items, counts, search) {
        var query = String(search || '').trim().toLowerCase();
        return items.filter(function (item) { return item.name.toLowerCase().indexOf(query) !== -1; })
            .sort(function (a, b) { return (counts[b.id] || 0) - (counts[a.id] || 0) || a.name.localeCompare(b.name); });
    }

    /**
     * The automatic "most bought" list: per zone, the 12 dishes and items ordered
     * most that can still be ordered. The nightly server job uses the same rule
     * (cloudf functions/products/homeMostBought.js).
     */
    function autoList(counts, foods, stores) {
        var perZone = {};
        return mostOrdered(counts, Infinity).filter(function (id) {
            var food = foods[id], store = food && stores[food.storeId];
            if (!food || !food.sellable || !store) return false;
            perZone[store.zoneId] = (perZone[store.zoneId] || 0) + 1;
            return perZone[store.zoneId] <= MAX_PICKS;
        }).map(function (id) { return { type: 'food', id: id }; });
    }

    function indexOf(picks, type, id) {
        for (var i = 0; i < picks.length; i++) if (picks[i].type === type && picks[i].id === id) return i;
        return -1;
    }

    /** A new list with the pick added, or the same list when it is already there or full. */
    function add(picks, type, id) {
        if (picks.length >= MAX_PICKS || indexOf(picks, type, id) !== -1) return picks;
        return picks.concat([{ type: type, id: id }]);
    }

    /** A new list with the pick at [index] moved up (-1) or down (1). */
    function move(picks, index, step) {
        var target = index + step;
        if (target < 0 || target >= picks.length) return picks;
        var list = picks.slice();
        list.splice(target, 0, list.splice(index, 1)[0]);
        return list;
    }

    var api = { MAX_PICKS: MAX_PICKS, countOrders: countOrders, mostOrdered: mostOrdered, rank: rank, autoList: autoList, indexOf: indexOf, add: add, move: move };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else root.GeelivaAppHome = api;
})(this);
