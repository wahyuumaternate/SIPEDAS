/**
 * Input nominal Rupiah: tampil dengan pemisah ribuan (1.500.000) saat diketik,
 * lalu dikirim ke server sebagai angka polos (1500000) ketika form disubmit.
 *
 * Pakai: <input type="text" inputmode="numeric" data-rupiah name="...">
 * Nilai numerik untuk perhitungan di JS: InputRupiah.nilai(el).
 */
(function () {
    const PEMILIH = 'input[data-rupiah]';
    const POLA_TERFORMAT = /^\d{1,3}(\.\d{3})+$/;

    /** Ubah isi input (terformat maupun angka mentah dari server, mis. "1500000.00") menjadi bilangan bulat rupiah. */
    function nilai(el) {
        const teks = String(el.value || '').trim();
        if (teks === '') {
            return null;
        }
        if (POLA_TERFORMAT.test(teks)) {
            return parseInt(teks.replace(/\./g, ''), 10);
        }
        const angka = parseFloat(teks.replace(/[^\d.,-]/g, '').replace(',', '.'));
        return Number.isNaN(angka) ? null : Math.round(angka);
    }

    function format(angka) {
        return angka === null ? '' : angka.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    /** Format ulang sambil mempertahankan posisi kursor relatif terhadap jumlah digit di kirinya. */
    function formatSaatMengetik(el) {
        const digitSebelumKursor = el.value.slice(0, el.selectionStart ?? el.value.length).replace(/\D/g, '').length;
        const digit = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        el.value = digit === '' ? '' : format(parseInt(digit, 10));

        if (document.activeElement !== el) {
            return;
        }
        let posisi = 0;
        let terhitung = 0;
        while (posisi < el.value.length && terhitung < digitSebelumKursor) {
            if (/\d/.test(el.value[posisi])) {
                terhitung++;
            }
            posisi++;
        }
        el.setSelectionRange(posisi, posisi);
    }

    function rapikan(el) {
        el.value = format(nilai(el));
    }

    function rapikanSemua(akar) {
        (akar || document).querySelectorAll(PEMILIH).forEach(rapikan);
    }

    document.addEventListener('input', function (event) {
        if (event.target.matches && event.target.matches(PEMILIH)) {
            formatSaatMengetik(event.target);
        }
    });

    document.addEventListener('focusout', function (event) {
        if (event.target.matches && event.target.matches(PEMILIH)) {
            rapikan(event.target);
        }
    });

    // Kirim angka polos ke server. Fase capture agar berjalan sebelum handler submit lain.
    document.addEventListener('submit', function (event) {
        event.target.querySelectorAll(PEMILIH).forEach(function (el) {
            const angka = nilai(el);
            el.value = angka === null ? '' : String(angka);
        });
    }, true);

    // Baris berulang yang ditambahkan lewat JS (mis. aset) ikut dirapikan.
    new MutationObserver(function (mutasi) {
        mutasi.forEach(function (m) {
            m.addedNodes.forEach(function (node) {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.matches(PEMILIH)) {
                    rapikan(node);
                } else {
                    rapikanSemua(node);
                }
            });
        });
    }).observe(document.documentElement, { childList: true, subtree: true });

    rapikanSemua();
    // Draft yang dipulihkan mengisi nilai tanpa memicu event; rapikan setelah halaman siap.
    window.addEventListener('load', function () {
        setTimeout(rapikanSemua, 700);
    });
    // Kembali dari halaman berikutnya (bfcache) setelah submit: nilai sudah polos, format lagi.
    window.addEventListener('pageshow', function () {
        rapikanSemua();
    });

    window.InputRupiah = { nilai: nilai, rapikan: rapikanSemua };
})();
