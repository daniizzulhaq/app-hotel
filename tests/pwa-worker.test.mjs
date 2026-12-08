import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/sw.js', import.meta.url), 'utf8');
function setup(network = async () => new Response('LIVE')) {
    const listeners = {}, stores = new Map(), requests = [], deleted = [];
    const caches = {
        async open(name) {
            if (!stores.has(name)) stores.set(name, new Map());
            const entries = stores.get(name);
            return {
                async addAll(urls) { urls.forEach(url => entries.set(url, new Response(url.endsWith('offline.html') ? 'OFFLINE' : 'ICON'))); },
                async match(request) { return entries.get(typeof request === 'string' ? request : request.url)?.clone(); },
            };
        },
        async keys() { return [...stores.keys()]; },
        async delete(name) { deleted.push(name); return stores.delete(name); },
    };
    vm.runInNewContext(source, {
        URL, caches,
        self: { location: { href: 'https://hotel.test/hotel/sw.js' }, clients: { claim: async () => {} }, skipWaiting: async () => {}, addEventListener: (event, fn) => { listeners[event] = fn; } },
        fetch: async request => { requests.push(request); return network(request); },
    });
    async function lifecycle(name) {
        let work;
        listeners[name]({ waitUntil: promise => { work = promise; } });
        await work;
    }
    function fetch(request) {
        let response;
        listeners.fetch({ request, respondWith: promise => { response = promise; } });
        return response;
    }
    return { stores, requests, deleted, lifecycle, fetch };
}

test('precache contains only public offline assets and supports a subdirectory installation', async () => {
    const app = setup();
    await app.lifecycle('install');
    const entries = [...app.stores.values()][0];
    assert.equal(entries.size, 5);
    assert.ok([...entries.keys()].every(url => url.startsWith('https://hotel.test/hotel/pwa/')));
    assert.ok(entries.has('https://hotel.test/hotel/pwa/offline.html'));
});

test('authenticated navigation uses the network and does not cache guest or invoice data', async () => {
    const app = setup();
    await app.lifecycle('install');
    const response = await app.fetch({ url: 'https://hotel.test/hotel/booking/1/invoice', method: 'GET', mode: 'navigate' });
    assert.equal(await response.text(), 'LIVE');
    assert.equal([...app.stores.values()][0].size, 5);
});

test('network loss displays the offline page but server errors are preserved', async () => {
    const offline = setup(async () => { throw new Error('Disconnected'); });
    await offline.lifecycle('install');
    assert.equal(await (await offline.fetch({ url: 'https://hotel.test/hotel/dashboard', method: 'GET', mode: 'navigate' })).text(), 'OFFLINE');
    const failing = setup(async () => new Response('Database unavailable', { status: 500 }));
    await failing.lifecycle('install');
    assert.equal((await failing.fetch({ url: 'https://hotel.test/hotel/dashboard', method: 'GET', mode: 'navigate' })).status, 500);
});

test('payments, login, PDF fetches, API calls and external requests bypass worker caching', () => {
    const app = setup();
    for (const request of [
        { url: 'https://hotel.test/hotel/booking', method: 'POST', mode: 'navigate' },
        { url: 'https://hotel.test/hotel/login', method: 'POST', mode: 'navigate' },
        { url: 'https://hotel.test/hotel/booking/1/invoice/pdf', method: 'GET', mode: 'cors' },
        { url: 'https://hotel.test/hotel/tamu/cari', method: 'GET', mode: 'cors' },
        { url: 'https://example.com/font', method: 'GET', mode: 'cors' },
    ]) assert.equal(app.fetch(request), undefined);
    assert.equal(app.requests.length, 0);
});

test('activation deletes obsolete app caches without deleting other cache namespaces', async () => {
    const app = setup();
    await app.lifecycle('install');
    app.stores.set('borneo-hotel-pwa-old', new Map());
    app.stores.set('another-app-cache', new Map());
    await app.lifecycle('activate');
    assert.deepEqual(app.deleted, ['borneo-hotel-pwa-old']);
    assert.ok(app.stores.has('another-app-cache'));
    assert.ok(app.stores.has('borneo-hotel-pwa-v1'));
});
