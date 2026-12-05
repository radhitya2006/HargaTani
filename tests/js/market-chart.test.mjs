import assert from 'node:assert/strict';
import test from 'node:test';
import { carryForwardPrices } from '../../resources/js/market-chart.js';

test('dates before the first known price remain unavailable, never backfilled from the future', () => {
    const display = carryForwardPrices([{ date: '1 Nov', price: null }, { date: '2 Nov', price: 15000 }]);
    assert.equal(display[0].price, null);
    assert.equal(display[0].carried, false);
    assert.equal(display[0].referenceDate, null);
    assert.equal(display[1].price, 15000);
});

test('missing dates hold the last price until a new observation arrives', () => {
    const display = carryForwardPrices([
        { date: '1 Nov', price: 15000 }, { date: '2 Nov', price: null },
        { date: '3 Nov', price: null }, { date: '4 Nov', price: 17000 }, { date: '5 Nov', price: null },
    ]);
    assert.deepEqual(display.map(point => point.price), [15000, 15000, 15000, 17000, 17000]);
    assert.deepEqual(display.map(point => point.carried), [false, true, true, false, true]);
    assert.equal(display[2].referenceDate, '1 Nov');
    assert.equal(display[4].referenceDate, '4 Nov');
});

test('display carry-forward leaves the actual observations untouched', () => {
    const original = Object.freeze([Object.freeze({ date: '1 Nov', price: 15000 }), Object.freeze({ date: '2 Nov', price: null })]);
    const display = carryForwardPrices(original);
    assert.equal(display[1].price, 15000);
    assert.equal(original[1].price, null);
    assert.deepEqual(carryForwardPrices([]), []);
    assert.equal(carryForwardPrices([{ date: '1 Nov', price: null }])[0].price, null);
});
