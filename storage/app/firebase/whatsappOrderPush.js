/**
 * WhatsApp order push to stores, delivered through the MacroDroid phone (Samsung S8).
 *
 * How it works:
 *   1. SEND  - every new "Order Placed" order: calls the phone's MacroDroid webhook `geeliva`
 *              with the store's WhatsApp number + the order message. The phone opens WhatsApp
 *              Business, sends it, or -- if the number isn't on WhatsApp -- sends the details
 *              to the official Geeliva number instead.
 *   2. CHECK - 3 minutes after a send: calls the webhook `geeliva_check`. The phone reopens the
 *              chat and, if the message still has no double tick (not delivered), sends an alert
 *              with the order details to the official Geeliva number.
 *
 * Runs every minute from the Laravel scheduler (app:whatsapp-order-push).
 *
 * Fields written on vendor_orders/{id} (all prefixed storeWa*, nothing else is touched):
 *   storeWaSent, storeWaSentAt, storeWaCheckPending, storeWaCheckedAt, storeWaNote
 *
 * Manual test without touching Firestore (sends a fake order to the given number):
 *   node whatsappOrderPush.js --test=651750545
 *   node whatsappOrderPush.js --test-check=651750545
 */
const https = require('https');

// ---- Config -------------------------------------------------------------------------------
// The webhook URL lets anyone make the phone send WhatsApp messages, so it lives in .env
// (MACRODROID_WEBHOOK_BASE), never in git. The Laravel command passes it in.
const WEBHOOK_BASE = String(process.env.MACRODROID_WEBHOOK_BASE || '').replace(/\/+$/, '');
if (!/^https:\/\/trigger\.macrodroid\.com\/[A-Za-z0-9-]+$/.test(WEBHOOK_BASE)) {
    console.error('MACRODROID_WEBHOOK_BASE is missing or invalid: set it in .env');
    process.exit(1);
}
const SEND_ID = 'geeliva';
const CHECK_ID = 'geeliva_check';
const OFFICIAL_NUMBER = '237652724129'; // Geeliva official WhatsApp (alerts go here)
const OFFICIAL_DISPLAY = '652 72 41 29';
const CHECK_AFTER_MS = 3 * 60 * 1000;   // "no double tick after 3 minutes" rule
const ONLY_ORDERS_NEWER_THAN_MS = 30 * 60 * 1000; // never blast old orders on first deploy
const GAP_BETWEEN_CALLS_MS = 40 * 1000; // the phone needs ~25s per run; don't overlap runs
const MAX_CALLS_PER_RUN = 3;            // keeps one cron run under ~2 minutes
const MAX_ITEM_LINES = 25;
const MAX_ENCODED_TEXT = 2400;          // double-encoded store message budget inside the webhook URL

// ---- Helpers ------------------------------------------------------------------------------
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/** Cameroon numbers are 9 digits locally; returns digits with country code, or '' if unusable. */
function normalizePhone(raw) {
    let digits = String(raw || '').replace(/\D/g, '');
    if (digits.startsWith('00')) digits = digits.slice(2);
    if (digits.length === 10 && digits[0] === '0') digits = digits.slice(1);
    if (digits.length === 9) digits = '237' + digits;
    if (digits.length < 10 || digits.length > 15) return '';
    return digits;
}

function money(n) {
    const v = Math.round(parseFloat(n) || 0);
    return String(v).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' FCFA';
}

function extraNames(p) {
    return (p.extras || [])
        .map((ex) => (typeof ex === 'string' ? ex : (ex && (ex.title || ex.name)) || ''))
        .filter(Boolean);
}

/** Item lines + items-only total. Delivery charge and customer details are deliberately left out. */
function orderItems(order, maxLines = MAX_ITEM_LINES) {
    let total = 0;
    const lines = [];
    (order.products || []).forEach((p) => {
        const qty = parseInt(p.quantity || 1, 10) || 1;
        let lineTotal = (parseFloat(p.price) || 0) * qty;
        const extras = extraNames(p);
        if (p.extras && p.extras.length) lineTotal += (parseFloat(p.extras_price) || 0) * qty;
        total += lineTotal;
        lines.push(`• ${qty} × ${p.name || 'item'}${extras.length ? ` (+ ${extras.join(', ')})` : ''} — ${money(lineTotal)}`);
    });
    if (lines.length > maxLines) {
        const more = lines.length - maxLines;
        lines.splice(maxLines, lines.length, `• … and ${more} more item(s) — see the app`);
    }
    return { lines, total };
}

function shortId(order) {
    return String(order.id || '').slice(-8).toUpperCase();
}

function storeName(order) {
    return (order.vendor && order.vendor.title) || 'Store';
}

