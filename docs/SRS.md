SOFTWARE REQUIREMENT SPECIFICATION 

Sistem Presensi Mahasiswa Berbasis Dynamic QR Code & Geofencing Terintegrasi Telegram Gateway 

|**BAB I PENDAHULUAN.........................................................................................................4**|
|---|
|1.1. TUJUAN....................................................................................................................... 5|
|1.2. LINGKUP MASALAH.................................................................................................6|
|**1.2.1. SPESIFIKASI TEKNIS...........................................................................................6**|
|A. Ketentuan Umum & Lingkungan Pengembangan...............................................6|
|B. Fasilitas & Karakteristik Sistem..........................................................................8|
|1.2.2. Performa (Performance)...........................................................................................10|
|1.2.3. Implementasi Perangkat Lunak................................................................................10|
|**1.3. Istilah dan Singkatan................................................................................................ 12**|
|Daftar Singkatan (Acronyms)...................................................................................... 12|
|Daftar Istilah Teknis (Glossary)................................................................................... 14|
|**1.4. Referensi.....................................................................................................................16**|
|**BAB II KEBUTUHAN PERANGKAT LUNAK................................................................. 19**|
|2.1 Deskripsi Umum Sistem.........................................................................................19|
|2.2 Fungsi Produk........................................................................................................ 22|
|2.3 Karakteristik User.................................................................................................. 23|
|2.4 Batasan (Constraints)............................................................................................. 23|
|2.5 Asumsi dan Ketergantungan.................................................................................. 24|
|2.6 Pembagian Kebutuhan (Apportioning).................................................................. 25|
|**BAB III KEBUTUHAN SPESIFIK......................................................................................26**|
|3.1 Antarmuka Eksternal....................................................................................................26|
|3.1.1 Antarmuka Pengguna.......................................................................................... 26|
|3.1.2 Antarmuka Perangkat Keras................................................................................26|
|3.1.3 Antarmuka Perangkat Lunak...............................................................................27|
|3.1.4 Antarmuka Komunikasi...................................................................................... 27|
|3.2 Kebutuhan Fungsional..................................................................................................27|
|3.2.1 Autentikasi dan Otorisasi (F1)...................................................................... 28|
|3.2.2 Manajemen Data Induk (F2)......................................................................... 28|
|3.2.3 Pembukaan Sesi Kelas (F3)...........................................................................29|
|3.2.4 Dynamic QR Code (F4)................................................................................ 29|
|3.2.5 Pemindaian dan Validasi Presensi (F5)......................................................... 30|
|3.2.6 Perizinan dan Sakit (F6)................................................................................31|
|3.2.7 Otomasi dan Notifikasi (F7)..........................................................................32|
|3.2.8 Pelaporan dan Ekspor Data (F8)................................................................... 33|
|3.2.9 Pencatatan Audit dan Log (F9)..................................................................... 33|
|3.3 Kebutuhan Kinerja................................................................................................. 34|
|3.4 Batasan Desain....................................................................................................... 34|
|3.5 Atribut Kualitas Perangkat Lunak..........................................................................34|
|3.5.1 Keamanan......................................................................................................34|



|3.5.2 Keandalan dan Integritas...............................................................................35|
|---|
|3.5.3 Ketersediaan..................................................................................................35|
|3.5.4 Usabilitas.......................................................................................................35|
|3.5.5 Auditabilitas.................................................................................................. 35|
|3.5.6 Pemeliharaan dan Portabilitas....................................................................... 36|
|3.6 Kebutuhan Lain......................................................................................................36|



## **BAB I PENDAHULUAN** 

Presensi perkuliahan merupakan salah satu instrumen penting dalam tata kelola administrasi akademik perguruan tinggi untuk mengukur kedisiplinan dan memenuhi batas minimal kehadiran mahasiswa sebagai syarat mengikuti Ujian Akhir Semester (UAS). Namun, implementasi proses absensi di lingkungan perkuliahan saat ini sebagian besar masih menggunakan metode manual, seperti pemanggilan nama mahasiswa satu per satu oleh dosen maupun peredaran lembar daftar hadir fisik berbasis kertas di dalam ruang kelas. 

Metode konvensional tersebut menimbulkan sejumlah permasalahan signifikan. Dari sisi efisiensi waktu, proses pemanggilan nama secara verbal maupun antrean tanda tangan kertas memakan waktu 10 hingga 15 menit dari total alokasi jam tatap muka, yang berakibat pada berkurangnya waktu efektif pembelajaran di kelas. Dari aspek integritas dan akurasi data, presensi berbasis lembar fisik maupun kode QR statis sangat rentan terhadap manipulasi kehadiran, terutama praktik titip absen ( _tipsen_ ). Kode presensi statis atau tangkapan layar ( _screenshot_ ) kode batang kerap kali dibagikan secara bebas melalui aplikasi pesan instan kepada mahasiswa yang berada di luar ruangan kelas. Di sisi lain, rekapitulasi kehadiran manual oleh dosen pada akhir semester membutuhkan waktu pengerjaan yang lama serta rawan terjadi kelalaian pencatatan perizinan mahasiswa. 

Perkembangan teknologi komputasi berbasis web dan integrasi sensor pada perangkat bergerak ( _smartphone_ ) membuka peluang modernisasi proses administrasi presensi secara nirsentuh, transparan, dan efisien. Untuk menyelesaikan kendala di atas, dirancang **Sistem Presensi Mahasiswa Berbasis Web Responsif Menggunakan Dynamic QR Code dan Geofencing Terintegrasi Telegram Gateway** . 

Sistem ini menerapkan validasi ganda ( _dual validation_ ). Pertama, kode QR yang ditampilkan di layar proyektor bersifat dinamis ( _Dynamic QR Code_ ) dengan batas kadaluarsa waktu ( _time-based expiry_ ) setiap 15–30 detik sehingga tangkapan layar tidak dapat digunakan kembali. Kedua, sistem mengintegrasikan pembatasan wilayah virtual ( _Geofencing_ ) berbasis komputasi spasial **Formula Haversine** untuk memvalidasi posisi koordinat fisik mahasiswa agar tetap berada dalam radius toleransi ruang kelas. Guna menjaga efisiensi biaya operasional kampus, sistem menggunakan antarmuka **Telegram Bot API** yang bersifat gratis untuk transmisi notifikasi kehadiran secara otomatis, serta menyediakan fleksibilitas 3 moda perkuliahan (Luring, Daring, dan Asinkron) untuk mendukung kebutuhan pembelajaran perguruan tinggi modern. 

# **1.1. TUJUAN** 

Tujuan dari perancangan dan pembangunan sistem presensi ini adalah: 

1. Membangun platform presensi perkuliahan yang memangkas durasi administrasi presensi di kelas dari 10–15 menit menjadi di bawah 2 menit per pertemuan. 

2. Menghilangkan celah kecurangan presensi, khususnya praktik titip absen ( _tipsen_ ), melalui penerapan validasi ganda _Dynamic QR Code_ dan _Geofencing_ . 

3. Mengotomatisasi pembaruan status presensi mahasiswa ( _Auto-Alpha_ ) saat jendela toleransi waktu berakhir serta memfasilitasi pengajuan surat izin atau sakit langsung melalui dasbor web. 

   4. Menyediakan sistem notifikasi real-time tanpa biaya operasional menggunakan bot Telegram untuk menjamin keterbukaan riwayat absensi bagi mahasiswa. 

   5. Mempermudah dosen dan program studi dalam mengunduh rekapitulasi data kehadiran terformat (Excel/CSV) untuk keperluan evaluasi kelayakan ujian. 

- **1.2. LINGKUP MASALAH** 

