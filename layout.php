<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        json_response(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 403);
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'new_loan') {
        $memberName = is_admin() ? trim((string) ($_POST['member_name'] ?? '')) : $currentUser['name'];
        $memberId   = is_admin() ? trim((string) ($_POST['member_id'] ?? '')) : $currentUser['identity'];
        $bookId     = (int) ($_POST['book_id'] ?? 0);
        $loanDate   = trim((string) ($_POST['loan_date'] ?? date('Y-m-d')));
        $dueDate    = trim((string) ($_POST['due_date'] ?? date('Y-m-d', strtotime('+7 days'))));

        $books = db_read('books');
        $book = db_find($books, 'id', $bookId);
        if ($memberName === '' || !$book) {
            json_response(['ok' => false, 'message' => 'Nama peminjam dan judul e-book wajib dipilih.'], 422);
        }

        $loans = db_read('loans');
        $newId = db_next_id($loans);
        $loans[] = [
            'id'          => $newId,
            'code'        => sprintf('PJ-%s-%04d', date('Y'), 1000 + $newId),
            'member_name' => $memberName,
            'member_id'   => $memberId !== '' ? $memberId : 'UMUM-' . $newId,
            'book_id'     => $bookId,
            'book_title'  => $book['title'],
            'loan_date'   => $loanDate,
            'due_date'    => $dueDate,
            'return_date' => null,
            'fine'        => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ];
        db_write('loans', $loans);

        $views = all_loan_views();
        if (!is_admin()) {
            $views = array_values(array_filter($views, static fn($l) => strcasecmp($l['nim'], $currentUser['identity']) === 0));
        }
        $activeCount = count(array_filter($views, static fn($l) => empty($l['return_date'])));
        json_response([
            'ok'          => true,
            'message'     => "Peminjaman \"{$book['title']}\" untuk {$memberName} berhasil diproses!",
            'loans'       => $views,
            'activeCount' => $activeCount,
        ]);
    }
    json_response(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);
}

$activePage = 'dashboard';
$searchInputId = 'global-search';

$books = db_read('books');
$users = db_read('users');
$settings = db_settings();
$allLoanViews = all_loan_views();
$loanViews = is_admin()
    ? $allLoanViews
    : array_values(array_filter($allLoanViews, static fn($l) => strcasecmp($l['nim'], $currentUser['identity']) === 0));
$accessDenied = isset($_GET['denied']);

$totalBooksCount = count($books);
$distinctMembers = [];
foreach ($users as $u) {
    $distinctMembers[$u['identity']] = true;
}
foreach ($loanViews as $lv) {
    $distinctMembers[$lv['nim']] = true;
}
$activeMembersCount = count($distinctMembers);

$activeLoans = array_values(array_filter($loanViews, static fn($l) => empty($l['return_date'])));
$activeLoansCount = count($activeLoans);
$dueOrOverdueCount = count(array_filter($activeLoans, static fn($l) => in_array($l['status_key'], ['due_soon', 'overdue'], true)));
$returnedLoansCount = count($loanViews) - $activeLoansCount;

// Hitung distribusi kategori (Bulan Ini vs Semua/Tahun Ini)
$catOrder = ['Teknologi', 'Bisnis', 'Sains', 'Fiksi'];
$monthPrefix = date('Y-m');
$yearCounts = array_fill_keys($catOrder, 0);
$monthCounts = array_fill_keys($catOrder, 0);

