// Run with: node --test tests/js/app-home.test.js
const test = require('node:test');
const assert = require('node:assert');
const H = require('../../public/js/app-home.js');

test('counts orders per store and dish, without rejected and cancelled ones', () => {
    const counts = H.countOrders([
        { status: 'Order Completed', vendorID: 'v1', products: [{ id: 'p1' }, { id: 'p2~large' }, { id: 'p2~small' }] },
        { status: 'Order Placed', vendorID: 'v1', products: [{ id: 'p2' }] },
        { status: 'Order Cancelled', vendorID: 'v2', products: [{ id: 'p3' }] },
        { status: 'Order Rejected', vendorID: 'v2' },
        { status: 'Order Completed', products: [null, {}] },
    ]);
    assert.deepStrictEqual(counts, { stores: { v1: 2 }, foods: { p1: 1, p2: 2 } });
    assert.deepStrictEqual(H.mostOrdered(counts.foods, 1), ['p2']);
});

test('ranks by orders, then name, and searches by name', () => {
    const items = [{ id: 'a', name: 'Zeb Grill' }, { id: 'b', name: 'Mama Grill' }, { id: 'c', name: 'Bakery' }];
    assert.deepStrictEqual(H.rank(items, { a: 3 }, '').map((i) => i.id), ['a', 'c', 'b']);
    assert.deepStrictEqual(H.rank(items, { a: 3 }, ' grill').map((i) => i.id), ['a', 'b']);
});

test('adds a pick once, up to the limit', () => {
    let picks = H.add([], 'store', 'x');
    picks = H.add(picks, 'store', 'x');
    picks = H.add(picks, 'food', 'x');
    assert.deepStrictEqual(picks, [{ type: 'store', id: 'x' }, { type: 'food', id: 'x' }]);
    for (let i = 0; i < 20; i++) picks = H.add(picks, 'food', 'f' + i);
    assert.strictEqual(picks.length, H.MAX_PICKS);
});

test('moves a pick and stops at both ends', () => {
    const picks = ['a', 'b', 'c'].map((id) => ({ type: 'store', id }));
    const ids = (list) => list.map((p) => p.id).join('');
    assert.strictEqual(ids(H.move(picks, 2, -1)), 'acb');
    assert.strictEqual(ids(H.move(picks, 0, 1)), 'bac');
    assert.strictEqual(ids(H.move(picks, 0, -1)), 'abc');
    assert.strictEqual(ids(H.move(picks, 2, 1)), 'abc');
});

test('the automatic list: most bought first, up to 12 a zone, only what can be ordered', () => {
    const stores = { b: { id: 'b', zoneId: 'buea' }, l: { id: 'l', zoneId: 'limbe' } };
    const foods = {
        eru: { id: 'eru', name: 'Eru', storeId: 'b', sellable: true },
        rice: { id: 'rice', name: 'Rice', storeId: 'b', sellable: true },
        gone: { id: 'gone', name: 'Gone', storeId: 'b', sellable: false },
        fish: { id: 'fish', name: 'Fish', storeId: 'l', sellable: true },
        lost: { id: 'lost', name: 'Lost', storeId: 'closed-for-good', sellable: true },
    };
    const counts = { rice: 3, eru: 7, gone: 9, fish: 1, lost: 5, unknown: 4 };
    assert.deepStrictEqual(H.autoList(counts, foods, stores), [
        { type: 'food', id: 'eru' }, { type: 'food', id: 'rice' }, { type: 'food', id: 'fish' },
    ]);
    const many = {}, manyCounts = {};
    for (let i = 0; i < 15; i++) { many['d' + i] = { id: 'd' + i, name: 'D' + i, storeId: 'b', sellable: true }; manyCounts['d' + i] = 20 - i; }
    many.fish = foods.fish; manyCounts.fish = 1;
    const list = H.autoList(manyCounts, many, stores);
    assert.strictEqual(list.filter((p) => p.id !== 'fish').length, 12);
    assert.ok(list.some((p) => p.id === 'fish'), 'Limbe keeps its own');
});