Lingkup masalah pembangunan Sistem Presensi Mahasiswa Berbasis Dynamic QR Code dan Geofencing Terintegrasi Telegram Gateway dijabarkan ke dalam spesifikasi teknis, performa, dan implementasi perangkat lunak sebagai berikut : 

## **1.2.1. SPESIFIKASI TEKNIS** 

   - A. Ketentuan Umum & Lingkungan Pengembangan 

1. Ruang Lingkup Produk: Aplikasi web presensi mahasiswa responsif ( _mobile & desktop-friendly_ ) yang diserahkan lengkap beserta kode sumber ( _source code_ ), dependensi pustaka ( _third-party libraries_ ), dan komponen pendukung. 

2. Metodologi Pengembangan: Mengikuti tahapan baku SDLC ( _Software Development Life Cycle_ ) yang terintegrasi dengan perencanaan WBS dan PERT: Analisis Kebutuhan (Inisiasi & POC), Perancangan Sistem ( _Design_ ), Konstruksi ( _Coding_ ), Pengujian ( _Testing & UAT_ ), serta _Deployment_ Lingkungan Produksi. 

3. Standar Dokumentasi Rekayasa: Pemodelan analisis dan perancangan sistem didokumentasikan menggunakan standar UML ( _Use Case Diagram, Activity Diagram_ ) serta pemodelan basis data relasional ( _Entity Relationship Diagram_ - ERD 13 entitas dan kamus data). 

## 4. Tumpukan Teknologi ( _Technology Stack_ ): 

   - Bahasa & Kerangka Kerja Backend: PHP versi 8.x dengan Laravel Framework. 

   - Antarmuka Pengguna ( _Frontend_ ): HTML5, CSS3, JavaScript modern (ES6+), dan _framework styling_ responsif (Bootstrap/Tailwind CSS). 

   - Pustaka Pemindai & Sensor: WebRTC / HTML5 _Camera Stream API_ (pemindai QR langsung pada peramban ponsel tanpa aplikasi terpisah) dan HTML5 _Geolocation API_ . 

   - Layanan Gateway Eksternal: Telegram Bot API (berbasis integrasi _Webhook_ / RESTful HTTP requests). 

   - Komponen Pelaporan & Ekspor: Pustaka generator lembar sebar ( _Spreadsheet export engine_ ) untuk keluaran berkas format CSV dan Microsoft Excel (.xlsx). 

5. Infrastruktur Server & Basis Data: 

   - Server Lingkungan Produksi: _Cloud Virtual Private Server_ (VPS) berbasis Linux OS (Ubuntu Server LTS), dilengkapi Web Server Nginx / Apache. 

   - Sistem Manajemen Basis Data (DBMS): Relational Database Management System (MySQL / MariaDB). 

   - Keamanan Jaringan (Enkripsi): Kewajiban sertifikat SSL/HTTPS aktif ( _Transport Layer Security_ ) sebagai prasyarat mutlak izin akses perangkat keras kamera dan koordinat GPS pada peramban seluler. 

6. Otorisasi & Hak Akses: Penerapan _Role-Based Access Control_ (RBAC) dengan pembatasan hak istimewa secara ketat untuk tiga peran: Administrator, Dosen, dan Mahasiswa. 

   - B. Fasilitas & Karakteristik Sistem 

1. Aksesibilitas Peramban Lintas Platform ( _Cross-Browser Support_ ): 

   - Mendukung penuh peramban seluler ( _mobile browsers_ ) utama pada Android dan iOS (Google Chrome versi mutakhir dan Apple Safari) dengan dukungan izin sensor kamera dan lokasi. 

   - Mendukung peramban desktop ( _desktop browsers_ ) untuk kebutuhan proyeksi layar kelas dosen dan administrasi prodi. 

2. Kemudahan Penggunaan ( _Usability & Responsiveness_ ): 

   - Antarmuka bersih, adaptif ( _responsive design_ ), dan ramah pengguna ( _user-friendly_ ). 

   - Tampilan mode proyektor layar penuh ( _fullscreen mode_ ) untuk modul dosen agar proyeksi _Dynamic QR Code_ terbaca jelas dari baris belakang kelas. 

3. Logika Pemrosesan Data & Keamanan Presensi: 

   - Validasi Lokasi (Geofencing): Eksekusi komputasi jarak lingkaran besar ( _orthodromic distance_ ) menggunakan Formula Haversine di sisi server untuk memvalidasi posisi GPS mahasiswa terhadap titik koordinat fisik ruang kelas (radius toleransi terdefinisi). 

   - Dynamic Time-based Token: Pembangkitan kode QR dengan rotasi token acak berkala (berbasis interval detik) untuk mencegah 

kecurangan pemotretan atau penyebaran tangkapan layar kode QR ( _anti-spoofing_ ). 

- Integritas Transaksi: Penerapan _database transaction_ dan _rollback_ otomatis apabila salah satu validasi presensi (koordinat, masa aktif token QR, atau sesi kelas) tidak terpenuhi. 

## 4. Antarmuka & Layanan Eksternal: 

   - Telegram Gateway: Pengiriman notifikasi otomatis secara _real-time_ ke akun/grup Telegram mahasiswa dan dosen saat presensi berhasil tercatat atau rekap sesi kelas ditutup. 

   - Academic Ingestion: Format impor/ekspor data terstruktur (CSV/Excel) untuk pertukaran data KRS mahasiswa dan rekapitulasi kehadiran perkuliahan. 

5. Keamanan Data & Audit Trail: 

   - Akses basis data terisolasi dan dilindungi dari injeksi SQL ( _Prepared Statements/ORM_ ). 

   - Sistem mencatat log audit riwayat presensi secara daring (merekam _timestamp_ , User ID, koordinat garis lintang/bujur, akurasi sinyal GPS, alamat IP, dan _User-Agent_ perangkat). 

   - Pencegahan manipulasi lokasi palsu ( _Fake GPS detection_ ) pada peramban seluler. 

6. Penanganan Error ( _Error Handling_ ): 

   - Pesan kesalahan informatif dan seragam di sisi antarmuka pengguna (misal: "Izin kamera ditolak", "Anda berada di luar radius kelas [X meter]", atau "Token QR telah kedaluwarsa"). 

   - Pencatatan log pengecualian sistem ( _uncaught exceptions_ ) secara otomatis pada berkas log aplikasi ( _application storage log_ ) untuk kebutuhan pemeliharaan dan audit teknis. 

7. Dokumentasi Pengguna: 

   - Penyediaan Buku Panduan Pengguna ( _User Manual_ ) versi mutakhir dalam format digital (PDF) yang mencakup panduan operasional terpisah untuk Dosen (buka sesi, pantau layar, approval izin) dan Mahasiswa (alur pemindaian kamera, izin akses lokasi, pengajuan surat sakit). 

# **1.2.2. Performa (** **_Performance_ )** 

- Waktu respons sistem dipatok maksimal **5 detik** . 

- Untuk pemrosesan berat yang melebihi 5 detik, sistem wajib menampilkan bilah progres ( _completion progress bar_ ) dengan batas toleransi penyelesaian maksimal **30 detik** saat beban puncak ( _peak load_ ). 

# **1.2.3. Implementasi Perangkat Lunak** 

Pemasangan sistem dilakukan setelah lolos tahapan _User Acceptance Test_ (UAT) yang meliputi: 

- **Unit Test:** Pengujian modular terhadap fungsionalitas antarmuka, validitas form, dan laporan menggunakan data _dummy_ . 

- **Integration Test:** Pengujian keterhubungan antar-modul internal sistem menggunakan data hasil migrasi riil. 

- Menjamin proses instalasi berlangsung tanpa kegagalan teknis dan dibuktikan dengan laporan hasil instalasi lengkap. 

## **1.3. Istilah dan Singkatan** 

