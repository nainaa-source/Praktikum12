# Lab10Web - Praktikum 12: Integrasi API dan Web Dinamis

Pengembangan lanjutan **project Lab10Web yang sama** (Praktikum 10 dan 11). Struktur modular, class
`Database`, `Form`, `Auth`, routing, template, CRUD Artikel/Kategori, serta login/session tetap dipakai.
Praktikum 12 menambahkan **REST API (JSON)**, **Fetch/AJAX**, dan **otorisasi** pada endpoint penulisan.

## Daftar isi

1. [Ringkasan isi project](#1-ringkasan-isi-project)
2. [Struktur folder](#2-struktur-folder)
3. [Cara menjalankan](#3-cara-menjalankan)
4. [Akun demo dan hak akses](#4-akun-demo-dan-hak-akses)
5. [Cara mencoba aplikasi](#5-cara-mencoba-aplikasi)
6. [Dokumentasi REST API](#6-dokumentasi-rest-api)
7. [Pengujian](#7-pengujian)
8. [Pemecahan masalah](#8-pemecahan-masalah)
9. [Keamanan yang diterapkan](#9-keamanan-yang-diterapkan)
10. [Panduan laporan](#10-panduan-laporan)

---

## 1. Ringkasan isi project

| Bagian | Praktikum | Keterangan |
|---|---|---|
| `index.php` (front controller + router whitelist) | 10 | Semua URL modul masuk lewat sini. Ditambah penjaga akses per route. |
| `class/Database.php`, `class/Form.php` | 10 | Prepared statement MySQLi, koneksi `$conn` tetap `protected`. |
| `module/artikel/`, `module/kategori/` | 10 | CRUD lengkap. Tambah/ubah/hapus kini wajib login. |
| `class/Auth.php`, `module/auth/` (login, register, logout) | 11 | Session, `password_hash`, role `admin`/`user`, token CSRF. |
| `module/dashboard/`, `module/profil/`, `module/admin/kelola.php` | 11 | Dashboard, profil, dan kelola role (khusus admin). |
| **`api/artikel.php`** | **12** | Endpoint REST: GET, POST, PUT, PATCH, DELETE, respons JSON murni. |
| **`assets/js/artikel-api.js`** | **12** | Fetch API: loading, empty, dan error state; tambah/ubah/hapus tanpa reload. |
| **`module/artikel/api-demo.php`** | **12** | Halaman demo pemanggil API (route `artikel/api-demo`). |
| **`tests/api_smoke_test.php`** | **12** | Uji otomatis seluruh skenario tabel pengujian modul. |

Latihan Praktikum 10 (`mobil.php`, `mahasiswa.php`, `produk.php`, `form_input.php`, `simpan_user.php`,
`db_test.php`) tetap disertakan dan tidak diubah.

## 2. Struktur folder

```text
Lab10Web/
├── .htaccess                  URL rewrite + blokir unduhan .sql/.md
├── README.md
├── config.php                 koneksi database + base_url
├── index.php                  front controller, routing, penjaga akses
├── router-dev.php             [opsional] router untuk "php -S" tanpa Apache
├── api/
│   └── artikel.php            [P12] endpoint REST API
├── assets/
│   ├── style.css
│   └── js/
│       └── artikel-api.js     [P12] Fetch API
├── class/
│   ├── Database.php
│   ├── Form.php
│   └── Auth.php
├── database/
│   ├── latihan_oop.sql        tabel users, kategori, artikel (+ data contoh)
│   └── praktikum12_auth.sql   tabel api_users + 2 akun demo
├── module/
│   ├── artikel/               index, tambah, ubah, hapus, _form, api-demo [P12]
│   ├── kategori/              index, tambah, ubah, hapus, _form
│   ├── auth/                  login, register, logout
│   ├── dashboard/             index
│   ├── profil/                index
│   └── admin/                 kelola (khusus admin)
├── template/                  header, sidebar, footer
└── tests/
    └── api_smoke_test.php     [P12] uji otomatis (CLI)
```

## 3. Cara menjalankan

### Kebutuhan

- PHP 8.0 atau lebih baru dengan ekstensi `mysqli` dan `mbstring` (sudah aktif di XAMPP/Laragon standar).
- MySQL atau MariaDB.
- Apache dengan `mod_rewrite` (XAMPP/Laragon) **atau** server bawaan PHP (opsi C).

### A. XAMPP (Windows)

1. Ekstrak ZIP, lalu letakkan foldernya di `htdocs` sehingga hasilnya:
   `C:\xampp\htdocs\Lab10Web\index.php`.
   **Nama folder harus `Lab10Web`** (sama dengan `base_url` di `config.php` dan `RewriteBase` di `.htaccess`).
2. Buka **XAMPP Control Panel**, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > tab **Import** dan impor **berurutan**:
   1. `database/latihan_oop.sql` (membuat database `latihan_oop`, tabel, dan data contoh)
   2. `database/praktikum12_auth.sql` (membuat tabel `api_users` dan dua akun demo)
4. Periksa `config.php`. Bawaan XAMPP sudah sesuai:

   ```php
   "host" => "localhost", "username" => "root", "password" => "",
   "db_name" => "latihan_oop", "base_url" => "/Lab10Web",
   ```
5. Buka `http://localhost/Lab10Web/` di browser.

| Halaman | URL |
|---|---|
| Beranda (daftar artikel) | `http://localhost/Lab10Web/` |
| Demo REST API + Fetch | `http://localhost/Lab10Web/artikel/api-demo` |
| Endpoint JSON | `http://localhost/Lab10Web/api/artikel.php` |
| Login | `http://localhost/Lab10Web/auth/login` |

Jika muncul 404 pada URL seperti `/artikel/api-demo`, lihat bagian [Pemecahan masalah](#8-pemecahan-masalah).

### B. Laragon

1. Ekstrak ke `C:\laragon\www\Lab10Web`, lalu **Start All** (gunakan Apache, bukan Nginx, agar `.htaccess` berjalan).
2. Buka phpMyAdmin/HeidiSQL dan impor dua file SQL seperti langkah A3.
3. Buka `http://localhost/Lab10Web/`.
4. Bila memakai alamat virtual host (mis. `http://lab10web.test`), ubah `base_url` di `config.php` menjadi `""`
   dan `RewriteBase` di `.htaccess` menjadi `/`.

### C. Tanpa Apache (server bawaan PHP, opsional)

Cocok untuk mencoba cepat atau di Linux/macOS. Impor kedua file SQL (misalnya lewat terminal):

```bash
mysql -u root -p < database/latihan_oop.sql
mysql -u root -p < database/praktikum12_auth.sql
php -S localhost:8000 router-dev.php
```

Buka `http://localhost:8000/`. Pada cara ini `base_url` otomatis kosong, jadi `config.php` dan `.htaccess` tidak perlu diubah.

### Mengulang dari awal (reset data)

```sql
DROP DATABASE latihan_oop;
```

lalu impor ulang kedua file SQL. Jangan mengimpor file yang sama dua kali tanpa reset, karena data contoh akan terduplikasi.

## 4. Akun demo dan hak akses

Kedua akun memakai password **`praktikum12`**.

| Email | Role | Boleh melakukan |
|---|---|---|
| `admin@lab10web.test` | admin | GET, POST, PUT, PATCH, DELETE, kelola pengguna |
| `user@lab10web.test` | user | GET dan POST saja (PUT/PATCH/DELETE ditolak 403) |

Akun baru lewat menu **Daftar** otomatis berstatus `user`. Admin dapat mengangkat role di menu **Kelola Pengguna**.
Ganti atau hapus akun demo sebelum project dipasang di server publik.

Hak akses halaman web:

| Halaman | Akses |
|---|---|
| Daftar artikel/kategori, Demo API, Login, Daftar | publik |
| Tambah/ubah/hapus artikel dan kategori, Dashboard, Profil | harus login |
| Kelola Pengguna | admin |

## 5. Cara mencoba aplikasi

1. Buka **Demo REST API**. Daftar artikel dimuat lewat `GET` dengan Fetch (ada status *Memuat data...*,
   *Belum ada artikel*, dan pesan error bila gagal).
2. **Sebelum login**, isi form lalu simpan. Server menolak dengan **401** dan pesan JSON tampil di halaman tanpa reload.
3. Login sebagai `user@lab10web.test`, tambahkan artikel (**201**). Tombol ubah/hapus tidak muncul karena role user.
4. Logout, login sebagai `admin@lab10web.test`. Kini tampil tombol **Ubah (PUT)**, **Ubah judul (PATCH)**,
   dan **Hapus (DELETE)**; semuanya berjalan tanpa reload halaman.
5. Buka **DevTools > Network**, ulangi langkah di atas, lalu amati method, status, *Payload*, dan *Response*.
6. Cek tabel `artikel` di phpMyAdmin untuk memastikan data benar-benar berubah.
7. Coba juga CRUD Praktikum 10 (menu Artikel/Kategori) untuk memastikan fitur lama tetap berjalan.

## 6. Dokumentasi REST API

Base URL: `http://localhost/Lab10Web/api/artikel.php`

| Method | URL | Fungsi | Syarat |
|---|---|---|---|
| GET | `/api/artikel.php` | Semua artikel (terbaru dulu) | publik |
| GET | `/api/artikel.php?id=1` | Satu artikel | publik |
| POST | `/api/artikel.php` | Tambah artikel | login |
| PUT | `/api/artikel.php?id=1` | Ganti judul **dan** isi | login admin |
| PATCH | `/api/artikel.php?id=1` | Ubah judul **atau** isi | login admin |
| DELETE | `/api/artikel.php?id=1` | Hapus artikel | login admin |

Semua respons: `Content-Type: application/json; charset=utf-8`, berisi `success` (true/false) dan
`data` atau `message`.

**Header untuk POST/PUT/PATCH/DELETE:** cookie session hasil login, `X-CSRF-Token: <token>`, dan
`Content-Type: application/json` bila ada body.

### Contoh request dan respons

`GET /api/artikel.php` > 200

```json
{
  "success": true,
  "data": [
    { "id": 2, "judul": "Belajar Routing", "isi": "Front controller menerima semua request.",
      "status": "draft", "tag": "router, htaccess", "created_at": "2026-12-20 10:00:00" }
  ]
}
```

`POST /api/artikel.php` dengan body:

```json
{ "judul": "Belajar REST API", "isi": "Mencoba Fetch API dan JSON pada PHP." }
```

> 201

```json
{ "success": true, "message": "Artikel berhasil ditambahkan.", "id": 3 }
```

`PATCH /api/artikel.php?id=3` dengan body `{ "judul": "Judul baru" }` > 200

```json
{ "success": true, "message": "Artikel berhasil diperbarui sebagian.", "id": 3 }
```

Contoh error: `POST` tanpa login > 401

```json
{ "success": false, "message": "Silakan login terlebih dahulu untuk melakukan perubahan data." }
```

### Status HTTP

| Status | Kapan muncul |
|---|---|
| 200 | GET/PUT/PATCH/DELETE berhasil |
| 201 | POST berhasil membuat artikel |
| 400 | JSON rusak, ID tidak valid, atau judul/isi kosong atau terlalu panjang |
| 401 | Belum login (atau sesi tidak valid) |
| 403 | Token CSRF salah, atau role bukan admin untuk PUT/PATCH/DELETE |
| 404 | Artikel dengan ID tersebut tidak ada |
| 405 | Method tidak didukung (mis. OPTIONS) |
| 500 | Kesalahan server/database. Detail hanya di log, bukan di respons |

### Menguji PUT/PATCH/DELETE lewat cURL atau Postman

Karena dilindungi session dan CSRF, login dulu di browser (sebagai admin), lalu ambil dua nilai:

- **Cookie `PHPSESSID`**: DevTools > Application > Cookies.
- **Token CSRF**: DevTools > Elements, cari atribut `data-csrf` pada elemen `<section id="api-demo">` di halaman Demo API.

```bash
curl -X PATCH "http://localhost/Lab10Web/api/artikel.php?id=1" \
  -H "Content-Type: application/json" \
  -H "X-CSRF-Token: TOKEN_CSRF" \
  -b "PHPSESSID=NILAI_COOKIE" \
  -d '{"judul":"Judul hasil PATCH"}'
```

Di Postman/Thunder Client: isi header `Content-Type` dan `X-CSRF-Token`, tambahkan cookie `PHPSESSID`, body = raw JSON.

## 7. Pengujian

### Uji otomatis

Pastikan server dan database berjalan, lalu jalankan dari folder project:

```bash
# XAMPP (Windows, lewat CMD/PowerShell di folder Lab10Web)
C:\xampp\php\php.exe tests\api_smoke_test.php http://localhost/Lab10Web

# php -S atau PHP yang sudah ada di PATH
php tests/api_smoke_test.php http://localhost:8000
```

Skrip membuat dua artikel uji lalu menghapusnya kembali, dan mencetak `[LULUS]`/`[GAGAL]` untuk tiap skenario
(termasuk login admin dan user, CSRF, 401/403/404/405, serta halaman Praktikum 10-11). Tangkapan layar hasilnya
bisa dipakai sebagai bukti pengujian.

### Tabel skenario (sesuai modul)

| No | Skenario | Hasil yang diharapkan | Cara uji manual |
|---|---|---|---|
| 1 | GET endpoint artikel | 200 + JSON daftar | Buka URL endpoint di browser |
| 2 | GET saat tabel kosong | `"data": []` | Kosongkan tabel `artikel`, buka endpoint |
| 3 | POST tanpa judul/isi | 400 + pesan validasi | Form demo memblokir input kosong di sisi klien, jadi uji lewat cURL/Postman dengan body `{"judul":"","isi":""}` (lihat bagian 6) atau lewat uji otomatis |
| 4 | POST tanpa login | 401 + JSON | Kirim form dari Demo API sebelum login |
| 5 | POST valid setelah login | 201, data tersimpan | Login, kirim form, cek phpMyAdmin |
| 6 | Method tidak didukung | 405 | `curl -X OPTIONS .../api/artikel.php` |
| 7 | Database tidak tersedia | 500, pesan umum | Matikan MySQL lalu buka endpoint |
| 8 | Fetch gagal jaringan | Pesan error di halaman | DevTools > Network > *Offline*, klik **Muat ulang** |
| 9 | Data berisi karakter HTML | Tampil sebagai teks | Simpan judul `<b>tebal</b>`; di halaman tampil apa adanya |

## 8. Pemecahan masalah

| Gejala | Penyebab dan solusi |
|---|---|
| 404 pada `/artikel/api-demo`, `/auth/login`, dll. | `mod_rewrite` belum aktif atau `.htaccess` diabaikan. XAMPP: di `httpd.conf` pastikan `LoadModule rewrite_module` tidak diberi `#`, dan blok `<Directory "C:/xampp/htdocs">` memakai `AllowOverride All`. Restart Apache. |
| 404 padahal rewrite aktif | Nama folder bukan `Lab10Web`. Samakan nama folder, `base_url` di `config.php`, dan `RewriteBase` di `.htaccess`. |
| Halaman memuat tetapi daftar artikel gagal (*Gagal memuat data*) | Buka DevTools > Network, klik request `artikel.php`, baca status dan respons. Umumnya database belum diimpor atau `config.php` salah. |
| "Koneksi database gagal" / 500 | MySQL belum jalan, atau kredensial/`db_name` di `config.php` salah. Detailnya ada di error log (`xampp\apache\logs\error.log`). |
| Login selalu gagal / tabel `api_users` tidak ada | Anda belum mengimpor `praktikum12_auth.sql` **setelah** `latihan_oop.sql`. |
| POST 401 padahal sudah login | Sesi kedaluwarsa atau cookie diblokir. Login ulang. Pastikan membuka lewat satu host yang sama (jangan campur `localhost` dan `127.0.0.1`). |
| POST/PUT/DELETE 403 | Token CSRF kedaluwarsa (muat ulang halaman Demo API), atau akun login berole `user` (PUT/PATCH/DELETE khusus admin). |
| Perubahan JavaScript tidak terlihat | Cache browser. Tekan `Ctrl+F5`. |
| `Class "mysqli" not found` | Aktifkan `extension=mysqli` di `php.ini`, restart Apache. |
| Port 80 bentrok (Apache tidak mau jalan) | Hentikan aplikasi lain yang memakai port 80 (mis. Skype/IIS) atau ganti port Apache, lalu akses `http://localhost:PORT/Lab10Web/`. |

## 9. Keamanan yang diterapkan

- Validasi input di server (tipe, panjang, ID bertipe integer); validasi JavaScript hanya membantu pengguna.
- Prepared statement pada seluruh query yang memakai input.
- Autentikasi (401) dan otorisasi berbasis role (403). Role dibaca ulang dari database di setiap request penulisan,
  sehingga perubahan role langsung berlaku.
- Token CSRF (`X-CSRF-Token`) wajib pada POST/PUT/PATCH/DELETE; cookie session `HttpOnly` + `SameSite=Lax`;
  `session_regenerate_id` saat login.
- Password disimpan sebagai hash (`password_hash`), tidak pernah dikirim dalam respons.
- Respons JSON dengan `Content-Type` yang benar, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`.
- Detail exception/database tidak dikirim ke client (hanya ke log).
- Konten dari API ditampilkan dengan `textContent` (bukan `innerHTML`), sehingga HTML/skrip di data tidak dieksekusi.
- Folder internal (`class/`, `module/`, `template/`, `database/`, `tests/`) dan berkas `.sql`/`.md` tidak dapat diunduh lewat browser.
- Untuk server publik: gunakan HTTPS, ganti akun/password demo, dan jangan menyimpan kredensial produksi di repository.

## 10. Panduan laporan

Sertakan (tangkapan layar atau cuplikan kode):

1. Kode `api/artikel.php`, `assets/js/artikel-api.js`, dan `module/artikel/api-demo.php`.
2. JSON hasil GET di browser, dan halaman Demo API yang memuat daftar lewat Fetch.
3. DevTools > Network untuk request GET dan POST (URL, method, status, payload, response).
4. POST tanpa login (401), input kosong (400), POST valid (201), dan datanya di phpMyAdmin.
5. Bukti PUT/PATCH/DELETE (pengayaan) dan penolakan 403 untuk role `user`.
6. Hasil `tests/api_smoke_test.php` (semua `[LULUS]`).
7. Bukti CRUD dan login Praktikum 10-11 tetap berjalan.
8. Kendala yang benar-benar Anda alami beserta langkah debugging-nya.
9. Jawaban 10 pertanyaan pemahaman pada modul.
