# Ujian Kompetensi — Aplikasi Penjadwalan Kapal

Aplikasi **PHP natif + MySQLi + Bootstrap 5 lokal** untuk ujian kompetensi.
Studi kasus: **Penjadwalan Kapal** — 1 tabel master (`kapal`) + 1 tabel
transaksi (`jadwal`). Database: **`penjadwalan_kapal`**.

## 1. Buka brief ujian

```
http://localhost/ujian_kompetensi/brief.php
```

## 2. Struktur

```
ujian_kompetensi/
├── index.php               # dashboard kapal aktif + jadwal bulan ini
├── brief.php               # soal ujian (baca ini dulu)
├── contoh.php              # contoh transaksi (penjualan) — pola acuan
├── contoh_laporan.php      # contoh laporan (penjualan) — pola acuan
├── kapal.php               # daftar dan pencarian kapal
├── kapal_tambah.php        # tambah kapal
├── kapal_edit.php          # ubah data kapal
├── kapal_hapus.php         # hapus kapal (ditolak jika sudah dipakai jadwal)
├── jadwal.php              # daftar jadwal + JOIN nama kapal
├── jadwal_tambah.php       # form tambah jadwal
├── jadwal_detail.php       # detail jadwal
├── laporan_jadwal.php      # laporan + filter + total + cetak
├── config/
│   └── database.php        # koneksi ke penjadwalan_kapal
├── partials/
│   ├── header.php          # navbar (Dashboard · Kapal · Jadwal · Laporan)
│   └── footer.php          # penutup container + JS Bootstrap
├── assets/
│   ├── bootstrap/          # Bootstrap 5 lokal
│   └── style.css
└── database/
    └── penjadwalan_kapal.sql   # restore database + data contoh
```

## 3. Urutan kerja wajib

1. Restore `database/penjadwalan_kapal.sql` lewat phpMyAdmin.
2. Cek koneksi di `config/database.php` (user `root`, password kosong).
3. Baca `brief.php`, lalu pelajari pola di `contoh.php` dan `contoh_laporan.php`.
4. Kelola **transaksi**: `jadwal.php` (JOIN) → `jadwal_tambah.php` (dropdown) → `jadwal_detail.php`.
5. Lihat **dashboard** `index.php` (kapal aktif dan jadwal bulan ini).
6. Gunakan **laporan** `laporan_jadwal.php` (filter kapal + JOIN + total pendapatan + cetak).
7. Kelola master kapal melalui `kapal.php`, `kapal_tambah.php`, `kapal_edit.php`, dan `kapal_hapus.php`.

## 4. Pengumpulan via Git

1. Buat repo **baru** di akun GitHub kalian (nama bebas, mis. `ujian-penjadwalan-kapal`).
2. Buka terminal di folder ini, lalu jalankan:

```
git init
git add .
git commit -m "Selesai mengerjakan ujian kompetensi"
git branch -M main
git remote add origin https://github.com/USERNAME-ANDA/NAMA-REPO.git
git push -u origin main
```

3. Buka repo di GitHub → **Settings → Collaborators** → tambahkan username asesor,
   lalu kirim undangannya.

## 5. Aturan pengerjaan

- Semua query input pengguna memakai **prepared statement**.
- Semua output memakai **`htmlspecialchars`**.
- Aksi yang mengubah data memakai **POST**.
- Gunakan `partials/header.php` + `partials/footer.php` di tiap halaman.
- `kasirsmk/` boleh dibuka sebagai referensi pola, dilarang menyalin file mentah.
- Contoh (`contoh.php`, `contoh_laporan.php`) topiknya **berbeda** (penjualan).
  Pelajari polanya, jangan disalin mentah.
