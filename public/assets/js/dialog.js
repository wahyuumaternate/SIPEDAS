/**
 * Dialog konfirmasi aplikasi, pengganti confirm() bawaan peramban.
 *
 * Deklaratif pada <form> atau tombol kirimnya:
 *   data-konfirmasi="Pesan"            wajib
 *   data-konfirmasi-judul="Judul"      opsional
 *   data-konfirmasi-tombol="Ya, hapus" opsional
 *   data-konfirmasi-tipe="bahaya|sukses|peringatan" (default: peringatan)
 *   data-konfirmasi-pilihan="ids[]"    wajib ada yang dicentang; "{jumlah}" di pesan diganti banyaknya
 *
 * Dari skrip: if (await Dialog.konfirmasi({ pesan: '...' })) { ... }
 */
(function () {
    'use strict';

    const IKON = { bahaya: 'bi-trash3', sukses: 'bi-check2-circle', peringatan: 'bi-exclamation-triangle', info: 'bi-info-circle' };
    const JUDUL = { bahaya: 'Hapus data?', sukses: 'Konfirmasi persetujuan', peringatan: 'Konfirmasi', info: 'Informasi' };
    let nomor = 0;

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        el.className = kelas;
        if (teks) {
            el.textContent = teks;
        }
        return el;
    }

    /** @returns {Promise<boolean>} true bila tombol utama dipilih. */
    function konfirmasi(opsi) {
        const tipe = IKON[opsi.tipe] ? opsi.tipe : 'peringatan';
        const id = `dialog-app-${++nomor}`;
        const dialog = buat('dialog', `dialog-app dialog-${tipe}`);
        dialog.setAttribute('role', 'alertdialog');
        dialog.setAttribute('aria-labelledby', `${id}-judul`);
        dialog.setAttribute('aria-describedby', `${id}-pesan`);

        const isi = buat('div', 'dialog-isi');
        const ikon = buat('span', 'dialog-ikon');
        ikon.appendChild(buat('i', `bi ${IKON[tipe]}`)).setAttribute('aria-hidden', 'true');
        const judul = buat('h2', 'dialog-judul', opsi.judul || JUDUL[tipe]);
        judul.id = `${id}-judul`;
        const pesan = buat('p', 'dialog-pesan', opsi.pesan);
        pesan.id = `${id}-pesan`;

        const aksi = buat('div', 'dialog-aksi');
        const batal = buat('button', 'dialog-tombol dialog-batal', 'Batal');
        const lanjut = buat('button', 'dialog-tombol dialog-lanjut', opsi.tombol || 'Ya, lanjutkan');
        batal.type = lanjut.type = 'button';
        if (!opsi.tanpaBatal) {
            aksi.appendChild(batal);
        }
        aksi.appendChild(lanjut);
        isi.append(ikon, judul, pesan, aksi);
        dialog.appendChild(isi);
        document.body.appendChild(dialog);

        return new Promise(function (selesai) {
            let sudah = false;
            // Hasil diselesaikan langsung (tidak menunggu event "close" yang bisa tertunda).
            const tutup = (ya) => {
                if (sudah) {
                    return;
                }
                sudah = true;
                dialog.close();
                dialog.remove();
                selesai(ya);
            };
            batal.addEventListener('click', () => tutup(false));
            lanjut.addEventListener('click', () => tutup(true));
            // Klik di area gelap (di luar kotak) dan tombol Escape sama dengan batal.
            dialog.addEventListener('click', (e) => {
                if (e.target === dialog) {
                    tutup(false);
                }
            });
            dialog.addEventListener('cancel', (e) => {
                e.preventDefault();
                tutup(false);
            });
            dialog.addEventListener('close', () => tutup(false));
            dialog.showModal();
            // Untuk aksi berbahaya, fokus awal di "Batal" agar Enter tidak langsung menghapus.
            (tipe === 'bahaya' && !opsi.tanpaBatal ? batal : lanjut).focus();
        });
    }

    const disetujui = new WeakSet();

    document.addEventListener('submit', function (event) {
        const form = event.target;
        const pemicu = event.submitter;
        const sumber = pemicu?.dataset.konfirmasi ? pemicu : form;

        if (!sumber.dataset.konfirmasi || disetujui.delete(form)) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const data = sumber.dataset;
        let pesan = data.konfirmasi;

        if (data.konfirmasiPilihan) {
            const jumlah = form.querySelectorAll(`input[name="${CSS.escape(data.konfirmasiPilihan)}"]:checked`).length;
            if (jumlah === 0) {
                konfirmasi({ tipe: 'info', judul: 'Belum ada yang dipilih', pesan: 'Centang minimal satu data terlebih dahulu.', tombol: 'Mengerti', tanpaBatal: true });
                return;
            }
            pesan = pesan.replace('{jumlah}', jumlah);
        }

        konfirmasi({ pesan: pesan, judul: data.konfirmasiJudul, tombol: data.konfirmasiTombol, tipe: data.konfirmasiTipe }).then(function (ya) {
            if (ya) {
                disetujui.add(form);
                form.requestSubmit(pemicu || undefined);
            }
        });
    }, true);

    window.Dialog = { konfirmasi: konfirmasi };
})();