foreach ($loanViews as $lv) {
    $cat = $lv['category'];
    if (isset($yearCounts[$cat])) {
        $yearCounts[$cat]++;
        if (str_starts_with($lv['loan_date'], $monthPrefix)) {
            $monthCounts[$cat]++;
        }
    }
}
$calcPcts = static function (array $counts): array {
    $sum = max(1, array_sum($counts));
    $out = [];
    foreach ($counts as $k => $v) {
        $out[$k] = round(($v / $sum) * 100) . '%';
    }
    return $out;
};
$monthPcts = $calcPcts($monthCounts);
$yearPcts = $calcPcts($yearCounts);
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="web_dashboard" name="shell-type">
  <title>LibroDigital - Dashboard E-Library Utama</title>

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

    .back-to-top { position: fixed; bottom: 2rem; right: 2rem; z-index: 40; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 1px solid rgba(255,255,255,0.1); backdrop-filter: blur(16px); transition: all 0.3s ease; opacity: 0; transform: translateY(20px); pointer-events: none; }
    .back-to-top.visible { opacity: 1; transform: translateY(0); pointer-events: auto; }

    @keyframes fadeInUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
    .kpi-animate { animation: fadeInUp 0.5s ease-out forwards; }

    #activity-tbody tr { cursor: pointer; }
    #activity-tbody tr:hover { background: rgba(76,215,246,0.04) !important; }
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

  <div class="pl-72 relative z-10 min-h-[1474px] isolate bg-[#0B1326]">

    <?php include __DIR__ . '/includes/topbar.php'; ?>

    <main class="w-full max-w-[1280px] pt-[80px] px-[32px] pb-[48px] relative min-h-[1474px] flex flex-col items-start isolate">
      <div class="flex flex-col w-full">

        <!-- Welcome Header -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-8 pt-4">
          <div class="flex flex-col gap-2">
            <div class="flex items-center gap-3">
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-high/80 text-primary font-label-xs text-label-xs uppercase tracking-wider backdrop-blur-md shadow-sm">
                <span class="w-2 h-2 rounded-full bg-primary animate-ping"></span>
                Sinkronisasi Realtime
              </span>
              <span class="text-on-surface-variant font-label-xs text-label-xs">ID Sesi: <?= e($currentUser['session_id']) ?></span>
            </div>
            <h1 class="font-headline-lg text-headline-lg font-bold text-on-surface tracking-tight">
              Selamat Datang, <span class="text-primary"><?= e($currentUser['short_name']) ?></span>
            </h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
              Ringkasan performa katalog digital, arus sirkulasi peminjaman aktif, dan analitik interaksi pembaca hari ini.
            </p>
          </div>

          <div class="flex items-center gap-3">
            <?php if (is_admin()): ?>
              <button class="px-4 h-11 rounded-xl bg-surface-container/70 hover:bg-surface-container-high text-on-surface font-label-md text-label-md flex items-center gap-2 backdrop-blur-xl shadow-md transition-all" onclick="openModal('exportModal')" type="button">
                <span class="material-symbols-outlined text-[20px] text-primary">cloud_download</span>
                <span>Unduh Laporan</span>
              </button>
            <?php endif; ?>
            <button class="px-5 h-11 rounded-xl bg-gradient-to-r from-primary-container to-secondary-container text-on-primary font-label-md text-label-md flex items-center gap-2.5 shadow-[0_0_24px_-4px_rgba(6,182,212,0.45)] hover:shadow-[0_0_32px_0px_rgba(6,182,212,0.65)] hover:-translate-y-0.5 transition-all" onclick="openModal('newLoanModal')" type="button">
              <span class="material-symbols-outlined text-[20px]">bookmark_add</span>
              <span><?= is_admin() ? '+ Entri Peminjaman' : '+ Pinjam E-Book' ?></span>
            </button>
          </div>
        </div>

        <!-- Row KPI Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
          <div class="relative overflow-hidden rounded-xl bg-surface-container/60 backdrop-blur-2xl p-5 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between group hover:bg-surface-container/80 transition-all cursor-pointer" onclick="window.location.href='master-buku.php'">
            <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-primary/10 blur-xl group-hover:bg-primary/20 transition-colors"></div>
            <div class="flex items-start justify-between">
              <div class="flex flex-col">
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-semibold">Total Koleksi E-Book</span>
                <span class="font-headline-xl text-headline-xl font-bold text-on-surface mt-2 tracking-tight" id="kpi-total-books"><?= $totalBooksCount ?></span>
              </div>
              <div class="w-12 h-12 rounded-xl bg-primary-container/20 backdrop-blur-md flex items-center justify-center text-primary shadow-inner"><span class="material-symbols-outlined text-[26px]">auto_stories</span></div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-3 text-on-surface-variant font-body-sm text-body-sm">
              <span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-tertiary"><span class="material-symbols-outlined text-[16px]">arrow_upward</span> Tersimpan</span>
              <span>di repositori utama</span>
            </div>
          </div>

          <div class="relative overflow-hidden rounded-xl bg-surface-container/60 backdrop-blur-2xl p-5 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between group hover:bg-surface-container/80 transition-all cursor-pointer" onclick="window.location.href='laporan.php'">
            <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-secondary/15 blur-xl group-hover:bg-secondary/25 transition-colors"></div>
            <div class="flex items-start justify-between">
              <div class="flex flex-col">
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-semibold">Anggota Aktif</span>
                <span class="font-headline-xl text-headline-xl font-bold text-on-surface mt-2 tracking-tight"><?= $activeMembersCount ?></span>
              </div>
              <div class="w-12 h-12 rounded-xl bg-secondary-container/30 backdrop-blur-md flex items-center justify-center text-secondary shadow-inner"><span class="material-symbols-outlined text-[26px]">group</span></div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-3 text-on-surface-variant font-body-sm text-body-sm">
              <span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-tertiary"><span class="material-symbols-outlined text-[16px]">trending_up</span> <?= count($users) ?> akun</span>
              <span>terdaftar di sistem</span>
            </div>
          </div>

          <div class="relative overflow-hidden rounded-xl bg-surface-container/60 backdrop-blur-2xl p-5 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between group hover:bg-surface-container/80 transition-all cursor-pointer" onclick="window.location.href='laporan.php'">
            <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-primary/10 blur-xl group-hover:bg-primary/20 transition-colors"></div>
            <div class="flex items-start justify-between">
              <div class="flex flex-col">
                <div class="flex items-center gap-2">
                  <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-semibold">Sedang Dipinjam</span>
                  <span class="px-1.5 py-0.5 rounded-full bg-primary/20 text-primary font-label-xs text-label-xs">Aktif</span>
                </div>
                <span class="font-headline-xl text-headline-xl font-bold text-on-surface mt-2 tracking-tight" id="kpi-active-loans"><?= $activeLoansCount ?></span>
              </div>
              <div class="w-12 h-12 rounded-xl bg-surface-variant/70 backdrop-blur-md flex items-center justify-center text-primary-fixed shadow-inner"><span class="material-symbols-outlined text-[26px]">import_contacts</span></div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-3 text-on-surface-variant font-body-sm text-body-sm">
              <span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-error"><span class="material-symbols-outlined text-[16px]">schedule</span> <?= $dueOrOverdueCount ?> Buku</span>
              <span>mendekati / lewat tempo</span>
            </div>
          </div>

          <div class="relative overflow-hidden rounded-xl bg-surface-container/60 backdrop-blur-2xl p-5 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between group hover:bg-surface-container/80 transition-all cursor-pointer" onclick="window.location.href='laporan.php'">
            <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-tertiary/15 blur-xl group-hover:bg-tertiary/25 transition-colors"></div>
            <div class="flex items-start justify-between">
              <div class="flex flex-col">
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-semibold">Selesai Dikembalikan</span>
                <span class="font-headline-xl text-headline-xl font-bold text-on-surface mt-2 tracking-tight" id="kpi-returned-loans"><?= $returnedLoansCount ?></span>
              </div>
              <div class="w-12 h-12 rounded-xl bg-tertiary-container/30 backdrop-blur-md flex items-center justify-center text-tertiary shadow-inner"><span class="material-symbols-outlined text-[26px]">task_alt</span></div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-3 text-on-surface-variant font-body-sm text-body-sm">
              <span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-tertiary"><span class="material-symbols-outlined text-[16px]">verified</span> Total <?= count($loanViews) ?></span>
              <span>transaksi tercatat</span>
            </div>
          </div>
        </div>

        <!-- Panel Visualisasi Data -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
          <!-- Bar Chart Kategori -->
          <div class="lg:col-span-6 rounded-xl bg-surface-container/60 backdrop-blur-2xl p-6 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between">
            <div class="flex items-center justify-between pb-6 gap-4">
              <div>
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-primary text-[20px]">category</span>
                  <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface tracking-tight">Peminjaman per Kategori</h2>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Distribusi pembacaan e-book berdasarkan data transaksi</p>
              </div>
              <div class="flex items-center p-1 bg-surface-container-highest/60 rounded-xl backdrop-blur-md">
                <button class="px-3 py-1 rounded-lg text-on-primary bg-primary-container font-label-sm text-label-sm shadow-sm transition-all" id="toggle-bulan" type="button">Bulan Ini</button>
                <button class="px-3 py-1 rounded-lg text-on-surface-variant hover:text-on-surface font-label-sm text-label-sm transition-all" id="toggle-tahun" type="button">Semua</button>
              </div>
            </div>

            <div class="h-60 w-full flex items-end justify-between gap-4 px-2 pt-6" id="bar-chart-container">
              <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                <span class="font-label-sm text-label-sm text-primary font-bold" id="val-tech"><?= $monthCounts['Teknologi'] ?></span>
                <div class="w-full max-w-[48px] rounded-t-xl bg-gradient-to-t from-secondary-container via-primary to-primary-fixed shadow-[0_0_16px_rgba(6,182,212,0.4)] transition-all duration-300" id="bar-tech" style="height: 80%;"></div>
                <div class="flex flex-col items-center mt-1">
                  <span class="font-label-sm text-label-sm text-on-surface font-medium truncate">Teknologi</span>
                  <span class="font-label-xs text-label-xs text-on-surface-variant" id="pct-tech"><?= $monthPcts['Teknologi'] ?></span>
                </div>
              </div>
              <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                <span class="font-label-sm text-label-sm text-primary font-bold" id="val-biz"><?= $monthCounts['Bisnis'] ?></span>
                <div class="w-full max-w-[48px] rounded-t-xl bg-gradient-to-t from-secondary-container via-secondary to-secondary-fixed shadow-[0_0_16px_rgba(139,92,246,0.35)] transition-all duration-300" id="bar-biz" style="height: 55%;"></div>
                <div class="flex flex-col items-center mt-1">
                  <span class="font-label-sm text-label-sm text-on-surface font-medium truncate">Bisnis</span>
                  <span class="font-label-xs text-label-xs text-on-surface-variant" id="pct-biz"><?= $monthPcts['Bisnis'] ?></span>
                </div>
              </div>
              <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                <span class="font-label-sm text-label-sm text-primary font-bold" id="val-sci"><?= $monthCounts['Sains'] ?></span>
                <div class="w-full max-w-[48px] rounded-t-xl bg-gradient-to-t from-surface-variant via-tertiary-container to-tertiary shadow-[0_0_16px_rgba(78,222,163,0.3)] transition-all duration-300" id="bar-sci" style="height: 60%;"></div>
                <div class="flex flex-col items-center mt-1">
                  <span class="font-label-sm text-label-sm text-on-surface font-medium truncate">Sains</span>
                  <span class="font-label-xs text-label-xs text-on-surface-variant" id="pct-sci"><?= $monthPcts['Sains'] ?></span>
                </div>
              </div>
              <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                <span class="font-label-sm text-label-sm text-primary font-bold" id="val-fic"><?= $monthCounts['Fiksi'] ?></span>
                <div class="w-full max-w-[48px] rounded-t-xl bg-gradient-to-t from-surface-variant via-primary-fixed-dim to-primary shadow-[0_0_16px_rgba(6,182,212,0.25)] transition-all duration-300" id="bar-fic" style="height: 40%;"></div>
                <div class="flex flex-col items-center mt-1">
                  <span class="font-label-sm text-label-sm text-on-surface font-medium truncate">Fiksi</span>
                  <span class="font-label-xs text-label-xs text-on-surface-variant" id="pct-fic"><?= $monthPcts['Fiksi'] ?></span>
                </div>
              </div>
            </div>
          </div>

          <!-- SVG Tren Peminjaman -->
          <div class="lg:col-span-6 rounded-xl bg-surface-container/60 backdrop-blur-2xl p-6 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)] flex flex-col justify-between">
            <div class="flex items-start justify-between pb-4 gap-4">
              <div>
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-secondary text-[20px]">show_chart</span>
                  <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface tracking-tight">Ringkasan Sirkulasi</h2>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Volume transaksi peminjaman &amp; pengembalian</p>
              </div>
              <div class="flex flex-col items-end">
                <span class="px-2.5 py-1 rounded-full bg-secondary-container/30 text-secondary-fixed font-label-xs text-label-xs flex items-center gap-1.5">
                  <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                  Aktif: <?= $activeLoansCount ?> Sesi
                </span>
                <span class="font-label-sm text-label-sm text-on-surface font-semibold mt-1">Total: <?= count($loanViews) ?> Transaksi</span>
              </div>
            </div>

            <div class="relative w-full h-56 flex flex-col justify-end mt-2">
              <svg class="w-full h-44 overflow-visible" preserveAspectRatio="none" viewBox="0 0 700 200">
                <defs>
                  <linearGradient id="glowCurve" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="#4cd7f6" stop-opacity="0.35"></stop>
                    <stop offset="100%" stop-color="#571bc1" stop-opacity="0.0"></stop>
                  </linearGradient>
                  <linearGradient id="neonLine" x1="0" x2="1" y1="0" y2="0">
                    <stop offset="0%" stop-color="#4cd7f6"></stop>
                    <stop offset="50%" stop-color="#acedff"></stop>
                    <stop offset="100%" stop-color="#d0bcff"></stop>
                  </linearGradient>
                </defs>
                <line class="text-on-surface-variant" stroke="currentColor" stroke-dasharray="4 4" stroke-opacity="0.1" x1="0" x2="700" y1="180" y2="180"></line>
                <line class="text-on-surface-variant" stroke="currentColor" stroke-dasharray="4 4" stroke-opacity="0.1" x1="0" x2="700" y1="100" y2="100"></line>
                <line class="text-on-surface-variant" stroke="currentColor" stroke-dasharray="4 4" stroke-opacity="0.1" x1="0" x2="700" y1="20" y2="20"></line>
                <path d="M 0 160 Q 60 145, 116 130 T 232 110 T 348 140 T 464 80 T 580 20 T 700 70 L 700 200 L 0 200 Z" fill="url(#glowCurve)"></path>
                <path d="M 0 160 Q 60 145, 116 130 T 232 110 T 348 140 T 464 80 T 580 20 T 700 70" fill="none" stroke="url(#neonLine)" stroke-linecap="round" stroke-width="4"></path>
                <circle class="fill-secondary" cx="580" cy="20" r="6" stroke="#ffffff" stroke-width="2.5"></circle>
              </svg>
            </div>

            <div class="flex items-center justify-between mt-4 pt-3 bg-surface-container-low/40 rounded-xl px-4 py-2.5">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-tertiary">insights</span>
                <span class="font-label-sm text-label-sm text-on-surface">Masa Pinjam: <?= (int) $settings['max_loan_days'] ?> hari • Denda: <?= e(rupiah((int) $settings['fine_per_day'])) ?>/hari</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabel Aktivitas Peminjaman Terkini -->
        <div class="rounded-xl bg-surface-container/60 backdrop-blur-2xl p-6 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)]">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6">
            <div>
              <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-primary text-[22px]">history_edu</span>
                <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface tracking-tight">Aktivitas Peminjaman Terkini</h2>
              </div>
              <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Klik baris untuk melihat detail atau menandai buku sudah dikembalikan</p>
            </div>
            <?php if (is_admin()): ?>
              <a class="inline-flex items-center gap-1.5 text-primary hover:text-primary-fixed font-label-md text-label-md font-semibold transition-colors group self-start sm:self-auto" href="laporan.php">
                <span>Lihat Semua Riwayat</span>
                <span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
              </a>
            <?php endif; ?>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left" id="recent-activity-table">
              <thead>
                <tr class="bg-surface-container-highest/40 text-outline">
                  <th class="py-3.5 px-4 rounded-l-xl font-label-sm text-label-sm uppercase tracking-wider">Peminjam</th>
                  <th class="py-3.5 px-4 font-label-sm text-label-sm uppercase tracking-wider">Judul E-Book</th>
                  <th class="py-3.5 px-4 font-label-sm text-label-sm uppercase tracking-wider">Waktu Aktivitas</th>
                  <th class="py-3.5 px-4 font-label-sm text-label-sm uppercase tracking-wider">Jatuh Tempo</th>
                  <th class="py-3.5 px-4 rounded-r-xl font-label-sm text-label-sm uppercase tracking-wider text-center">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-white/5 font-medium" id="activity-tbody"></tbody>
            </table>
          </div>

          <div class="mt-4 pt-4 border-t border-white/5 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm">
              <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
              <span id="dash-counter-status">Menampilkan <strong class="text-on-surface" id="dash-counter-range">1-5</strong> dari <strong class="text-on-surface" id="dash-counter-total"><?= count($loanViews) ?></strong> transaksi</span>
            </div>
            <div class="flex items-center gap-1.5" id="dash-pagination-wrapper">
              <button class="px-3 py-1.5 rounded-lg bg-surface-variant/40 hover:bg-surface-variant/80 text-on-surface font-label-sm text-label-sm flex items-center gap-1 transition-all" id="dash-prev-btn" onclick="goToDashPrevPage()" type="button">
                <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                <span>Sebelumnya</span>
              </button>
              <div class="flex items-center gap-1.5" id="dash-page-number-buttons"></div>
              <button class="px-3 py-1.5 rounded-lg bg-surface-variant/40 hover:bg-surface-variant/80 text-on-surface font-label-sm text-label-sm flex items-center gap-1 transition-all" id="dash-next-btn" onclick="goToDashNextPage()" type="button">
                <span>Selanjutnya</span>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 p-4 rounded-xl bg-surface-container/40 backdrop-blur-xl border border-white/5 flex flex-wrap items-center justify-between gap-4 text-on-surface-variant">
          <div class="flex items-center gap-6">
            <div class="flex items-center gap-2 font-label-xs text-label-xs"><span class="w-2 h-2 rounded-full bg-tertiary animate-pulse"></span><span>Uptime: <strong class="text-on-surface" id="uptime-display">00:00:00</strong></span></div>
            <div class="flex items-center gap-2 font-label-xs text-label-xs"><span class="material-symbols-outlined text-[14px] text-primary">dns</span><span>Server: <strong class="text-tertiary">Jakarta-1 (Active)</strong></span></div>
          </div>
          <span class="font-label-xs text-label-xs text-outline">© <?= e(date('Y')) ?> Digital Library System • PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?></span>
        </div>

      </div>
    </main>
  </div>

  <div class="toast-container" id="toastContainer"></div>

  <button class="back-to-top bg-surface-container-high/80 text-primary hover:bg-primary-container hover:text-on-primary shadow-lg" id="backToTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Kembali ke Atas">
    <span class="material-symbols-outlined text-[22px]">keyboard_arrow_up</span>
  </button>

  <!-- Row Detail & Return Loan Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden modal-overlay" id="rowDetailModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 modal-content">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">info</span>
          Detail Peminjaman
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('rowDetailModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-3" id="rowDetailContent"></div>
      <div class="pt-2 flex justify-end gap-2">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md hover:bg-white/10 transition-all" onclick="closeModal('rowDetailModal')" type="button">Tutup</button>
        <button class="px-4 py-2 rounded-xl bg-tertiary-container text-on-tertiary-container font-label-md text-label-md font-bold hidden" id="returnLoanBtn" onclick="returnSelectedLoan()" type="button">Tandai Dikembalikan</button>
      </div>
    </div>
  </div>

  <!-- 1. New Loan Entry Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden modal-overlay" id="newLoanModal">
    <div class="w-full max-w-lg rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 modal-content">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">bookmark_add</span>
          Entri Peminjaman Baru
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('newLoanModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <form class="space-y-3" onsubmit="event.preventDefault(); issueNewLoan();">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="font-label-sm text-label-sm text-on-surface font-semibold">Nama Peminjam</label>
            <input class="w-full h-10 px-3.5 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary text-sm mt-1 <?= is_admin() ? '' : 'opacity-70 cursor-not-allowed' ?>" id="loan-member-input" placeholder="contoh: Ahmad Fauzi" <?= is_admin() ? '' : 'readonly' ?> required="" type="text" value="<?= is_admin() ? '' : e($currentUser['name']) ?>">
          </div>
          <div>
            <label class="font-label-sm text-label-sm text-on-surface font-semibold">NIM / NIP</label>
            <input class="w-full h-10 px-3.5 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary text-sm mt-1 <?= is_admin() ? '' : 'opacity-70 cursor-not-allowed' ?>" id="loan-member-id-input" placeholder="contoh: 2108561042" <?= is_admin() ? '' : 'readonly' ?> type="text" value="<?= is_admin() ? '' : e($currentUser['identity']) ?>">
          </div>
        </div>
        <div>
          <label class="font-label-sm text-label-sm text-on-surface font-semibold">Pilih Judul E-Book</label>
          <select class="w-full h-10 px-3.5 rounded-xl bg-surface-container text-on-surface border border-white/10 outline-none text-sm mt-1" id="loan-book-select">
            <?php foreach ($books as $b): ?>
              <option value="<?= (int) $b['id'] ?>"><?= e($b['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="font-label-sm text-label-sm text-on-surface font-semibold">Tanggal Pinjam</label>
            <input class="w-full h-10 px-3 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 text-sm mt-1" id="loan-date-input" type="date">
          </div>
          <div>
            <label class="font-label-sm text-label-sm text-on-surface font-semibold">Jatuh Tempo</label>
            <input class="w-full h-10 px-3 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 text-sm mt-1" id="due-date-input" type="date">
          </div>
        </div>
        <div class="pt-2 flex justify-end gap-3">
          <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('newLoanModal')" type="button">Batal</button>
          <button class="px-5 py-2 rounded-xl bg-gradient-to-r from-primary-container to-secondary-container text-on-primary-container font-label-md text-label-md font-bold shadow-lg" type="submit">Proses Peminjaman</button>
        </div>
      </form>
    </div>
  </div>

  <!-- 2. Export Report Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden modal-overlay" id="exportModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 modal-content">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">cloud_download</span>
          Unduh Laporan Sirkulasi
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('exportModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-2">
        <a class="w-full p-3.5 rounded-xl bg-white/5 hover:bg-primary-container/20 text-left border border-white/10 flex items-center gap-3 transition-all" href="export.php?format=print" target="_blank">
          <span class="material-symbols-outlined text-error text-2xl">picture_as_pdf</span>
          <div>
            <p class="font-semibold text-on-surface text-sm">Laporan Format PDF (Siap Cetak A4)</p>
            <p class="text-xs text-on-surface-variant">Buka halaman cetak / Simpan sebagai PDF</p>
          </div>
        </a>
        <a class="w-full p-3.5 rounded-xl bg-white/5 hover:bg-tertiary-container/20 text-left border border-white/10 flex items-center gap-3 transition-all" href="export.php?format=csv">
          <span class="material-symbols-outlined text-tertiary text-2xl">table_view</span>
          <div>
            <p class="font-semibold text-on-surface text-sm">Lembar Kerja Excel (CSV UTF-8)</p>
            <p class="text-xs text-on-surface-variant">Unduh tabel sirkulasi lengkap dari database JSON</p>
          </div>
        </a>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('exportModal')" type="button">Tutup</button>
      </div>
    </div>
  </div>

  <!-- 3. Notification Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden modal-overlay" id="notificationModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 modal-content">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">notifications</span>
          Notifikasi Sistem
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('notificationModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-2 text-xs">
        <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-on-surface">
          <p class="font-semibold text-amber-400"><?= $dueOrOverdueCount ?> Buku Mendekati / Melewati Jatuh Tempo</p>
          <p class="text-on-surface-variant mt-0.5">Periksa daftar peminjaman aktif pada tabel di bawah untuk menandai pengembalian.</p>
        </div>
        <div class="p-3 rounded-xl bg-primary-container/10 border border-primary/20 text-on-surface">
          <p class="font-semibold text-primary"><?= $totalBooksCount ?> Koleksi Tersedia</p>
          <p class="text-on-surface-variant mt-0.5">Seluruh data tersinkronisasi dengan file JSON repositori.</p>
        </div>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" onclick="closeModal('notificationModal')" type="button">Mengerti</button>
      </div>
    </div>
  </div>

  <!-- 4. Settings Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden modal-overlay" id="settingsModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 modal-content">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">settings</span>
          Pengaturan Sistem Pustaka
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('settingsModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-3 text-xs">
        <div class="space-y-1">
          <label class="font-semibold text-on-surface">Nama Profil</label>
          <input class="w-full h-9 px-3 rounded-lg bg-white/5 border border-white/10 text-on-surface outline-none" id="settingsProfileName" type="text" value="<?= e($currentUser['name']) ?>">
        </div>
        <?php if (is_admin()): ?>
          <div class="space-y-1">
            <label class="font-semibold text-on-surface">Tarif Denda Terlambat / Hari (Rp)</label>
            <input class="w-full h-9 px-3 rounded-lg bg-white/5 border border-white/10 text-on-surface outline-none" id="settingsFinePerDay" type="number" value="<?= (int) $settings['fine_per_day'] ?>">
          </div>
          <div class="space-y-1">
            <label class="font-semibold text-on-surface">Masa Pinjam Maksimal (Hari)</label>
            <input class="w-full h-9 px-3 rounded-lg bg-white/5 border border-white/10 text-on-surface outline-none" id="settingsMaxDays" type="number" value="<?= (int) $settings['max_loan_days'] ?>">
          </div>
        <?php endif; ?>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('settingsModal')" type="button">Batal</button>
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" onclick="saveDashboardSettings()" type="button">Simpan Konfigurasi</button>
      </div>
    </div>
  </div>

  <script>
    const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
    const IS_ADMIN = <?= json_encode(is_admin()) ?>;
    let allLoans = <?= json_encode($loanViews, JSON_UNESCAPED_UNICODE) ?>;
    let currentDashPage = 1;
    const perDashPage = 5;
    let dashQuery = '';
    let selectedLoanId = 0;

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
      const modal = document.getElementById(id);
      if (!modal) return;
      modal.classList.remove('hidden');
      requestAnimationFrame(() => { requestAnimationFrame(() => { modal.classList.add('show'); }); });
    }
    function closeModal(id) {
      const modal = document.getElementById(id);
      if (!modal) return;
      modal.classList.remove('show');
      setTimeout(() => modal.classList.add('hidden'), 350);
    }

    function renderDashTable() {
      const tbody = document.getElementById('activity-tbody');
      if (!tbody) return;

      const filtered = allLoans.filter(l => {
        if (!dashQuery) return true;
        const hay = `${l.member} ${l.nim} ${l.book} ${l.isbn} ${l.status} ${l.code}`.toLowerCase();
        return hay.includes(dashQuery);
      });

      const total = filtered.length;
      const totalPages = Math.max(1, Math.ceil(total / perDashPage));
      if (currentDashPage > totalPages) currentDashPage = totalPages;

      const startIdx = (currentDashPage - 1) * perDashPage;
      const pageItems = filtered.slice(startIdx, startIdx + perDashPage);

      tbody.innerHTML = '';
      if (pageItems.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-on-surface-variant">Tidak ada transaksi yang cocok.</td></tr>`;
      } else {
        pageItems.forEach(item => {
          const tr = document.createElement('tr');
          tr.className = 'hover:bg-white/[0.02] transition-colors';
          tr.onclick = () => openLoanDetail(item.id);
          tr.innerHTML = `
            <td class="py-3.5 px-4 flex items-center gap-3">
              <div class="w-8 h-8 rounded-full bg-cyan-500/20 text-cyan-400 font-bold flex items-center justify-center text-xs">${escapeHtml(item.initial)}</div>
              <div>
                <p class="font-semibold text-on-surface">${escapeHtml(item.member)}</p>
                <p class="text-[10px] text-on-surface-variant font-mono">${escapeHtml(item.nim)}</p>
              </div>
            </td>
            <td class="py-3.5 px-4">
              <p class="font-semibold text-on-surface">${escapeHtml(item.book)}</p>
              <p class="text-[10px] text-on-surface-variant font-mono">ISBN: ${escapeHtml(item.isbn)}</p>
            </td>
            <td class="py-3.5 px-4 text-on-surface-variant">${escapeHtml(item.time)}</td>
            <td class="py-3.5 px-4 text-on-surface-variant">${escapeHtml(item.tempo)}</td>
            <td class="py-3.5 px-4 text-center">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold ${escapeHtml(item.badge)} border">
                ${escapeHtml(item.status_short)}
              </span>
            </td>
          `;
          tbody.appendChild(tr);
        });
      }

      document.getElementById('dash-counter-range').textContent = total === 0 ? '0' : `${startIdx + 1}-${Math.min(startIdx + perDashPage, total)}`;
      document.getElementById('dash-counter-total').textContent = String(total);

      const numsEl = document.getElementById('dash-page-number-buttons');
      if (numsEl) {
        numsEl.innerHTML = '';
        for (let p = 1; p <= totalPages; p++) {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = String(p);
          btn.onclick = () => goToDashPage(p);
          btn.className = p === currentDashPage
            ? 'w-8 h-8 rounded-lg bg-primary-container text-on-primary font-label-sm text-label-sm font-bold shadow-[0_0_16px_rgba(6,182,212,0.6)] flex items-center justify-center transition-all'
            : 'w-8 h-8 rounded-lg bg-surface-variant/30 hover:bg-surface-variant/70 text-on-surface font-label-sm text-label-sm flex items-center justify-center transition-all';
          numsEl.appendChild(btn);
        }
      }
      document.getElementById('dash-prev-btn').disabled = currentDashPage <= 1;
      document.getElementById('dash-next-btn').disabled = currentDashPage >= totalPages;
    }

    function goToDashPage(p) { currentDashPage = p; renderDashTable(); }
    function goToDashPrevPage() { if (currentDashPage > 1) { currentDashPage--; renderDashTable(); } }
    function goToDashNextPage() {
      const totalPages = Math.max(1, Math.ceil(allLoans.length / perDashPage));
      if (currentDashPage < totalPages) { currentDashPage++; renderDashTable(); }
    }

    function openLoanDetail(loanId) {
      const loan = allLoans.find(l => l.id === loanId);
      if (!loan) return;
      selectedLoanId = loan.id;
      document.getElementById('rowDetailContent').innerHTML = `
        <div class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.03]">
          <div class="w-12 h-12 rounded-full bg-primary-container/20 text-primary flex items-center justify-center font-bold">${escapeHtml(loan.initial)}</div>
          <div>
            <p class="font-semibold text-on-surface text-sm">${escapeHtml(loan.member)}</p>
            <p class="text-xs text-on-surface-variant font-mono">${escapeHtml(loan.nim)} • ${escapeHtml(loan.code)}</p>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs">
          <div class="p-3 rounded-lg bg-white/[0.03]"><p class="text-on-surface-variant mb-1">Judul E-Book</p><p class="font-semibold text-on-surface">${escapeHtml(loan.book)}</p></div>
          <div class="p-3 rounded-lg bg-white/[0.03]"><p class="text-on-surface-variant mb-1">Tgl Pinjam / Tempo</p><p class="font-semibold text-on-surface">${escapeHtml(loan.pinjam)} → ${escapeHtml(loan.tempo)}</p></div>
          <div class="p-3 rounded-lg bg-white/[0.03]"><p class="text-on-surface-variant mb-1">Tgl Kembali</p><p class="font-semibold text-on-surface">${escapeHtml(loan.kembali)}</p></div>
          <div class="p-3 rounded-lg bg-white/[0.03]"><p class="text-on-surface-variant mb-1">Status</p><p class="font-semibold text-primary">${escapeHtml(loan.status)}</p></div>
        </div>
      `;
      const retBtn = document.getElementById('returnLoanBtn');
      if (retBtn) {
        retBtn.classList.toggle('hidden', !IS_ADMIN || Boolean(loan.return_date));
      }
      openModal('rowDetailModal');
    }

    async function returnSelectedLoan() {
      if (!selectedLoanId) return;
      const fd = new FormData();
      fd.append('csrf', CSRF_TOKEN);
      fd.append('action', 'return_loan');
      fd.append('loan_id', String(selectedLoanId));
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showToast(data.message, 'success');
        closeModal('rowDetailModal');
        setTimeout(() => location.reload(), 500);
      } else {
        showToast(data.message || 'Gagal memperbarui.', 'error');
      }
    }

    async function issueNewLoan() {
      const fd = new FormData();
      fd.append('csrf', CSRF_TOKEN);
      fd.append('action', 'new_loan');
      fd.append('member_name', document.getElementById('loan-member-input').value);
      fd.append('member_id', document.getElementById('loan-member-id-input').value);
      fd.append('book_id', document.getElementById('loan-book-select').value);
      fd.append('loan_date', document.getElementById('loan-date-input').value);
      fd.append('due_date', document.getElementById('due-date-input').value);

      const res = await fetch('layout.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        allLoans = data.loans;
        document.getElementById('kpi-active-loans').textContent = String(data.activeCount);
        currentDashPage = 1;
        renderDashTable();
      <?php if ($accessDenied): ?>
        showToast('Akses ditolak: fitur tersebut khusus Pustakawan / Admin.', 'error', 4000);
      <?php endif; ?>
        showToast(data.message, 'success');
        closeModal('newLoanModal');
      if (IS_ADMIN) {
        document.getElementById('loan-member-input').value = '';
        document.getElementById('loan-member-id-input').value = '';
      }
      } else {
        showToast(data.message || 'Gagal memproses peminjaman.', 'error');
      }
    }

    async function saveDashboardSettings() {
      const fd = new FormData();
      fd.append('csrf', CSRF_TOKEN);
      fd.append('action', 'save_settings');
      fd.append('profile_name', document.getElementById('settingsProfileName').value);
      const fineEl = document.getElementById('settingsFinePerDay');
      const maxDaysEl = document.getElementById('settingsMaxDays');
      if (fineEl) fd.append('fine_per_day', fineEl.value);
      if (maxDaysEl) fd.append('max_loan_days', maxDaysEl.value);
      const res = await fetch('api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showToast(data.message, 'success');
        closeModal('settingsModal');
        setTimeout(() => location.reload(), 600);
      } else {
        showToast(data.message || 'Gagal menyimpan pengaturan.', 'error');
      }
    }

    function animateBarChart(vals, pcts) {
      const maxVal = Math.max(1, ...vals);
      ['bar-tech', 'bar-biz', 'bar-sci', 'bar-fic'].forEach((id, i) => {
        const bar = document.getElementById(id);
        const valEl = document.getElementById(['val-tech', 'val-biz', 'val-sci', 'val-fic'][i]);
        const pctEl = document.getElementById(['pct-tech', 'pct-biz', 'pct-sci', 'pct-fic'][i]);
        if (bar) bar.style.height = Math.max(12, Math.round((vals[i] / maxVal) * 90)) + '%';
        if (valEl) valEl.textContent = String(vals[i]);
        if (pctEl) pctEl.textContent = pcts[i];
      });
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

      const today = new Date();
      const nextWeek = new Date(today);
      nextWeek.setDate(today.getDate() + <?= (int) $settings['max_loan_days'] ?>);
      document.getElementById('loan-date-input').value = today.toISOString().split('T')[0];
      document.getElementById('due-date-input').value = nextWeek.toISOString().split('T')[0];

      const monthVals = <?= json_encode(array_values($monthCounts)) ?>;
      const monthPcts = <?= json_encode(array_values($monthPcts)) ?>;
      const yearVals  = <?= json_encode(array_values($yearCounts)) ?>;
      const yearPcts  = <?= json_encode(array_values($yearPcts)) ?>;

      animateBarChart(monthVals, monthPcts);

      const toggleBulan = document.getElementById('toggle-bulan');
      const toggleTahun = document.getElementById('toggle-tahun');
      toggleBulan?.addEventListener('click', () => {
        toggleBulan.className = 'px-3 py-1 rounded-lg text-on-primary bg-primary-container font-label-sm text-label-sm shadow-sm transition-all';
        toggleTahun.className = 'px-3 py-1 rounded-lg text-on-surface-variant hover:text-on-surface font-label-sm text-label-sm transition-all';
        animateBarChart(monthVals, monthPcts);
      });
      toggleTahun?.addEventListener('click', () => {
        toggleTahun.className = 'px-3 py-1 rounded-lg text-on-primary bg-primary-container font-label-sm text-label-sm shadow-sm transition-all';
        toggleBulan.className = 'px-3 py-1 rounded-lg text-on-surface-variant hover:text-on-surface font-label-sm text-label-sm transition-all';
        animateBarChart(yearVals, yearPcts);
      });

      document.getElementById('global-search')?.addEventListener('input', (e) => {
        dashQuery = e.target.value.toLowerCase().trim();
        currentDashPage = 1;
        renderDashTable();
      <?php if ($accessDenied): ?>
        showToast('Akses ditolak: fitur tersebut khusus Pustakawan / Admin.', 'error', 4000);
      <?php endif; ?>
      });

      const uptimeStart = Date.now();
      setInterval(() => {
        const el = document.getElementById('uptime-display');
        if (!el) return;
        const diff = Math.floor((Date.now() - uptimeStart) / 1000);
        el.textContent = [Math.floor(diff / 3600), Math.floor((diff % 3600) / 60), diff % 60].map(n => String(n).padStart(2, '0')).join(':');
      }, 1000);

      renderDashTable();
      <?php if ($accessDenied): ?>
        showToast('Akses ditolak: fitur tersebut khusus Pustakawan / Admin.', 'error', 4000);
      <?php endif; ?>
    });
  </script>
</body>
</html>
