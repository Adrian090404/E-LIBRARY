# Dokumen Perancangan Antarmuka & Sistem (UI/UX Specification)
## Proyek: Portal E-Library "LibroDigital"
**Versi:** 1.0.0-LTS  
**Status:** Disetujui / Desain Final  
**Platform Target:** Web Desktop (Resolusi Dasar: 1440x900px, Responsif)  
**Tema & Visual Language:** Dark-Mode Glassmorphism (LibroDigital Glassmorphism System)

---

## 1. Pendahuluan & Ringkasan Eksekutif

### 1.1 Latar Belakang
**LibroDigital** adalah platform sistem otomasi dan repositori perpustakaan digital terintegrasi (*E-Library & Knowledge Sanctuary*). Sistem ini dirancang untuk memfasilitasi kebutuhan sivitas akademika, peneliti, dan pustakawan dalam mengelola inventaris buku elektronik, mengaudit aliran sirkulasi pinjam-kembali secara real-time, serta menyediakan akses baca digital dengan standar enkripsi tinggi.

### 1.2 Tujuan Dokumen Perancangan
Dokumen ini berfungsi sebagai cetak biru teknis bagi tim pengembang frontend, backend engineer, dan UI/UX designer untuk merealisasikan seluruh modul antarmuka yang telah dibangun, meliputi:
- Spesifikasi arsitektur informasi & hierarki navigasi.
- Desain sistem, palet warna, tipografi, serta aturan efek Glassmorphism.
- Bedah komponen antarmuka per modul layar (Login, Dashboard Utama, Katalog Master Buku, Form Input E-Book, dan Laporan Sirkulasi).
- Model data transaksi dan status antarmuka (*states*).

---

## 2. Fondasi Desain Sistem & Panduan Estetika (Design System)

Sistem menggunakan tema **LibroDigital Glassmorphism System** berbasis dark mode dengan aksen gradien neon elektrik (Cyan & Violet/Indigo).

### 2.1 Palet Warna (Color Tokens)

| Token Warna | Nilai HEX / RGBA | Kegunaan / Penempatan |
| :--- | :--- | :--- |
| **Deep Canvas Background** | `#0b1326` | Latar belakang dasar halaman |
| **Lowest Container Base** | `#060e20` | Area terdalam sidebar / background card dasar |
| **Primary Accent (Cyan)** | `#06b6d4` / `#22d3ee` | Status aktif navigasi, tombol primer, pendaran fokus |
| **Secondary Accent (Violet/Indigo)** | `#6366f1` / `#818cf8` | Aksen gradien sekunder, chart tren, tombol simpan |
| **Purple/Lilac Accent** | `#c084fc` | Aksen visual kartu, tag data, highlight grafis |
| **Surface Translucent (Frosted)** | `rgba(255, 255, 255, 0.05)` s/d `rgba(255, 255, 255, 0.12)` | Latar belakang panel kaca (Glassmorphic Cards) |
| **Subtle Glass Border** | `1px solid rgba(255, 255, 255, 0.15)` s/d `rgba(255, 255, 255, 0.25)` | Garis batas komponen kaca |
| **Text High Contrast** | `#ffffff` / `#f8fafc` | Heading utama, judul kartu, angka KPI |
| **Text Secondary / Muted** | `#94a3b8` / `rgba(255, 255, 255, 0.65)` | Subtitle, label form, keterangan metadata |
| **Semantic Success** | `#10b981` / `#34d399` | Status *Selesai / Aktif Dibaca*, indikator sistem online |
| **Semantic Warning** | `#f59e0b` / `#fbbf24` | Status *Mendekati Jatuh Tempo*, aksi edit |
| **Semantic Danger / Error** | `#ef4444` / `#f87171` | Status *Terlambat*, validasi error input ISBN |

### 2.2 Efek Glassmorphism (CSS Specifications)
Semua kontainer utama wajib mengimplementasikan struktur visual berikut:
```css
/* Spesifikasi Standar Kartu Glassmorphism */
.glass-card {
  background: rgba(19, 27, 46, 0.65);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 16px;
  box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
}

/* Glassmorphism Interaktif / Hover State */
.glass-card-hover:hover {
  background: rgba(255, 255, 255, 0.08);
  border-color: rgba(34, 211, 238, 0.4);
  box-shadow: 0 10px 40px -10px rgba(6, 182, 212, 0.25);
  transition: all 0.25s ease-in-out;
}
```

