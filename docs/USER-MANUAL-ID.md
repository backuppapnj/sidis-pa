# Panduan Pengguna SIKADIS
## Sistem Informasi Kedisiplinan - Pengadilan Agama Penajam

**Versi:** 1.0.0
**Tanggal:** 17 Maret 2026

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Akses Sistem](#2-akses-sistem)
3. [Login dan Logout](#3-login-dan-logout)
4. [Dashboard](#4-dashboard)
5. [Absensi Harian](#5-absensi-harian)
6. [Absensi Kegiatan](#6-absensi-kegiatan)
7. [Riwayat Kehadiran](#7-riwayat-kehadiran)
8. [Profil Pengguna](#8-profil-pengguna)
9. [Panduan Admin](#9-panduan-admin)
10. [FAQ](#10-faq)

---

## 1. Pendahuluan

### 1.1 Tentang SIKADIS

SIKADIS (Sistem Informasi Kedisiplinan) adalah sistem digital untuk mencatat dan memantau kehadiran serta kedisiplinan pegawai di Pengadilan Agama Penajam Paser Utara.

### 1.2 Fitur Utama

- ✅ Absensi harian dengan QR Code
- ✅ Absensi kegiatan (Apel Senin, Apel Jumat, Rapat, Briefing)
- ✅ Dashboard real-time
- ✅ Riwayat kehadiran
- ✅ Laporan dan rekap kehadiran
- ✅ Export PDF dan Excel

### 1.3 Role Pengguna

| Role | Akses |
|------|-------|
| **Admin** | Semua fitur, manajemen pegawai, laporan lengkap |
| **Pegawai** | Absensi, riwayat pribadi, profil |

---

## 2. Akses Sistem

### 2.1 URL Aplikasi

```
https://sikadis.panajam.go.id
```

### 2.2 Browser yang Didukung

| Browser | Versi Minimum |
|---------|---------------|
| Google Chrome | 90+ |
| Mozilla Firefox | 88+ |
| Microsoft Edge | 90+ |
| Safari | 14+ |

### 2.3 Perangkat Mobile

SIKADIS dapat diakses melalui smartphone dengan browser modern. Untuk fitur scan QR, pastikan:
- Kamera berfungsi dengan baik
- Browser memiliki izin akses kamera

---

## 3. Login dan Logout

### 3.1 Login

1. Buka browser dan akses URL SIKADIS
2. Halaman login akan muncul

![Login Page](images/login-page.png)

3. Masukkan kredensial:
   - **NIP atau Email**: 18 digit NIP atau alamat email
   - **Password**: Password yang diberikan oleh admin

4. Klik tombol **"Masuk"**

5. Jika berhasil, Anda akan diarahkan ke Dashboard

### 3.2 Login Pertama Kali

Pada login pertama kali, Anda mungkin diminta untuk:
1. Mengganti password default
2. Memverifikasi alamat email
3. Melengkapi data profil

### 3.3 Lupa Password

1. Klik link **"Lupa Password?"** di halaman login
2. Masukkan alamat email Anda
3. Cek email untuk link reset password
4. Ikuti petunjuk di email untuk membuat password baru

### 3.4 Logout

1. Klik foto profil di pojok kanan atas
2. Pilih **"Keluar"**
3. Anda akan diarahkan ke halaman login

---

## 4. Dashboard

### 4.1 Dashboard Pegawai

Dashboard menampilkan informasi penting:

| Komponen | Keterangan |
|----------|------------|
| **Status Hari Ini** | Waktu check-in, check-out, dan status kehadiran |
| **Statistik Bulan Ini** | Persentase kehadiran bulanan |
| **Kegiatan Mendatang** | Daftar kegiatan yang akan datang |
| **Tombol Scan QR** | Akses cepat untuk absensi |

### 4.2 Status Kehadiran

| Status | Warna | Keterangan |
|--------|-------|------------|
| ✓ Hadir | Hijau | Tepat waktu (sebelum 08:00) |
| ⏰ Terlambat | Kuning | Check-in setelah 08:00 |
| ✗ Tidak Hadir | Merah | Tidak ada check-in |
| 📝 Izin | Biru | Izin disetujui |
| 🏥 Sakit | Abu-abu | Dengan surat keterangan |

---

## 5. Absensi Harian

### 5.1 Check-in Masuk

#### Metode 1: Scan QR Code

1. Buka SIKADIS di smartphone
2. Klik tombol **"Scan QR"** di dashboard
3. Izinkan akses kamera jika diminta
4. Arahkan kamera ke QR Code yang ditampilkan di kiosk/monitor kantor
5. Tunggu konfirmasi kehadiran

![QR Scanner](images/qr-scanner.png)

#### Metode 2: Input Manual

1. Jika kamera tidak tersedia, klik **"Input Manual"**
2. Masukkan NIP 18 digit
3. Klik **"Konfirmasi"**

### 5.2 Check-out Pulang

1. Lakukan scan QR atau input manual
2. Sistem akan mendeteksi sebagai check-out
3. Durasi kerja akan dihitung otomatis

### 5.3 Jam Kerja

| Jenis | Waktu |
|-------|-------|
| **Masuk** | 08:00 WITA |
| **Pulang** | 16:00 WITA |
| **Istirahat** | 12:00 - 13:00 WITA |
| **Toleransi Keterlambatan** | 30 menit |

---

## 6. Absensi Kegiatan

### 6.1 Jenis Kegiatan

| Kegiatan | Jadwal | Durasi |
|----------|--------|--------|
| Apel Senin Pagi | Senin, 07:30-08:30 | 60 menit |
| Apel Jumat Sore | Jumat, 15:30-16:30 | 60 menit |
| Briefing | Sesuai jadwal | Bervariasi |
| Rapat | Sesuai jadwal | Bervariasi |

### 6.2 Absensi Kegiatan

1. Lihat kegiatan mendatang di Dashboard
2. Hadiri kegiatan sesuai jadwal
3. Scan QR Code yang disediakan oleh panitia
4. Konfirmasi kehadiran

### 6.3 QR Code Kegiatan

- QR Code kegiatan hanya berlaku selama kegiatan berlangsung
- Setiap kegiatan memiliki QR Code berbeda
- Scan QR Code di awal dan akhir kegiatan (jika diperlukan)

---

## 7. Riwayat Kehadiran

### 7.1 Melihat Riwayat

1. Klik menu **"Riwayat"** di sidebar
2. Pilih periode (minggu ini, bulan ini, atau kustom)
3. Lihat daftar kehadiran

### 7.2 Filter Riwayat

| Filter | Keterangan |
|--------|------------|
| **Tanggal** | Rentang tanggal tertentu |
| **Status** | Hadir, Terlambat, Izin, Sakit, dll |
| **Jenis** | Harian atau Kegiatan |

### 7.3 Export Riwayat

1. Setelah memfilter data
2. Klik tombol **"Export"**
3. Pilih format: **PDF** atau **Excel**
4. File akan diunduh otomatis

---

## 8. Profil Pengguna

### 8.1 Mengakses Profil

1. Klik foto profil di pojok kanan atas
2. Pilih **"Profil"**

### 8.2 Mengedit Profil

1. Klik tombol **"Edit"**
2. Ubah data yang diperlukan:
   - Nomor HP
   - Alamat email
   - Alamat rumah
3. Klik **"Simpan"**

### 8.3 Mengubah Password

1. Di halaman profil, klik **"Ubah Password"**
2. Masukkan:
   - Password lama
   - Password baru (min 8 karakter, huruf besar, angka, simbol)
   - Konfirmasi password baru
3. Klik **"Simpan"**

**Catatan:** Password harus memenuhi kriteria:
- Minimal 8 karakter
- Mengandung huruf besar dan kecil
- Mengandung angka
- Mengandung simbol (!@#$%^&*)

---

## 9. Panduan Admin

### 9.1 Dashboard Admin

Dashboard admin menampilkan:
- Statistik kehadiran seluruh pegawai
- Daftar yang hadir, terlambat, dan tidak hadir
- Kegiatan aktif hari ini
- Notifikasi sistem

### 9.2 Manajemen Pegawai

#### Menambah Pegawai

1. Buka menu **"Pegawai"**
2. Klik **"Tambah Pegawai"**
3. Isi form data pegawai:
   - NIP (18 digit)
   - Nama lengkap
   - Jabatan
   - Unit kerja
   - Email
   - Nomor HP
4. Klik **"Simpan"**
5. Akun akan dibuat otomatis dengan password default

#### Mengedit Data Pegawai

1. Cari pegawai di daftar
2. Klik ikon pensil (Edit)
3. Ubah data yang diperlukan
4. Klik **"Simpan"**

#### Menonaktifkan Pegawai

1. Cari pegawai di daftar
2. Klik ikon toggle status
3. Konfirmasi perubahan status

### 9.3 Manajemen Kegiatan

#### Membuat Kegiatan Baru

1. Buka menu **"Kegiatan"**
2. Klik **"Tambah Kegiatan"**
3. Isi detail kegiatan:
   - Nama kegiatan
   - Jenis (Apel/Briefing/Rapat)
   - Tanggal dan waktu
   - Lokasi
   - Peserta wajib
4. Klik **"Simpan"**
5. QR Code akan digenerate otomatis

#### Mencetak QR Code Kegiatan

1. Buka detail kegiatan
2. Klik **"Cetak QR Code"**
3. QR Code dapat dicetak atau ditampilkan di layar

### 9.4 Laporan

#### Jenis Laporan

| Laporan | Keterangan |
|---------|------------|
| Harian | Semua pegawai per hari |
| Bulanan | Rekap per pegawai per bulan |
| Keterlambatan | Daftar pegawai terlambat |
| Kegiatan | Absensi per kegiatan |
| Tahunan | Rekap kehadiran setahun |

#### Generate Laporan

1. Buka menu **"Laporan"**
2. Pilih jenis laporan
3. Set parameter (tanggal, pegawai, dll)
4. Klik **"Generate"**
5. Download dalam format PDF atau Excel

---

## 10. FAQ

### Q1: Apa yang harus dilakukan jika lupa password?

**A:** Klik "Lupa Password" di halaman login, masukkan email, dan ikuti petunjuk di email untuk reset password.

### Q2: Bagaimana jika QR Scanner tidak berfungsi?

**A:**
1. Pastikan browser memiliki izin akses kamera
2. Coba refresh halaman
3. Gunakan fitur "Input Manual" sebagai alternatif

### Q3: Apakah bisa check-in dari luar kantor?

**A:** Ya, dengan catatan:
- Check-in dari luar kantor akan ditandai sebagai "offsite"
- Perlu mengisi alasan check-in offsite
- Admin dapat melihat laporan lokasi check-in

### Q4: Bagaimana cara mengajukan izin/cuti?

**A:** Fitur pengajuan izin/cuti akan tersedia di versi berikutnya. Saat ini hubungi admin untuk mencatat izin/cuti.

### Q5: Kenapa status saya "Terlambat" padahal sudah check-in tepat waktu?

**A:** Status keterlambatan dihitung berdasarkan:
- Jam masuk: 08:00 WITA
- Toleransi: 30 menit
- Check-in setelah 08:00 = Terlambat

### Q6: Bagaimana cara melihat riwayat kehadiran bulan lalu?

**A:**
1. Buka menu "Riwayat"
2. Klik filter tanggal
3. Pilih rentang tanggal yang diinginkan
4. Data akan ditampilkan

### Q7: Apakah data saya aman?

**A:** Ya, SIKADIS:
- Menggunakan enkripsi untuk data sensitif
- Mencatat semua aktivitas di audit log
- Mematuhi standar SPBE (Perpres 95/2018)
- Data disimpan di server Indonesia

### Q8: Siapa yang harus dihubungi jika ada masalah?

**A:** Hubungi:
- **Email**: support@panajam.go.id
- **Telepon**: [Nomor IT Support]
- **Jam Operasional**: Senin-Jumat, 08:00-16:00 WITA

---

## Lampiran

### A. Istilah

| Istilah | Arti |
|---------|------|
| Check-in | Pencatatan kehadiran masuk |
| Check-out | Pencatatan kehadiran pulang |
| QR Code | Kode barcode untuk scan absensi |
| Offsite | Check-in dari luar lokasi kantor |
| SPBE | Sistem Pemerintahan Berbasis Elektronik |

### B. Kontak

| Peran | Kontak |
|-------|--------|
| Helpdesk IT | support@panajam.go.id |
| Admin SIKADIS | admin@panajam.go.id |
| Bagian Kepegawaian | kepegawaian@panajam.go.id |

---

*Panduan Pengguna SIKADIS v1.0*
*Pengadilan Agama Penajam Paser Utara*
*© 2026*
