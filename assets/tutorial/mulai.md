# Dasar API

Anda menyiapkan template di dasbor, lalu aplikasi Anda memanggil satu alamat API untuk menghasilkan dokumennya.

1. [Masuk](BASE_URL/login), lalu buat template di dasbor.
2. Isi contoh data dan periksa hasilnya.
3. Salin API URL di halaman pengaturan template.
4. Panggil alamat itu dari server Anda.

## Bentuk alamat API

```
BASE_URL/{layanan}/render/{API_KEY}/{ID_TEMPLATE}
```

`{layanan}` adalah `pdf`, `mail`, `excel`, `word` atau `images`. API key Anda ada di halaman [Profil](BASE_URL/profil).

**Jaga kerahasiaan API key.** Siapa pun yang memilikinya bisa memakai template Anda. Panggil API dari server, bukan dari JavaScript di browser.

## Mengirim data

Kirim `POST` sebagai form biasa dengan satu field bernama `jsondata`, berisi teks JSON. Jangan kirim JSON langsung sebagai isi request, karena tidak akan terbaca.

```bash
curl "BASE_URL/pdf/render/API_KEY/1" \
  --data-urlencode 'jsondata={"nama":"Budi"}' \
  --output hasil.pdf
```

Contoh yang sama dalam PHP:

```php
$ch = curl_init('BASE_URL/pdf/render/API_KEY/1');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'jsondata' => json_encode(['nama' => 'Budi']),
    ]),
]);
$hasil = curl_exec($ch);
$tipe = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if (strpos($tipe, 'application/pdf') !== 0) {
    throw new Exception('Gagal membuat PDF: ' . $hasil);
}
file_put_contents('hasil.pdf', $hasil);
```

## Sumber data

- **POST**: aplikasi Anda mengirim `jsondata` setiap kali memanggil API.
- **URL**: Anywhere mengambil JSON dari alamat yang Anda isi di pengaturan template. Berlaku untuk PDF, email dan gambar.

Alamat yang diambil Anywhere harus `http` atau `https`, bisa diakses publik, tidak mengalihkan (redirect), selesai dalam 20 detik, dan berukuran paling besar 20 MB. Alamat jaringan internal ditolak, kecuali pengelola server mengaktifkan `FETCH_ALLOW_PRIVATE`.

## Jika gagal

Jika `jsondata` tidak dikirim, jawabannya berupa JSON, bukan berkas:

```json
{"status": "failed", "reason": "post data [jsondata] is not defined."}
```

Jawaban ini tetap berstatus HTTP 200, jadi periksa `Content-Type` sebelum menyimpan hasilnya. JSON yang salah tulis tidak ditolak dengan pesan khusus, jadi pastikan isinya valid.

## Riwayat

Setiap pemanggilan API render tercatat di halaman riwayat template. Untuk PDF, email, Excel dan Word, data yang Anda kirim ikut tersimpan. Untuk gambar, yang tersimpan adalah gambar hasilnya.