### 2.3 Tipografi & Tatanan Teks
- **Font Family:** `Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`
- **Headings (H1 - H3):** Font Weight 700 - 800, letter-spacing `-0.02em`.
- **KPI Metrics:** Font Weight 800, ukuran 32px - 44px dengan teks kontras tinggi.
- **Body & Data Table:** Font Weight 400 - 500, ukuran 13px - 14px, line-height 1.5.

---

## 3. Arsitektur Informasi & Alur Pengguna (User Flow)

```
[ Pengguna Publik / Admin ]
           │
           ▼
┌──────────────────────────────────────┐
│  Halaman 1: Autentikasi / Login      │
│  - Masuk NIP Admin / Akun Mahasiswa  │
│  - SSO EduID / Kemendikbud           │
└──────────────────┬───────────────────┘
                   │ Berhasil Login
                   ▼
┌──────────────────────────────────────┐
│  Halaman 2: Dashboard E-Library      │
│  - 4 Kartu KPI Ringkasan             │
│  - Grafik Kategori & Tren Peminjaman │
│  - Log Aktivitas Pembaca Terkini     │
└──────────┬───────────────┬───────────┘
           │               │
     ┌─────┴──────┐  ┌─────┴──────────────────┐
     ▼            │  ▼                        ▼
┌──────────────┐  │ ┌──────────────────────┐ ┌───────────────────────┐
│ Halaman 3:   │  │ │ Halaman 4:           │ │ Halaman 5:            │
│ Katalog Buku │──┘ │ Form Tambah E-Book   │ │ Laporan Sirkulasi     │
│ (Master Data)│    │ (Ingestion Metadata) │ │ (Audit & Siap Cetak)  │
└──────────────┘    └──────────────────────┘ └───────────────────────┘
```

### 3.1 Diagram ER-D (Entity Relationship Diagram)
```mermaid
erDiagram
    PETUGAS_LIBRARIAN {
        int id_petugas PK
        string nip UK
        string nama_petugas
        string email
        string password_hash
        string role
    }

    PATRON_ANGGOTA {
        int id_anggota PK
        string nim_nip UK
        string nama_lengkap
        string email
        string status_aktif
    }

    KATEGORI_BUKU {
        int id_kategori PK
        string nama_kategori
        string kode_kategori
    }

    BUKU_EBOOK {
        int id_buku PK
        string isbn UK
        string judul_buku
        string pengarang
        string penerbit
        int tahun_terbit
        string format_file
        string file_path
        string cover_path
        int id_kategori FK
    }

    TRANSAKSI_SIRKULASI {
        int id_transaksi PK
        string id_pinjam UK
        int id_anggota FK
        int id_buku FK
        date tgl_pinjam
        date tgl_tenggat
        date tgl_kembali
        string status_transaksi
        decimal denda
    }

    PETUGAS_LIBRARIAN ||--o{ TRANSAKSI_SIRKULASI : "memproses"
    PATRON_ANGGOTA ||--o{ TRANSAKSI_SIRKULASI : "melakukan"
    KATEGORI_BUKU ||--o{ BUKU_EBOOK : "mengkategorikan"
    BUKU_EBOOK ||--o{ TRANSAKSI_SIRKULASI : "dipinjam"
```

---

## 4. Perancangan Halaman & Spesifikasi Modul

### 4.1 Modul 1: Masuk Portal LibroDigital (Login & SSO)
* **Tipe Shell:** `web_standard` (Top Navigation Bar minimalis + Card Tengah + Footer legalitas).
* **Komponen Utama:**
  1. **Header:** Logo resmi *LibroDigital*, status jaringan (*Systems Operational* dengan badge hijau), link bantuan vault, dan tombol *Sign In*.
  2. **Split Card Glassmorphism:**
     - **Sisi Kiri (Branding & Status):**
       - Judul: *"Akses Terpadu Digital Sanctuary"*.
       - Fitur keamanan: *120.000+ Koleksi Master Terverifikasi*, *Enkripsi Sesi TLS 256-Bit*, *Federasi Kampus & EduID SSO*.
       - Badge versi node: `Node Inti Jakarta-1 Aktif v2.4.8-LTS`.
     - **Sisi Kanan (Form Input Otentikasi):**
       - Role Selector Pill: `Pustakawan / Admin` (Aktif bercahaya cyan) vs `Sivitas Mahasiswa`.
       - Field NIP/ID Pustakawan dengan format hint `Format: NIP.992.01`.
       - Field Kata Sandi dengan toggle Show/Hide Password.
       - Checkbox sesi aman & link *Lupa Kata Sandi*.
       - Tombol Primer: *"Otorisasi & Masuk Dashboard"* (Gradien Cyan-to-Violet dengan icon arrow).
       - Opsi sekunder: Tombol *"Autentikasi SSO EduID / Kemendikbud"*.
  3. **Footer:** Copyright & tautan kepatuhan enkripsi dan telemetry.

