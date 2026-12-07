import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/js/thermal-print.js', import.meta.url), 'utf8');
const text = value => ({ nodeType: 3, nodeName: '#text', textContent: value });
function element(tag, children = [], classes = '') {
    const node = {
        nodeType: 1, nodeName: tag, childNodes: children,
        classList: { contains: name => classes.split(' ').includes(name) },
        closest(selector) {
            return this.classList.contains(selector.slice(1)) ? this : this.parent?.closest(selector);
        },
    };
    Object.defineProperty(node, 'children', { get: () => children.filter(child => child.nodeType === 1) });
    children.forEach(child => { child.parent = node; });
    if (tag === 'TABLE') node.rows = children;
    if (tag === 'TR') node.cells = children;
    return node;
}
const row = (label, value) => element('TR', [element('TD', [text(label)]), element('TD', [text(value)], 'right')]);

function setup({ android = true, userAgent, userAgentData, content = [], fonts, sharing = {}, fetchPdf } = {}) {
    const handlers = {};
    const controls = {
        'thermal-sheet': element('DIV', content),
        'print-method': { value: 'browser', addEventListener: (event, handler) => { handlers.change = handler; } },
        'thermal-print-button': {
            dataset: { pdfUrl: '/booking/1/invoice/pdf', pdfFilename: 'invoice-booking-BK-001.pdf', rawbtFallbackUrl: 'https://hotel.test/print-help.html' },
            addEventListener: (event, handler) => { handlers.click = handler; },
        },
        'thermal-share-button': { hidden: true, addEventListener: (event, handler) => { handlers.share = handler; }, focus() { this.focused = true; } },
        'pdf-print-help': {}, 'mobile-print-help': { hidden: true }, 'thermal-pdf-download': { hidden: true },
        'print-method-hint': {}, 'rawbt-help': {}, 'desktop-print-help': {}, 'thermal-page-size': {},
    };
    let printed = 0, sized = 0, sheetHeight = 960;
    controls['thermal-sheet'].getBoundingClientRect = () => { sized++; return { height: sheetHeight }; };
    const window = {
        location: { href: 'https://hotel.test/booking/1/invoice?example=1' },
        print: () => { printed++; },
        addEventListener: (event, handler) => { handlers[event] = handler; },
    };
    const requests = [];
    vm.runInNewContext(source, {
        window, document: { getElementById: id => controls[id], fonts }, URL,
        navigator: { userAgent: userAgent ?? (android ? 'Mozilla/5.0 (Linux; Android 12)' : 'Mozilla/5.0 Windows NT'), userAgentData, ...sharing },
        File, fetch: async (...args) => { requests.push(args); return fetchPdf(...args); },
        Node: { TEXT_NODE: 3, ELEMENT_NODE: 1 },
    });
    return {
        controls, window, handlers, requests,
        get printed() { return printed; }, get sized() { return sized; },
        set sheetHeight(value) { sheetHeight = value; },
        receipt() {
            controls['print-method'].value = 'rawbt';
            handlers.change();
            handlers.click();
            const intent = window.location.href;
            assert.ok(intent.startsWith('intent:'), intent);
            return decodeURIComponent(intent.slice(7, intent.indexOf('#Intent;')));
        },
    };
}

test('Android only sends a 32-column receipt to RawBT when explicitly selected', () => {
    const app = setup({ content: [element('TABLE', [row('TOTAL BOOKING', 'Rp 150.000')], 'totals')] });
    assert.equal(app.controls['print-method'].value, 'browser');
    assert.equal(app.controls['rawbt-help'].open, false);
    const receipt = app.receipt();
    assert.equal(app.controls['rawbt-help'].open, true);
    assert.equal(app.printed, 0);
    assert.ok(receipt.startsWith('\x1B@\x1B!\x00\x1BM\x00\x1Ba\x00'));
    const total = receipt.slice(11).split('\n').find(line => line.startsWith('TOTAL BOOKING'));
    assert.match(total, /^TOTAL BOOKING\s+Rp 150\.000$/);
    assert.equal(total.length, 32);
    assert.ok(receipt.endsWith('\n\n\n'));
    assert.ok(app.window.location.href.includes('package=ru.a402d.rawbtprinter;'));
});

