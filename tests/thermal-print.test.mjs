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

function setup({ android = true, content = [], fonts } = {}) {
    const handlers = {};
    const controls = {
        'thermal-sheet': element('DIV', content),
        'print-method': { value: 'browser', addEventListener: (event, handler) => { handlers.change = handler; } },
        'thermal-print-button': { addEventListener: (event, handler) => { handlers.click = handler; } },
        'print-method-hint': {}, 'rawbt-help': {}, 'desktop-print-help': {}, 'thermal-page-size': {},
    };
    let printed = 0, sized = 0, sheetHeight = 960;
    controls['thermal-sheet'].getBoundingClientRect = () => { sized++; return { height: sheetHeight }; };
    const window = {
        location: { href: 'https://hotel.test/booking/1/invoice?example=1' },
        print: () => { printed++; },
        addEventListener: (event, handler) => { handlers[event] = handler; },
    };
    vm.runInNewContext(source, {
        window, document: { getElementById: id => controls[id], fonts }, URL,
        navigator: { userAgent: android ? 'Mozilla/5.0 (Linux; Android 12)' : 'Mozilla/5.0 Windows NT' },
        Node: { TEXT_NODE: 3, ELEMENT_NODE: 1 },
    });
    return {
        controls, window, handlers,
        get printed() { return printed; }, get sized() { return sized; },
        set sheetHeight(value) { sheetHeight = value; },
        receipt() {
            handlers.click();
            const intent = window.location.href;
            assert.ok(intent.startsWith('intent:'), intent);
            return decodeURIComponent(intent.slice(7, intent.indexOf('#Intent;')));
        },
    };
}

test('Android sends a 32-column receipt to RawBT without opening the A4 print dialog', () => {
    const app = setup({ content: [element('TABLE', [row('TOTAL BOOKING', 'Rp 150.000')], 'totals')] });
    assert.equal(app.controls['print-method'].value, 'rawbt');
    assert.equal(app.controls['rawbt-help'].open, true);
    const receipt = app.receipt();
    assert.equal(app.printed, 0);
    assert.ok(receipt.startsWith('\x1B@\x1B!\x00\x1BM\x00\x1Ba\x00'));
    const total = receipt.slice(11).split('\n').find(line => line.startsWith('TOTAL BOOKING'));
    assert.match(total, /^TOTAL BOOKING\s+Rp 150\.000$/);
    assert.equal(total.length, 32);
    assert.ok(receipt.endsWith('\n\n\n'));
    assert.ok(app.window.location.href.includes('package=ru.a402d.rawbtprinter;'));
});

test('browser printing remains available on desktop and Android', () => {
    for (const android of [false, true]) {
        const app = setup({ android });
        app.controls['print-method'].value = 'browser';
        app.handlers.click();
        assert.equal(app.printed, 1);
        assert.equal(app.sized, 2);
        assert.equal(app.controls['thermal-page-size'].textContent, '@page { size: 58mm 255mm; margin: 0; } @page thermal58 { size: 58mm 255mm; margin: 0; }');
        assert.ok(app.window.location.href.startsWith('https:'));
    }
});

test('desktop defaults to browser and explains the Android requirement for RawBT', () => {
    const app = setup({ android: false });
    assert.equal(app.controls['print-method'].value, 'browser');
    assert.equal(app.controls['desktop-print-help'].hidden, false);
    assert.equal(app.controls['desktop-print-help'].open, true);
    app.controls['print-method'].value = 'rawbt';
    app.handlers.click();
    assert.equal(app.printed, 0);
    assert.match(app.controls['print-method-hint'].textContent, /memerlukan perangkat Android/);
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
    assert.equal(decodeURIComponent(fallback), 'https://hotel.test/booking/1/invoice?example=1#rawbt-help');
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
