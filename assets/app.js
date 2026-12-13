(function () {
    'use strict';
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
    var simpan = function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* abaikan */ } };

    /* ---------- Tema gelap/terang & menu samping ---------- */
    var tombolTema = $('[data-theme-toggle]');
    if (tombolTema) {
        tombolTema.addEventListener('click', function () {
            var t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', t);
            simpan('siak-theme', t);
        });
    }
    var tombolCiut = $('[data-collapse]');
    if (tombolCiut) {
        tombolCiut.addEventListener('click', function () {
            var c = document.documentElement.classList.toggle('side-collapsed');
            simpan('siak-side', c ? '1' : '0');
        });
    }

    /* ---------- Notifikasi (toast) ---------- */
    var host = $('.toasts');
    function toast(tipe, pesan) {
        if (!host) { return; }
        var el = document.createElement('div');
        el.className = 'toast ' + tipe;
        el.setAttribute('role', tipe === 'error' ? 'alert' : 'status');
        var teks = document.createElement('span');
        teks.textContent = pesan;
        var tutup = document.createElement('button');
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup');
        tutup.textContent = '\u00d7';
        var hapus = function () { if (el.parentNode) { el.parentNode.removeChild(el); } };
        tutup.addEventListener('click', hapus);
        el.appendChild(teks);
        el.appendChild(tutup);
        host.appendChild(el);
        setTimeout(hapus, tipe === 'error' ? 8000 : 4500);
    }
    $$('.container > .flash').forEach(function (f) {
        toast(f.classList.contains('flash-error') ? 'error' : 'success', f.textContent.trim());
        f.parentNode.removeChild(f);
    });

    /* ---------- Dialog konfirmasi (menggantikan confirm bawaan browser) ---------- */
    var dlg = $('#dlg-konfirmasi');
    var formTertunda = null;
    document.addEventListener('submit', function (ev) {
        var f = ev.target;
        var pesan = f.getAttribute ? f.getAttribute('data-confirm') : null;
        if (!pesan) { return; }
        if (dlg && typeof dlg.showModal === 'function') {
            ev.preventDefault();
            formTertunda = f;
            $('#dlg-pesan').textContent = pesan;
            dlg.returnValue = '';
            dlg.showModal();
        } else if (!window.confirm(pesan)) {
            ev.preventDefault();
        }
    });
    if (dlg) {
        dlg.addEventListener('close', function () {
            var f = formTertunda;
            formTertunda = null;
            if (dlg.returnValue === 'ya' && f) { f.submit(); }
        });
    }

    /* ---------- Tabel: cari, filter, urutkan, halaman ---------- */
    $$('table[data-table]').forEach(function (tbl) {
        var perHal = parseInt(tbl.getAttribute('data-per-page') || '10', 10);
        var body = tbl.tBodies[0];
        var scope = tbl.closest('[data-table-scope]') || document;
        var cari = $('[data-table-search]', scope);
        var filter = $$('[data-table-filter]', scope);
        var meta = $('[data-table-meta]', scope);
        var pager = $('[data-table-pager]', scope);
        var rows = $$('tr', body).filter(function (r) { return !r.querySelector('td.empty'); });
        var halaman = 1, kolomUrut = -1, arah = 1;
        var jumlahKolom = tbl.tHead.rows[0].cells.length;

        rows.forEach(function (r) {
            r._teks = Array.prototype.slice.call(r.cells)
                .filter(function (c) { return !c.querySelector('.row-actions'); })
                .map(function (c) { return c.textContent; }).join(' ').toLowerCase();
        });
        var kosong = document.createElement('tr');
        var tdKosong = document.createElement('td');
        tdKosong.colSpan = jumlahKolom;
        tdKosong.className = 'empty text-center';
        tdKosong.textContent = 'Tidak ada data yang cocok.';
        kosong.appendChild(tdKosong);
        kosong.hidden = true;
        body.appendChild(kosong);

        var teksSel = function (r, i) { return r.cells[i] ? r.cells[i].textContent.trim() : ''; };

        function tombol(label, hal, opsi) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            if (opsi && opsi.nonaktif) { b.disabled = true; }
            if (opsi && opsi.aktif) { b.className = 'on'; b.setAttribute('aria-current', 'page'); }
            b.addEventListener('click', function () { halaman = hal; tampil(); });
            return b;
        }

        function tampil() {
            var q = cari ? cari.value.trim().toLowerCase() : '';
            var cocok = rows.filter(function (r) {
                if (q && r._teks.indexOf(q) === -1) { return false; }
                return filter.every(function (f) {
                    return !f.value || teksSel(r, parseInt(f.getAttribute('data-table-filter'), 10)) === f.value;
                });
            });
            if (kolomUrut >= 0) {
                cocok.sort(function (a, b) {
                    var x = teksSel(a, kolomUrut), y = teksSel(b, kolomUrut);
                    var nx = parseFloat(x), ny = parseFloat(y);
                    var hasil = (!isNaN(nx) && !isNaN(ny)) ? nx - ny : x.localeCompare(y, 'id');
                    return hasil * arah;
                });
            }
            var total = cocok.length;
            var jumlahHal = Math.max(1, Math.ceil(total / perHal));
            if (halaman > jumlahHal) { halaman = jumlahHal; }
            var awal = (halaman - 1) * perHal;
            rows.forEach(function (r) { r.hidden = true; });
            cocok.slice(awal, awal + perHal).forEach(function (r, i) {
                r.hidden = false;
                body.insertBefore(r, kosong);
                var no = r.querySelector('td.no');
                if (no) { no.textContent = String(awal + i + 1); }
            });
            kosong.hidden = total > 0 || rows.length === 0;
            if (meta) {
                meta.textContent = total === 0 ? 'Tidak ada data' :
                    'Menampilkan ' + (awal + 1) + '\u2013' + Math.min(awal + perHal, total) + ' dari ' + total + ' data';
            }
            if (pager) {
                pager.textContent = '';
                if (jumlahHal > 1) {
                    pager.appendChild(tombol('\u2039', halaman - 1, { nonaktif: halaman === 1 }));
                    var dari = Math.max(1, Math.min(halaman - 2, jumlahHal - 4));
                    var sampai = Math.min(jumlahHal, dari + 4);
                    for (var p = dari; p <= sampai; p++) { pager.appendChild(tombol(String(p), p, { aktif: p === halaman })); }
                    pager.appendChild(tombol('\u203a', halaman + 1, { nonaktif: halaman === jumlahHal }));
                }
            }
        }

        if (cari) { cari.addEventListener('input', function () { halaman = 1; tampil(); }); }
        filter.forEach(function (f) { f.addEventListener('change', function () { halaman = 1; tampil(); }); });
        $$('th[data-sort]', tbl).forEach(function (th) {
            th.setAttribute('tabindex', '0');
            var urut = function () {
                var i = th.cellIndex;
                arah = (kolomUrut === i) ? -arah : 1;
                kolomUrut = i;
                $$('th', tbl).forEach(function (x) { x.classList.remove('asc', 'desc'); });
                th.classList.add(arah === 1 ? 'asc' : 'desc');
                tampil();
            };
            th.addEventListener('click', urut);
            th.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); urut(); } });
        });
        tampil();
    });

    /* ---------- Input nilai: hitung nilai akhir & predikat langsung ---------- */
    $$('tr[data-nilai-row]').forEach(function (tr) {
        var inputs = $$('input[data-n]', tr);
        var akhir = $('[data-akhir]', tr), pred = $('[data-predikat]', tr);
        var kkm = parseFloat(tr.getAttribute('data-kkm') || '0');
        function hitung() {
            var v = {};
            var lengkap = inputs.every(function (i) {
                var n = parseFloat(String(i.value).replace(',', '.'));
                v[i.getAttribute('data-n')] = n;
                return !isNaN(n);
            });
            if (!lengkap) { akhir.textContent = '-'; pred.textContent = '-'; akhir.classList.remove('below'); return; }
            var a = Math.round((v.tugas * 0.3 + v.uts * 0.3 + v.uas * 0.4) * 100) / 100;
            akhir.textContent = a.toFixed(2);
            pred.textContent = a >= 90 ? 'A' : a >= 80 ? 'B' : a >= 70 ? 'C' : a >= 60 ? 'D' : 'E';
            akhir.classList.toggle('below', a < kkm);
        }
        inputs.forEach(function (i) { i.addEventListener('input', hitung); });
    });

    /* ---------- Pilihan kelas/mapel langsung memuat ulang ---------- */
    $$('[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });

    /* ---------- Absensi: tandai semua siswa dengan satu status ---------- */
    $$('[data-set-all]').forEach(function (b) {
        b.addEventListener('click', function () {
            $$('select[data-status]').forEach(function (s) { s.value = b.getAttribute('data-set-all'); });
        });
    });

    /* ---------- Tombol lihat/sembunyikan password ---------- */
    document.addEventListener('click', function (ev) {
        var t = ev.target.closest ? ev.target.closest('[data-toggle]') : null;
        if (!t) { return; }
        var input = document.getElementById(t.getAttribute('data-toggle'));
        if (!input) { return; }
        var tampilkan = input.type === 'password';
        input.type = tampilkan ? 'text' : 'password';
        t.textContent = tampilkan ? 'Sembunyikan' : 'Lihat';
    });

    /* ---------- Validasi sisi klien form biodata (validasi sebenarnya tetap di server) ---------- */
    var fb = document.forms.formMahasiswa;
    if (fb) {
        fb.addEventListener('submit', function (ev) {
            if (!/^[\p{L} .'\-]+$/u.test(fb.nama_mahasiswa.value)) {
                alert('Nama hanya boleh berisi huruf!');
                ev.preventDefault();
            } else if (!/^[0-9]{9,15}$/.test(fb.nomor_handphone.value)) {
                alert('Nomor handphone hanya boleh berisi angka (9-15 digit)!');
                ev.preventDefault();
            }
        });
    }
})();
