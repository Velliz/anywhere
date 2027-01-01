# Ubah berkas ke PDF

Ubah berkas yang sudah ada menjadi PDF tanpa template, login atau API key. Kirim berkasnya di field `filedata`:

```bash
curl "BASE_URL/api/convert/word/to/pdf" \
  --form "filedata=@surat.docx" \
  --output surat.pdf
```

Ganti `word` pada alamat sesuai jenis berkasnya:

- `jpg` atau `jpeg`: gambar JPEG, PNG atau GIF, paling besar 25 juta piksel.
- `spreadsheet`: `.xlsx`, `.xls`, `.ods` atau `.csv`. Semua sheet ikut diubah.
- `word`: `.docx`. Gambar harus tersimpan di dalam dokumen, bukan berupa tautan.
- `text`: teks biasa.

Kirim satu berkas setiap kali, paling besar 20 MB. Batas unggah di server Anda bisa lebih kecil. Tata letak Word dan spreadsheet yang rumit mungkin tidak sama persis dengan aslinya.
