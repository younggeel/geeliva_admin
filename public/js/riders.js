// Rules for the admin's Riders section: one team of riders doing store, shop,
// restaurant and parcel deliveries. Used by resources/views/riders/index.blade.php
// and tested in tests/js/riders.test.js.
(function (root) {
    var DELIVERY = 'delivery-service';
    var PARCEL = 'parcel_delivery';
    var VEHICLE_ONLY = ['cab-service', 'rental-service'];

    /** Every service of a rider: serviceType (string or list) plus serviceTypes. */
    function services(rider) {
        var list = [];
        [rider.serviceType, rider.serviceTypes].forEach(function (value) {
            (Array.isArray(value) ? value : [value]).forEach(function (s) {
                if (typeof s === 'string' && s !== '' && list.indexOf(s) === -1) list.push(s);
            });
        });
        return list;
    }

    /** Riders of the shared team: not a store's own rider, not an owner, not cab/rental only. */
    function inScope(rider) {
        if (rider.role !== 'driver' || rider.isOwner === true) return false;
        if (rider.vendorID !== undefined && rider.vendorID !== null && rider.vendorID !== '') return false;
        var list = services(rider);
        return list.length === 0 || list.some(function (s) { return VEHICLE_ONLY.indexOf(s) === -1; });
    }

    function status(rider) {
        if (rider.active === false) return 'blocked';
        if (rider.isDocumentVerify === false) return 'pending';
        return rider.isActive === true ? 'online' : 'offline';
    }

    /**
     * The update that makes a rider take both store and parcel orders, the way
     * the admin edit page saves a dual-service rider: delivery first, because
     * server dispatch reads a string serviceType before serviceTypes. Only adds;
     * returns null when the rider is already set up.
     */
    function fixUpdate(rider, parcelSectionId) {
        var current = services(rider);
        var wanted = [DELIVERY, PARCEL].concat(current.filter(function (s) { return s !== DELIVERY && s !== PARCEL; }));
        var update = {};
        var storedTypes = Array.isArray(rider.serviceTypes) ? rider.serviceTypes : [];
        if (rider.serviceType !== DELIVERY) update.serviceType = DELIVERY;
        if (storedTypes.indexOf(DELIVERY) === -1 || storedTypes.indexOf(PARCEL) === -1 || storedTypes[0] !== DELIVERY) {
            update.serviceTypes = wanted;
        }
        if (!rider.parcelSectionId && parcelSectionId) update.parcelSectionId = parcelSectionId;
        return Object.keys(update).length ? update : null;
    }

    var api = { DELIVERY: DELIVERY, PARCEL: PARCEL, services: services, inScope: inScope, status: status, fixUpdate: fixUpdate };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else root.GeelivaRiders = api;
})(this);
