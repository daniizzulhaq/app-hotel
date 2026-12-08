(() => {
    const sheet = document.getElementById('thermal-sheet');
    const button = document.getElementById('thermal-print-button');
    const shareButton = document.getElementById('thermal-share-button');
    const hint = document.getElementById('print-method-hint');
    const downloadHelp = document.getElementById('thermal-pdf-download');
    if (!sheet || !button || !shareButton || !hint) return;
    let preparedPdf = null;
    let preparingPdf = false;

    function offerDownload(message) {
        hint.textContent = message;
        if (downloadHelp) downloadHelp.hidden = false;
    }

    button.addEventListener('click', async () => {
        if (preparingPdf) return;
        if (preparedPdf) {
            shareButton.hidden = false;
            shareButton.focus();
            hint.textContent = 'PDF 58 mm siap. Tekan Pilih aplikasi cetak, lalu pilih aplikasi yang terhubung ke printer.';
            return;
        }
        if (!navigator.share || !navigator.canShare) {
            offerDownload('Browser ini belum mendukung berbagi PDF. Gunakan Unduh PDF 58 mm, lalu buka file di aplikasi cetak.');
            return;
        }
        if (!button.dataset.pdfUrl) {
            offerDownload('Tautan PDF belum tersedia. Muat ulang halaman atau gunakan tombol Unduh PDF.');
            return;
        }
        preparingPdf = true;
        button.disabled = true;
        hint.textContent = 'Menyiapkan PDF 58 mm…';
        try {
            const response = await fetch(button.dataset.pdfUrl, { credentials: 'same-origin', headers: { Accept: 'application/pdf' } });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/pdf')) throw new Error('invalid-pdf');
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
        }
    });

    // Keep sharing on an explicit tap even when PDF generation takes time.
    shareButton.addEventListener('click', async () => {
        if (!preparedPdf || shareButton.disabled) return;
        shareButton.disabled = true;
        try {
            await navigator.share({ files: [preparedPdf] });
            hint.textContent = 'PDF sudah dibagikan. Lanjutkan pencetakan di aplikasi yang dipilih.';
        } catch (error) {
            if (error.name === 'AbortError') hint.textContent = 'Berbagi dibatalkan. Tekan Pilih aplikasi cetak untuk mencoba lagi.';
            else offerDownload('Aplikasi cetak belum berhasil dibuka. Gunakan Unduh PDF 58 mm, lalu buka file di aplikasi cetak.');
        } finally {
            shareButton.disabled = false;
        }
    });

    function setThermalPaperSize() {
        const height = Math.min(5080, Math.ceil(sheet.getBoundingClientRect().height * 25.4 / 96) + 1);
        const size = 'size: 58mm ' + height + 'mm; margin: 0;';
        document.getElementById('thermal-page-size').textContent = '@page { ' + size + ' } @page thermal58 { ' + size + ' }';
    }
    window.addEventListener('beforeprint', setThermalPaperSize);
    document.fonts?.ready.then(setThermalPaperSize);
    setThermalPaperSize();
})();
