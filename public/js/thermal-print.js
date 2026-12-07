(() => {
    const sheet = document.getElementById('thermal-sheet');
    const method = document.getElementById('print-method');
    const button = document.getElementById('thermal-print-button');
    const hint = document.getElementById('print-method-hint');
    const help = document.getElementById('rawbt-help');
    const desktopHelp = document.getElementById('desktop-print-help');
    if (!sheet || !method || !button) return;

    const android = /Android/i.test(navigator.userAgent);
    const columns = 32; // 58 mm ESC/POS: 384 dots, font A (12 dots).
    const length = text => Array.from(text).length;

    // Declare both the default page and the named receipt page. Re-measure
    // after fonts load so the laptop print preview uses the final receipt height.
    function setThermalPaperSize() {
        const height = Math.min(5080, Math.ceil(sheet.getBoundingClientRect().height * 25.4 / 96) + 1);
        const size = 'size: 58mm ' + height + 'mm; margin: 0;';
        document.getElementById('thermal-page-size').textContent = '@page { ' + size + ' } @page thermal58 { ' + size + ' }';
    }
    window.setThermalPaperSize = setThermalPaperSize;
    window.addEventListener('load', setThermalPaperSize);
    window.addEventListener('beforeprint', setThermalPaperSize);
    document.fonts?.ready.then(setThermalPaperSize);
    setThermalPaperSize();

    // Read the existing receipt, so printed amounts use the same billing data.
    function textOf(node) {
        if (node.nodeType === Node.TEXT_NODE) return node.textContent;
        if (node.nodeName === 'BR') return '\n';
        return Array.from(node.childNodes, textOf).join('');
    }

    function wrap(text, width) {
        const lines = [];
        // Strip user-supplied printer commands; only our own commands are sent.
        const clean = text.replace(/[\x00-\x09\x0B-\x1F\x7F-\x9F]/g, ' ');
        for (const paragraph of clean.split('\n')) {
            let line = '';
            for (const word of paragraph.trim().split(/\s+/).filter(Boolean)) {
                if (line && length(line) + 1 + length(word) > width) {
                    lines.push(line);
                    line = '';
                }
                const chars = Array.from(word);
                while (chars.length > width) lines.push(chars.splice(0, width).join(''));
                const rest = chars.join('');
                if (rest) line += (line ? ' ' : '') + rest;
            }
            lines.push(line);
        }
        return lines;
    }

    function receiptText() {
        const lines = [];
        function visit(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                if (node.textContent.trim()) lines.push(...wrap(node.textContent, columns));
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (node.classList.contains('no-print')) return;
            if (node.classList.contains('hr')) {
                lines.push('-'.repeat(columns));
            } else if (node.nodeName === 'TABLE') {
                for (const row of node.rows) {
                    const cells = Array.from(row.cells);
                    if (cells.length === 1) {
                        lines.push(...wrap(textOf(cells[0]), columns));
                        continue;
                    }
                    const rightAligned = cells[1].classList.contains('right');
                    const leftWidth = node.classList.contains('meta') && !rightAligned ? 10 : 17;
                    const rightWidth = columns - leftWidth - 1;
                    const left = wrap(textOf(cells[0]), leftWidth);
                    // Keep amounts together, even when a large amount needs its own line.
                    const value = textOf(cells[1]).trim();
                    if (rightAligned && length(value) > rightWidth) {
                        lines.push(...wrap(textOf(cells[0]), columns));
                        lines.push(...wrap(value, columns).map(line => line.padStart(columns, ' ')));
                        continue;
                    }
                    const right = wrap(value, rightWidth);
                    for (let i = 0; i < Math.max(left.length, right.length); i++) {
                        const first = left[i] || '';
                        const last = right[i] || '';
                        const gap = rightAligned ? columns - length(first) - length(last) : leftWidth + 1 - length(first);
                        lines.push(first + ' '.repeat(gap) + last);
                    }
                }
            } else if (['P', 'H1', 'H2'].includes(node.nodeName) || !node.children.length) {
                const centered = Boolean(node.closest('.center'));
                lines.push(...wrap(textOf(node), columns).map(line =>
                    centered ? ' '.repeat(Math.floor((columns - length(line)) / 2)) + line : line));
            } else {
                Array.from(node.childNodes).forEach(visit);
            }
        }
        Array.from(sheet.childNodes).forEach(visit);
        return lines.join('\n');
    }

    function updateHint() {
        const direct = method.value === 'rawbt';
        hint.textContent = direct
            ? 'Cetak langsung melalui RawBT. Hubungkan printer ESC/POS di RawBT dan atur lebar 58 mm / 32 karakter terlebih dahulu.'
            : 'Nota memakai lebar 58 mm. Pilih printer termal dengan kertas 58 mm, skala 100%, dan margin tanpa tepi. Simpan ukuran 58 mm pada preferensi printer agar menjadi bawaan.';
        help.open = direct;
        if (desktopHelp) {
            desktopHelp.hidden = direct || android;
            desktopHelp.open = !direct && !android;
        }
    }

    // Android's browser print dialog may override CSS @page with A4.
    // RawBT's documented text intent bypasses that dialog and handles Unicode.
    // https://github.com/402d/rawbt.402d.ru/blob/master/app2/index.php
    if (android) method.value = 'rawbt';
    method.addEventListener('change', updateHint);
    updateHint();

    button.addEventListener('click', async () => {
        if (method.value !== 'rawbt') {
            button.disabled = true;
            try {
                if (document.fonts?.status === 'loading') await document.fonts.ready;
                setThermalPaperSize();
                window.print();
            } finally {
                button.disabled = false;
            }
            return;
        }
        if (!android) {
            hint.textContent = 'RawBT memerlukan perangkat Android. Pilih “Termal 58 mm (browser)” untuk mencetak dari laptop.';
            return;
        }
        help.open = true;
        hint.textContent = 'Membuka RawBT. Jika tidak terbuka, ikuti pengaturan printer termal di bawah.';
        const fallback = new URL(window.location.href);
        fallback.hash = 'rawbt-help';
        // Initialize, normal font A, left alignment; then feed three lines.
        const receipt = '\x1B@\x1B!\x00\x1BM\x00\x1Ba\x00' + receiptText() + '\n\n\n';
        window.location.href = 'intent:' + encodeURIComponent(receipt)
            + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;S.browser_fallback_url='
            + encodeURIComponent(fallback.href) + ';end;';
    });
})();
