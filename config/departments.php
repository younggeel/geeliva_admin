<?php

/*
|--------------------------------------------------------------------------
| Department roles
|--------------------------------------------------------------------------
|
| Starting permission sets for staff departments, created by
| `php artisan roles:departments`. Each department maps a permission group
| (the checkbox groups on the Roles page) to the actions it may use:
| '*' means every action of that group, a list grants only those actions.
|
| Settings, payment methods, staff accounts and roles stay with the Super
| Administrator: no department below includes them.
|
| After the roles exist, adjust them on the Roles page; running the command
| again never overwrites a role that already exists.
|
*/

return [

    'groups' => [
        'advertisements' => ['advertisements', 'advertisements.create', 'advertisements.edit', 'advertisements.view', 'advertisements.delete'],
        'advertisements-list' => ['advertisements.request'],
        'app-banners-setting' => ['settings.app.banners'],
        'approve_drivers' => ['approve.driver.list', 'approve.driver.delete'],
        'approve_vendors' => ['approve.vendors.list', 'approve.vendors.delete'],
        'banners' => ['banners', 'banners.create', 'banners.edit', 'banners.delete'],
        'brands' => ['brands', 'brands.create', 'brands.edit', 'brands.delete'],
        'categories' => ['categories', 'categories.create', 'categories.edit', 'categories.delete'],
        'cms' => ['cms', 'cms.create', 'cms.edit', 'cms.delete'],
        'complaints' => ['complaints', 'complaints.edit', 'complaints.delete'],
        'coupons' => ['coupons', 'coupons.create', 'coupons.edit', 'coupons.delete'],
        'deliveryman' => ['deliveryman', 'deliveryman.create', 'deliveryman.edit', 'deliveryman.delete'],
        'documents' => ['documents.list', 'documents.create', 'documents.edit', 'documents.delete'],
        'drivers' => ['drivers', 'drivers.create', 'drivers.edit', 'drivers.view', 'drivers.delete'],
        'drivers-document' => ['driver.document.list', 'driver.document.edit'],
        'drivers-payment' => ['drivers.payment'],
        'drivers-payout' => ['drivers.payout', 'drivers.payout.create'],
        'dynamic-notifications' => ['dynamic-notification.index', 'dynamic-notification.save'],
        'email-template' => ['email-templates.index', 'email-templates.edit'],
        'footer' => ['footerTemplate'],
        'general-notifications' => ['notification', 'notification.send', 'notification.delete'],
        'gift-cards' => ['gift-card.index', 'gift-card.save', 'gift-card.edit', 'gift-card.delete'],
        'god-eye' => ['map'],
        'home-page' => ['homepageTemplate'],
        'item-attributes' => ['item.attributes', 'item.attributes.create', 'item.attributes.edit', 'item.attributes.delete'],
        'items' => ['items', 'items.create', 'items.edit', 'items.delete'],
        'on-board' => ['onboard.list', 'onboard.edit'],
        'orders' => ['orders', 'orders.edit', 'orders.print', 'orders.delete'],
        'parcel-coupons' => ['parcel.coupons', 'parcel.coupons.create', 'parcel.coupons.edit', 'parcel.coupons.delete'],
        'parcel-orders' => ['parcel.orders', 'parcel.orders.edit', 'parcel.orders.print', 'parcel.orders.delete'],
        'parcel-service-god-eye' => ['parcel-service-map'],
        'payout-request-driver' => ['payout-request.driver'],
        'payout-request-vendor' => ['payout-request.vendor'],
        'pending_drivers' => ['pending.driver.list', 'pending.driver.delete'],
        'pending_vendors' => ['pending.vendors.list', 'pending.vendors.delete'],
        'report' => ['sales'],
        'special-offer' => ['setting.specialOffer'],
        'stores' => ['stores', 'stores.create', 'stores.edit', 'stores.view', 'stores.copy', 'stores.delete'],
        'stores-payment' => ['stores.payment'],
        'stores-payout' => ['stores.payout', 'stores.payout.create'],
        'tax' => ['tax', 'tax.create', 'tax.edit', 'tax.delete'],
        'users' => ['users', 'users.create', 'users.edit', 'users.view', 'users.delete'],
        'vendors' => ['vendors', 'vendors.create', 'vendors.edit', 'vendors.delete'],
        'vendors-document' => ['vendor.document.list', 'vendor.document.edit'],
        'wallet-transaction' => ['wallet-transaction'],
        'zone' => ['zone.list', 'zone.create', 'zone.edit', 'zone.delete'],
    ],

    'departments' => [

        // Live orders, deliveries and riders.
        'Operations' => [
            'orders' => ['orders', 'orders.edit', 'orders.print'],
            'parcel-orders' => ['parcel.orders', 'parcel.orders.edit', 'parcel.orders.print'],
            'god-eye' => '*',
            'parcel-service-god-eye' => '*',
            'deliveryman' => ['deliveryman', 'deliveryman.edit'],
            'drivers' => ['drivers', 'drivers.view'],
            'zone' => ['zone.list'],
            'complaints' => ['complaints', 'complaints.edit'],
        ],

        // Answers customers: looks up accounts and orders, handles complaints.
        'Customer Support' => [
            'users' => ['users', 'users.view', 'users.edit'],
            'orders' => ['orders', 'orders.print'],
            'parcel-orders' => ['parcel.orders', 'parcel.orders.print'],
            'stores' => ['stores', 'stores.view'],
            'drivers' => ['drivers', 'drivers.view'],
            'complaints' => ['complaints', 'complaints.edit'],
            'wallet-transaction' => '*',
        ],

        // Money: payouts, wallet history, reports, taxes.
        'Finance' => [
            'wallet-transaction' => '*',
            'report' => '*',
            'payout-request-vendor' => '*',
            'payout-request-driver' => '*',
            'stores-payout' => '*',
            'drivers-payout' => '*',
            'stores-payment' => '*',
            'drivers-payment' => '*',
            'orders' => ['orders', 'orders.print'],
            'parcel-orders' => ['parcel.orders', 'parcel.orders.print'],
            'gift-cards' => ['gift-card.index'],
            'tax' => ['tax'],
        ],

        // Promotions, notifications and app content.
        'Marketing' => [
            'coupons' => '*',
            'parcel-coupons' => '*',
            'banners' => '*',
            'app-banners-setting' => '*',
            'advertisements' => '*',
            'advertisements-list' => '*',
            'general-notifications' => '*',
            'dynamic-notifications' => '*',
            'email-template' => '*',
            'gift-cards' => '*',
            'special-offer' => '*',
            'cms' => '*',
            'on-board' => '*',
            'home-page' => '*',
            'footer' => '*',
        ],

        // Signs up and verifies stores and drivers, manages menus.
        'Partners' => [
            'vendors' => ['vendors', 'vendors.create', 'vendors.edit'],
            'approve_vendors' => ['approve.vendors.list'],
            'pending_vendors' => ['pending.vendors.list'],
            'vendors-document' => '*',
            'stores' => ['stores', 'stores.create', 'stores.edit', 'stores.view'],
            'items' => ['items', 'items.create', 'items.edit'],
            'categories' => ['categories', 'categories.create', 'categories.edit'],
            'item-attributes' => ['item.attributes', 'item.attributes.create', 'item.attributes.edit'],
            'brands' => ['brands', 'brands.create', 'brands.edit'],
            'drivers' => ['drivers', 'drivers.create', 'drivers.edit', 'drivers.view'],
            'approve_drivers' => ['approve.driver.list'],
            'pending_drivers' => ['pending.driver.list'],
            'drivers-document' => '*',
            'documents' => ['documents.list'],
            'zone' => ['zone.list'],
        ],
    ],
];
