# QR code

QR code dibuat langsung dari alamat, tanpa login, template atau API key. Hasilnya PNG.

```html
<img src="BASE_URL/qr/render?data=INV-001&amp;size=6" alt="QR code INV-001">
```

- `data` (wajib): isi QR code. Encode dulu jika memuat spasi, `&` atau berupa alamat web. Di PHP, pakai `urlencode()`.
- `label`: teks di bawah QR code. Jika diisi, QR code berwarna biru dengan logo Anywhere di tengah.
- `size`: artinya bergantung pada `label`, lihat di bawah.
- `margin`: jarak kosong di tepi, 0 sampai 100. Tanpa `label` dihitung dalam kotak, dengan `label` dalam piksel.

**Tanpa `label`**, `size` adalah ukuran setiap kotak kecil dalam piksel, misalnya 4 sampai 10. Jika tidak diisi, gambarnya dibuat sebesar mungkin, hampir 1024 piksel.

**Dengan `label`**, `size` adalah lebar QR code dalam piksel, misalnya 300 (bawaan) sampai 1000:

```
BASE_URL/qr/render?data=INV-001&size=300&label=INV-001
```

Alamat ini bisa dipakai sebagai gambar di template PDF, asalkan server Anywhere dapat mengakses alamatnya sendiri.