test('the default print button opens the system printer chooser on desktop and Android', () => {
    for (const android of [false, true]) {
        const app = setup({ android });
        assert.equal(app.controls['print-method'].value, 'browser');
        app.handlers.click();
        assert.equal(app.printed, 1);
        assert.equal(app.sized, 2);
        assert.equal(app.controls['thermal-page-size'].textContent, '@page { size: 58mm 255mm; margin: 0; } @page thermal58 { size: 58mm 255mm; margin: 0; }');
        assert.ok(app.window.location.href.startsWith('https:'));
        assert.equal(app.requests.length, 0);
        assert.equal(app.controls['thermal-share-button'].hidden, true);
    }
});

test('desktop defaults to browser but never blocks an explicit RawBT choice based on user agent', () => {
    const app = setup({ android: false });
    assert.equal(app.controls['print-method'].value, 'browser');
    assert.equal(app.controls['desktop-print-help'].hidden, false);
    assert.equal(app.controls['desktop-print-help'].open, true);
    app.controls['print-method'].value = 'rawbt';
    assert.ok(app.receipt().startsWith('\x1B@'));
    assert.equal(app.printed, 0);
    assert.ok(app.window.location.href.startsWith('intent:'));
});

test('Samsung tablets and DeX reporting desktop Linux default to the system printer chooser', () => {
    const app = setup({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/30.0 Chrome/143.0.0.0 Safari/537.36', userAgentData: { platform: 'Linux', mobile: false } });
    assert.equal(app.controls['print-method'].value, 'browser');
    assert.equal(app.controls['mobile-print-help'].hidden, false);
    app.handlers.click();
    assert.equal(app.printed, 1);
    assert.ok(app.window.location.href.startsWith('https:'));
    assert.equal(app.requests.length, 0);
});

test('Chrome desktop-mode tablets can explicitly select RawBT even without an Android identifier', () => {
    const app = setup({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', userAgentData: { platform: 'Linux', mobile: false } });
    assert.equal(app.controls['print-method'].value, 'browser');
    app.controls['print-method'].value = 'rawbt';
    assert.ok(app.receipt().startsWith('\x1B@'));
    assert.equal(app.printed, 0);
});

test('Android client hints and Samsung on Windows both retain the native print dialog', () => {
    const tablet = setup({ userAgent: 'Mozilla/5.0', userAgentData: { platform: 'Android' } });
    assert.equal(tablet.controls['print-method'].value, 'browser');
    const laptop = setup({ userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 SamsungBrowser/31.0 Chrome/148.0.0.0 Safari/537.36', userAgentData: { platform: 'Windows' } });
    assert.equal(laptop.controls['print-method'].value, 'browser');
});

test('laptop printing waits for fonts and sizes the receipt using its final height', async () => {
    let finishFonts;
    const fonts = { status: 'loading', ready: new Promise(resolve => { finishFonts = resolve; }) };
    const app = setup({ android: false, fonts });
    const printing = app.handlers.click();
    assert.equal(app.printed, 0);
    assert.equal(app.controls['thermal-print-button'].disabled, true);
    app.sheetHeight = 1920;
    fonts.status = 'loaded';
    finishFonts();
    await printing;
    assert.equal(app.printed, 1);
    assert.equal(app.controls['thermal-print-button'].disabled, false);
    assert.equal(app.controls['thermal-page-size'].textContent, '@page { size: 58mm 509mm; margin: 0; } @page thermal58 { size: 58mm 509mm; margin: 0; }');
});

test('browser menu printing also refreshes the 58 mm paper length', () => {
    const app = setup({ android: false });
    app.sheetHeight = 480;
    app.handlers.beforeprint();
    assert.equal(app.controls['thermal-page-size'].textContent, '@page { size: 58mm 128mm; margin: 0; } @page thermal58 { size: 58mm 128mm; margin: 0; }');
    assert.equal(app.printed, 0);
});

test('long labels, unbroken names, line breaks and large amounts fit without dropping content', () => {
    const name = 'NamaTamu'.repeat(15);
    const app = setup({ content: [
        element('P', [text(name)]),
        element('TABLE', [row('Layanan tambahan '.repeat(8), 'Rp 123.456.789.012')], 'items'),
        element('P', [text('Baris pertama'), element('BR'), text('Baris kedua')]),
    ] });
    const lines = app.receipt().slice(11).trimEnd().split('\n');
    assert.ok(lines.every(line => Array.from(line).length <= 32));
    assert.ok(lines.join('').includes(name));
    assert.ok(lines.some(line => line.trim() === 'Rp 123.456.789.012'));
    assert.ok(lines.includes('Baris pertama'));
    assert.ok(lines.includes('Baris kedua'));
});

test('Unicode and intent delimiters in guest data remain receipt text', () => {
    const guest = 'José 李 #Intent;end; & + %';
    const app = setup({ content: [element('P', [text(guest)])] });
    assert.ok(app.receipt().includes(guest));
    assert.equal(app.window.location.href.split('#Intent;').length, 2);
    const fallback = app.window.location.href.match(/S\.browser_fallback_url=([^;]+);/)[1];
    assert.equal(decodeURIComponent(fallback), 'https://hotel.test/print-help.html');
});

test('PDF sharing sends the authenticated 58 mm file on an explicit tap and reuses it for retries', async () => {
    const shares = [];
    const app = setup({
        sharing: { canShare: () => true, share: async data => { shares.push(data); } },
        fetchPdf: async () => new Response('%PDF-1.4\nthermal receipt', { headers: { 'content-type': 'application/pdf' } }),
    });
    app.controls['print-method'].value = 'pdf';
    app.handlers.change();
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
    assert.equal(app.printed, 0);
    assert.equal(app.window.location.href, 'https://hotel.test/booking/1/invoice?example=1');
});

test('unsupported PDF sharing offers a download without navigation or a database request', async () => {
    const app = setup();
    app.controls['print-method'].value = 'pdf';
    await app.handlers.click();
    assert.equal(app.requests.length, 0);
    assert.equal(app.controls['thermal-pdf-download'].hidden, false);
    assert.match(app.controls['print-method-hint'].textContent, /Unduh PDF/);
    assert.equal(app.window.location.href, 'https://hotel.test/booking/1/invoice?example=1');
});

test('a login redirect, server error or corrupt PDF never gets sent to the printer app', async () => {
    for (const response of [
        new Response('<html>Login</html>', { headers: { 'content-type': 'text/html' } }),
        new Response('Server error', { status: 500 }),
        new Response('Invalid file', { headers: { 'content-type': 'application/pdf' } }),
    ]) {
        let shared = false;
        const app = setup({ sharing: { canShare: () => true, share: async () => { shared = true; } }, fetchPdf: async () => response });
        app.controls['print-method'].value = 'pdf';
        await app.handlers.click();
        assert.equal(shared, false);
        assert.equal(app.controls['thermal-share-button'].hidden, true);
        assert.equal(app.controls['thermal-pdf-download'].hidden, false);
        assert.equal(app.controls['thermal-print-button'].disabled, false);
        assert.equal(app.controls['print-method'].disabled, false);
    }
});

test('rapid clicks prepare one PDF and canceled sharing can be retried without another request', async () => {
    let finish;
    const app = setup({
        sharing: { canShare: () => true, share: async () => { throw Object.assign(new Error('Canceled'), { name: 'AbortError' }); } },
        fetchPdf: () => new Promise(resolve => { finish = resolve; }),
    });
    app.controls['print-method'].value = 'pdf';
    const first = app.handlers.click();
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
    finish(new Response('%PDF-1.4\nreceipt', { headers: { 'content-type': 'application/pdf' } }));
    await first;
    await app.handlers.share();
    assert.match(app.controls['print-method-hint'].textContent, /dibatalkan/);
    assert.equal(app.controls['thermal-share-button'].disabled, false);
    await app.handlers.click();
    assert.equal(app.requests.length, 1);
});

test('guest content cannot inject ESC/POS commands and hidden content is excluded', () => {
    const app = setup({ content: [
        element('P', [text('Tamu\x1B@\x1DV\x00 Aman')]),
        element('DIV', [text('Jangan cetak toolbar')], 'no-print'),
        { nodeType: 8, nodeName: '#comment', textContent: 'comment' },
    ] });
    const receipt = app.receipt().slice(11);
    assert.doesNotMatch(receipt, /[\x00-\x09\x0B-\x1F\x7F-\x9F]/);
    assert.ok(receipt.includes('Aman'));
    assert.ok(!receipt.includes('Jangan cetak toolbar'));
});
