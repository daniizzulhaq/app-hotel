import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/js/thermal-print.js', import.meta.url), 'utf8');
function setup({ sharing = {}, fetchPdf } = {}) {
    const handlers = {}, requests = [];
    const controls = {
        'thermal-sheet': { getBoundingClientRect: () => ({ height: 960 }) },
        'thermal-print-button': {
            dataset: { pdfUrl: '/booking/1/invoice/pdf', pdfFilename: 'invoice-booking-BK-001.pdf' },
            addEventListener: (event, handler) => { handlers.click = handler; },
        },
        'thermal-share-button': { hidden: true, addEventListener: (event, handler) => { handlers.share = handler; }, focus() { this.focused = true; } },
        'thermal-pdf-download': { hidden: true }, 'print-method-hint': {}, 'thermal-page-size': {},
    };
    const window = {
        location: { href: 'https://hotel.test/booking/1/invoice' },
        print: () => { throw new Error('Native printing must never open'); },
        addEventListener: (event, handler) => { handlers[event] = handler; },
    };
    vm.runInNewContext(source, {
        window, document: { getElementById: id => controls[id] }, navigator: sharing, File,
        fetch: async (...args) => { requests.push(args); return fetchPdf(...args); },
    });
    return { controls, window, handlers, requests };
}
const pdfResponse = () => new Response('%PDF-1.4\nthermal receipt', { headers: { 'content-type': 'application/pdf' } });

test('the only print action prepares the authenticated 58 mm PDF and shares the file on an explicit tap', async () => {
    const shares = [];
    const app = setup({ sharing: { canShare: () => true, share: async data => { shares.push(data); } }, fetchPdf: pdfResponse });
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
    assert.equal(app.requests[0][1].credentials, 'same-origin');
    assert.equal(shares.length, 0);
    assert.equal(app.controls['thermal-share-button'].hidden, false);
    assert.equal(app.controls['thermal-share-button'].focused, true);
    await app.handlers.share();
    assert.equal(shares.length, 1);
    assert.equal(shares[0].files[0].name, 'invoice-booking-BK-001.pdf');
    assert.equal(shares[0].files[0].type, 'application/pdf');
    assert.equal(await shares[0].files[0].text(), '%PDF-1.4\nthermal receipt');
    assert.equal(shares[0].url, undefined);
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
    assert.equal(app.window.location.href, 'https://hotel.test/booking/1/invoice');
});

test('unsupported sharing offers a PDF download without navigation or a database request', async () => {
    const app = setup();
    await app.handlers.click();
    assert.equal(app.requests.length, 0);
    assert.equal(app.controls['thermal-pdf-download'].hidden, false);
    assert.match(app.controls['print-method-hint'].textContent, /Unduh PDF/);
    assert.equal(app.window.location.href, 'https://hotel.test/booking/1/invoice');
});

test('a login page, server error or corrupt PDF is never shared', async () => {
    for (const response of [
        new Response('<html>Login</html>', { headers: { 'content-type': 'text/html' } }),
        new Response('Server error', { status: 500 }),
        new Response('Invalid file', { headers: { 'content-type': 'application/pdf' } }),
    ]) {
        let shared = false;
        const app = setup({ sharing: { canShare: () => true, share: async () => { shared = true; } }, fetchPdf: () => response });
        await app.handlers.click();
        assert.equal(shared, false);
        assert.equal(app.controls['thermal-share-button'].hidden, true);
        assert.equal(app.controls['thermal-pdf-download'].hidden, false);
        assert.equal(app.controls['thermal-print-button'].disabled, false);
    }
});

test('rapid clicks fetch once and canceled sharing can be retried using the prepared file', async () => {
    let finish;
    const app = setup({
        sharing: { canShare: () => true, share: async () => { throw Object.assign(new Error('Canceled'), { name: 'AbortError' }); } },
        fetchPdf: () => new Promise(resolve => { finish = resolve; }),
    });
    const first = app.handlers.click();
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
    finish(pdfResponse());
    await first;
    await app.handlers.share();
    assert.match(app.controls['print-method-hint'].textContent, /dibatalkan/);
    assert.equal(app.controls['thermal-share-button'].disabled, false);
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
});

test('blocked file sharing offers a download instead of opening a print dialog', async () => {
    const app = setup({ sharing: { canShare: () => false, share: async () => assert.fail('Must not share') }, fetchPdf: pdfResponse });
    await app.handlers.click();
    assert.equal(app.controls['thermal-share-button'].hidden, true);
    assert.equal(app.controls['thermal-pdf-download'].hidden, false);
});
