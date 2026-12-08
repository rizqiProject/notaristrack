/* Lembar Akta — interaksi halaman akun.
   Halaman tetap berfungsi tanpa skrip ini; skrip hanya menambah gerak dan umpan balik. */
(function () {
  'use strict';

  const akun = document.querySelector('.lp');
  if (!akun) return;

  // Urutan tampil untuk gerak bertahap.
  akun.querySelectorAll('.lp-tumpuk, .la-berhasil').forEach(induk => {
    Array.from(induk.children).forEach((anak, i) => anak.style.setProperty('--i', i));
  });

  // Tandai kolom yang salah agar bergoyang sekali.
  akun.querySelectorAll('.field input[aria-invalid="true"]').forEach(input => {
    const field = input.closest('.field');
    if (field) field.dataset.salah = '';
  });

  // Gerak pembuka hanya berjalan bila skrip aktif, jadi isi tidak pernah tersembunyi.
  akun.classList.add('la-gerak');

  // Tombol berubah menjadi "memproses" agar formulir tidak terkirim dua kali.
  akun.querySelectorAll('form[data-la-form]').forEach(form => {
    form.addEventListener('submit', event => {
      if (event.defaultPrevented || !form.checkValidity()) return;
      const tombol = form.querySelector('.lp-tombol[type="submit"], button.lp-tombol:not([type])');
      if (!tombol) return;
      const label = tombol.querySelector('.la-label');
      if (label && tombol.dataset.proses) label.textContent = tombol.dataset.proses;
      tombol.classList.add('is-proses');
      tombol.setAttribute('aria-busy', 'true');
    });
  });

  // Ikon mata: tampilkan / sembunyikan kata sandi.
  akun.querySelectorAll('[data-la-mata]').forEach(tombol => {
    tombol.addEventListener('click', () => {
      const kolom = document.getElementById(tombol.dataset.laMata);
      if (!kolom) return;
      const tampil = kolom.type === 'password';
      kolom.type = tampil ? 'text' : 'password';
      tombol.setAttribute('aria-pressed', String(tampil));
      tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      kolom.focus();
    });
  });

  // Meter kekuatan kata sandi.
  const tingkatTeks = ['', 'Lemah', 'Cukup', 'Baik', 'Kuat'];
  akun.querySelectorAll('input[data-la-kekuatan]').forEach(input => {
    const meter = document.getElementById(input.dataset.laKekuatan);
    if (!meter) return;
    const teks = meter.querySelector('.la-kekuatan-teks');
    input.addEventListener('input', () => {
      const nilai = input.value;
      if (!nilai) { meter.classList.remove('is-tampil'); return; }
      let skor = 0;
      if (nilai.length >= 8) skor++;
      if (nilai.length >= 12) skor++;
      if (/[a-z]/.test(nilai) && /[A-Z]/.test(nilai)) skor++;
      if (/\d/.test(nilai) && /[^A-Za-z0-9]/.test(nilai)) skor++;
      if (nilai.length < 8) skor = 1;
      skor = Math.max(1, Math.min(4, skor));
      meter.dataset.tingkat = String(skor);
      meter.classList.add('is-tampil');
      if (teks) teks.textContent = nilai.length < 8 ? 'Terlalu pendek' : tingkatTeks[skor];
    });
  });

  // Hitung mundur sebelum tautan boleh dikirim ulang.
  akun.querySelectorAll('[data-la-hitung]').forEach(tombol => {
    let sisa = parseInt(tombol.dataset.laHitung, 10) || 0;
    const angka = tombol.querySelector('.la-hitung');
    const label = tombol.querySelector('.la-label');
    const asli = label ? label.textContent : '';
    if (sisa <= 0) return;
    tombol.disabled = true;
    const tulis = () => { if (angka) angka.textContent = ' (' + sisa + ' detik)'; };
    tulis();
    const jalan = setInterval(() => {
      sisa--;
      if (sisa <= 0) {
        clearInterval(jalan);
        tombol.disabled = false;
        if (angka) angka.textContent = '';
        if (label) label.textContent = asli;
        return;
      }
      tulis();
    }, 1000);
  });
})();
