/**
 * Indikator kelengkapan form bertab: tiap tab menampilkan ✓ atau jumlah isian wajib
 * yang belum terisi, ditambah progress bar kelengkapan keseluruhan.
 */
(function () {
    const tabList = document.getElementById('formTab');
    if (!tabList) {
        return;
    }

    const form = tabList.closest('form');
    const tombol = Array.from(tabList.querySelectorAll('[data-bs-target]'));

    const bar = document.createElement('div');
    bar.className = 'mb-3';
    bar.innerHTML = '<div class="d-flex justify-content-between small mb-1"><span>Kelengkapan isian wajib</span><strong data-kelengkapan-persen>0%</strong></div>'
        + '<div class="progress" style="height:8px" role="progressbar" aria-label="Kelengkapan data"><div class="progress-bar bg-success" data-kelengkapan-bar style="width:0%"></div></div>';
    tabList.parentNode.insertBefore(bar, tabList);

    function belumTerisi(pane) {
        const radioDicek = new Set();
        let kosong = 0;
        let total = 0;

        pane.querySelectorAll('[required]:not([disabled])').forEach((el) => {
            if (el.type === 'hidden' || el.closest('[hidden], .d-none')) {
                return;
            }
            if (el.type === 'radio') {
                if (radioDicek.has(el.name)) {
                    return;
                }
                radioDicek.add(el.name);
                total++;
                if (!pane.querySelector(`input[type="radio"][name="${CSS.escape(el.name)}"]:checked`)) {
                    kosong++;
                }
                return;
            }
            total++;
            if (el.type === 'checkbox' ? !el.checked : !String(el.value).trim()) {
                kosong++;
            }
        });

        return { kosong, total };
    }

    function perbarui() {
        let kosongSemua = 0;
        let totalSemua = 0;

        tombol.forEach((btn) => {
            const pane = document.querySelector(btn.dataset.bsTarget);
            if (!pane) {
                return;
            }
            const { kosong, total } = belumTerisi(pane);
            kosongSemua += kosong;
            totalSemua += total;

            let lencana = btn.querySelector('[data-kelengkapan-badge]');
            if (!lencana) {
                lencana = document.createElement('span');
                lencana.dataset.kelengkapanBadge = '';
                lencana.className = 'badge ms-1';
                btn.appendChild(lencana);
            }
            lencana.hidden = total === 0;
            lencana.className = 'badge ms-1 ' + (kosong === 0 ? 'text-bg-success' : 'text-bg-warning');
            lencana.textContent = kosong === 0 ? '✓' : `⚠ ${kosong}`;
            lencana.title = kosong === 0 ? 'Isian wajib lengkap' : `${kosong} isian wajib belum terisi`;
        });

        const persen = totalSemua === 0 ? 100 : Math.round(((totalSemua - kosongSemua) / totalSemua) * 100);
        bar.querySelector('[data-kelengkapan-persen]').textContent = `${persen}%`;
        bar.querySelector('[data-kelengkapan-bar]').style.width = `${persen}%`;
    }

    form.addEventListener('input', perbarui);
    form.addEventListener('change', perbarui);
    window.addEventListener('load', () => setTimeout(perbarui, 600));
    setInterval(perbarui, 3000);
    perbarui();
})();
