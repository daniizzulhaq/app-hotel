(() => {
    const sheet = document.getElementById('thermal-sheet');
    const method = document.getElementById('print-method');
    const button = document.getElementById('thermal-print-button');
    const hint = document.getElementById('print-method-hint');
    const help = document.getElementById('rawbt-help');
    const desktopHelp = document.getElementById('desktop-print-help');
    const mobileHelp = document.getElementById('mobile-print-help');
    const pdfHelp = document.getElementById('pdf-print-help');
    const downloadHelp = document.getElementById('thermal-pdf-download');
    const shareButton = document.getElementById('thermal-share-button');
    if (!sheet || !method || !button) return;

    // Large Samsung tablets/DeX can report Linux instead of Android. Use this
    // only for help text; never block an explicit RawBT selection.
    // https://developer.samsung.com/browser/user-agent-string-format.html
    const android = /Android/i.test(navigator.userAgent)
        || navigator.userAgentData?.platform === 'Android'
        || (/SamsungBrowser\//i.test(navigator.userAgent) && /Linux/i.test(navigator.userAgent));
    const columns = 32; // 58 mm ESC/POS: 384 dots, font A (12 dots).
    const length = text => Array.from(text).length;
    let preparedPdf = null;
    let preparingPdf = false;

    function offerDownload(message) {
        hint.textContent = message;
        if (downloadHelp) downloadHelp.hidden = false;
    }

    async function preparePdf() {
        if (preparingPdf) return;
        if (preparedPdf) {
            shareButton.hidden = false;
            shareButton.focus();
            hint.textContent = 'PDF 58 mm siap. Tekan Pilih aplikasi cetak, lalu pilih aplikasi yang terhubung ke printer.';
            return;
        }
        if (!navigator.share || !navigator.canShare || !shareButton) {
            offerDownload('Browser ini belum mendukung berbagi PDF. Gunakan Unduh PDF 58 mm, lalu buka file di aplikasi cetak.');
            return;
        }
        if (!button.dataset.pdfUrl) {
            offerDownload('Tautan PDF belum tersedia. Muat ulang halaman atau gunakan tombol Unduh PDF.');
            return;
        }
        preparingPdf = true;
        button.disabled = true;
        method.disabled = true;
        hint.textContent = 'Menyiapkan PDF 58 mm…';
        try {
            const response = await fetch(button.dataset.pdfUrl, { credentials: 'same-origin', headers: { Accept: 'application/pdf' } });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/pdf')) {
                throw new Error('invalid-pdf');
            }
            const blob = await response.blob();
            if (await blob.slice(0, 5).text() !== '%PDF-') throw new Error('invalid-pdf');
            const file = new File([blob], button.dataset.pdfFilename || 'nota-58mm.pdf', { type: 'application/pdf' });
            if (!navigator.canShare({ files: [file] })) {
                offerDownload('Browser ini tidak dapat membagikan file PDF. Gunakan Unduh PDF 58 mm, lalu buka file di aplikasi cetak.');
                return;
            }
            preparedPdf = file;
            shareButton.hidden = false;
            shareButton.focus();
            hint.textContent = 'PDF 58 mm siap. Tekan Pilih aplikasi cetak, lalu pilih aplikasi yang terhubung ke printer.';
        } catch {
            offerDownload('PDF belum berhasil disiapkan. Jika sesi berakhir, login kembali. Jika website sedang error, coba lagi setelah pulih. Anda juga dapat mencoba Unduh PDF 58 mm.');
        } finally {
            preparingPdf = false;
            button.disabled = false;
            method.disabled = false;
        }
    }

    // A second, explicit tap preserves the user gesture even if PDF generation
    // is slow. Share the authenticated PDF file, never its protected URL.
    shareButton?.addEventListener('click', async () => {
        if (!preparedPdf || shareButton.disabled) return;
        shareButton.disabled = true;
        try {
            await navigator.share({ files: [preparedPdf] });
            hint.textContent = 'PDF sudah dibagikan. Lanjutkan pencetakan di aplikasi yang dipilih.';
        } catch (error) {
            if (error.name === 'AbortError') {
                hint.textContent = 'Berbagi dibatalkan. Tekan Pilih aplikasi cetak untuk mencoba lagi.';
            } else {
                offerDownload('Aplikasi cetak belum berhasil dibuka. Gunakan Unduh PDF 58 mm, lalu buka file di aplikasi cetak.');
            }
        } finally {
            shareButton.disabled = false;
        }
    });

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
        const pdf = method.value === 'pdf';
        hint.textContent = pdf
            ? 'Siapkan PDF 58 mm, lalu pilih aplikasi cetak pada tablet. Untuk cetak langsung satu klik, gunakan RawBT setelah printer terhubung di RawBT.'
            : direct
            ? 'Cetak langsung melalui RawBT. Hubungkan printer ESC/POS di RawBT dan atur lebar 58 mm / 32 karakter terlebih dahulu.'
            : 'Tekan Cetak 58 mm untuk membuka dialog pilih printer. Pilih printer termal dan kertas 58 mm. Printer yang muncul mengikuti layanan cetak perangkat.';
        help.open = direct;
        if (pdfHelp) pdfHelp.hidden = !pdf;
        if (mobileHelp) mobileHelp.hidden = direct || pdf || !android;
        if (downloadHelp) downloadHelp.hidden = true;
        if (shareButton) shareButton.hidden = !pdf || !preparedPdf;
        if (desktopHelp) {
            desktopHelp.hidden = direct || pdf || android;
            desktopHelp.open = !direct && !pdf && !android;
        }
    }

    // Always show the system printer chooser unless the user explicitly picks
    // another method. Bluetooth apps must never open automatically on tablets.
    method.value = 'browser';
    method.addEventListener('change', updateHint);
    updateHint();

    button.addEventListener('click', async () => {
        if (method.value === 'pdf') {
            await preparePdf();
            return;
        }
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
        help.open = true;
        hint.textContent = 'Membuka RawBT. Jika tidak terbuka, ikuti pengaturan printer termal di bawah.';
        // A static help page avoids reloading the authenticated invoice (and
        // opening another DB connection) when RawBT is missing or blocked.
        const fallback = new URL(button.dataset.rawbtFallbackUrl || '/print-help.html', window.location.href);
        // Initialize, normal font A, left alignment; then feed three lines.
        const receipt = '\x1B@\x1B!\x00\x1BM\x00\x1Ba\x00' + receiptText() + '\n\n\n';
        window.location.href = 'intent:' + encodeURIComponent(receipt)
            + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;S.browser_fallback_url='
            + encodeURIComponent(fallback.href) + ';end;';
    });
})();