/**
 * The message the store receives. Also reused as the "details" part of every alert to the
 * official number (the phone appends it under the alert header), so it is only sent once.
 * The webhook goes through Firebase Cloud Messaging (~3800 chars max for the whole request,
 * and text is encoded twice), so very long orders get their item list shortened.
 */
function buildStoreMessage(order) {
    for (const maxLines of [MAX_ITEM_LINES, 15, 10, 6, 3]) {
        const msg = buildStoreMessageWith(order, maxLines);
        if (strictEncode(strictEncode(msg)).length <= MAX_ENCODED_TEXT) return msg;
    }
    return buildStoreMessageWith(order, 1);
}

function buildStoreMessageWith(order, maxLines) {
    const { lines, total } = orderItems(order, maxLines);
    return [
        '🛎️ *GEELIVA – NEW ORDER*',
        '',
        `Hello *${storeName(order)}*, you have a new order (#${shortId(order)}):`,
        '',
        ...lines,
        '',
        `*Order total: ${money(total)}*`,
        '',
        '👉 Please open the *Geeliva* app now and *accept the order*.',
        `Questions? Contact Geeliva on ${OFFICIAL_DISPLAY} (call or WhatsApp).`,
        '',
        '✅ Please reply *OK* to confirm you have received this order.',
    ].join('\n');
}

/**
 * Alert headers for the official number. Kept short on purpose: the phone sends
 * "<header>\n\n<store message>" so the order details travel in the webhook only once.
 */
function storeLine(order, storePhone) {
    return `Store: ${storeName(order)} – ${storePhone ? '+' + storePhone : 'NO NUMBER ON FILE'}\nOrder ID: ${order.id || ''}`;
}

function alertNotOnWhatsApp(order, storePhone) {
    return `⚠️ *ORDER NOT SENT – store number is not on WhatsApp*\nPlease call the store so they accept it in the Geeliva app.\n${storeLine(order, storePhone)}\n\n--- Order details ---`;
}

function alertNotDelivered(order, storePhone) {
    return `⚠️ *ORDER MESSAGE NOT DELIVERED after 3 minutes* (no double tick)\nPlease call the store so they accept it in the Geeliva app.\n${storeLine(order, storePhone)}\n\n--- Order details ---`;
}

function alertNoPhone(order) {
    return `⚠️ *NEW ORDER – store has no phone number on file*\nPlease call the store so they accept it in the Geeliva app.\n${storeLine(order, '')}\n\n--- Order details ---`;
}

