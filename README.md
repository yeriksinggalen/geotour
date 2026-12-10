<p align="center">
  <img src="docs/banner.svg" alt="GeoTour" width="100%">
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="Leaflet" src="https://img.shields.io/badge/Leaflet-WebGIS-199900?style=for-the-badge&logo=leaflet&logoColor=white">
  <img alt="Lisensi" src="https://img.shields.io/badge/Lisensi-MIT-16A34A?style=for-the-badge">
    <img alt="Studi Kasus" src="https://img.shields.io/badge/Studi%20Kasus-BUKU%20SIM-0F766E?style=for-the-badge&logo=bookstack&logoColor=white">
</p>

<p align="center">
  <b>WebGIS dan Sistem Pendukung Keputusan (DSS) untuk perencanaan tata ruang destinasi wisata dengan analisis AHP, alur persetujuan, dan monitoring.</b>
</p>

<p align="center">
  <a href="docs/ALUR-SISTEM.md">📘 Panduan Alur Sistem</a> ·
  <a href="#-fitur-utama">✨ Fitur</a> ·
  <a href="#️-tampilan-aplikasi">🖼️ Tampilan</a> ·
  <a href="#-menjalankan-secara-lokal">🚀 Instalasi</a> ·
  <a href="#-sitasi">📚 Sitasi</a>
</p>

---

## 📖 Tentang

**GeoTour** menghubungkan data spasial dengan pengambilan keputusan. Fitur spasial destinasi (jalan akses, fasilitas, kawasan konservasi) disimpan sebagai **GeoJSON** dan ditampilkan di **peta WebGIS**. Analis menjalankan **AHP Weighted Overlay** untuk menilai kesesuaian lahan dan daya dukung. Pengelola lalu menyusun **rencana tata ruang** yang harus disetujui pengambil keputusan, dan rencana yang disetujui dipantau lewat modul **monitoring & evaluasi**.

> [!TIP]
> **Baru belajar?** Mulailah dari [**Panduan Alur Sistem**](docs/ALUR-SISTEM.md). Panduan ini menjelaskan arsitektur, peran pengguna, alur proses, dan struktur database lewat diagram yang mudah diikuti.

## ✨ Fitur Utama

- **WebGIS interaktif**: peta tematik fitur spasial dengan filter destinasi, tipe, dan mode tampilan
- **Analisis AHP**: matriks perbandingan berpasangan dengan cek Consistency Ratio (CR ≤ 0,10)
- **Analisis spasial**: jarak ke jalan akses, jarak ke kawasan konservasi, dan daya dukung pengunjung
- **Rencana & persetujuan**: draft, ajukan, lalu setujui/kembalikan/tolak, lengkap dengan versi rencana
- **Kepatuhan konservasi**: aksi pengembangan di zona terlarang otomatis ditolak
- **CCTV destinasi**: snapshot, stream HLS, dan YouTube Live
- **Laporan & audit**: ekspor CSV, notifikasi, dan audit log setiap perubahan penting

## 👥 Peran Pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| `administrator` | Kelola pengguna, pengaturan, audit log, dan data destinasi |
| `spatial_analyst` | Mengelola fitur spasial, menjalankan analisis AHP, input monitoring |
| `destination_manager` | Menyusun dan mengajukan rencana, input monitoring |
| `decision_maker` | Memberi keputusan: setujui, kembalikan, atau tolak rencana |

## 🖼️ Tampilan Aplikasi

<table>
<tr><td width="50%" align="center"><img src="docs/screenshots/02_dashboard.jpg" alt="Dashboard administrator"><br><sub><b>Dashboard administrator</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/03_webgis.jpg" alt="Peta WebGIS"><br><sub><b>Peta WebGIS</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/04_analisis_ahp.jpg" alt="Hasil analisis AHP"><br><sub><b>Hasil analisis AHP</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/05_rencana.jpg" alt="Rencana tata ruang & keputusan"><br><sub><b>Rencana tata ruang & keputusan</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/06_monitoring.jpg" alt="Monitoring & evaluasi"><br><sub><b>Monitoring & evaluasi</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/01_login.jpg" alt="Halaman masuk"><br><sub><b>Halaman masuk</b></sub></td></tr>
</table>



