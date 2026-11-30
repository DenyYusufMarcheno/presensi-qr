# Format Impor Data (Lampiran B)

Dokumen ini mendefinisikan struktur berkas CSV atau Excel untuk impor data induk (FR-AD-01). Format ini wajib diikuti. Kolom yang tidak ada di sini tidak boleh ditambahkan tanpa pembaruan dokumen ini.

## Aturan umum

- Format: `.csv` (UTF-8, pemisah koma) atau `.xlsx` (hanya sheet pertama yang dibaca).
- Baris pertama wajib berisi header persis seperti tabel di bawah, huruf kecil, tanpa spasi.
- Urutan kolom bebas, tetapi nama header harus persis.
- Baris kosong di tengah file dilewati, bukan dianggap error.
- Setiap impor hanya berisi satu jenis data. Jenis dipilih administrator saat mengunggah.
- Jika ada satu baris yang gagal validasi, seluruh berkas ditolak dan tidak ada data yang tersimpan (FR-AD-05). Halaman menampilkan nomor baris dan pesan error (FR-AD-02).
- Duplikat di dalam satu berkas menjadi error pada baris kedua dan seterusnya.
- Data yang sudah ada di database **tidak ditimpa**. Jika kunci unik sudah ada, baris ditandai error "Data sudah ada di database". Untuk memperbarui data, gunakan halaman edit, bukan impor ulang.

## 1. Jenis `ruang` (tabel `rooms`)

| Kolom | Wajib | Format | Aturan |
|---|---|---|---|
| `kode_ruang` | ya | teks, maks 20 | unik. Disimpan di `rooms.kode` |
| `nama_ruang` | ya | teks, maks 100 | `rooms.nama` |
| `latitude` | ya | desimal, -90 s.d. 90 | `rooms.latitude` |
| `longitude` | ya | desimal, -180 s.d. 180 | `rooms.longitude` |
| `radius_meter` | tidak | angka 1–500 | kosong berarti 25 (default dari `config/presensi.php`) |

Contoh:
```csv
kode_ruang,nama_ruang,latitude,longitude,radius_meter
R-301,Ruang Lab 301,-7.2819000,112.7970000,
R-AULA,Aula Utama,-7.2822000,112.7974000,40
```

Catatan: koordinat harus diambil dari lokasi fisik ruang dan diuji di lapangan (asumsi 2.5 nomor 6, BD-06). Angka di contoh hanya ilustrasi.

## 2. Jenis `kelas` (tabel `courses` dan `classes`)

| Kolom | Wajib | Format | Aturan |
|---|---|---|---|
| `kode_mk` | ya | teks, maks 20 | unik per mata kuliah. Disimpan di `courses.kode` |
| `nama_mk` | ya | teks, maks 150 | `courses.nama` |
| `sks` | ya | angka 1–6 | `courses.sks` |
| `nama_kelas` | ya | teks, maks 10 | contoh: `A`, `B`, `C`. Kombinasi `kode_mk` + `nama_kelas` + `tahun_ajaran` + `semester` unik |
| `tahun_ajaran` | ya | format `2026/2027` | |
| `semester` | ya | `ganjil` atau `genap` | |

Contoh:
```csv
kode_mk,nama_mk,sks,nama_kelas,tahun_ajaran,semester
IF301,Pemrograman Web,3,A,2026/2027,ganjil
IF301,Pemrograman Web,3,B,2026/2027,ganjil
```

## 3. Jenis `mahasiswa` (tabel `users`, role `mahasiswa`)

| Kolom | Wajib | Format | Aturan |
|---|---|---|---|
| `nama` | ya | teks, maks 120 | |
| `email` | ya | format email | unik di tabel `users` |
| `npm` | ya | teks, 8–15 digit | unik. Disimpan di `users.npm_nidn` |
| `telegram_chat_id` | tidak | angka | diisi jika sudah diketahui |