/** encodeURIComponent that also encodes !'()* so nothing can clash with MacroDroid's wa(key)= syntax. */
function strictEncode(s) {
    return encodeURIComponent(s).replace(/[!'()*]/g, (c) => '%' + c.charCodeAt(0).toString(16).toUpperCase());
}

/**
 * Calls the MacroDroid webhook. The webhook URL-decodes each value once and MacroDroid then
 * drops it straight into a wa.me link, so text values are encoded twice on purpose.
 * On the phone: store link = wa.me/<phone>?text=<text>,
 *               alert link = wa.me/<official>?text=<alert>%0A%0A<text>.
 */
function callWebhook(id, params) {
    const query = Object.entries(params)
        .map(([k, v]) => {
            const value = k === 'phone' ? String(v) : strictEncode(String(v));
            return `wa(${k})=${strictEncode(value)}`;
        })
        .join('&');
    const url = `${WEBHOOK_BASE}/${id}?${query}`;
    if (process.argv.includes('--print-links')) {
        // What the phone will open (after the webhook's single decode).
        console.log(`https://wa.me/${params.phone}?text=${strictEncode(String(params.text || ''))}`);
        console.log(`https://wa.me/${OFFICIAL_NUMBER}?text=${strictEncode(String(params.alert || ''))}%0A%0A${strictEncode(String(params.text || ''))}`);
    }
    if (process.argv.includes('--dry')) {
        return Promise.resolve(`dry run, url length ${url.length}: ${Object.entries(params).map(([k, v]) => `${k}=${String(v).length}ch`).join(' ')}`);
    }
    return new Promise((resolve, reject) => {
        const req = https.get(url, (res) => {
            let body = '';
            res.on('data', (c) => (body += c));
            res.on('end', () => (res.statusCode === 200 ? resolve(body) : reject(new Error(`webhook HTTP ${res.statusCode}: ${body}`))));
        });
        req.on('error', reject);
        req.setTimeout(20000, () => req.destroy(new Error('webhook timeout')));
    });
}

const sendToPhone = (storePhone, text, alert) => callWebhook(SEND_ID, { phone: storePhone, text, alert });
const checkOnPhone = (storePhone, text, alert) => callWebhook(CHECK_ID, { phone: storePhone, text, alert });

// ---- Test mode ----------------------------------------------------------------------------
const testArg = process.argv.find((a) => a.startsWith('--test=') || a.startsWith('--test-check='));
if (testArg) {
    const [flag, rawPhone] = testArg.split('=');
    const phone = normalizePhone(rawPhone);
    const sample = {
        id: 'TEST' + Date.now(),
        vendor: { title: 'Test Restaurant' },
        products: [
            { name: 'Poulet DG', quantity: 2, price: 3500, extras: ['Plantain'], extras_price: 0 },
            { name: 'Jus de gingembre', quantity: 1, price: 1000 },
        ],
        deliveryCharge: 1500,
    };
    const run = flag === '--test'
        ? sendToPhone(phone, buildStoreMessage(sample), alertNotOnWhatsApp(sample, phone))
        : checkOnPhone(phone, buildStoreMessage(sample), alertNotDelivered(sample, phone));
    run.then((b) => console.log(`${flag} -> ${phone}: ${b}`)).catch((e) => { console.error(e.message); process.exit(1); });
    return;
}

// ---- Cron mode ----------------------------------------------------------------------------
const admin = require('firebase-admin');
const serviceAccount = require('./credentials.json');
admin.initializeApp({ credential: admin.credential.cert(serviceAccount) });
const firestore = admin.firestore();

async function storePhoneFor(order) {
    if (order.vendorID) {
        try {
            const v = await firestore.collection('vendors').doc(order.vendorID).get();
            const phone = normalizePhone(v.exists ? v.data().phonenumber : '');
            if (phone) return phone;
        } catch (err) {
            console.error(`vendor lookup failed for ${order.vendorID}:`, err.message);
        }
    }
    return normalizePhone(order.vendor && order.vendor.phonenumber);
}

async function main() {
    const now = Date.now();
    let calls = 0;
    const pace = async () => { if (calls > 0) await sleep(GAP_BETWEEN_CALLS_MS); calls++; };

    // 1) Delivery checks that are due (3 min after send).
    const pending = await firestore.collection('vendor_orders').where('storeWaCheckPending', '==', true).get();
    for (const doc of pending.docs) {
        if (calls >= MAX_CALLS_PER_RUN) return;
        const order = { ...doc.data(), id: doc.id };
        const sentAt = order.storeWaSentAt && order.storeWaSentAt.toMillis ? order.storeWaSentAt.toMillis() : 0;
        if (now - sentAt < CHECK_AFTER_MS) continue;
        const phone = await storePhoneFor(order);
        await pace();
        try {
            await checkOnPhone(phone, buildStoreMessage(order), alertNotDelivered(order, phone));
        } catch (err) {
            console.error(`check webhook failed for ${order.id}:`, err.message);
        }
        await doc.ref.update({ storeWaCheckPending: false, storeWaCheckedAt: admin.firestore.FieldValue.serverTimestamp() });
    }

    // 2) New orders not yet pushed to the store.
    const placed = await firestore.collection('vendor_orders').where('status', '==', 'Order Placed').get();
    for (const doc of placed.docs) {
        if (calls >= MAX_CALLS_PER_RUN) return;
        const order = { ...doc.data(), id: doc.id };
        if (order.storeWaSent) continue;
        const created = order.createdAt && order.createdAt.toMillis ? order.createdAt.toMillis() : 0;
        if (!created || now - created > ONLY_ORDERS_NEWER_THAN_MS) continue;

        const phone = await storePhoneFor(order);
        await pace();
        // Mark first so a crash/timeout never sends the same order twice.
        if (!phone) {
            await doc.ref.update({ storeWaSent: true, storeWaSentAt: admin.firestore.FieldValue.serverTimestamp(), storeWaNote: 'no store phone' });
            // Sent straight to the official number as a normal message: header + order details.
            const msg = `${alertNoPhone(order)}\n\n${buildStoreMessage(order)}`;
            try { await sendToPhone(OFFICIAL_NUMBER, msg, alertNoPhone(order)); } catch (err) { console.error(`alert webhook failed for ${order.id}:`, err.message); }
            continue;
        }
        await doc.ref.update({ storeWaSent: true, storeWaSentAt: admin.firestore.FieldValue.serverTimestamp(), storeWaCheckPending: true });
        try {
            await sendToPhone(phone, buildStoreMessage(order), alertNotOnWhatsApp(order, phone));
        } catch (err) {
            console.error(`send webhook failed for ${order.id}:`, err.message);
            await doc.ref.update({ storeWaNote: 'webhook failed: ' + err.message });
        }
    }
}

main().catch((err) => console.error('whatsappOrderPush error:', err)).finally(() => process.exit(0));
