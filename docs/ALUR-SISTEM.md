# Panduan Alur Sistem GeoTour (WebGIS & DSS Perencanaan Destinasi)

Dokumen ini ditulis untuk pemula. Bacalah berurutan: gambaran besar, peran pengguna, alur kerja utama, lalu struktur database. Semua diagram ditulis dengan [Mermaid](https://mermaid.js.org/) sehingga langsung tampil sebagai gambar di GitHub.

## 1. Aplikasi ini untuk apa?

GeoTour adalah aplikasi **WebGIS dan Sistem Pendukung Keputusan (DSS)** untuk perencanaan ruang destinasi wisata. Intinya ada empat langkah yang saling menyambung:

1. **Data**: destinasi dan fitur spasialnya (jalan akses, fasilitas, kawasan konservasi) dalam format GeoJSON, ditambah data kunjungan dan kamera CCTV.
2. **Analisis**: menghitung kesesuaian lahan dengan metode **AHP Weighted Overlay**, jarak ke jalan, jarak ke kawasan konservasi, dan daya dukung pengunjung.
3. **Perencanaan dan keputusan**: pengelola menyusun rencana, lalu pengambil keputusan menyetujui, mengembalikan, atau menolaknya.
4. **Monitoring**: rencana yang disetujui dipantau dan dievaluasi.

## 2. Teknologi yang dipakai

| Lapisan | Teknologi | Fungsinya |
|---|---|---|
| Backend | Laravel (PHP) | Routing, logika bisnis, autentikasi |
| Tampilan | Blade + Tailwind CSS | Halaman HTML |
| Peta | Leaflet + GeoJSON | Menampilkan fitur spasial di peta |
| Logika analisis | `app/Services/*` | AHP, analisis spasial, DSS, monitoring |
| CCTV | Snapshot, HLS, YouTube Live | Pantauan visual kondisi destinasi |
| Database | MySQL/MariaDB atau SQLite | Menyimpan semua data |

## 3. Gambaran besar arsitektur

```mermaid
flowchart LR
    U["Pengguna<br/>(browser)"] -->|"HTTP request"| R["routes/web.php"]
    R --> MW{"Middleware<br/>auth & role"}
    MW --> C["Controller<br/>Destination, WebGis, Analysis,<br/>Plan, Monitoring, Cctv, Report, Admin"]
    C --> S["Service<br/>SpatialAnalysisService, AhpCalculator,<br/>DssPlanService, MonitoringService,<br/>CctvFeedService, AuditLogger"]
    S <--> M["Model Eloquent"]
    C <--> M
    M <--> DB[("Database")]
    C --> V["View Blade + Leaflet"]
    V --> U
    S -->|"ambil snapshot / stream"| CAM["Sumber CCTV<br/>(URL kamera, YouTube Live)"]
```

Prinsipnya: **Controller** menerima request dan memeriksa input, sedangkan perhitungan yang rumit ditaruh di **Service** agar mudah dibaca dan diuji. Setiap perubahan penting dicatat oleh `AuditLogger` ke tabel `audit_logs`.

## 4. Peran pengguna dan hak aksesnya

Semua halaman wajib login. Peran didefinisikan di `app/Models/Role.php`.

```mermaid
flowchart TB
    ALL["Semua peran"] --> X["Dashboard, WebGIS, daftar destinasi,<br/>hasil analisis, rencana, monitoring,<br/>laporan + ekspor CSV, profil"]

    ADM["administrator"] --> A1["Kelola pengguna, pengaturan, audit log"]
    ADM --> A2["Tambah/ubah destinasi, fitur spasial,<br/>data kunjungan, kamera CCTV"]

    SPA["spatial_analyst"] --> B1["Tambah/ubah destinasi & fitur spasial"]
    SPA --> B2["Menjalankan analisis AHP"]
    SPA --> B3["Input data monitoring"]

    DM["destination_manager"] --> C1["Tambah/ubah destinasi & fitur spasial"]
    DM --> C2["Menyusun rencana & aksi,<br/>lalu mengajukan rencana"]
    DM --> C3["Input data monitoring"]

    DMK["decision_maker"] --> D1["Memberi keputusan:<br/>setujui / kembalikan / tolak"]
```

## 5. Alur utama

### 5a. Alur kerja dari data sampai monitoring

```mermaid
flowchart LR
    A["1. Input data<br/>destinasi + fitur GeoJSON<br/>+ data kunjungan"] --> B["2. Validasi fitur<br/>(GeoJsonValidator)"]
    B --> C["3. Analisis AHP<br/>oleh spatial_analyst"]
    C --> D["4. Susun rencana<br/>oleh destination_manager"]
    D --> E["5. Ajukan rencana"]
    E --> F{"6. Keputusan<br/>decision_maker"}
    F -->|"approve"| G["Rencana disetujui"]
    F -->|"return"| D
    F -->|"reject"| H["Rencana ditolak"]
    G --> I["7. Monitoring & evaluasi"]
```

### 5b. Apa yang terjadi saat analisis dijalankan?

```mermaid
flowchart TD
    S["Analis klik 'Jalankan analisis'"] --> V{"Destinasi punya<br/>fitur spasial yang valid?"}
    V -->|"Tidak"| E1["Ditolak dengan pesan error"]
    V -->|"Ya"| P{"Ada matriks<br/>perbandingan berpasangan?"}
    P -->|"Ya"| CR{"Consistency Ratio<br/>CR ≤ 0.10?"}
    CR -->|"Tidak"| E2["Ditolak: matriks tidak konsisten"]
    CR -->|"Ya"| W["Bobot kriteria dari AHP"]
    P -->|"Tidak"| N["Bobot default dinormalisasi"]
    W --> CALC
    N --> CALC["Untuk setiap fitur:<br/>hitung jarak ke jalan akses,<br/>jarak ke kawasan konservasi,<br/>daya dukung pengunjung"]
    CALC --> SC["Skor tertimbang per fitur"]
    SC --> SAVE["Simpan ke analysis_runs,<br/>analysis_criteria, analysis_scores,<br/>analysis_results"]
```

### 5c. Status sebuah rencana

```mermaid
stateDiagram-v2
    [*] --> draft: rencana dibuat
    draft --> submitted: diajukan oleh destination_manager
    submitted --> approved: decision_maker setuju
    submitted --> rejected: decision_maker tolak
    submitted --> returned: dikembalikan untuk revisi
    returned --> draft: versi baru dibuat dari rencana lama
    approved --> [*]
    rejected --> [*]
```

Aturan penting di `DssPlanService`: rencana yang sudah diajukan **dikunci** dan tidak bisa diubah, dan fitur di **kawasan konservasi/terlarang** tidak boleh diberi aksi pengembangan tanpa pembatasan.

## 6. Struktur database (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "dimiliki"
    USERS ||--o{ AUDIT_LOGS : "mencatat"
    DESTINATIONS ||--o{ SPATIAL_FEATURES : "punya"
    DESTINATIONS ||--o{ VISIT_OBSERVATIONS : "punya"
    DESTINATIONS ||--o{ DESTINATION_CAMERAS : "dipantau"
    DESTINATIONS ||--o{ ANALYSIS_RUNS : "dianalisis"
    ANALYSIS_RUNS ||--o{ ANALYSIS_CRITERIA : "memakai"
    ANALYSIS_RUNS ||--o{ ANALYSIS_SCORES : "menghasilkan"
    ANALYSIS_RUNS ||--o{ ANALYSIS_RESULTS : "menghasilkan"
    ANALYSIS_CRITERIA ||--o{ ANALYSIS_SCORES : "dinilai"
    SPATIAL_FEATURES ||--o{ ANALYSIS_RESULTS : "dinilai"
    DESTINATIONS ||--o{ SPATIAL_PLANS : "direncanakan"
    ANALYSIS_RUNS |o--o{ SPATIAL_PLANS : "dasar"
    SPATIAL_PLANS ||--o{ PLAN_ACTIONS : "berisi"
    SPATIAL_PLANS ||--o{ DECISIONS : "diputuskan"
    SPATIAL_PLANS ||--o{ MONITORING_RECORDS : "dipantau"
    USERS ||--o{ NOTIFICATION_READS : "membaca"

    DESTINATIONS {
        string name
        string type
        string status
        bool is_simulation
    }
    SPATIAL_FEATURES {
        int destination_id FK
        string feature_type "mis. access_road"
        json geometry_json "GeoJSON"
        string validation_status
        string restriction_status
    }
    ANALYSIS_RUNS {
        int destination_id FK
        int created_by FK
        string method "ahp_weighted_overlay"
        json parameters_json
        string status
    }
    SPATIAL_PLANS {
        int destination_id FK
        int analysis_run_id FK
        int parent_plan_id FK "versi sebelumnya"
        string status "draft, submitted, approved, rejected, returned"
    }
    DECISIONS {
        int spatial_plan_id FK
        int decided_by FK
        string outcome "approve, return, reject"
    }
```

## 7. Di mana mencari kodenya?

| Kalau ingin mengubah... | Buka file ini |
|---|---|
| Alamat URL dan siapa yang boleh mengakses | `routes/web.php` |
| Daftar peran | `app/Models/Role.php` |
| Perhitungan AHP dan Consistency Ratio | `app/Services/AhpCalculator.php` |
| Analisis spasial (jarak, daya dukung, skor) | `app/Services/SpatialAnalysisService.php` |
| Aturan rencana, pengajuan, keputusan | `app/Services/DssPlanService.php` |
| CCTV | `app/Services/CctvFeedService.php`, `app/Http/Controllers/CctvController.php` |
| Peta WebGIS | `app/Http/Controllers/WebGisController.php`, `resources/views/` |
| Struktur tabel | `database/migrations/` |

Desain sistem versi draw.io ada di [`docs/GeoTour_System_Design.drawio`](./GeoTour_System_Design.drawio). Buka di [app.diagrams.net](https://app.diagrams.net).

## 8. Menjalankan di komputer sendiri

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```