Contoh:
```csv
nama,email,npm,telegram_chat_id
Budi Santoso,budi@student.example.ac.id,2101001,
Siti Aminah,siti@student.example.ac.id,2101002,123456789
```

Password tidak ada di berkas. Sistem membuat password acak per akun, dan mahasiswa wajib menggantinya saat login pertama. Password acak ini dikirim ke email mahasiswa.

## 4. Jenis `jadwal` (tabel `schedules`)

Jadwal mereferensikan data yang sudah ada, sehingga impor jadwal harus dilakukan setelah `ruang`, `kelas`, dan dosen sudah ada.

| Kolom | Wajib | Format | Aturan |
|---|---|---|---|
| `kode_mk` | ya | harus ada di `courses` | |
| `nama_kelas` | ya | harus ada di `classes` | |
| `tahun_ajaran` | ya | harus ada di `classes` | |
| `semester` | ya | harus ada di `classes` | |
| `kode_ruang` | ya | harus ada di `rooms` | |
| `nidn_dosen` | ya | harus ada, role `dosen` | dicocokkan dengan `users.npm_nidn` |
| `hari` | ya | Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu | |
| `jam_mulai` | ya | `HH:MM` 24 jam | |
| `jam_selesai` | ya | `HH:MM`, harus lebih besar dari `jam_mulai` | |

Contoh:
```csv
kode_mk,nama_kelas,tahun_ajaran,semester,kode_ruang,nidn_dosen,hari,jam_mulai,jam_selesai
IF301,A,2026/2027,ganjil,R-301,0701018801,Senin,08:00,09:40
IF301,B,2026/2027,ganjil,R-AULA,0701018801,Rabu,13:00,14:40
```

Dosen pengampu pada jadwal ditentukan oleh `nidn_dosen` di berkas ini. Pastikan NIDN dosen sudah ada di database lewat seeder atau pembuatan manual oleh administrator. Dosen belum punya halaman impor sendiri di Fase 2.

## 5. Jenis `peserta` (tabel `class_enrollments`)

Berkas ini menentukan mahasiswa mana yang terdaftar di kelas mana. Impor `peserta` dilakukan setelah `mahasiswa`, `kelas`, dan `jadwal` sudah ada.

| Kolom | Wajib | Format | Aturan |
|---|---|---|---|
| `kode_mk` | ya | harus ada di `courses` | |
| `nama_kelas` | ya | harus ada di `classes` | |
| `tahun_ajaran` | ya | harus ada di `classes` | |
| `semester` | ya | harus ada di `classes` | |
| `npm` | ya | harus ada, role `mahasiswa` | dicocokkan dengan `users.npm_nidn` |

Contoh:
```csv
kode_mk,nama_kelas,tahun_ajaran,semester,npm
IF301,A,2026/2027,ganjil,2101001
IF301,A,2026/2027,ganjil,2101002
```

Pasangan `class_id` dan `student_id` harus unik. Baris yang sudah terdaftar ditandai error "Data sudah ada di database".

## 6. Pesan error standar

Pesan error ditampilkan dalam Bahasa Indonesia dengan format `Baris {n}: {pesan}`.

| Kondisi | Pesan |
|---|---|
| Header tidak sesuai | `Header tidak sesuai. Kolom yang diharapkan: {daftar kolom}` |
| Kolom wajib kosong | `Kolom {nama} wajib diisi` |
| Format salah | `Format {nama} tidak valid, contoh: {contoh}` |
| Nilai di luar rentang | `Nilai {nama} di luar rentang {min}–{maks}` |
| Duplikat di berkas | `Data duplikat dengan baris {n}` |
| Sudah ada di database | `Data sudah ada di database` |
| Referensi tidak ditemukan | `{nama} {nilai} tidak ditemukan` |
| Jam selesai tidak valid | `Jam selesai harus lebih besar dari jam mulai` |

## 7. Urutan impor yang disarankan

1. `ruang`
2. `kelas`
3. `mahasiswa`
4. `jadwal`
5. `peserta`