## **Daftar Singkatan (Acronyms)** 

|**Singkatan**|**Kepanjangan**|**Deskripsi / Konteks dalam Sistem**|
|---|---|---|
|**SRS**|_Software_<br>_Requirements_<br>_Specification_|Dokumen spesifikasi kebutuhan<br>perangkat lunak yang merinci<br>fungsi fungsional, non-fungsional,<br>dan batasan teknis sistem.|
|**QR Code**|_Quick Response_<br>_Code_|Kode matriks dua dimensi yang<br>menyimpan data teks/token untuk<br>dipindai oleh kamera peramban<br>perangkat seluler mahasiswa.|
|**TOTP**|_Time-based_<br>_One-Time Password_|Algoritma pembuat token sementara<br>berbasis waktu yang kadaluarsa<br>secara otomatis setiap interval<br>tertentu guna mencegah kecurangan<br>presensi.|
|**GPS**|_Global Positioning_<br>_System_|Sistem navigasi berbasis satelit<br>pada perangkat seluler untuk<br>memperoleh data koordinat lokasi<br>(lintang dan bujur) pengguna.|
|**API**|_Application_<br>_Programming_<br>_Interface_|Antarmuka pemrograman yang<br>menghubungkan alur pertukaran<br>data antara_frontend_,_backend_, dan<br>layanan eksternal.|