---

### 4.2 Modul 2: Dashboard E-Library Utama
* **Tipe Shell:** `web_dashboard` (Sidebar Kiri Persisten + Top Header Bar + Content Area).
* **Komponen Utama:**
  1. **Sidebar Navigasi:**
     - Logo *LibroDigital* bercahaya di header sidebar.
     - Navigasi menu: `Dashboard` [Aktif], `Master Buku`, `Form Buku`, `Laporan`.
     - Mini Card Profil Admin (*Pustakawan...*, status online, tombol pengaturan dan logout).
  2. **Top Header Bar:**
     - Global Search Input dengan pintasan keyboard.
     - Widget tanggal sistem (`Jumat, 18 Sep 2026`).
     - Lonceng notifikasi dengan badge unread.
     - CTA Action: Tombol `Unduh Laporan` dan tombol primer `+ Entri Peminjaman`.
  3. **Row KPI Summary (4 Kartu Frosted Glass):**
     - **Total Koleksi E-Book:** Nilai `120`, label perubahan `+8 Judul bulan ini`.
     - **Anggota Aktif:** Nilai `45`, label kenaikan `+5% pengguna minggu ini`.
     - **Sedang Dipinjam:** Nilai `18`, badge peringatan `4 Buku jatuh tempo lusa`.
     - **Dibaca Hari Ini:** Nilai `32`, tren positif `+18% dibanding kemarin`.
  4. **Panel Visualisasi Data (Dua Kolom Kaca):**
     - **Kiri (Bar Chart):** Distribusi peminjaman kategori (Teknologi 33%, Bisnis 27%, Sains 22%, Fiksi 18%) dengan tab filter *Bulan Ini / Tahun Ini*.
     - **Kanan (Area / Line Chart):** Kurva tren peminjaman 7 hari terakhir (Puncak: Sabtu 50 sesi, Total 184 sesi, rata-rata 26.2 peminjaman/hari).
  5. **Tabel Aktivitas Peminjaman Terkini:**
     - Menampilkan identitas peminjam (Avatar, Nama, NIM/NIP), Cover & Judul Buku, Waktu Aktivitas, Tanggal Jatuh Tempo, dan Status pill (`Aktif Dibaca`, `Dipinjam`, `Mendekati Tempo`).

---

### 4.3 Modul 3: Katalog Master Buku (Manajemen Koleksi)
* **Tipe Shell:** `web_dashboard` (Navigasi aktif: `Master Buku`).
* **Komponen Utama:**
  1. **Header Halaman:**
     - Breadcrumb: `Repositori Utama`.
     - Judul: *"Manajemen Koleksi Buku"*.
     - Tombol Primer: `+ Tambah Buku Baru` (mengarahkan ke Form Ingestion).
  2. **Statistik Repositori Cepat:**
     - Total Koleksi: `120 Buku`.
     - Format Digital: `PDF & EPUB`.
     - Peminjaman Aktif: `84 Siswa`.
     - Kapasitas Penyimpanan: `14.8 GB / 50 GB`.
  3. **Toolbar Filter & Search:**
     - Search box dengan shortcut keyboard `ESC`.
     - Kategori Pills: `Semua (120)`, `Teknologi (42)`, `Sains (28)`, `Bisnis (25)`, `Fiksi (15)`, `Edukasi (10)`.
     - Dropdown sortir: `Urutkan: Terbaru`.
  4. **Tabel Master Data:**
     - **Kolom:** `NO`, `COVER` (thumbnail rasio 3:4 rounded), `JUDUL E-BOOK & ISBN`, `KATEGORI` (badge pendar cyan/violet), `PENGARANG`, `TAHUN`, `FORMAT` (badge merah PDF atau ungu EPUB), `AKSI` (tombol preview/read).
     - **Paginasi Glass:** Navigasi nomor halaman (`1, 2, 3 ... 12`) dan tombol *Sebelumnya / Selanjutnya*.

---