## 🧭 Gambaran Arsitektur

```mermaid
flowchart LR
    A["Data destinasi<br/>+ fitur GeoJSON"] --> B["Analisis AHP<br/>(spatial_analyst)"]
    B --> C["Rencana tata ruang<br/>(destination_manager)"]
    C --> D{"Keputusan<br/>(decision_maker)"}
    D -->|"setuju"| E["Monitoring & evaluasi"]
    D -->|"kembalikan"| C
    A --> W["Peta WebGIS"]
```

Penjelasan lengkap setiap alur, beserta diagram status dan ERD, ada di [**docs/ALUR-SISTEM.md**](docs/ALUR-SISTEM.md).

## 🛠️ Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Tampilan | Blade, Tailwind CSS 4 |
| Peta | Leaflet + GeoJSON |
| Logika domain | `AhpCalculator`, `SpatialAnalysisService`, `DssPlanService`, `MonitoringService` |
| Database | MySQL/MariaDB atau SQLite |

## 🚀 Menjalankan Secara Lokal

**Prasyarat:** PHP 8.3+, Composer 2, Node.js 20 atau lebih baru, dan MySQL/MariaDB (misalnya lewat XAMPP). SQLite juga bisa dipakai untuk mencoba.

```bash
git clone https://github.com/yeriksinggalen/geotour.git
cd geotour
composer install
npm install
cp .env.example .env          # sesuaikan koneksi database
php artisan key:generate
php artisan migrate --seed    # membuat tabel dan data contoh
php artisan storage:link
npm run build
php artisan serve             # buka http://127.0.0.1:8000
```


**Akun demo** (dibuat oleh seeder, hanya untuk komputer lokal):

| Peran | Login | Kata sandi |
|---|---|---|
| Administrator | `admin@geotour.test` | `password` |
| Analis spasial | `analyst@geotour.test` | `password` |
| Pengelola destinasi | `manager@geotour.test` | `password` |
| Pengambil keputusan | `maker@geotour.test` | `password` |

## 📁 Struktur Proyek

```
app/
├── Http/Controllers/   # logika halaman
├── Models/             # model Eloquent (tabel database)
├── Services/           # AHP, analisis spasial, DSS, CCTV
routes/web.php           # daftar URL
database/
├── migrations/         # struktur tabel
└── seeders/            # data contoh
resources/views/        # tampilan Blade
docs/
├── ALUR-SISTEM.md      # panduan alur sistem untuk pemula
├── screenshots/        # tangkapan layar aplikasi
├── GeoTour_System_Design.drawio
└── banner.svg
```

## 📚 Sitasi

Repositori ini dipakai sebagai studi kasus dalam buku **Sistem Informasi Manajemen (BUKU SIM)**. Jika Anda merujuknya, gunakan format berikut:

```text
Yerik Afrianto Singgalen. (2026). GeoTour: WebGIS dan Sistem Pendukung Keputusan Perencanaan Ruang Destinasi Wisata [Perangkat lunak]. GitHub. https://github.com/yeriksinggalen/geotour
```

## ⚖️ Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE). Anda bebas memakai, memodifikasi, dan membagikan kode ini, termasuk untuk pembelajaran, asalkan mencantumkan nama pengembang dan menyertakan teks lisensi.

## 👤 Pengembang

**Yerik Afrianto Singgalen**. Karya inovasi sistem informasi pariwisata.

Lihat juga karya lain dalam seri ini: [NusantaraXR](https://github.com/yeriksinggalen/ar-vr) · [TourCom](https://github.com/yeriksinggalen/tourcom) · [TourDev](https://github.com/yeriksinggalen/tourdev) · [TourLink](https://github.com/yeriksinggalen/tourlink) · [Tourism360](https://github.com/yeriksinggalen/tourism360) · [UrbanCap](https://github.com/yeriksinggalen/urbancap)

---

<p align="center"><sub>Dibuat dengan Laravel · Dokumentasi alur sistem ada di <a href="docs/ALUR-SISTEM.md">docs/ALUR-SISTEM.md</a></sub></p>
