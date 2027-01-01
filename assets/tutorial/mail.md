# Email

Anywhere mengirim email lewat server SMTP Anda, dengan isi dari template HTML dan CSS.

## Pengaturan

- **Nama template**: tampil sebagai nama pengirim.
- **Host dan port SMTP**: dari penyedia email Anda. Umumnya port 587 untuk TLS dan 465 untuk SSL.
- **Username email**: dipakai untuk masuk ke SMTP sekaligus sebagai alamat pengirim, jadi harus berupa alamat email.
- **Kata sandi email**: kata sandi SMTP. Banyak penyedia mewajibkan kata sandi khusus aplikasi.
- **SMTP Auth dan SMTP Secure**: ikuti petunjuk penyedia email Anda.
- **Metode**: `POST` atau `URL`, lihat [sumber data](BASE_URL/guide#mulai).

Template ditulis dengan cara yang sama seperti PDF. Pratinjau di desainer hanya menampilkan isi email dan tidak mengirim apa pun.

## Data

Tujuan, judul dan isi template dikirim dalam satu JSON:

```json
{
  "to": "budi@example.com",
  "subject": "Invoice INV-001",
  "cc": ["keuangan@example.com"],
  "nama": "Budi",
  "total": "175.000"
}
```

- `to` (wajib): satu alamat email.
- `subject` (wajib): judul email.
- `cc` dan `bcc`: satu alamat, atau daftar alamat.
- `replyto` dan `replyname`: alamat dan nama balasan. Keduanya harus diisi bersamaan.
- Field lain bebas, dan dipakai di template dengan tag seperti `{!nama}`.

Untuk melampirkan berkas, tambahkan `attachment` berisi nama dan alamat setiap berkas:

```json
{
  "attachment": [
    {"name": "invoice.pdf", "url": "https://example.com/invoice.pdf"}
  ]
}
```

Alamatnya harus memenuhi syarat di [sumber data](BASE_URL/guide#mulai). Jika salah satu berkas gagal diambil, email tidak dikirim dan nama berkasnya disebut di `reason`.

## Memanggil API

```bash
curl "BASE_URL/mail/render/API_KEY/ID_TEMPLATE" \
  --data-urlencode 'jsondata={"to":"budi@example.com","subject":"Invoice INV-001","nama":"Budi","total":"175.000"}'
```

Jika server SMTP menerima email Anda, jawabannya:

```json
{"IsSuccess": true, "Message": "Message sent"}
```

Jika ditolak, `IsSuccess` bernilai `false` dan penyebabnya ada di `ErrorMessage`. Jika `to` atau `subject` tidak ada, jawabannya `{"status": "failed", "reason": "..."}`.

Setiap pemanggilan mengirim satu email sungguhan, jadi uji dulu ke alamat Anda sendiri.