### 4.4 Modul 4: Form Tambah Koleksi E-Book (Ingestion Form)
* **Tipe Shell:** `web_dashboard` (Navigasi aktif: `Form Buku`).
* **Komponen Utama:**
  1. **Header Form & Keamanan:**
     - Badge modul: `Repository Ingestion`.
     - Indikator keamanan: `Enkripsi TLS 256-bit` & status auto-save `Draft Disimpan Otomatis`.
     - Info format: Versi format PDF/ePub 3.2.
  2. **Layout Dua Kolom Interaktif:**
     - **Kolom Kiri (Berkas & Visual Sampul):**
       - Zona Drag-and-Drop unggah berkas PDF e-book (maksimal 5MB) lengkap dengan indikator berkas terunggah (*clean_architecture_final.pdf - 4.2 MB - Siap diunggah*).
       - Area pratinjau cover buku (*Pratinjau Cover 600x800 px*) dengan tombol *Pilih Gambar*.
       - Indikator fitur OCR: *"Validasi OCR & Ekstraksi Teks Otomatis"*.
     - **Kolom Kanan (Metadata & Rincian Koleksi):**
       - Input Judul Buku (*Clean Architecture: A Craftsman's Guide*).
       - **State Validasi Error Interaktif pada ISBN:** Border berpendar merah (*rose glow*), ikon alert, dan pesan validasi: *"ISBN harus berupa 13 digit angka valid (contoh: 9780134494166)"*.
       - Grid Input Penulis, Penerbit, dan Tahun Terbit.
       - Select dropdown Kategori Buku (*Teknologi & Komputer*).
       - Textarea Sinopsis / Deskripsi Singkat dengan counter karakter (0/500).
       - Tagging otomatis: `#SoftwareEngineering`, `#Architecture`, `+ Tambah Tag`.
  3. **Footer Action Bar:**
     - Keterangan verifikasi pimpinan.
     - Tombol `Batal` (Neutral Glass) dan Tombol Primer `Simpan Koleksi` (Cyan-Purple Gradient dengan ikon save).

---

### 4.5 Modul 5: Laporan Sirkulasi & Aktivitas (Audit & Print Ready)
* **Tipe Shell:** `web_dashboard` (Navigasi aktif: `Laporan`).
* **Komponen Utama:**
  1. **Status Kepatuhan Cetak:**
     - Floating badge pendar hijau: `Tampilan Laporan Siap Cetak (A4 Compatible)`.
     - Dokumen resmi nomor: `RPT/LIB/2023/X-884`.
  2. **Control Filter Panel:**
     - Filter rentang tanggal (Date Range Picker).
     - Filter status sirkulasi (*Semua Status*, *Selesai*, *Aktif*, *Terlambat*).
     - Tombol utilitas: `Ekspor PDF`, `Ekspor Excel`, dan tombol primer `Cetak Laporan`.
  3. **3 Kartu Ringkasan Sirkulasi:**
     - **Total Transaksi:** `342 Transaksi` (+14.8%).
     - **Buku Belum Kembali:** `18 E-Book` (Peringatan merah: *3 melewati batas jatuh tempo*).
     - **Peminjam Paling Aktif:** `Ahmad Fauzi` (14 Buku diselesaikan, Badge Gold).
  4. **Tabel Data Rinci Sirkulasi:**
     - Kolom: ID Pinjam, Nama Anggota (dengan NIM & avatar inisial), Judul Buku, Tgl Pinjam, Tgl Jatuh Tempo, Tgl Kembali, Status Badge (`Selesai/Kembali`, `Aktif/Dipinjam`, `Terlambat - Denda Rp 2.000`).
  5. **Blok Integritas Dokumen & Validasi Digital:**
     - Stempel audit waktu pencetakan dan administrator penanggung jawab.
     - Hash kriptografi integritas data: `HASH: 8F2A-E490-LIBRO-X1029-SYS`.
     - Otoritas pengesahan Kepala Biro Pustaka Digital beserta **E-STAMP QR Code**.

---

## 5. Rencana Implementasi Teknis & Rekomendasi Stack

1. **Frontend Core:**
   - Framework: React.js / Next.js atau Vue 3 / Vite.
   - Styling: Tailwind CSS dengan custom utility plugins untuk `backdrop-blur` dan `box-shadow` neon glow.
   - Iconography: Lucide-React / Heroicons.
2. **State & Form Management:**
   - React Hook Form + Zod (validasi skema ISBN 13-digit, batas unggah berkas).
3. **Data Visualization:**
   - Chart.js / Recharts dengan custom Canvas Gradient untuk kurva pendar neon.
4. **Export & Print Strategy:**
   - Media query `@media print` untuk meratakan efek blur menjadi format high-contrast monochrome/clean saat dicetak di atas kertas A4.

---
*Dokumen ini dibuat otomatis sebagai spesifikasi resmi arsitektur antarmuka portal LibroDigital.*
