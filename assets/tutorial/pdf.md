# PDF

PDF dibuat dari template HTML dan CSS yang diisi data JSON.

## Pengaturan

- **Nama laporan**: menjadi nama berkas PDF.
- **Ukuran kertas**: misalnya `A4`, `B5`, `letter`, `legal` atau `folio`. Nama yang tidak dikenal, termasuk `F4`, akan memakai `letter`.
- **Orientasi**: tegak (portrait) atau mendatar (landscape).
- **Metode**: `POST` atau `URL`, lihat [sumber data](BASE_URL/guide#mulai).
- **Keluaran**: dibuka di browser atau langsung diunduh.
- **CSS dari CDN**: tulis tag `<link>` lengkap, bukan hanya alamatnya.
- **Contoh data JSON**: dipakai untuk pratinjau di desainer. Pemanggilan API tidak memakainya.

Untuk ukuran kertas khusus, isi empat angka dalam satuan point (1 mm = 2,835 point). Contoh untuk F4, 215 × 330 mm:

```json
[0, 0, 609.45, 935.43]
```

## Template

Tulis isi dokumen saja, tanpa tag `html`, `head` atau `body`. Cara menulis data ada di [panduan PTE](BASE_URL/guide/pte).

```html
<h1>Invoice {!nomor}</h1>
<p>Kepada: {!pelanggan}</p>

<table>
    <!--{!barang}-->
    <tr>
        <td>{!nama}</td>
        <td>{!harga}</td>
    </tr>
    <!--{/barang}-->
</table>
```

Datanya:

```json
{
  "nomor": "INV-001",
  "pelanggan": "PT Maju Jaya",
  "barang": [
    {"nama": "Kertas A4", "harga": "55.000"},
    {"nama": "Tinta", "harga": "120.000"}
  ]
}
```

Untuk pindah halaman, pakai `<div style="page-break-after: always;"></div>`. Tag `<script>` selalu dihapus, jadi JavaScript tidak berjalan di PDF.

## Nomor halaman

Kolom **Kode PHP kustom** bisa menulis teks di setiap halaman, misalnya nomor halaman. Kode ini hanya berjalan jika pengelola server mengaktifkan `PDF_PHP_SCRIPT=true`.

```php
if (isset($pdf)) {
    $font = $fontMetrics->getFont('helvetica', 'normal');
    $pdf->page_text(40, 800, '{!nomor} - Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 10);
}
```

Tag seperti `{!nomor}` bisa dipakai di dalam teks berkutip, hanya untuk nilai tunggal di tingkat teratas data.

## Memanggil API

```bash
curl "BASE_URL/pdf/render/API_KEY/ID_TEMPLATE" \
  --data-urlencode 'jsondata={"nomor":"INV-001","pelanggan":"PT Maju Jaya","barang":[]}' \
  --data-urlencode 'creator=Aplikasi Kasir' \
  --output invoice.pdf
```

Field `creator` boleh dikosongkan. Isinya dicatat di riwayat.
