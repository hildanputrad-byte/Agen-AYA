# Standar Penulisan Kode Agen AYA

Dokumen ini menjadi acuan ketika project dikembangkan kembali.

## Aturan umum
- Encoding UTF-8 dan akhir baris LF.
- Gunakan 4 spasi untuk indentasi; jangan mencampur tab dan spasi.
- Satu instruksi utama per baris.
- Beri jarak kosong antar fungsi, blok logika, dan bagian tampilan.
- Gunakan nama variabel dan fungsi yang menjelaskan maksudnya.
- Hindari style inline jika aturan dapat ditempatkan di `assets/css/app.css`.
- JavaScript khusus halaman ditempatkan pada berkas JS bila digunakan ulang.

## PHP
- Gunakan `<?php` dan `<?= ... ?>` secara konsisten.
- Selalu gunakan prepared statement untuk input database.
- Escape nilai yang ditampilkan dengan helper `e()`.
- Validasi request dan token CSRF untuk setiap aksi POST.

## HTML
- Susun elemen berdasarkan hierarki parent-child.
- Gunakan label yang terhubung ke input melalui `for` dan `id`.
- Gunakan atribut aksesibilitas seperti `aria-label` bila diperlukan.

## CSS
- Kelompokkan aturan berdasarkan komponen.
- Gunakan variabel tema yang sudah tersedia.
- Letakkan aturan responsif dalam media query yang sesuai.

## JavaScript
- Bungkus kode halaman dalam scope lokal/IIFE bila tidak menggunakan module.
- Periksa keberadaan elemen sebelum memasang event listener.
- Pisahkan fungsi pengambilan data, perubahan tampilan, dan event pengguna.
