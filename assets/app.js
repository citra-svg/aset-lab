/* JavaScript biasa, tanpa pustaka. Peningkatan tampilan saja; keamanan dan aturan bisnis tetap dicek di server. */
(function () {
  'use strict';

  // Toast: tutup manual dan otomatis hilang
  document.querySelectorAll('.toast').forEach(function (t) {
    var tutup = function () { t.remove(); };
    var b = t.querySelector('.toast-tutup');
    if (b) b.addEventListener('click', tutup);
    if (!t.classList.contains('t-galat')) setTimeout(tutup, 6000);
  });

  // Menu tarik pada layar sempit
  var tombol = document.getElementById('tombolMenu');
  var lapisan = document.getElementById('lapisan');
  function setMenu(buka) {
    document.body.classList.toggle('menu-buka', buka);
    if (tombol) {
      tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
      tombol.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
    }
    if (lapisan) lapisan.hidden = !buka;
  }
  if (tombol) tombol.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-buka')); });
  if (lapisan) lapisan.addEventListener('click', function () { setMenu(false); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') setMenu(false); });

  // Label sel tabel untuk tampilan kartu di ponsel
  document.querySelectorAll('table.tabel').forEach(function (tb) {
    var heads = Array.prototype.map.call(tb.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    tb.querySelectorAll('tbody tr').forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) {
        if (td.tagName === 'TD' && !td.hasAttribute('data-label') && heads[i]) td.setAttribute('data-label', heads[i]);
      });
    });
  });

  // Konfirmasi untuk tombol berbahaya
  document.querySelectorAll('form[data-konfirmasi]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-konfirmasi'))) ev.preventDefault();
    });
  });

  // Cegah kirim ganda
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) return;
      if (f.dataset.terkirim === '1') { ev.preventDefault(); return; }
      f.dataset.terkirim = '1';
      setTimeout(function () { f.dataset.terkirim = '0'; }, 4000);
    });
  });

  // Halaman Ajukan Peminjaman: ringkasan nilai, tingkat persetujuan, dan pencarian cepat
  var daftar = document.getElementById('daftarPilih');
  if (daftar) {
    var ringkas = document.getElementById('ringkasPilih');
    var cari = document.getElementById('cariPilih');
    var fmt = new Intl.NumberFormat('id-ID');
    var hitung = function () {
      var n = 0, total = 0;
      daftar.querySelectorAll('input[type=checkbox]:checked').forEach(function (c) {
        n++; total += parseFloat(c.getAttribute('data-nilai') || '0');
      });
      var tingkat = total >= 10000000 ? 2 : 1;
      ringkas.textContent = n === 0
        ? 'Belum ada aset dipilih.'
        : n + ' aset dipilih, total nilai Rp' + fmt.format(total) + '. Perlu ' + tingkat + ' tingkat persetujuan' + (tingkat === 2 ? ' (kepala lab, lalu admin sistem).' : ' (kepala lab).');
    };
    daftar.addEventListener('change', hitung);
    hitung();
    if (cari) {
      cari.addEventListener('input', function () {
        var k = cari.value.toLowerCase();
        daftar.querySelectorAll('label.kartu-pilih').forEach(function (l) {
          l.style.display = l.textContent.toLowerCase().indexOf(k) === -1 ? 'none' : '';
        });
      });
    }
  }
})();
