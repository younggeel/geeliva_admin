# Staff departments

Each staff member gets one **role**. A role decides which sections of the admin panel they see and what they can do there. The Super Administrator role keeps everything.

## The departments

| Department | Can do | Cannot do |
|---|---|---|
| **Operations** | Follow and edit live orders and parcel orders, live map, delivery staff, view drivers and zones, handle complaints. | Delete orders, payouts, settings, marketing. |
| **Customer Support** | Look up and edit customer accounts, view orders, parcels, stores, drivers and wallet history, handle complaints. | Edit or delete orders, payouts, settings. |
| **Finance** | Wallet history, sales reports, store and driver payouts and payout requests, view orders, parcels, gift cards and taxes. | Edit orders, customers, settings, marketing. |
| **Marketing** | Coupons, banners, advertisements, push notifications, email templates, gift cards, special offers, CMS pages, onboarding and home page content. | Orders, customers, payouts, settings. |
| **Partners** | Sign up, verify and approve stores and drivers, their documents, menus (items, categories, attributes, brands). | Delete stores or drivers, payouts, settings. |
| **Super Administrator** | Everything, including settings, payment methods, staff accounts and roles. | — |

Only the Super Administrator can change settings, payment methods (COD, wallet, Mobile Money), staff accounts and roles.

## Setting it up (once)

1. On the admin server, run `php artisan roles:departments`. It creates the five roles above. Running it again is safe: it skips roles that already exist and never changes them.
   - To preview first: `php artisan roles:departments --dry-run`.
2. In the admin panel, open **Roles** and check each new role. Tick or untick sections to fit how your team really works.
3. Open **Admin Users**, create one account per staff member and pick their department role. Give everyone their **own** account: never share the Super Administrator login.

## Changing a department later

Use the **Roles** page. The starting lists live in `config/departments.php`, but editing that file changes nothing for roles that already exist.

## Limits to know

The role decides which admin pages a staff member can open. The admin pages then read and write the database directly from the browser with full admin rights. So roles keep honest staff in their own area and remove clutter, but someone with technical skill could still change data outside their role using the browser's developer tools. Only give admin accounts to people you trust, and remove an account the day someone leaves.
