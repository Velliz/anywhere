# Word

Anda mengunggah berkas `.docx` sebagai template, lalu Anywhere mengisi penandanya dengan data JSON.

## Menyiapkan template

Penanda di Word berbeda dari PDF dan email. Tulis nama data di dalam `${...}`:

```
Nama: ${nama}
Alamat: ${alamat}
```

Untuk daftar, buat tabel dengan satu baris isi. Tulis nama daftar, titik, lalu nama field:

```
| ${barang.nama} | ${barang.harga} |
```

Baris itu digandakan sebanyak jumlah data. Dua hal yang perlu diperhatikan:

- Field **pertama** pada data harus ada di baris tabel. Jika tidak, dokumen gagal dibuat.
- Daftar kosong tidak menghapus barisnya, sehingga penandanya tetap terlihat di hasil.

Ketik setiap penanda sekaligus dengan satu format. Jika sebagian hurufnya diberi format berbeda, Word memecah teksnya dan penanda bisa tidak terbaca.

## Data

```json
{
  "nama": "PT Maju Jaya",
  "alamat": "Jl. Merdeka 10",
  "barang": [
    {"nama": "Kertas A4", "harga": "55.000"},
    {"nama": "Tinta", "harga": "120.000"}
  ]
}
```

Karakter `&` dan `<` harus dikirim sebagai `&amp;` dan `&lt;`. Tanpa itu dokumen bisa gagal dibuat. Di PHP, pakai `htmlspecialchars()` pada setiap nilai.

## Memanggil API

```bash
curl "BASE_URL/word/render/API_KEY/ID_TEMPLATE" \
  --data-urlencode 'jsondata={"nama":"PT Maju Jaya","alamat":"Jl. Merdeka 10","barang":[{"nama":"Tinta","harga":"120.000"}]}' \
  --output surat.docx
```

Word hanya menerima `POST`. Tombol **Buka contoh hasil .docx** di halaman pengaturan memakai contoh data JSON yang Anda simpan.
