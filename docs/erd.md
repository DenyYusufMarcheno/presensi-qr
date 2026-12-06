# ERD Sistem Presensi Mahasiswa

Dokumen ini berisi 13 entitas database sesuai SRS. Diagram memakai sintaks Mermaid.

## Diagram

```mermaid
erDiagram
    USERS ||--o{ SCHEDULES : "mengampu (lecturer_id)"
    USERS ||--o{ CLASS_ENROLLMENTS : "terdaftar (student_id)"
    USERS ||--o{ ATTENDANCES : "presensi (student_id)"
    USERS ||--o{ LEAVE_REQUESTS : "mengajukan (student_id)"
    USERS ||--o{ LEAVE_REQUESTS : "memutuskan (decided_by)"
    USERS ||--o{ IMPORT_BATCHES : "mengunggah"
    USERS ||--o{ AUDIT_LOGS : "melakukan"
    USERS ||--o{ NOTIFICATION_LOGS : "menerima"
    COURSES ||--o{ CLASSES : "memiliki"
    CLASSES ||--o{ CLASS_ENROLLMENTS : "memiliki peserta"
    CLASSES ||--o{ SCHEDULES : "dijadwalkan"
    ROOMS ||--o{ SCHEDULES : "dipakai"
    SCHEDULES ||--o{ CLASS_SESSIONS : "dibuka sebagai"
    CLASS_SESSIONS ||--o{ QR_TOKENS : "menghasilkan"
    CLASS_SESSIONS ||--o{ ATTENDANCES : "dicatat"
    CLASS_SESSIONS ||--o{ LEAVE_REQUESTS : "diajukan untuk"
    QR_TOKENS ||--o{ ATTENDANCES : "dipakai pada"
    ATTENDANCES ||--o{ NOTIFICATION_LOGS : "memicu"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "administrator | dosen | mahasiswa"
        string npm_nidn UK "nullable"
        string telegram_chat_id "nullable"
        boolean must_change_password "default false"
        timestamps created_at_updated_at
    }
    COURSES {
        bigint id PK
        string kode UK
        string nama
        int sks
    }
    ROOMS {
        bigint id PK
        string kode UK
        string nama
        decimal latitude
        decimal longitude
        int radius_meter "default 25"
    }
    CLASSES {
        bigint id PK
        bigint course_id FK
        string nama_kelas
        string tahun_ajaran
        string semester
    }
    CLASS_ENROLLMENTS {
        bigint id PK
        bigint class_id FK
        bigint student_id FK
        unique class_id_student_id
    }
    SCHEDULES {
        bigint id PK
        bigint class_id FK
        bigint lecturer_id FK
        bigint room_id FK
        string hari
        time jam_mulai
        time jam_selesai
    }
    CLASS_SESSIONS {
        bigint id PK
        bigint schedule_id FK
        bigint opened_by FK
        date tanggal
        string mode "luring | daring | asinkron"
        int toleransi_menit
        string status "open | closed"
        datetime opened_at
        datetime closed_at "nullable"
        unique schedule_id_tanggal
    }
    QR_TOKENS {
        bigint id PK
        bigint session_id FK
        string token_hash UK
        datetime issued_at
        datetime expires_at
    }
    ATTENDANCES {
        bigint id PK
        bigint session_id FK
        bigint student_id FK
        bigint qr_token_id FK "nullable"
        string status "hadir | izin | sakit | alpha"
        datetime checked_at "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        decimal gps_accuracy "nullable"
        decimal distance_m "nullable"
        unique session_id_student_id
    }
    LEAVE_REQUESTS {
        bigint id PK
        bigint session_id FK
        bigint student_id FK
        bigint decided_by FK "nullable"
        string type "izin | sakit"
        text alasan
        string bukti_path "nullable"
        string status "pending | approved | rejected"
        datetime decided_at "nullable"
    }
    IMPORT_BATCHES {
        bigint id PK
        bigint uploaded_by FK
        string jenis "ruang | kelas | mahasiswa | jadwal | peserta"
        string nama_file
        string status "success | failed"
        json baris_gagal "nomor baris dan pesan error"
        datetime created_at
    }
    NOTIFICATION_LOGS {
        bigint id PK
        bigint user_id FK
        bigint attendance_id FK "nullable"
        string jenis "presensi | izin | rekap"
        string status "sent | failed"
        text pesan_error "nullable"
        datetime created_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        string action
        string entity_type
        bigint entity_id "nullable"
        json payload
        string ip_address
        string user_agent
        datetime created_at
    }
```

## Catatan desain

- **Peran pengguna** disimpan di kolom `users.role`, bukan lewat paket permission, supaya jumlah tabel tetap 13.
- **`users`** dipakai untuk admin, dosen, dan mahasiswa. `npm_nidn` diisi sesuai peran.
- **`qr_tokens`** hanya menyimpan hash token (`token_hash`), bukan token mentah (KS-02, KS-03).
- **`attendances`** memiliki unique key `(session_id, student_id)` agar tidak ada presensi ganda (FR-PR-06).
- **`attendances`** menyimpan koordinat, akurasi GPS, dan jarak. Data IP dan user-agent lengkap ada di `audit_logs` (FR-LG-01).
- **`import_batches.baris_gagal`** menyimpan nomor baris yang gagal validasi (FR-DA-02).
- **`notification_logs`** mencatat kegagalan kirim Telegram tanpa membatalkan presensi (FROT-05, KA-02).
- **Status `alpha`** dibuat sebagai status default untuk seluruh mahasiswa terdaftar saat sesi kelas dibuka, tanpa cronjob penandaan Alpha (penyimpangan FR-OT-01).
- **Mode `daring` dan `asinkron`** kolomnya sudah disiapkan, tetapi logikanya menunggu keputusan FR-DS-02.