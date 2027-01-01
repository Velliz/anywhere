# Gambar

Anywhere menempelkan satu gambar ke area tertentu pada gambar dasar, misalnya foto peserta pada kartu anggota. Teks tidak bisa ditambahkan.

## Pengaturan

1. Unggah gambar dasar (placeholder).
2. Tandai area tempat gambar akan ditempel.
3. Unggah gambar contoh untuk memeriksa hasilnya.
4. Pilih metode pengambilan gambar, lalu simpan.

Gambar yang ditempel **diregangkan** agar memenuhi area, tidak dipotong. Siapkan gambar dengan perbandingan sisi yang sama dengan areanya.

## Memanggil API

Kirim alamat gambar, bukan berkasnya. Alamat itu harus memenuhi syarat di [sumber data](BASE_URL/guide#mulai). Hasilnya selalu berupa PNG.

**POST**: kirim alamat di field `url`.

```bash
curl "BASE_URL/images/render/API_KEY/ID_GAMBAR" \
  --data-urlencode 'jsondata={"url":"https://example.com/foto.jpg"}' \
  --output kartu.png
```

**GET**: tulis alamat di `request_url`.

```
BASE_URL/images/render/API_KEY/ID_GAMBAR?request_url=https%3A%2F%2Fexample.com%2Ffoto.jpg
```

**URL**: gambar selalu diambil dari alamat yang Anda isi di pengaturan.

Alamat `GET` memuat API key. Jika dipasang di tag `<img>`, API key Anda terlihat oleh pengunjung.