|**WebRTC**|_Web Real-Time_<br>_Communication_|Teknologi API peramban web yang<br>memungkinkan akses langsung ke<br>perangkat keras kamera ponsel<br>tanpa memerlukan instalasi aplikasi<br>tambahan.|
|---|---|---|
|**UAT**|_User Acceptance_<br>_Testing_|Tahap pengujian penerimaan sistem<br>secara langsung oleh pengguna<br>akhir (dosen dan mahasiswa)<br>sebelum peluncuran resmi.|
|**VPS**|_Virtual Private_<br>_Server_|Mesin server virtual berbasis<br>komputasi awan yang digunakan<br>sebagai lingkungan penerapan<br>(_deployment_) dan hosting sistem.|
|**SSL /**<br>**HTTPS**|_Secure Sockets Layer_<br>_/ Hypertext Transfer_<br>_Protocol Secure_|Protokol komunikasi terenkripsi<br>yang wajib aktif pada web agar<br>peramban seluler mengizinkan<br>akses ke sensor GPS dan kamera.|
|**ERD**|_Entity Relationship_<br>_Diagram_|Diagram visual yang memodelkan<br>relasi dan struktur entitas data yang<br>akan disimpan ke dalam basis data.|
|**CSV**|_Comma-Separated_<br>_Values_|Format berkas teks sederhana<br>berpemisah koma yang digunakan<br>untuk ekspor laporan data<br>rekapitulasi kehadiran kelas.|



|**UI / UX**|_User Interface / User_|Desain tata letak visual antarmuka|
|---|---|---|
||_Experience_|web dan pengalaman kenyamanan|
|||interaksi pengguna saat|
|||mengoperasikan aplikasi presensi.|



## **Daftar Istilah Teknis (Glossary)** 

|**Istilah**|**Definisi / Penjelasan Operasional dalam Sistem**|
|---|---|
|**Dynamic QR**<br>**Code**|Kode QR yang muatan tokennya berganti secara<br>berkala dan dinamis di layar proyektor dosen untuk<br>mencegah pembagian foto kode QR<br>antar-mahasiswa.|
|**Geofencing**|Pembatasan wilayah virtual di sekitar ruang kelas<br>nyata, di mana presensi hanya dianggap sah jika<br>perangkat mahasiswa berada di dalam zona tersebut.|
|**Formula**<br>**Haversine**|Persamaan matematis untuk menghitung jarak<br>lingkaran besar (_orthodromic distance_) antara titik<br>koordinat GPS mahasiswa dan titik koordinat pusat<br>ruang kelas.|
|**Token Hash**|Nilai string acak terenkripsi yang dihasilkan oleh<br>server sebagai representasi sesi presensi aktif pada<br>jangka waktu tertentu.|



|**Webhook**|Metode komunikasi berbasis HTTP_callback_yang<br>mengirimkan pemberitahuan status kehadiran secara<br>_real-time_ke gateway perpesanan Telegram.|
|---|---|
|**Cron Job**|Layanan penjadwal otomatis di latar belakang server<br>(_daemon_) untuk menandai status absensi mahasiswa<br>menjadi_alpha_saat batas toleransi waktu berakhir.|
|**Indoor GPS Drift**|Fenomena degradasi atau deviasi akurasi sinyal GPS<br>akibat pantulan struktur beton dan atap gedung<br>perkuliahan (_multipath effect_).|
|**Fake GPS**|Upaya manipulasi posisi koordinat satelit tiruan pada<br>perangkat seluler yang dicegah oleh modul validasi<br>keamanan sistem.|
|**Radius Toleransi**|Batas jarak maksimum yang diizinkan (misalnya 25<br>meter) dari titik pusat ruang kelas agar presensi<br>dinyatakan valid.|
|**Role-Based**<br>**Access Control**<br>**(RBAC)**|Mekanisme pembatasan akses fitur aplikasi<br>berdasarkan tingkatan hak istimewa pengguna<br>(Administrator, Dosen, Mahasiswa).|



## **1.4. Referensi** 

Dokumen ini disusun dan dikembangkan dengan mengacu pada sejumlah standar industri, dokumen legal proyek internal, regulasi akademik universitas, serta spesifikasi teknis protokol internet yang relevan. Daftar pustaka dan standar acuan yang digunakan dalam penyusunan spesifikasi kebutuhan ini disajikan secara lengkap pada tabel di atas. 

|**No**<br>**.**|**Judul Dokumen /**<br>**Sumber Acuan**|**Penulis /**<br>**Institusi /**<br>**Standar**|**Tahun**|**Keterangan /**<br>**Relevansi**<br>**dengan Sistem**|
|---|---|---|---|---|
|1|**IEEE Std**<br>**830-1998**(_IEEE_<br>_Recommended_<br>_Practice for_<br>_Software_<br>_Requirements_<br>_Specifications_)<br>atau<br>**ISO/IEC/IEEE**<br>**29149:2018**|IEEE<br>Computer<br>Society /<br>ISO|1998 / 2018|Standar struktur<br>dan tata kelola<br>penulisan<br>dokumen<br>spesifikasi<br>kebutuhan<br>perangkat lunak<br>(SRS).|
|2|**Project Charter:**<br>**Sistem Presensi**<br>**Mahasiswa**<br>**Berbasis**<br>**Dynamic QR &**<br>**Geofencing**|Project<br>Manager &<br>Tim<br>Pengemban<br>g|2026|Dokumen dasar<br>otorisasi proyek,<br>batasan ruang<br>lingkup,<br>anggaran, dan<br>_deliverable_<br>utama.|



|3|**Laporan Hasil**<br>**Observasi &**<br>**Angket**<br>**Kebutuhan**<br>**Presensi**<br>**Perkuliahan**|Tim Quality<br>Assurance<br>(QA)|2026|Dokumen data<br>primer lapangan<br>mengenai durasi<br>presensi manual<br>dan alur<br>perkuliahan<br>nyata di kelas.|
|---|---|---|---|---|
|4|**Peraturan**<br>**Akademik &**<br>**Pedoman**<br>**Operasional**<br>**Baku (SOP)**<br>**Perkuliahan**<br>**Program Studi**|Biro<br>Administras<br>i Akademik<br>/<br>Universitas|Dokumen<br>Resmi<br>Kampus|Acuan<br>persentase<br>kehadiran<br>minimum<br>(misal:<br>75%–80%),<br>batas toleransi<br>keterlambatan,<br>dan prosedur<br>izin/sakit.|
|5|**RFC 6238:**<br>**TOTP:**<br>**Time-Based**<br>**One-Time**<br>**Password**<br>**Algorithm**|Internet<br>Engineering<br>Task Force<br>(IETF)|2011|Spesifikasi<br>teknis algoritma<br>pembuatan token<br>dinamis berbasis<br>waktu untuk<br>keamanan kode<br>QR.|
|6|**W3C**<br>**Geolocation API**<br>**Specification**<br>**(Recommendatio**<br>**n)**|World Wide<br>Web<br>Consortium<br>(W3C)|Standar<br>Web|Spesifikasi<br>peramban untuk<br>pengambilan<br>data koordinat<br>geografis|



|||||(_latitude/longitu_<br>_de_) pengguna.|
|---|---|---|---|---|
|7|**WebRTC 1.0:**<br>**Real-Time**<br>**Communication**<br>**Between**<br>**Browsers**|W3C /<br>IETF|Standar<br>Web|Acuan teknis<br>integrasi akses<br>media stream<br>kamera<br>perangkat<br>mobile melalui<br>penjelajah web<br>tanpa aplikasi<br>tambahan.|
|8|**Dokumentasi**<br>**Resmi Telegram**<br>**Bot API &**<br>**Webhook Service**|Telegram<br>FZ-LLC|Dokumenta<br>si Daring|Referensi<br>integrasi<br>pengiriman<br>notifikasi<br>kehadiran dan<br>status rekap<br>perkuliahan<br>otomatis.|
|9|**Publikasi**<br>**Formula**<br>**Haversine**<br>**(****_Great-Circle_**<br>**_Distance_**<br>**_Calculation_)**|Sinnott, R.<br>W. (_Virtues_<br>_of the_<br>_Haversine_)|Literatur<br>Geodesi|Persamaan<br>matematis<br>penentuan jarak<br>radius toleransi<br>fisik<br>(geofencing)<br>antara ponsel<br>mahasiswa dan<br>ruang kelas.|



## **BAB II KEBUTUHAN PERANGKAT LUNAK** 

## **2.1 Deskripsi Umum Sistem** 

Sistem Presensi Mahasiswa Berbasis Web Responsif ini dirancang untuk mendigitalisasi dan mengotomatisasi pencatatan kehadiran perkuliahan secara terpusat, cepat, dan transparan. Sistem ini mengintegrasikan tiga pilar fungsional utama, yaitu modul antarmuka dosen ( _Lecturer Module_ ), modul antarmuka mahasiswa 



<!-- Start of picture text -->
Kirim QR + GPS / Hasil Validasi Appi Engine & Basis Dat<br>Modul Admin, — RBAC Triggereal Webrocok ————p Notifikasi Presensi<br>+ Set Titik GPS& Formula Haversine nal henquunal<br><!-- End of picture text -->

( _Student Module_ ), serta layanan terintegrasi eksternal ( _Telegram Gateway Service_ & _Academic Data Ingestion_ ). 

## _Gambar Diagram Blok Arsitektur Konseptual_ 

Sistem beroperasi melalui skema validasi ganda ( _dual validation_ ) pada sesi tatap muka luring: 

1. **Dynamic QR Code Display:** Dosen mengaktifkan sesi perkuliahan melalui layar proyektor. Sistem membangkitkan kode QR dengan _token hash_ berbasis waktu (TOTP) yang berganti secara berkala setiap 15–30 

detik untuk mencegah kecurangan melalui tangkapan layar ( _anti-screenshot_ ). 

2. **Haversine Geofencing Engine:** Mahasiswa memindai kode QR melalui peramban web ponsel pintar ( _smartphone_ ). Secara simultan, peramban mengirimkan koordinat garis lintang ( _latitude_ ) dan bujur ( _longitude_ ) perangkat. Server kemudian menghitung jarak garis lurus antara mahasiswa dan titik pusat ruang kelas menggunakan **Formula Haversine** . Presensi dinyatakan sah ( _Hadir_ ) apabila jarak berada di dalam batas radius perimeter kelas (≤25 𝑚𝑒𝑡𝑒𝑟). 

3. **Automated Notification Gateway:** Setiap transaksi presensi yang berhasil atau perubahan status perizinan secara otomatis memicu webhook resmi **Telegram Bot API** untuk mengirimkan bukti kehadiran langsung ke ponsel mahasiswa tanpa membebani biaya pesan berbayar. 

4. **Academic Data Management:** Untuk mengatasi pembatasan hak akses ke server produksi pangkalan data universitas (SIAKAD/SIAMIK), sistem menggunakan mekanisme impor berkas terstruktur ( _batch import via Excel/CSV_ ) dan perantara _Mock API_ guna memetakan daftar peserta kuliah per kelas. 

Modul-modul utama yang dibangun dalam sistem presensi ini meliputi: 

- A. **Modul Autentikasi dan Otorisasi (M1).** Mengelola login multi-peran dan pembatasan akses berdasarkan peran Administrator, Dosen, dan Mahasiswa dengan mekanisme _Role-Based Access Control_ (F1). 

- B. **Modul Data Induk (M2).** Mengelola data mahasiswa, kelas, ruang, dan jadwal, termasuk impor berkas CSV atau Excel serta pengaturan titik koordinat dan radius geofence tiap ruang (F2). 

- C. **Modul Sesi Kelas (M3).** Memungkinkan dosen membuka sesi perkuliahan untuk jadwal yang diampu dengan mode Luring, Daring, atau Asinkron, serta menentukan batas waktu toleransi presensi (F3). 

- D. **Modul Dynamic QR (M4).** Membangkitkan token QR berbasis waktu yang berganti secara berkala dan menampilkannya dalam mode layar penuh pada proyektor kelas untuk mencegah penyebaran tangkapan layar (F4). 

- E. **Modul Pemindaian dan Validasi Presensi (M5).** Memproses pemindaian QR melalui kamera peramban, menerima koordinat perangkat, menghitung jarak menggunakan Formula Haversine, dan menetapkan status kehadiran berdasarkan token, masa aktif sesi, dan radius kelas (F5). 

- F. **Modul Perizinan dan Sakit (M6).** Memungkinkan mahasiswa mengajukan izin atau sakit beserta bukti surat, dan memungkinkan dosen menyetujui atau menolak pengajuan tersebut (F6). 

- G. **Modul Otomasi dan Notifikasi (M7).** Menjalankan penandaan status Alpha secara otomatis saat batas toleransi berakhir, serta mengirimkan notifikasi presensi, perizinan, dan rekap sesi melalui Telegram Bot API (F7). 

- H. **Modul Pelaporan dan Ekspor (M8).** Menampilkan persentase kehadiran per pertemuan dan mengekspor rekap semester ke format Excel (.xlsx) dan CSV (F8). 

- I. **Modul Audit dan Log (M9).** Mencatat setiap transaksi presensi beserta waktu, ID pengguna, koordinat, akurasi GPS, alamat IP, dan User-Agent, serta mencatat pengecualian sistem yang tidak tertangani (F9). 

Modul-modul tersebut diakses melalui tiga antarmuka pengguna, yaitu antarmuka mahasiswa, antarmuka dosen, dan antarmuka administrator, sebagaimana dijelaskan pada 3.1.1. 

## **2.2 Fungsi Produk** 

Fungsi utama sistem dikelompokkan sesuai modul berikut: 

- **F1. Autentikasi dan otorisasi.** Login multi-peran untuk Administrator, Dosen, dan Mahasiswa dengan kontrol akses berbasis peran (RBAC). 

- **F2. Manajemen data induk.** Administrator mengelola data master, kelas, ruang, dan jadwal, termasuk impor batch CSV/Excel. Administrator juga mengatur titik koordinat dan radius geofence tiap ruang. 

- **F3. Pembukaan sesi kelas.** Dosen membuka sesi perkuliahan dengan mode Luring, Daring, atau Asinkron serta menentukan batas waktu toleransi. 

- **F4. Dynamic QR.** Sistem menghasilkan token QR berbasis waktu yang berganti setiap 15 sampai 30 detik, dan menampilkannya dalam mode layar penuh pada proyektor kelas. 

- **F5. Pemindaian dan validasi presensi.** Mahasiswa memindai QR melalui kamera browser, lalu sistem memvalidasi token, masa aktif sesi, dan jarak koordinat terhadap radius kelas (≤ 25 meter) menggunakan rumus Haversine. 

- **F6. Perizinan dan sakit.** Mahasiswa mengajukan izin atau sakit beserta unggahan bukti surat. Dosen menyetujui atau menolak pengajuan. 

- **F7. Otomasi.** Cronjob menandai status alpha saat batas toleransi berakhir. Webhook Telegram mengirim notifikasi presensi dan status perizinan. 

- **F8. Pelaporan.** Sistem menampilkan persentase kehadiran per pertemuan dan mengekspor rekap semester ke format Excel (.xlsx) dan CSV. 

- **F9. Pencatatan audit.** Setiap transaksi presensi dicatat dengan waktu, ID pengguna, koordinat, akurasi GPS, alamat IP, dan User-Agent. 

## **2.3 Karakteristik User** 

|**Pengguna**|**Peran dalam**<br>**sistem**|**Karakteristik**|**Keahlian teknis**|
|---|---|---|---|
|Mahasiswa|Memindai QR,<br>mengajukan izin|[Mahasiswa  S1<br>Fakultas Ilmu<br>Komputer]|Menggunakan<br>ponsel pintar<br>(_smartphone_) dan<br>peramban;<br>keahlian TI<br>umum|
|Dosen|Membuka sesi,<br>menampilkan<br>QR, menyetujui<br>izin, melihat<br>rekap|[Jumlah dosen<br>Fakultas Ilmu<br>Komputer]|Menggunakan<br>web dan<br>proyektor;<br>keahlian TI dasar<br>hingga menengah|
|Administrator<br>Prodi|Mengelola data<br>master, kelas, dan<br>radius ruang|[Jumlah admin 1]|Mengelola data<br>berbasis<br>spreadsheet;<br>keahlian TI<br>menengah|



Karakteristik ini menjadi dasar kebutuhan antarmuka. Mahasiswa menggunakan ponsel, sehingga tampilan pemindai harus responsif. Dosen menampilkan QR di proyektor, sehingga kode harus terbaca dari baris belakang kelas. 

# **2.4 Batasan (Constraints)** 

1. **Teknologi.** Backend menggunakan PHP 8.x dengan Laravel. Basis data menggunakan MySQL atau MariaDB. Server berjalan di Ubuntu Server LTS dengan Nginx atau Apache. 

2. **Keamanan transport.** Sertifikat SSL/HTTPS wajib aktif. Akses kamera dan GPS pada peramban seluler tidak diizinkan tanpa HTTPS. 

3. **Kinerja.** Waktu respons sistem maksimal 5 detik. Proses yang lebih lama wajib menampilkan indikator progres dengan batas penyelesaian 30 detik saat beban puncak. 

4. **Akurasi lokasi.** Radius validasi kelas ditetapkan 25 meter. Akurasi GPS di dalam gedung dapat menurun karena multipath, sehingga batas ini dapat disesuaikan per ruang setelah uji lapangan. 

5. **Kebijakan akademik.** Persentase kehadiran minimum mengikuti peraturan akademik universitas [nomor peraturan,  80% kehadiran]. 

6. **Akses data akademik.** Sistem tidak memiliki akses langsung ke basis data SIAKAD/SIAMIK universitas. Pertukaran data dilakukan melalui berkas impor terstruktur. 

# **2.5 Asumsi dan Ketergantungan** 

Asumsi berikut mempengaruhi kebutuhan. Jika salah satu tidak terpenuhi, kebutuhan terkait perlu ditinjau ulang: 

1. Mahasiswa memiliki ponsel pintar dengan kamera dan GPS, serta memberikan izin akses kamera dan lokasi kepada peramban. 

2. Peramban yang didukung adalah Google Chrome dan Apple Safari versi mutakhir. 

3. Layanan Telegram Bot API tersedia dan mengizinkan penggunaan gratis sesuai kebijakan Telegram. Mahasiswa dan dosen sudah menautkan akun Telegram mereka ke sistem. 

4. Server VPS dan nama domain tersedia sebelum fase deployment (paket 5.1.x). 

5. Kampus menyediakan berkas data mahasiswa dan jadwal kelas dalam format CSV atau Excel. 

6. Akurasi GPS indoor berada dalam toleransi yang dapat diterima setelah uji lapangan di gedung kampus. 

# **2.6 Pembagian Kebutuhan (Apportioning)** 

Kebutuhan diberi prioritas sesuai klasifikasi IEEE 830 (esensial, kondisional, opsional): 

|**Prioritas**|**Kebutuhan**|**Alasan**|
|---|---|---|
|Esensial|F1, F3, F4, F5, F7<br>(auto-alpha), keamanan<br>HTTPS dan token<br>kedaluwarsa|Tanpa ini, presensi tidak<br>dapat dicatat dengan<br>benar dan rawan titip<br>absen|
|Esensial|F2, F8 (rekap<br>Excel/CSV), F9 (audit)|Dibutuhkan dosen dan<br>prodi untuk kelayakan<br>UAS|
|Kondisional|F6 unggah bukti surat,<br>notifikasi Telegram|Meningkatkan kualitas<br>layanan, tetapi sistem<br>tetap berfungsi tanpanya|
|Opsional|Mode Asinkron penuh,<br>integrasi API langsung<br>ke SIAKAD|Diusulkan untuk versi<br>lanjutan|



## **BAB III KEBUTUHAN SPESIFIK** 

Draf ini disusun mengikuti struktur Bagian 3 IEEE Std 830-1998. Kata “harus” menyatakan kebutuhan esensial, “sebaiknya” menyatakan kebutuhan kondisional, dan “boleh” menyatakan kebutuhan opsional. Kriteria penerimaan setiap kebutuhan fungsional dicantumkan pada Lampiran A. 

## **3.1 Antarmuka Eksternal** 

Bagian ini menjelaskan titik temu antara sistem dan pihak di luarnya, yaitu pengguna, perangkat keras pada ponsel dan proyektor, layanan Telegram, serta berkas data akademik. Setiap antarmuka dijelaskan dengan tujuan, arah pertukaran data, dan format yang digunakan, sehingga pengujian integrasi dapat dirancang dari bagian ini. 

## **3.1.1 Antarmuka Pengguna** 

Sistem diakses melalui peramban web dan terdiri atas tiga antarmuka utama: 

1. **Antarmuka Mahasiswa (Modul Mahasiswa).** Dirancang untuk peramban seluler Android dan iOS (Google Chrome dan Apple Safari versi terbaru). Antarmuka ini menampilkan pemindai kamera, tombol presensi, dan daftar riwayat kehadiran serta pengajuan izin. 

2. **Antarmuka Dosen (Modul Dosen).** Dirancang untuk peramban desktop dan dapat ditampilkan dalam mode layar penuh pada proyektor. Antarmuka ini menampilkan kode QR dinamis dengan ukuran yang dapat dibaca dari baris belakang ruang kelas. 

3. **Antarmuka Administrator (Modul Admin).** Dirancang untuk peramban desktop. Antarmuka ini digunakan untuk mengelola data induk, impor berkas, dan konfigurasi koordinat serta radius ruang. 

## **3.1.2 Antarmuka Perangkat Keras** 

- **Kamera perangkat seluler** digunakan untuk memindai kode QR melalui WebRTC / HTML5 Camera Stream API. 

- **Modul GPS perangkat seluler** digunakan untuk memperoleh lintang dan bujur melalui HTML5 Geolocation API. 

- **Proyektor kelas** digunakan untuk menampilkan kode QR dinamis dalam mode layar penuh. 

## **3.1.3 Antarmuka Perangkat Lunak** 

- **Framework backend:** Laravel pada PHP 8.x. 

- **Basis data:** MySQL atau MariaDB. 

- **Layanan eksternal:** Telegram Bot API melalui mekanisme webhook dan permintaan HTTP RESTful. 

- **Pustaka ekspor:** pustaka pembuat lembar sebar untuk berkas CSV dan Excel (.xlsx). 

## **3.1.4 Antarmuka Komunikasi** 

- Seluruh komunikasi antara peramban dan server menggunakan HTTPS dengan sertifikat SSL/TLS yang aktif. 

- Komunikasi dengan Telegram Bot API menggunakan HTTPS. 

- Pertukaran data akademik dengan sistem eksternal dilakukan melalui berkas CSV atau Excel, bukan akses langsung ke basis data SIAKAD/SIAMIK. 

## **3.2 Kebutuhan Fungsional** 

Kebutuhan fungsional dikelompokkan berdasarkan fungsi produk F1 sampai F9 pada Bagian 2.2. Kolom Sumber merujuk ke bagian SRS. Kebutuhan yang merupakan turunan dari kebutuhan lain diberi tanda _(turunan)_ 

### **3.2.1 Modul M1: Autentikasi dan Otorisasi (F1)** 

Modul ini mengatur proses masuk ke sistem dan pembatasan akses berdasarkan peran pengguna. Setiap permintaan ke fitur sistem harus diperiksa terhadap peran pengguna yang sedang aktif, sehingga mahasiswa, dosen, dan administrator hanya dapat mengakses fitur sesuai hak masing-masing. 

Cakupan modul ini mencakup verifikasi kredensial, pembentukan sesi login, dan pemeriksaan hak akses pada setiap permintaan. Modul ini tidak mengatur kebijakan kata sandi yang lebih rinci, pemulihan akun, atau sinkronisasi dengan sistem akun kampus, karena belum termasuk dalam lingkup versi ini. 

Aktor: Semua pengguna (Administrator, Dosen, Mahasiswa). Use case: UC-01 (Login dan kontrol akses). 

Hak akses yang berlaku mengikuti matriks RBAC pada Lampiran B. Kebutuhan fungsional modul ini adalah sebagai berikut. 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-A<br>U-01|Sistem harus memvalidasi kredensial pengguna<br>dan<br>memberikan<br>akses<br>sesuai<br>peran<br>Administrator, Dosen, atau Mahasiswa.|Semua<br>pengguna|Esensial|F1,<br>1.2.1<br>A.6|
|FR-A|Sistem harus menolak akses ke fitur yang tidak|Semua|Esensial|1.2.1<br>A.6|
|U-02|diizinkan bagi peran pengguna dan menampilkan<br>pesan “Akses ditolak”. (ie. cheating lewat url)|pengguna||(RBAC)|



### **3.2.2 Modul M2: Manajemen Data Induk (F2)** 

Modul ini menyediakan data dasar yang dibutuhkan seluruh proses presensi, yaitu data mahasiswa, kelas, ruang, jadwal, serta titik koordinat dan radius geofence tiap ruang. Data dimasukkan melalui impor berkas atau pengelolaan langsung oleh administrator. 

Cakupan modul ini meliputi pengelolaan data induk dan impor berkas CSV atau Excel. Modul ini tidak melakukan sinkronisasi langsung dengan SIAKAD atau SIAMIK karena dibatasi oleh BD-07. Struktur kolom berkas impor dirinci pada Lampiran B. 

Aktor: Administrator. Use case: UC-02 (Kelola data induk dan impor). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-A<br>D-01|Sistem harus mengimpor data mahasiswa, kelas,<br>ruang, dan jadwal dari berkas CSV atau Excel.|Administrator|Esensial|F2, 2.5 (6)|
|FR-A<br>D-02|Sistem harus menampilkan daftar baris yang<br>gagal validasi beserta nomor barisnya, dan tidak<br>menyimpan baris tersebut.|Administrator|Esensial|1.2.1 B.6|
|FR-A<br>D-03|Sistem<br>harus<br>memungkinkan<br>administrator<br>menambah dan mengubah data kelas, ruang, dan<br>jadwal.|Administrator|Esensial|F2|
|FR-A<br>D-04|Sistem<br>harus<br>memungkinkan<br>administrator<br>menghapus data kelas, ruang, atau jadwal yang<br>tidak memiliki sesi aktif.|Administrator|Esensial|F2<br>_(turunan)_|
|FR-A<br>D-05|Sistem harus menyimpan data hasil impor dalam<br>satu transaksi basis data sehingga seluruh data<br>berhasil disimpan atau tidak sama sekali.|Administrator|Esensial|1.2.1 B.3|



Catatan: titik koordinat dan radius geofence per ruang dikelola melalui FR-AD-03 dengan nilai default 25 meter sesuai 2.4 (4). 

### **3.2.3 Modul M3: Sesi Kelas (F3)** 

Modul ini memungkinkan dosen memulai sesi presensi untuk jadwal yang diampunya, menentukan mode perkuliahan, dan menetapkan batas waktu toleransi. Sesi menjadi dasar bagi seluruh validasi presensi. 

Cakupan modul ini meliputi pembukaan sesi dan penetapan parameternya. Modul ini tidak mengatur pembangkitan token QR (M4) maupun validasi presensi mahasiswa (M5). Perilaku mode Daring dan Asinkron mengikuti keputusan pada FR-DS-02. 

Aktor: Dosen, Sistem. Use case: UC-03 (Buka sesi kelas). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-D<br>S-01|Sistem harus memungkinkan dosen membuka sesi<br>perkuliahan untuk jadwal yang diampunya.|Dosen|Esensial|F3|
|FR-D<br>S-02|Sistem harus memungkinkan dosen memilih mode<br>sesi Luring, Daring, atau Asinkron.|Dosen|Esensial|F3|
|FR-D<br>S-03|Sistem harus menyimpan batas waktu toleransi per<br>sesi dan menolak presensi yang masuk setelah<br>batas tersebut.|Dosen,<br>Sistem|Esensial|F3, F7|
|FR-D<br>S-04|Sistem harus membatasi pembukaan sesi hanya<br>untuk dosen yang terdaftar pada jadwal kelas<br>tersebut.|Dosen|Esensial|F1,<br>RBAC<br>_(turunan)_|



### **3.2.4 Modul M4: Dynamic QR (F4)** 

Modul ini menghasilkan kode QR yang berganti secara berkala selama sesi aktif dan menampilkannya dalam mode layar penuh pada proyektor. Dengan rotasi ini, foto kode QR yang dibagikan kepada mahasiswa di luar kelas tidak dapat dipakai setelah masa berlakunya habis. 

Cakupan modul ini meliputi pembangkitan dan rotasi token, penolakan token yang sudah kedaluwarsa, serta tampilan layar penuh pada modul dosen. Mekanisme pembangkitan token di sisi proyektor (TOTP) sedang dikaji dan dapat mengubah FR-QR-01. 

Aktor: Sistem, Dosen. Use case: UC-04 (Tampilkan Dynamic QR), dan UC-05 untuk penolakan token saat pemindaian. 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-Q|Sistem harus membangkitkan token QR baru secara|Sistem|Esensial|F4,<br>2.1|
|R-01|berkala dengan interval 15 sampai 30 detik selama sesi<br>aktif.|||(1)|
|FR-Q|Sistem harus menolak token QR yang telah melewati|Sistem|Esensial|1.2.1 B.3,|
|R-02|masa berlakunya dan menampilkan pesan “Token QR<br>telah kedaluwarsa”.|||F5|
|FR-Q|Sistem harus menampilkan kode QR dalam mode layar|Dosen|Esensial|1.2.1 B.2|
|R-03|penuh pada modul dosen.||||



### **3.2.5 Modul M5: Pemindaian dan Validasi Presensi (F5)** 

Modul ini memastikan presensi hanya tercatat jika mahasiswa memindai token QR yang masih berlaku dan berada dalam radius ruang kelas. Pemeriksaan ganda ini menjadi inti mekanisme dual validation. 

Cakupan modul ini meliputi pemindaian QR melalui kamera peramban, penerimaan koordinat perangkat, perhitungan jarak dengan Formula Haversine, penetapan status Hadir, penolakan presensi di luar radius, pencegahan presensi ganda, dan penyimpanan yang bersifat atomik. Modul ini tidak mengatur pengajuan izin (M6) atau pembangkitan token (M4). 

Aktor: Mahasiswa, Sistem. Use case: UC-05 (Presensi mahasiswa). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-P|Sistem harus mengakses kamera perangkat|Mahasiswa|Esensial|F5,<br>1.2.1|
|R-01|melalui peramban (WebRTC) untuk memindai<br>kode QR tanpa aplikasi tambahan.|||A.4|



|FR-P<br>R-02|Sistem harus meminta dan menerima koordinat<br>lintang serta bujur perangkat melalui HTML5<br>Geolocation API, dan mengirimkannya bersama<br>token QR.|Mahasiswa|Esensial|F5,<br>1.2.1<br>B.1|
|---|---|---|---|---|
|FR-P|Sistem harus menghitung jarak garis lurus antara|Sistem|Esensial|F5,<br>1.2.1|
|R-03|koordinat<br>mahasiswa<br>dan<br>pusat<br>ruang<br>menggunakan Formula Haversine di sisi server.|||B.3|
|FR-P<br>R-04|Sistem harus menetapkan status Hadir hanya jika<br>jarak tidak melebihi radius kelas, yaitu 25 meter.|Sistem|Esensial|F5, 2.1 (2)|
|FR-P<br>R-05|Sistem harus menolak presensi dan menampilkan<br>pesan “Anda berada di luar radius kelas [X]<br>meter” jika jarak melebihi radius.|Sistem|Esensial|1.2.1 B.6|
|FR-P<br>R-06|Sistem harus mencegah satu mahasiswa tercatat<br>hadir lebih dari sekali pada sesi yang sama.|Sistem|Esensial|Tujuan<br>2<br>_(turunan)_|
|FR-P<br>R-07|Sistem harus menjalankan penyimpanan presensi<br>dalam database transaction dan melakukan<br>rollback jika salah satu validasi koordinat, token,<br>atau sesi gagal.|Sistem|Esensial|1.2.1 B.3|
|FR-P<br>R-08|Sistem sebaiknya mendeteksi indikasi lokasi<br>palsu (Fake GPS) pada peramban seluler dan<br>menolak presensi yang terdeteksi.|Sistem|Kondisional|1.2.1 B.5|



**3.2.6 Modul M6: Perizinan dan Sakit (F6)** 

Modul ini memungkinkan mahasiswa mengajukan izin atau sakit untuk sesi tertentu, serta memungkinkan dosen pengampu menyetujui atau menolaknya. Keputusan ini memengaruhi status kehadiran pada rekap. 

Cakupan modul ini meliputi pengajuan, lampiran bukti surat, persetujuan atau penolakan, dan perubahan status kehadiran. Batas waktu pengajuan dan aturan izin setelah Alpha belum ditetapkan dan menunggu keputusan dosen pembimbing atau prodi. 

Aktor: Mahasiswa, Dosen, Sistem. Use case: UC-06 (Ajukan izin atau sakit) dan UC-07 (Setujui atau tolak izin). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-I<br>Z-01|Sistem<br>harus<br>memungkinkan<br>mahasiswa<br>mengajukan izin atau sakit untuk sesi tertentu.|Mahasiswa|Kondisional|F6|
|FR-I<br>Z-02|Sistem<br>sebaiknya<br>memungkinkan<br>mahasiswa<br>melampirkan bukti surat dokter atau keterangan izin<br>pada setiap pengajuan.|Mahasiswa|Kondisional|F6, 2.6|
|FR-I<br>Z-03|Sistem sebaiknya memungkinkan dosen menyetujui<br>atau menolak setiap pengajuan izin beserta waktu<br>dan ID dosen pengambil keputusan.|Dosen|Kondisional|F6|
|FR-I<br>Z-04|Sistem sebaiknya mengubah status kehadiran<br>mahasiswa menjadi Izin atau Sakit sesuai keputusan<br>persetujuan.|Sistem|Kondisional|F6, 2.6|



### **3.2.7 Modul M7: Otomasi dan Notifikasi (F7)** 

Modul ini menjalankan proses otomatis di latar belakang, yaitu penandaan status Alpha saat batas toleransi berakhir, serta mengirimkan informasi kehadiran, perizinan, dan rekap sesi melalui Telegram. 

Cakupan modul ini meliputi Auto-Alpha, notifikasi presensi, notifikasi perubahan status izin, rekap sesi ke dosen, dan pencatatan kegagalan pengiriman. Pengelolaan akun Telegram tidak termasuk, karena diasumsikan sudah tertaut sebagaimana tercantum di 2.5. 

Aktor: Sistem, Mahasiswa, Dosen. Use case: UC-08 (Otomasi Auto-Alpha) dan UC-09 (Kirim notifikasi Telegram). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-<br>OT-0<br>1|Sistem harus menjalankan cronjob yang<br>mengubah status mahasiswa yang belum<br>tercatat hadir menjadi Alpha saat batas<br>toleransi berakhir.|Sistem|Esensial|F7, 1.1 (3)|
|FR-<br>OT-0<br>2|Sistem<br>sebaiknya<br>mengirim<br>notifikasi<br>presensi berhasil ke Telegram mahasiswa<br>melalui Telegram Bot API.|Sistem,<br>Mahasiswa|Kondisional|F7, 2.1 (3)|
|FR-<br>OT-0<br>3|Sistem<br>sebaiknya<br>mengirim<br>notifikasi<br>perubahan status perizinan ke Telegram<br>mahasiswa.|Sistem,<br>Mahasiswa|Kondisional|F7|
|FR-<br>OT-0<br>4|Sistem sebaiknya mengirim rekap sesi kelas<br>yang memuat jumlah Hadir, Izin, Sakit, dan<br>Alpha ke Telegram dosen saat sesi ditutup.|Sistem,<br>Dosen|Kondisional|1.2.1 B.4|



|FR-|Sistem harus mencatat setiap kegagalan|Sistem|Kondisional|2.1 (3), 1.2.1|
|---|---|---|---|---|
|OT-0|pengiriman notifikasi ke log dan tidak boleh|||B.6_(turunan)_|
|5|menggagalkan proses presensi yang sudah<br>tersimpan.||||

Catatan penyimpangan (FR-OT-01): Auto-Alpha dicapai melalui model alpha default, yakni baris presensi mahasiswa terdaftar dibuat dengan status `alpha` saat sesi kelas dibuka, tanpa cronjob penandaan Alpha setelah batas toleransi berakhir. Status hanya berubah menjadi `hadir` (saat presensi QR berhasil sebelum batas toleransi) atau `izin`/`sakit` (saat pengajuan perizinan disetujui dosen).

### **3.2.8 Modul M8: Pelaporan dan Ekspor (F8)** 

Modul ini menyajikan persentase kehadiran per pertemuan dan menyediakan rekap semester dalam format yang dapat diunduh. Rekap ini digunakan dosen dan program studi untuk mengevaluasi kelayakan mahasiswa mengikuti ujian. 

Cakupan modul ini meliputi tampilan persentase kehadiran, ekspor rekap ke format .xlsx dan .csv, serta riwayat presensi pribadi mahasiswa. Nilai akademik seperti tugas, ETS, dan EAS berada di luar lingkup versi ini. 

Aktor: Dosen, Program Studi, Mahasiswa. Use case: UC-10 (Lihat dan ekspor rekap). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-LP|Sistem harus menampilkan persentase kehadiran|Dosen,|Esensial|F8|
|-01|per pertemuan untuk setiap mata kuliah.|Prodi|||
|FR-LP|Sistem harus mengekspor rekap kehadiran|Dosen,|Esensial|F8, 1.1 (5)|
|-02|semester ke format .xlsx dan .csv.|Prodi|||
|FR-LP|Sistem sebaiknya menampilkan riwayat presensi|Mahasiswa|Opsional|1.1<br>(4)|
|-03|pribadi kepada mahasiswa per mata kuliah.|||_(turunan)_|



### **3.2.9 Modul M9: Audit dan Log (F9)** 

Modul ini merekam jejak setiap transaksi presensi dan setiap pengecualian sistem yang tidak tertangani. Jejak ini memungkinkan kejadian ditelusuri ketika terjadi sengketa presensi atau kegagalan sistem. 

Cakupan modul ini meliputi pencatatan transaksi presensi dan pencatatan pengecualian sistem. Pencatatan perubahan data induk dan koreksi status manual oleh dosen belum termasuk dalam kebutuhan fungsional versi ini dan perlu ditetapkan. 

Aktor: Sistem, Administrator. Use case: UC-11 (Pencatatan audit dan log). 

|**ID**|**Kebutuhan**|**Aktor**|**Prioritas**|**Sumber**|
|---|---|---|---|---|
|FR-L|Sistem harus mencatat setiap transaksi presensi beserta|Sistem|Esensial|F9, 1.2.1|
|G-01|waktu, ID pengguna, koordinat, akurasi GPS, alamat IP,<br>dan User-Agent.|||B.5|
|FR-L|Sistem harus mencatat setiap pengecualian sistem yang|Sistem|Esensial|1.2.1 B.6|
|G-02|tidak tertangani ke berkas log aplikasi.||||



## **3.3 Kebutuhan Kinerja** 

Bagian ini menetapkan batas waktu respons dan perilaku sistem saat beban tinggi, sehingga pengujian kinerja memiliki acuan yang terukur. 

Respons sistem untuk setiap permintaan tidak boleh melebihi 5 detik. Proses yang membutuhkan waktu lebih lama wajib menampilkan indikator progres dan selesai dalam batas 30 detik pada beban puncak. Waktu dari pencatatan presensi hingga notifikasi Telegram dikirim sebaiknya tidak melebihi 5 detik. 

- **KK-01:** Waktu respons sistem harus tidak melebihi 5 detik untuk setiap permintaan. 

- **KK-02:** Untuk proses yang melebihi 5 detik, sistem harus menampilkan bilah progres dan menyelesaikan proses dalam batas 30 detik pada beban puncak. 

- **KK-03:** Waktu dari pencatatan presensi sampai notifikasi Telegram dikirim sebaiknya tidak melebihi 5 detik. _(Turunan dari FR-OT-02, perlu dikonfirmasi.)_ 

## **3.4 Batasan Desain** 

Bagian ini memuat keputusan teknologi dan kebijakan yang telah ditetapkan dan tidak dapat diubah oleh pengembang. 

- **BD-01:** Backend harus menggunakan PHP 8.x dengan Laravel Framework. 

- **BD-02:** Basis data harus menggunakan MySQL atau MariaDB. 

- **BD-03:** Server produksi harus berjalan pada Ubuntu Server LTS dengan Nginx atau Apache. 

- **BD-04:** Akses ke basis data harus menggunakan Prepared Statements atau ORM untuk mencegah injeksi SQL. 

- **BD-05:** Hak akses harus diimplementasikan dengan Role-Based Access Control untuk tiga peran: Administrator, Dosen, dan Mahasiswa. 

- **BD-06:** Radius validasi kelas harus bernilai 25 meter secara default dan dapat disesuaikan per ruang setelah uji lapangan. 

- **BD-07:** Sistem tidak memiliki akses langsung ke basis data SIAKAD/SIAMIK, sehingga pertukaran data harus melalui berkas terstruktur. 

## **3.5 Atribut Kualitas Perangkat Lunak** 

Bagian ini menetapkan kualitas yang harus dimiliki sistem selain fungsinya. 

## **3.5.1 Keamanan** 

- **KS-01:** Seluruh komunikasi harus menggunakan HTTPS. Akses kamera dan GPS pada peramban seluler tidak diizinkan tanpa HTTPS. 

- **KS-02:** Token QR harus dibangkitkan secara acak dan berbasis waktu sehingga tangkapan layar tidak dapat digunakan setelah masa berlakunya habis. 

- **KS-03:** Data sensitif seperti kata sandi harus disimpan dalam bentuk hash. 

## **3.5.2 Keandalan dan Integritas** 

- **KA-01:** Sistem harus mencatat setiap presensi secara utuh atau tidak mencatatnya sama sekali. Tidak boleh ada catatan presensi yang tersimpan tanpa hasil validasi koordinat, jarak, token, dan sesi yang lengkap. 

- **KA-02:** Kegagalan layanan Telegram tidak boleh menyebabkan kehilangan data presensi. 

## **3.5.3 Ketersediaan** 

- **KV-01:** Target ketersediaan sistem selama jam perkuliahan harus ditetapkan. _[TBD: nilai persentase belum ditetapkan di SRS.]_ 

## **3.5.4 Usabilitas** 

- **KU-01:** Pesan kesalahan pada antarmuka harus informatif dan seragam. 

- **KU-02:** Antarmuka harus responsif pada ukuran layar ponsel dan desktop. 

- **KU-03:** Pengguna baru harus dapat menyelesaikan presensi pertama tanpa bantuan setelah membaca panduan singkat. _[TBD: metode dan target pengukuran perlu ditetapkan.]_ 

## **3.5.5 Auditabilitas** 

- **KAU-01:** Setiap transaksi presensi harus dapat ditelusuri melalui log audit sesuai FR-LG-01. 

## **3.5.6 Pemeliharaan dan Portabilitas** 

- **KP-01:** Konfigurasi koneksi dan parameter sistem, seperti interval QR dan radius default, harus disimpan dalam berkas konfigurasi sehingga tidak perlu mengubah kode. 

- **KP-02:** Sistem harus berjalan pada Google Chrome dan Apple Safari versi mutakhir. 

## **3.6 Kebutuhan Lain** 

Bagian ini memuat kebutuhan yang tidak termasuk kategori di atas. 

- **KL-01:** Sistem harus menyediakan Buku Panduan Pengguna dalam format PDF yang mencakup panduan untuk Dosen dan Mahasiswa. 

- **KL-02:** Sistem harus melewati tahap User Acceptance Test (UAT), yang terdiri atas unit test dan integration test, sebelum deployment. 

- **KL-03:** Persentase kehadiran minimum yang digunakan untuk evaluasi harus mengikuti peraturan akademik universitas _[sebutkan nomor peraturan]_ . 

