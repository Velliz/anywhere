# Tanda tangan digital

Anywhere mencatat siapa yang menandatangani dokumen, kapan, di mana dan alasannya. Setiap catatan punya halaman verifikasi publik yang bisa dibuka lewat QR code.

Catatan ini tidak mengubah atau mengunci berkas dokumen, dan bukan tanda tangan bersertifikat. Mencocokkan isi dokumen tetap dilakukan oleh orang yang memeriksa.

## 1. Daftarkan penandatangan

Di dasbor, buka **Tanda Tangan Digital** dan tambahkan nama serta email. Setelah itu lengkapi telepon dan alamatnya.

Nama, email, telepon dan alamat penandatangan **tampil di halaman verifikasi** dan bisa dilihat siapa pun yang memiliki tautannya.

## 2. Ambil token

Pencatatan memakai token login, bukan API key:

```bash
curl "BASE_URL/users/login" \
  -H "Content-Type: application/json" \
  -d '{"username":"NAMA_PENGGUNA","password":"KATA_SANDI"}'
```

Token ada di `data.bearer` pada jawabannya. Ambil token baru jika API menjawab dengan status 403 karena token sudah kedaluwarsa.

## 3. Catat tanda tangan

```bash
curl "BASE_URL/digital_signs/create" \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "document_name": "Perjanjian Kerja Sama.pdf",
    "digital_sign_hash": "KODE_UNIK",
    "digital_sign_secure": "A1B2C3D4",
    "email": "budi@example.com",
    "location": "Bandung",
    "reason": "Persetujuan kontrak"
  }'
```

Semua field wajib dikirim:

- `digital_sign_hash`: kode verifikasi, paling panjang 40 karakter. Anda yang membuatnya, dan harus unik serta sulit ditebak. Di PHP, pakai `bin2hex(random_bytes(20))`.
- `digital_sign_secure`: kode tambahan milik Anda, paling panjang 8 karakter. Tidak tampil di halaman verifikasi.
- `email`: harus sama dengan email penandatangan yang terdaftar, agar datanya muncul.
- `location` dan `reason`: tampil di halaman verifikasi.

Waktu tanda tangan diisi oleh server.

## 4. Pasang QR code

Halaman verifikasinya ada di alamat ini:

```
BASE_URL/digitalsigns/verify/KODE_UNIK
```

Jadikan alamat itu QR code, lalu pasang di dokumen:

```php
$alamat = 'BASE_URL/digitalsigns/verify/' . $kode;
$qr = 'BASE_URL/qr/render?size=6&data=' . urlencode($alamat);
```

## Verifikasi lewat API

Tanpa token atau API key:

```bash
curl "BASE_URL/api/digitalsigns/verify" \
  -H "Content-Type: application/json" \
  -d '{"hash":"KODE_UNIK"}'
```

Jika ditemukan, jawabannya memuat `Signing` (data dokumen) dan `User` (data penandatangan). Jika tidak, API menjawab dengan status 403.
