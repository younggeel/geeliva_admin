/*
 * Stored-XSS guard for the admin panel.
 *
 * Most admin pages build HTML by joining Firestore values into strings
 * ('<td>' + user.firstName + '</td>'). Those values are typed by customers,
 * vendors and drivers in the apps, so a name like <img src=x onerror=...>
 * would run inside an admin's session. Rather than patch every page:
 *
 *  - Reads: text from Firestore has < > " turned into &lt; &gt; &quot;, so it
 *    can only ever show up as text when a page puts it into HTML.
 *  - Writes: the same three entities are turned back into characters before
 *    saving, so editing a record from the admin panel never changes its data.
 *  - jQuery .val() / .text() setters decode them too, so form fields and
 *    plain text show the original characters.
 *
 * & and ' are left alone (download URLs and names like "D'Or" keep working).
 * Collections that hold HTML on purpose (pages, email templates, settings,
 * section descriptions) are not touched.
 */
(function () {
    if (!window.firebase || !firebase.firestore) return;

    var HTML_COLLECTIONS = { settings: 1, cms_pages: 1, email_templates: 1, sections: 1 };

    function topCollection(path) {
        return String(path || '').split('/')[0];
    }
    function guarded(path) {
        return !HTML_COLLECTIONS[topCollection(path)];
    }

    function escapeText(s) {
        return /[<>"]/.test(s) ? s.replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') : s;
    }
    function decodeText(s) {
        return s.indexOf('&') === -1 ? s : s.replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    }

    // Walks plain objects and arrays only: Timestamps, GeoPoints, references
    // and FieldValue sentinels are class instances and are passed through.
    function transform(value, fn, depth) {
        if (typeof value === 'string') return fn(value);
        if (value === null || typeof value !== 'object' || depth > 25) return value;
        if (Array.isArray(value)) {
            var arr = new Array(value.length);
            for (var i = 0; i < value.length; i++) arr[i] = transform(value[i], fn, depth + 1);
            return arr;
        }
        var proto = Object.getPrototypeOf(value);
        if (proto !== Object.prototype && proto !== null) return value;
        var out = {};
        for (var key in value) {
            if (Object.prototype.hasOwnProperty.call(value, key)) out[key] = transform(value[key], fn, depth + 1);
        }
        return out;
    }

    window.adminSafety = { escapeText: escapeText, decodeText: decodeText, transform: transform, guarded: guarded };

    var fs = firebase.firestore;

    // ---- reads ----
    function wrapRead(proto) {
        if (!proto || proto.__adminSafety) return;
        var data = proto.data, get = proto.get;
        proto.data = function () {
            var result = data.apply(this, arguments);
            return guarded(this.ref && this.ref.path) ? transform(result, escapeText, 0) : result;
        };
        proto.get = function () {
            var result = get.apply(this, arguments);
            return guarded(this.ref && this.ref.path) ? transform(result, escapeText, 0) : result;
        };
        proto.__adminSafety = true;
    }
    wrapRead(fs.DocumentSnapshot && fs.DocumentSnapshot.prototype);
    if (fs.QueryDocumentSnapshot && fs.QueryDocumentSnapshot.prototype.hasOwnProperty('data')) {
        wrapRead(fs.QueryDocumentSnapshot.prototype);
    }

    // ---- writes ----
    function decodeArgs(args, start) {
        // update(data) or update(field, value, field, value, ...)
        var a = Array.prototype.slice.call(args);
        var first = a[start];
        if (typeof first === 'string' || (fs.FieldPath && first instanceof fs.FieldPath)) {
            for (var i = start + 1; i < a.length; i += 2) a[i] = transform(a[i], decodeText, 0);
        } else {
            a[start] = transform(first, decodeText, 0);
        }
        return a;
    }
    function wrapWrite(proto, name, refFromArgs, dataIndex) {
        if (!proto || typeof proto[name] !== 'function') return;
        var original = proto[name];
        proto[name] = function () {
            var ref = refFromArgs ? arguments[0] : this;
            if (!guarded(ref && ref.path)) return original.apply(this, arguments);
            return original.apply(this, decodeArgs(arguments, dataIndex));
        };
    }
    wrapWrite(fs.DocumentReference && fs.DocumentReference.prototype, 'set', false, 0);
    wrapWrite(fs.DocumentReference && fs.DocumentReference.prototype, 'update', false, 0);
    wrapWrite(fs.CollectionReference && fs.CollectionReference.prototype, 'add', false, 0);
    wrapWrite(fs.WriteBatch && fs.WriteBatch.prototype, 'set', true, 1);
    wrapWrite(fs.WriteBatch && fs.WriteBatch.prototype, 'update', true, 1);
    wrapWrite(fs.Transaction && fs.Transaction.prototype, 'set', true, 1);
    wrapWrite(fs.Transaction && fs.Transaction.prototype, 'update', true, 1);

    // ---- jQuery text-only setters ----
    if (window.jQuery) {
        var $fn = jQuery.fn, val = $fn.val, text = $fn.text;
        $fn.val = function (value) {
            if (typeof value === 'string') return val.call(this, decodeText(value));
            if (Array.isArray(value)) return val.call(this, value.map(function (v) { return typeof v === 'string' ? decodeText(v) : v; }));
            return val.apply(this, arguments);
        };
        $fn.text = function (value) {
            if (typeof value === 'string') return text.call(this, decodeText(value));
            return text.apply(this, arguments);
        };
    }
})();
