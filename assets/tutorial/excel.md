# Spreadsheet

Anywhere membuat berkas `.xlsx` berisi satu sheet dari dua JSON: susunan kolom dan datanya. Tidak ada berkas template Excel yang perlu diunggah.

## Spesifikasi kolom

Diisi satu kali di halaman pengaturan:

```json
[
  {"key": "nama", "display": "Nama", "width": 25, "column": "A"},
  {"key": "jumlah", "display": "Jumlah", "width": 10, "column": "B"},
  {"key": "harga", "display": "Harga", "width": 15, "column": "C"}
]
```

- `key`: penghubung ke data.
- `display`: judul kolom.
- `width`: lebar kolom.
- `column`: huruf kolom di Excel.

## Data

Data disusun **per kolom**, bukan per baris. Nilai pertama setiap kolom membentuk baris pertama, dan seterusnya:

```json
[
  {"key": "nama", "value": ["Kertas A4", "Tinta"]},
  {"key": "jumlah", "value": [10, 2]},
  {"key": "harga", "value": [55000, 120000]}
]
```

Nilai yang diawali `=` dibaca sebagai rumus, misalnya `"=B2*C2"`.

## Menambah keterangan di atas dan bawah

Bungkus data dalam `tables`, lalu tambahkan `header`, `footer`, atau keduanya. Nama spreadsheet ditulis di baris pertama:

```json
{
  "header": [{"key": "Periode", "value": "Januari 2026"}],
  "tables": [
    {"key": "nama", "value": ["Kertas A4", "Tinta"]},
    {"key": "jumlah", "value": [10, 2]},
    {"key": "harga", "value": [55000, 120000]}
  ],
  "footer": [{"key": "Catatan", "value": "Harga belum termasuk pajak"}]
}
```

**Batasan `footer`:** posisinya mengikuti jumlah kolom, bukan jumlah baris. Jika baris data sama banyak atau lebih banyak dari jumlah kolom, `footer` akan menimpa data. Untuk data yang panjang, taruh keterangan di `header`.

## Memanggil API

```bash
curl "BASE_URL/excel/render/API_KEY/ID_TEMPLATE" \
  --data-urlencode 'jsondata=[{"key":"nama","value":["Kertas A4"]},{"key":"jumlah","value":[10]},{"key":"harga","value":[55000]}]' \
  --output laporan.xlsx
```

- Pakai metode `POST`. Pilihan `URL` belum didukung untuk spreadsheet.
- Nama spreadsheet paling panjang 31 karakter, karena dipakai juga sebagai nama sheet.
