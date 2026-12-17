<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin_page();

$activePage = 'laporan';
$searchInputId = 'global-search';

$loanViews = all_loan_views();
$totalTxCount = count($loanViews);
$unreturnedCount = count(array_filter($loanViews, static fn($l) => empty($l['return_date'])));
$overdueCount = count(array_filter($loanViews, static fn($l) => $l['status_key'] === 'overdue'));

$memberCounts = [];
foreach ($loanViews as $lv) {
    $key = $lv['member'];
    $memberCounts[$key] = ($memberCounts[$key] ?? 0) + 1;
}
arsort($memberCounts);
$topBorrower = $memberCounts ? array_key_first($memberCounts) : '-';
$topBorrowerCount = $memberCounts ? $memberCounts[$topBorrower] : 0;

$defaultStart = date('Y-m-d', strtotime('-30 days'));
$defaultEnd = date('Y-m-d');
$auditHash = strtoupper(substr(hash('sha256', json_encode($loanViews)), 0, 24));
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="web_dashboard" name="shell-type">
  <title>LibroDigital - Laporan Sirkulasi &amp; Audit Perpustakaan</title>

  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

  <style>
    @layer base {
      html, body { margin: 0; padding: 0; }
      body { overscroll-behavior: none; }
      main > :first-child { margin-top: 0 !important; }
      main > :last-child { margin-bottom: 0 !important; }
    }
    ::-webkit-scrollbar { display: none; }

    @media print {
      aside, header, button, select, #toastNotification, .toast-container, .no-print {
        display: none !important;
      }
      .pl-72 { padding-left: 0 !important; }
      body { background: #ffffff !important; color: #000000 !important; }
      .backdrop-blur-2xl, .backdrop-blur-xl, .backdrop-blur-md {
        backdrop-filter: none !important;
        background: #ffffff !important;
        border: 1px solid #e5e7eb !important;
        box-shadow: none !important;
      }
      .text-on-surface, .text-on-surface-variant { color: #111827 !important; }
    }

    .toast-container { position: fixed; top: 5.5rem; right: 2rem; z-index: 9999; display: flex; flex-direction: column; gap: 0.5rem; pointer-events: none; }
    .toast { pointer-events: auto; padding: 0.75rem 1.25rem; border-radius: 0.75rem; backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 8px 32px rgba(0,0,0,0.4); display: flex; align-items: center; gap: 0.5rem; font-size: 13px; font-weight: 600; font-family: Inter, sans-serif; transform: translateX(120%); opacity: 0; transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease; max-width: 380px; }
    .toast.show { transform: translateX(0); opacity: 1; }
    .toast.toast-success { background: rgba(30, 70, 50, 0.85); color: #4edea3; border-color: rgba(78,222,163,0.3); }
    .toast.toast-info { background: rgba(15, 40, 60, 0.85); color: #4cd7f6; border-color: rgba(76,215,246,0.3); }
    .toast.toast-warning { background: rgba(60, 45, 10, 0.85); color: #fbbf24; border-color: rgba(251,191,36,0.3); }
    .toast.toast-error { background: rgba(60, 15, 15, 0.85); color: #ffb4ab; border-color: rgba(255,180,171,0.3); }

    .modal-overlay { transition: opacity 0.3s ease; opacity: 0; }
    .modal-overlay.show { opacity: 1; }
    .modal-overlay .modal-content { transition: transform 0.35s cubic-bezier(0.34,1.56,0.64,1), opacity 0.25s ease; transform: scale(0.9) translateY(20px); opacity: 0; }
    .modal-overlay.show .modal-content { transform: scale(1) translateY(0); opacity: 1; }
  </style>

  <?php include __DIR__ . '/includes/tailwind-config.php'; ?>
</head>
<body class="bg-background font-body-md text-body-md text-on-surface min-h-screen relative overflow-x-hidden selection:bg-primary selection:text-on-primary">

  <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
    <div class="absolute -top-40 -left-40 w-[600px] h-[600px] rounded-full bg-secondary-container/25 blur-[130px]"></div>
    <div class="absolute top-1/4 right-0 w-[550px] h-[550px] rounded-full bg-primary-container/20 blur-[140px]"></div>
    <div class="absolute -bottom-20 left-1/3 w-[650px] h-[650px] rounded-full bg-secondary/15 blur-[160px]"></div>
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-transparent via-background/40 to-background pointer-events-none"></div>
  </div>

  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <div class="pl-72 relative z-10">

    <?php include __DIR__ . '/includes/topbar.php'; ?>

    <main class="w-full pt-20 px-8 pb-12 relative min-h-screen">
      <div class="flex flex-col w-full">

        <!-- Status Pill Bar -->
        <div class="flex items-center justify-between gap-4 mb-4 pt-4">
          <div class="flex items-center gap-2">
            <span class="font-label-xs text-label-xs uppercase tracking-widest text-primary font-bold">Modul Audit &amp; Sirkulasi</span>
            <span class="w-1 h-1 rounded-full bg-outline"></span>
            <span class="font-label-xs text-label-xs text-on-surface-variant font-medium">Dokumen Resmi No: RPT/LIB/<?= e(date('Y')) ?>/X-884</span>
          </div>
          <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-full bg-surface-container/70 backdrop-blur-xl shadow-sm shadow-black/40">
            <span class="relative flex h-2 w-2">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-tertiary opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2 w-2 bg-tertiary"></span>
            </span>
            <span class="material-symbols-outlined text-primary text-[16px]">print</span>
            <span class="font-label-xs text-label-xs font-semibold text-on-surface tracking-wide">Tampilan Laporan Siap Cetak (A4 Compatible)</span>
          </div>
        </div>

        <!-- Header Title -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
          <div>
            <h1 class="font-headline-lg text-headline-lg font-bold text-on-surface tracking-tight">Laporan Sirkulasi &amp; Aktivitas Perpustakaan</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">Periode laporan sirkulasi peminjaman, pengembalian, dan statistik keanggotaan.</p>
          </div>
          <div class="flex items-center gap-2 self-start lg:self-auto">
            <span class="px-2.5 py-1 rounded-md bg-surface-variant/40 font-label-xs text-label-xs text-secondary font-medium">Periode: <?= e(date('F Y')) ?></span>
            <span class="px-2.5 py-1 rounded-md bg-surface-variant/40 font-label-xs text-label-xs text-tertiary font-medium">Status Sync: Real-time JSON</span>
          </div>
        </div>

        <!-- Control Filter Panel -->
        <section class="p-4 sm:p-5 rounded-2xl bg-surface-container/60 backdrop-blur-2xl shadow-xl shadow-black/30 mb-8 no-print">
          <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
              <div class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-surface-container-low/80 backdrop-blur-md cursor-pointer hover:bg-surface-container-high/90 transition-colors" onclick="openModal('dateRangeModal')">
                <span class="material-symbols-outlined text-primary text-[20px] flex-shrink-0">calendar_month</span>
                <div class="flex flex-col min-w-0">
                  <span class="font-label-xs text-label-xs text-outline uppercase font-semibold">Rentang Tanggal (Klik Ubah)</span>
                  <div class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface truncate">
                    <span class="font-medium" id="displayStartDate">Semua</span>
                    <span class="text-on-surface-variant text-[10px]">s/d</span>
                    <span class="font-medium" id="displayEndDate">Hari Ini</span>
                  </div>
                </div>
              </div>

              <div class="relative flex items-center px-3.5 py-2.5 rounded-xl bg-surface-container-low/80 backdrop-blur-md">
                <span class="material-symbols-outlined text-secondary text-[20px] mr-2 flex-shrink-0">filter_alt</span>
                <div class="flex flex-col w-full">
                  <label class="font-label-xs text-label-xs text-outline uppercase font-semibold" for="statusFilter">Filter Status</label>
                  <select class="bg-transparent font-label-sm text-label-sm text-on-surface focus:outline-none cursor-pointer pr-4" id="statusFilter">
                    <option class="bg-surface-container text-on-surface" value="all">Status: Semua Transaksi</option>
                    <option class="bg-surface-container text-on-surface" value="active">Dipinjam / Aktif</option>
                    <option class="bg-surface-container text-on-surface" value="done">Kembali / Selesai</option>
                    <option class="bg-surface-container text-on-surface" value="late">Terlambat</option>
                  </select>
                </div>
              </div>

              <div class="relative flex items-center px-3.5 py-2.5 rounded-xl bg-surface-container-low/80 backdrop-blur-md">
                <span class="material-symbols-outlined text-tertiary text-[20px] mr-2 flex-shrink-0">category</span>
                <div class="flex flex-col w-full">
                  <label class="font-label-xs text-label-xs text-outline uppercase font-semibold" for="catFilter">Kategori Koleksi</label>
                  <select class="bg-transparent font-label-sm text-label-sm text-on-surface focus:outline-none cursor-pointer pr-4" id="catFilter">
                    <option class="bg-surface-container text-on-surface" value="all">Semua Kategori</option>
                    <?php foreach (book_categories() as $c): ?>
                      <option class="bg-surface-container text-on-surface" value="<?= e($c) ?>"><?= e($c) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>

            <div class="flex items-center gap-2 pt-2 xl:pt-0 justify-end">
              <button class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container-high/80 hover:bg-surface-variant text-on-surface font-label-sm text-label-sm font-semibold transition-all duration-200 backdrop-blur-md shadow-sm" onclick="exportData('pdf')" type="button">
                <span class="material-symbols-outlined text-[18px] text-error">picture_as_pdf</span>
                <span>Ekspor PDF</span>
              </button>
              <button class="flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container-high/80 hover:bg-surface-variant text-on-surface font-label-sm text-label-sm font-semibold transition-all duration-200 backdrop-blur-md shadow-sm" onclick="exportData('excel')" type="button">
                <span class="material-symbols-outlined text-[18px] text-tertiary">table_view</span>
                <span>Ekspor Excel</span>
              </button>
              <button class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-primary-container via-primary to-secondary-container hover:opacity-95 text-on-primary font-label-sm text-label-sm font-bold shadow-lg shadow-primary-container/30 transition-all duration-200" onclick="window.print()" type="button">
                <span class="material-symbols-outlined text-[18px] text-on-primary">print</span>
                <span>Cetak Laporan</span>
              </button>
            </div>
          </div>
        </section>

        <!-- 3 Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
          <div class="relative overflow-hidden rounded-2xl bg-surface-container/70 backdrop-blur-xl p-5 shadow-lg shadow-black/25 flex flex-col justify-between">
            <div class="flex items-start justify-between">
              <div>
                <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Total Transaksi</span>
                <div class="font-headline-lg text-headline-lg font-extrabold text-on-surface mt-1"><?= $totalTxCount ?> <span class="font-label-md text-label-md font-semibold text-primary">Transaksi</span></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-primary-container/20 flex items-center justify-center text-primary shadow-inner"><span class="material-symbols-outlined text-[26px]">swap_horiz</span></div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-on-surface-variant font-body-sm text-body-sm bg-surface-container-low/50 -mx-5 -mb-5 px-5 py-2.5">
              <span class="truncate">Seluruh riwayat peminjaman &amp; pengembalian</span>
            </div>
          </div>

          <div class="relative overflow-hidden rounded-2xl bg-surface-container/70 backdrop-blur-xl p-5 shadow-lg shadow-black/25 flex flex-col justify-between">
            <div class="flex items-start justify-between">
              <div>
                <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Buku Belum Kembali</span>
                <div class="font-headline-lg text-headline-lg font-extrabold text-on-surface mt-1" id="summary-unreturned"><?= $unreturnedCount ?> <span class="font-label-md text-label-md font-semibold text-error">E-Book</span></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-error-container/30 flex items-center justify-center text-error shadow-inner"><span class="material-symbols-outlined text-[26px]">schedule</span></div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-on-surface-variant font-body-sm text-body-sm bg-surface-container-low/50 -mx-5 -mb-5 px-5 py-2.5">
              <span class="truncate text-error font-medium"><?= $overdueCount ?> melewati batas jatuh tempo</span>
              <span class="font-label-xs text-label-xs px-2 py-0.5 rounded-full bg-error-container/40 text-on-error-container font-semibold">Pantau</span>
            </div>
          </div>

          <div class="relative overflow-hidden rounded-2xl bg-surface-container/70 backdrop-blur-xl p-5 shadow-lg shadow-black/25 flex flex-col justify-between">
            <div class="flex items-start justify-between">
              <div class="min-w-0 pr-2">
                <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-outline">Peminjam Paling Aktif</span>
                <div class="font-headline-sm text-headline-sm font-bold text-on-surface mt-1 truncate"><?= e($topBorrower) ?></div>
                <span class="font-label-xs text-label-xs text-secondary font-semibold"><?= $topBorrowerCount ?> Transaksi Tercatat</span>
              </div>
              <div class="w-12 h-12 rounded-xl bg-secondary-container/30 flex items-center justify-center text-secondary shadow-inner flex-shrink-0"><span class="material-symbols-outlined text-[26px]">military_tech</span></div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-on-surface-variant font-body-sm text-body-sm bg-surface-container-low/50 -mx-5 -mb-5 px-5 py-2.5">
              <span class="truncate">Pembaca Teraktif Periode Ini</span>
              <span class="font-label-xs text-label-xs px-2 py-0.5 rounded-full bg-secondary-container/40 text-on-secondary-container font-medium">Level: Gold</span>
            </div>
          </div>
        </div>

        <!-- Detailed Audit Table -->
        <section class="rounded-2xl bg-surface-container/60 backdrop-blur-2xl shadow-xl shadow-black/35 overflow-hidden mb-8">
          <div class="px-6 py-4 bg-surface-container-high/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-2.5 h-2.5 rounded-full bg-primary"></div>
              <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Data Rinci Sirkulasi Peminjaman</h2>
            </div>
            <div class="flex items-center gap-4 text-on-surface-variant font-label-xs text-label-xs">
              <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-tertiary"></span> Selesai</span>
              <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-primary"></span> Aktif</span>
              <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-error"></span> Terlambat</span>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-surface-container-low/70 text-outline font-label-sm text-label-sm uppercase tracking-wider">
                  <th class="py-3.5 px-6 font-semibold">ID Pinjam</th>
                  <th class="py-3.5 px-6 font-semibold">Nama Anggota</th>
                  <th class="py-3.5 px-6 font-semibold">Judul Buku</th>
                  <th class="py-3.5 px-5 font-semibold">Tgl Pinjam</th>
                  <th class="py-3.5 px-5 font-semibold">Tgl Jatuh Tempo</th>
                  <th class="py-3.5 px-5 font-semibold">Tgl Kembali</th>
                  <th class="py-3.5 px-6 font-semibold text-right">Status &amp; Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-white/5 text-on-surface font-body-sm text-body-sm" id="audit-tbody"></tbody>
            </table>
          </div>

          <div class="p-4 bg-surface-container-high/30 backdrop-blur-xl flex flex-col sm:flex-row items-center justify-between gap-4 no-print">
            <div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm">
              <span class="w-2 h-2 rounded-full bg-tertiary animate-pulse"></span>
              <span>Menampilkan <strong class="text-on-surface" id="audit-counter-range">1-5</strong> dari <strong class="text-on-surface" id="audit-counter-total"><?= $totalTxCount ?></strong> transaksi sirkulasi</span>
            </div>
            <div class="flex items-center gap-1.5">
              <button class="px-3 py-1.5 rounded-lg bg-surface-variant/40 hover:bg-surface-variant/80 text-on-surface font-label-sm text-label-sm flex items-center gap-1 transition-all" id="audit-prev-btn" onclick="goToAuditPrevPage()" type="button">
                <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                <span>Sebelumnya</span>
              </button>
              <div class="flex items-center gap-1.5" id="audit-page-number-buttons"></div>
              <button class="px-3 py-1.5 rounded-lg bg-surface-variant/40 hover:bg-surface-variant/80 text-on-surface font-label-sm text-label-sm flex items-center gap-1 transition-all" id="audit-next-btn" onclick="goToAuditNextPage()" type="button">
                <span>Selanjutnya</span>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
              </button>
            </div>
          </div>
        </section>

        <!-- Document Validation Footer -->
        <footer class="p-6 rounded-2xl bg-surface-container/60 backdrop-blur-2xl shadow-xl shadow-black/30 flex flex-col md:flex-row items-center justify-between gap-6 cursor-pointer hover:bg-surface-container-high/60 transition-colors" onclick="openModal('auditHashModal')">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-surface-variant/70 flex items-center justify-center text-primary shadow-sm flex-shrink-0"><span class="material-symbols-outlined text-[24px]">verified</span></div>
            <div>
              <p class="font-label-md text-label-md font-bold text-on-surface">Validasi Integritas Dokumen Digital (Klik Verifikasi)</p>
              <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Dicetak pada: <?= e(getIndonesianDate()) ?>, <?= e(date('H:i')) ?> WIB oleh <?= e($currentUser['name']) ?></p>
              <p class="font-label-xs text-label-xs text-outline mt-0.5 tracking-wider font-mono text-tertiary">HASH: <?= e($auditHash) ?></p>
            </div>
          </div>
          <div class="flex items-center gap-4 self-end md:self-auto">
            <div class="text-right hidden sm:block">
              <p class="font-label-xs text-label-xs uppercase font-semibold text-outline tracking-wider">Otoritas Pengesahan</p>
              <p class="font-label-sm text-label-sm font-bold text-on-surface">Kepala Biro Pustaka Digital</p>
              <p class="font-label-xs text-label-xs text-tertiary">Terverifikasi Secara Elektronik</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-surface-container-high/80 backdrop-blur-md flex items-center gap-2.5 shadow-sm border border-tertiary/30">
              <div class="flex flex-col items-center justify-center">
                <span class="material-symbols-outlined text-tertiary text-[24px]">qr_code_2</span>
                <span class="font-label-xs text-label-xs text-outline scale-90 uppercase font-semibold">E-Stamp</span>
              </div>
            </div>
          </div>
        </footer>

      </div>
    </main>
  </div>

  <!-- 1. Date Range Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xl hidden" id="dateRangeModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">calendar_month</span>
          <span>Pilih Rentang Tanggal Laporan</span>
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('dateRangeModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="font-label-sm text-label-sm text-on-surface font-semibold">Tanggal Mulai</label>
          <input class="w-full h-10 px-3 rounded-xl bg-white/5 text-on-surface border border-white/10 text-sm mt-1" id="startDateInput" type="date" value="<?= e($defaultStart) ?>">
        </div>
        <div>
          <label class="font-label-sm text-label-sm text-on-surface font-semibold">Tanggal Akhir</label>
          <input class="w-full h-10 px-3 rounded-xl bg-white/5 text-on-surface border border-white/10 text-sm mt-1" id="endDateInput" type="date" value="<?= e($defaultEnd) ?>">
        </div>
      </div>
      <div class="pt-2 flex justify-between gap-2">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface-variant font-label-md text-label-md" onclick="resetDateRange()" type="button">Reset Semua</button>
        <div class="flex gap-2">
          <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('dateRangeModal')" type="button">Batal</button>
          <button class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md font-bold" onclick="applyDateRange()" type="button">Terapkan</button>
        </div>
      </div>
    </div>
  </div>

  <!-- 2. Audit Hash Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-2xl hidden" id="auditHashModal">
    <div class="w-full max-w-lg rounded-2xl bg-surface-container-low border border-tertiary/40 p-6 shadow-[0_0_50px_rgba(78,222,163,0.3)] space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-tertiary">verified_user</span>
          <span>Sertifikat Integritas Audit Digital</span>
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('auditHashModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="p-4 rounded-xl bg-surface-container/60 border border-white/10 space-y-2 text-xs font-mono">
        <div class="flex justify-between"><span class="text-outline">DOKUMEN:</span> <span class="text-on-surface font-bold">RPT/LIB/<?= e(date('Y')) ?>/X-884</span></div>
        <div class="flex justify-between"><span class="text-outline">WAKTU AUDIT:</span> <span class="text-tertiary"><?= e(date('c')) ?></span></div>
        <div class="flex justify-between"><span class="text-outline">ALGORITMA:</span> <span class="text-primary">SHA-256</span></div>
      </div>
      <div>
        <p class="font-label-xs text-label-xs text-outline uppercase font-semibold">Hash Integritas Data</p>
        <p class="p-3 rounded-xl bg-slate-900 text-cyan-400 font-mono text-xs break-all border border-cyan-500/30 mt-1 select-all"><?= e($auditHash) ?></p>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-5 py-2.5 rounded-xl bg-tertiary-container text-on-tertiary-container font-label-md text-label-md font-bold" onclick="closeModal('auditHashModal')" type="button">Tutup Verifikasi</button>
      </div>
    </div>
  </div>

  <!-- 3. Notification Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="notificationModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">notifications</span>
          Notifikasi Audit &amp; Laporan
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('notificationModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <p class="font-body-sm text-body-sm text-on-surface-variant">Terdapat <?= $unreturnedCount ?> buku sedang dipinjam (<?= $overdueCount ?> terlambat).</p>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('notificationModal')" type="button">Tutup</button>
      </div>
    </div>
  </div>

  <!-- 4. Settings Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="settingsModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">settings</span>
          Pengaturan Pustakawan
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('settingsModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-3">
        <div>
          <label class="text-xs text-outline font-semibold uppercase">Nama Profil</label>
          <input class="w-full h-10 px-3.5 rounded-xl bg-white/5 text-on-surface border border-white/10 text-sm mt-1" id="settingsProfileName" type="text" value="<?= e($currentUser['name']) ?>">
        </div>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('settingsModal')" type="button">Batal</button>
        <button class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md font-bold" onclick="saveProfileSettings()" type="button">Simpan</button>
      </div>
    </div>
  </div>

  <div class="toast-container" id="toastContainer"></div>

  <script>
    const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
    let allAuditLoans = <?= json_encode($loanViews, JSON_UNESCAPED_UNICODE) ?>;
    let currentAuditPage = 1;
    const perAuditPage = 5;
    let filterStartDate = '';
    let filterEndDate = '';
    let auditQuery = '';

    function escapeHtml(str) {
      return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function showToast(message, type = 'info', duration = 3500) {
      const container = document.getElementById('toastContainer');
      if (!container) return;
      const icons = { success: 'check_circle', info: 'info', warning: 'warning', error: 'error' };
      const toast = document.createElement('div');
      toast.className = `toast toast-${type}`;
      toast.innerHTML = `<span class="material-symbols-outlined" style="font-size:18px">${icons[type] || 'info'}</span><span>${message}</span>`;
      container.appendChild(toast);
      requestAnimationFrame(() => { requestAnimationFrame(() => { toast.classList.add('show'); }); });
      setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, duration);
    }

    function openModal(id) {
      const el = document.getElementById(id);
      if (!el) return;
      el.classList.remove('hidden');
      requestAnimationFrame(() => { requestAnimationFrame(() => { el.classList.add('show'); }); });
    }
    function closeModal(id) {
      const el = document.getElementById(id);
      if (!el) return;
      el.classList.remove('show');
      setTimeout(() => el.classList.add('hidden'), 350);
    }

    async function saveProfileSettings() {
      const fd = new FormData();
      fd.append('csrf', CSRF_TOKEN);
      fd.append('action', 'save_settings');
      fd.append('profile_name', document.getElementById('settingsProfileName').value);
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showToast(data.message, 'success');
        closeModal('settingsModal');
        setTimeout(() => location.reload(), 600);
      }
    }

    function getFilteredAudit() {
      const statusVal = document.getElementById('statusFilter')?.value || 'all';
      const catVal = document.getElementById('catFilter')?.value || 'all';
      return allAuditLoans.filter(item => {
        if (statusVal !== 'all' && item.status_grp !== statusVal) return false;
        if (catVal !== 'all' && item.category !== catVal) return false;
        if (filterStartDate && item.loan_date < filterStartDate) return false;
        if (filterEndDate && item.loan_date > filterEndDate) return false;
        if (auditQuery) {
          const hay = `${item.code} ${item.member} ${item.nim} ${item.book} ${item.status}`.toLowerCase();
          if (!hay.includes(auditQuery)) return false;
        }
        return true;
      });
    }

    function renderAuditTable() {
      const tbody = document.getElementById('audit-tbody');
      if (!tbody) return;
      const filtered = getFilteredAudit();
      const total = filtered.length;
      const totalPages = Math.max(1, Math.ceil(total / perAuditPage));
      if (currentAuditPage > totalPages) currentAuditPage = totalPages;

      const startIdx = (currentAuditPage - 1) * perAuditPage;
      const pageItems = filtered.slice(startIdx, startIdx + perAuditPage);

      tbody.innerHTML = '';
      if (pageItems.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-on-surface-variant">Tidak ada data transaksi pada filter ini.</td></tr>`;
      } else {
        pageItems.forEach((item, index) => {
          const tr = document.createElement('tr');
          tr.className = `${index % 2 === 1 ? 'bg-surface-container-low/30' : ''} hover:bg-surface-variant/30 transition-colors`;
          const returnBtn = item.return_date
            ? ''
            : `<button class="ml-2 px-2.5 py-1 rounded-lg bg-tertiary-container/25 hover:bg-tertiary-container text-tertiary hover:text-on-tertiary font-label-xs text-label-xs font-semibold transition-all no-print" onclick="markReturned(${item.id})" type="button">Kembalikan</button>`;
          tr.innerHTML = `
            <td class="py-4 px-6 font-label-sm text-label-sm font-semibold text-primary tracking-wide">${escapeHtml(item.code)}</td>
            <td class="py-4 px-6">
              <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-surface-variant flex items-center justify-center text-on-surface font-label-xs text-label-xs font-bold">${escapeHtml(item.initial)}</div>
                <div>
                  <p class="font-label-md text-label-md font-semibold text-on-surface leading-tight">${escapeHtml(item.member)}</p>
                  <p class="font-label-xs text-label-xs text-outline">ID: ${escapeHtml(item.nim)}</p>
                </div>
              </div>
            </td>
            <td class="py-4 px-6">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined ${escapeHtml(item.iconColor)} text-[18px]">auto_stories</span>
                <span class="font-medium text-on-surface">${escapeHtml(item.book)}</span>
              </div>
            </td>
            <td class="py-4 px-5 text-on-surface-variant font-label-sm text-label-sm">${escapeHtml(item.pinjam)}</td>
            <td class="py-4 px-5 text-on-surface-variant font-label-sm text-label-sm">${escapeHtml(item.tempo)}</td>
            <td class="py-4 px-5 ${item.kembali === '-' ? 'text-outline' : 'text-tertiary'} font-label-sm text-label-sm font-medium">${escapeHtml(item.kembali)}</td>
            <td class="py-4 px-6 text-right">
              <div class="inline-flex items-center justify-end flex-wrap gap-1">
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full ${escapeHtml(item.statusBg)} font-label-xs text-label-xs font-semibold shadow-sm">
                  <span class="w-1.5 h-1.5 rounded-full ${escapeHtml(item.dot)}"></span>
                  ${escapeHtml(item.status)}
                </span>
                ${returnBtn}
              </div>
            </td>
          `;
          tbody.appendChild(tr);
        });
      }

      document.getElementById('audit-counter-range').textContent = total === 0 ? '0' : `${startIdx + 1}-${Math.min(startIdx + perAuditPage, total)}`;
      document.getElementById('audit-counter-total').textContent = String(total);

      const numsEl = document.getElementById('audit-page-number-buttons');
      if (numsEl) {
        numsEl.innerHTML = '';
        for (let p = 1; p <= totalPages; p++) {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = String(p);
          btn.onclick = () => goToAuditPage(p);
          btn.className = p === currentAuditPage
            ? 'w-8 h-8 rounded-lg bg-primary-container text-on-primary font-label-sm text-label-sm font-bold shadow-[0_0_16px_rgba(6,182,212,0.6)] flex items-center justify-center transition-all'
            : 'w-8 h-8 rounded-lg bg-surface-variant/30 hover:bg-surface-variant/70 text-on-surface font-label-sm text-label-sm flex items-center justify-center transition-all';
          numsEl.appendChild(btn);
        }
      }
      document.getElementById('audit-prev-btn').disabled = currentAuditPage <= 1;
      document.getElementById('audit-next-btn').disabled = currentAuditPage >= totalPages;
    }

    async function markReturned(loanId) {
      const fd = new FormData();
      fd.append('csrf', CSRF_TOKEN);
      fd.append('action', 'return_loan');
      fd.append('loan_id', String(loanId));
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 500);
      } else {
        showToast(data.message || 'Gagal memperbarui.', 'error');
      }
    }

    function applyDateRange() {
      filterStartDate = document.getElementById('startDateInput').value;
      filterEndDate = document.getElementById('endDateInput').value;
      document.getElementById('displayStartDate').textContent = filterStartDate || 'Semua';
      document.getElementById('displayEndDate').textContent = filterEndDate || 'Hari Ini';
      currentAuditPage = 1;
      renderAuditTable();
      closeModal('dateRangeModal');
      showToast('Filter rentang tanggal diterapkan.', 'info');
    }

    function resetDateRange() {
      filterStartDate = '';
      filterEndDate = '';
      document.getElementById('displayStartDate').textContent = 'Semua';
      document.getElementById('displayEndDate').textContent = 'Hari Ini';
      currentAuditPage = 1;
      renderAuditTable();
      closeModal('dateRangeModal');
    }

    function exportData(type) {
      const status = encodeURIComponent(document.getElementById('statusFilter')?.value || 'all');
      const cat = encodeURIComponent(document.getElementById('catFilter')?.value || 'all');
      const start = encodeURIComponent(filterStartDate);
      const end = encodeURIComponent(filterEndDate);
      const format = type === 'excel' ? 'csv' : 'print';
      const url = `export.php?format=${format}&status=${status}&cat=${cat}&start=${start}&end=${end}`;
      if (format === 'print') {
        window.open(url, '_blank');
      } else {
        window.location.href = url;
      }
      showToast(type === 'excel' ? 'Mengunduh berkas Excel (CSV)...' : 'Membuka pratinjau PDF siap cetak...', 'success');
    }

    function goToAuditPage(p) { currentAuditPage = p; renderAuditTable(); }
    function goToAuditPrevPage() { if (currentAuditPage > 1) { currentAuditPage--; renderAuditTable(); } }
    function goToAuditNextPage() {
      const totalPages = Math.max(1, Math.ceil(getFilteredAudit().length / perAuditPage));
      if (currentAuditPage < totalPages) { currentAuditPage++; renderAuditTable(); }
    }

    document.addEventListener('DOMContentLoaded', () => {
      const dateElem = document.getElementById('header-current-date');
      const updateClock = () => {
        if (!dateElem) return;
        const now = new Date();
        dateElem.textContent = `${now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' })} • ${now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`;
      };
      updateClock();
      setInterval(updateClock, 1000);

      document.getElementById('statusFilter')?.addEventListener('change', () => { currentAuditPage = 1; renderAuditTable(); });
      document.getElementById('catFilter')?.addEventListener('change', () => { currentAuditPage = 1; renderAuditTable(); });
      document.getElementById('global-search')?.addEventListener('input', (e) => {
        auditQuery = e.target.value.toLowerCase().trim();
        currentAuditPage = 1;
        renderAuditTable();
      });

      renderAuditTable();
    });
  </script>
</body>
</html>
