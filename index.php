<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($currentUser !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: layout.php');
    exit;
}

$flashSuccess = '';
$flashError = '';
$openModalOnLoad = '';

if (isset($_GET['auth']) && $_GET['auth'] === 'required') {
    $flashError = 'Silakan masuk terlebih dahulu untuk mengakses portal.';
}

$rememberedIdentity = '';
$rememberedRole = 'admin';
if (!empty($_COOKIE['librodigital_remember'])) {
    $cookieData = json_decode($_COOKIE['librodigital_remember'], true);
    if (is_array($cookieData)) {
        $rememberedIdentity = (string) ($cookieData['identity'] ?? '');
        $rememberedRole = (($cookieData['role'] ?? 'admin') === 'member') ? 'member' : 'admin';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $flashError = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } else {
        $action = (string) ($_POST['action'] ?? 'login');

        if ($action === 'login') {
            $identity = trim((string) ($_POST['identity'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role     = (($_POST['role'] ?? 'admin') === 'member') ? 'member' : 'admin';
            $remember = !empty($_POST['remember']);

            if ($identity === '' || $password === '') {
                $flashError = 'Harap isi semua kolom kredensial!';
            } else {
                $user = find_user_by_identity($identity);
                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $flashError = 'NIP/NIM atau kata sandi salah.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];

                    if ($remember) {
                        setcookie(
                            'librodigital_remember',
                            json_encode(['identity' => $user['identity'], 'role' => $user['role']]),
                            ['expires' => time() + (86400 * 30), 'path' => '/', 'samesite' => 'Lax']
                        );
                    } else {
                        setcookie('librodigital_remember', '', time() - 3600, '/');
                    }

                    header('Location: layout.php');
                    exit;
                }
            }
        } elseif ($action === 'register') {
            $name     = trim((string) ($_POST['reg_name'] ?? ''));
            $type     = trim((string) ($_POST['reg_type'] ?? 'Mahasiswa'));
            $identity = trim((string) ($_POST['reg_identity'] ?? ''));
            $password = (string) ($_POST['reg_password'] ?? '');

            if ($name === '' || $identity === '' || strlen($password) < 6) {
                $flashError = 'Nama, NIM/NIP, dan kata sandi (min. 6 karakter) wajib diisi.';
                $openModalOnLoad = 'registerModal';
            } elseif (find_user_by_identity($identity) !== null) {
                $flashError = 'NIM / NIP sudah terdaftar. Silakan masuk atau reset kata sandi.';
                $openModalOnLoad = 'registerModal';
            } else {
                $users = db_read('users');
                $role = stripos($type, 'Pustakawan') !== false ? 'admin' : 'member';
                $users[] = [
                    'id'            => db_next_id($users),
                    'identity'      => $identity,
                    'name'          => $name,
                    'role'          => $role,
                    'type'          => $type,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'created_at'    => date('Y-m-d H:i:s'),
                ];
                db_write('users', $users);

                $rememberedIdentity = $identity;
                $rememberedRole = $role;
                $flashSuccess = "Akun Sanctuary untuk {$name} ({$identity}) berhasil dibuat! Silakan masuk.";
            }
        } elseif ($action === 'reset_password') {
            $identity    = trim((string) ($_POST['reset_identity'] ?? ''));
            $newPassword = (string) ($_POST['reset_password'] ?? '');

            if ($identity === '' || strlen($newPassword) < 6) {
                $flashError = 'Masukkan NIP/NIM dan kata sandi baru minimal 6 karakter.';
                $openModalOnLoad = 'forgotModal';
            } else {
                $users = db_read('users');
                $updated = false;
                foreach ($users as &$u) {
                    if (strcasecmp($u['identity'], $identity) === 0) {
                        $u['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                        $updated = true;
                        break;
                    }
                }
                unset($u);

                if (!$updated) {
                    $flashError = 'Akun dengan NIP/NIM tersebut tidak ditemukan.';
                    $openModalOnLoad = 'forgotModal';
                } else {
                    db_write('users', $users);
                    $rememberedIdentity = $identity;
                    $flashSuccess = 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.';
                }
            }
        } elseif ($action === 'sso') {
            $user = find_user_by_identity('2108561042');
            if (!$user) {
                $users = db_read('users');
                $user = $users[0] ?? null;
            }
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                header('Location: layout.php');
                exit;
            }
            $flashError = 'Layanan SSO EduID belum tersedia.';
        }
    }
}

$initialRole = $_POST['role'] ?? $rememberedRole;
$initialIdentity = $_POST['identity'] ?? ($rememberedIdentity !== '' ? $rememberedIdentity : ($initialRole === 'member' ? '2108561042' : 'LIB-884029-ADM'));
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="web_standard" name="shell-type">
  <title>Portal LibroDigital - Sign In &amp; Autentikasi</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

  <style>
    @layer base {
      html, body { margin: 0; padding: 0; }
      body { overscroll-behavior: none; }
      main > :first-child { margin-top: 0 !important; }
      main > :last-child { margin-bottom: 0 !important; }
    }
    ::-webkit-scrollbar { display: none; }

    .toast-container { position: fixed; top: 5rem; right: 2rem; z-index: 9999; display: flex; flex-direction: column; gap: 0.5rem; pointer-events: none; }
    .toast { pointer-events: auto; padding: 0.75rem 1.25rem; border-radius: 0.75rem; backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 8px 32px rgba(0,0,0,0.4); display: flex; align-items: center; gap: 0.5rem; font-size: 13px; font-weight: 600; font-family: Inter, sans-serif; transform: translateX(120%); opacity: 0; transition: transform 0.4s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease; max-width: 380px; }
    .toast.show { transform: translateX(0); opacity: 1; }
    .toast.toast-success { background: rgba(30, 70, 50, 0.85); color: #4edea3; border-color: rgba(78,222,163,0.3); }
    .toast.toast-info { background: rgba(15, 40, 60, 0.85); color: #4cd7f6; border-color: rgba(76,215,246,0.3); }
    .toast.toast-warning { background: rgba(60, 45, 10, 0.85); color: #fbbf24; border-color: rgba(251,191,36,0.3); }
    .toast.toast-error { background: rgba(60, 15, 15, 0.85); color: #ffb4ab; border-color: rgba(255,180,171,0.3); }

    .input-error { box-shadow: 0 0 0 2px rgba(255,180,171,0.5) !important; animation: shake 0.4s ease; }
    @keyframes shake { 0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-4px)} 40%,80%{transform:translateX(4px)} }
    @keyframes spin { to { transform: rotate(360deg); } }
    .animate-spin { animation: spin 1s linear infinite; }
  </style>

  <?php include __DIR__ . '/includes/tailwind-config.php'; ?>
</head>
<body class="bg-surface-container-lowest font-sans text-on-surface antialiased min-h-screen relative overflow-x-hidden selection:bg-primary-container selection:text-on-primary-container">

  <!-- Background Glow Orbs -->
  <div class="fixed inset-0 pointer-events-none overflow-hidden z-0">
    <div class="absolute -top-40 -left-40 w-[600px] h-[600px] rounded-full bg-[#3b0764] opacity-35 blur-[120px]"></div>
    <div class="absolute top-1/4 -right-20 w-[550px] h-[550px] rounded-full bg-[#1e1b4b] opacity-45 blur-[140px]"></div>
    <div class="absolute -bottom-32 left-1/3 w-[500px] h-[500px] rounded-full bg-[#0e7490] opacity-30 blur-[130px]"></div>
    <div class="absolute top-1/2 left-1/4 w-[400px] h-[400px] rounded-full bg-[#060e20] opacity-80 blur-[100px]"></div>
  </div>

  <!-- Header Navigation Bar -->
  <header class="fixed top-0 left-0 right-0 w-full z-50 bg-surface-container-lowest/60 backdrop-blur-2xl shadow-[0_1px_8px_rgba(0,0,0,0.25)]">
    <div class="h-16 w-full px-space-md lg:px-margin flex items-center justify-between">
      <div class="flex items-center gap-space-sm cursor-pointer" onclick="openModal('infoModal', 'Tentang LibroDigital', 'LibroDigital adalah portal repositori &amp; sirkulasi perpustakaan digital terintegrasi (PHP <?= e(PHP_VERSION) ?>).')">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-primary-container via-primary to-secondary flex items-center justify-center shadow-[0_0_15px_rgba(6,182,212,0.45)]">
          <span class="material-symbols-outlined text-surface-container-lowest text-lg font-bold">menu_book</span>
        </div>
        <span class="font-headline-sm text-headline-sm tracking-tight text-on-surface font-bold">LibroDigital</span>
        <div class="hidden sm:flex items-center ml-space-md pl-space-md border-l border-white/10">
          <span class="inline-flex items-center px-space-sm py-0.5 rounded-full text-label-xs font-label-xs bg-tertiary-container/20 text-tertiary border border-tertiary-container/30 cursor-pointer hover:bg-tertiary-container/30 transition-all" onclick="event.stopPropagation(); openModal('nodeModal')">
            <span class="w-1.5 h-1.5 rounded-full bg-tertiary animate-pulse mr-1.5"></span>Systems Operational
          </span>
        </div>
      </div>

      <nav class="hidden md:flex items-center gap-space-md">
        <button class="px-space-md py-space-xs transition-all bg-primary-container text-on-primary-container font-label-md text-label-md rounded-xl shadow-[0_0_24px_-4px_rgba(6,182,212,0.45)]" onclick="document.getElementById('identity-input').focus()">Sign In</button>
        <button class="px-space-md py-space-xs rounded-xl font-label-md text-label-md text-on-surface-variant hover:text-on-surface hover:bg-surface-container/40 transition-all" onclick="openModal('registerModal')">Create Sanctuary</button>
        <button class="px-space-md py-space-xs rounded-xl font-label-md text-label-md text-on-surface-variant hover:text-on-surface hover:bg-surface-container/40 transition-all" onclick="openModal('helpModal')">Research Vault Help</button>
        <button class="px-space-md py-space-xs rounded-xl font-label-md text-label-md text-on-surface-variant hover:text-on-surface hover:bg-surface-container/40 transition-all" onclick="openModal('nodeModal')">Node Status</button>
      </nav>

      <div class="flex items-center gap-space-md">
        <button class="w-8 h-8 rounded-full bg-primary flex items-center justify-center shadow-[0_0_16px_rgba(76,215,246,0.4)] hover:scale-105 transition-all" onclick="openModal('registerModal')" title="Daftar Akun Baru">
          <span class="material-symbols-outlined text-on-primary text-[18px]">person_add</span>
        </button>
      </div>
    </div>
  </header>

  <!-- Main Content Area -->
  <main class="relative z-10 w-full pt-16 min-h-[calc(100vh-4rem)] flex flex-col justify-between">
    <div class="flex flex-col w-full min-h-[calc(100vh-4rem)] items-center justify-center p-space-sm sm:p-space-md md:p-space-xl relative overflow-hidden">

      <div class="absolute -top-32 left-1/4 w-96 h-96 rounded-full bg-primary-container/20 blur-[130px] pointer-events-none"></div>
      <div class="absolute bottom-10 right-1/4 w-[28rem] h-[28rem] rounded-full bg-secondary-container/25 blur-[150px] pointer-events-none"></div>
      <div class="absolute top-1/2 -right-20 w-80 h-80 rounded-full bg-tertiary-container/15 blur-[120px] pointer-events-none"></div>

      <!-- Split Card Glassmorphism -->
      <div class="w-full max-w-5xl rounded-xl backdrop-blur-2xl bg-surface-container-lowest/60 shadow-[0_20px_50px_rgba(0,0,0,0.6),inset_0_1px_1px_rgba(255,255,255,0.15)] overflow-hidden z-10 transition-all">
        <div class="grid grid-cols-1 lg:grid-cols-12 min-h-[620px]">

          <!-- Sisi Kiri -->
          <div class="lg:col-span-5 p-space-lg sm:p-space-xl flex flex-col justify-between relative overflow-hidden bg-gradient-to-b from-white/[0.04] to-white/[0.01]">
            <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-primary/10 blur-[80px] pointer-events-none"></div>

            <div class="space-y-space-lg relative z-10">
              <div class="flex items-center gap-space-sm">
                <div class="w-10 h-10 rounded-lg bg-gradient-to-tr from-primary-container via-primary to-secondary flex items-center justify-center shadow-[0_0_20px_rgba(6,182,212,0.45)]">
                  <span class="material-symbols-outlined text-surface-container-lowest text-2xl font-bold">menu_book</span>
                </div>
                <div class="flex flex-col">
                  <span class="font-headline-sm text-headline-sm font-bold tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-on-surface via-primary to-secondary">LibroDigital</span>
                  <span class="font-label-xs text-label-xs tracking-wider text-primary font-semibold uppercase">Knowledge Sanctuary</span>
                </div>
              </div>

              <div class="space-y-space-sm pt-space-xs">
                <span class="inline-flex items-center gap-1.5 px-space-sm py-0.5 rounded-full bg-primary/10 text-primary font-label-xs text-label-xs tracking-wider uppercase font-semibold">
                  <span class="w-1.5 h-1.5 rounded-full bg-primary animate-ping"></span>
                  Portal Repositori &amp; Sirkulasi
                </span>
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight leading-tight">
                  Akses Terpadu Digital Sanctuary.
                </h1>
                <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                  Pusat orkestrasi literasi akademik, pengarsipan naskah riset tersandi, dan pelacakan inventaris pustaka terintegrasi.
                </p>
              </div>

              <div class="space-y-space-xs pt-space-xs">
                <div class="flex items-center gap-space-sm p-space-sm rounded-lg bg-white/[0.03] backdrop-blur-md hover:bg-white/[0.06] transition-all cursor-pointer" onclick="openModal('infoModal', 'Master Collection', 'Tersedia koleksi digital terkurasi yang dapat dibaca, diedit, dan dikelola secara persisten.')">
                  <div class="w-7 h-7 rounded-md bg-tertiary-container/20 text-tertiary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-sm">auto_stories</span>
                  </div>
                  <div class="min-w-0">
                    <p class="font-label-md text-label-md text-on-surface truncate"><?= count(db_read('books')) ?>+ Koleksi Master Terverifikasi</p>
                    <p class="font-label-xs text-label-xs text-on-surface-variant">Monograf, Jurnal &amp; Buku Digital</p>
                  </div>
                </div>

                <div class="flex items-center gap-space-sm p-space-sm rounded-lg bg-white/[0.03] backdrop-blur-md hover:bg-white/[0.06] transition-all cursor-pointer" onclick="openModal('infoModal', 'Autentikasi Terenkripsi', 'Kata sandi disimpan menggunakan password_hash() BCRYPT/Argon2 dan dilindungi token CSRF.')">
                  <div class="w-7 h-7 rounded-md bg-primary-container/20 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-sm">enhanced_encryption</span>
                  </div>
                  <div class="min-w-0">
                    <p class="font-label-md text-label-md text-on-surface truncate">Autentikasi Password Hash &amp; CSRF</p>
                    <p class="font-label-xs text-label-xs text-on-surface-variant">Verifikasi sesi aktif &amp; proteksi formulir</p>
                  </div>
                </div>

                <div class="flex items-center gap-space-sm p-space-sm rounded-lg bg-white/[0.03] backdrop-blur-md hover:bg-white/[0.06] transition-all cursor-pointer" onclick="openModal('infoModal', 'SSO Kampus & EduID', 'Gunakan tombol Autentikasi SSO EduID untuk masuk cepat sebagai akun Sivitas Mahasiswa.')">
                  <div class="w-7 h-7 rounded-md bg-secondary-container/30 text-secondary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-sm">hub</span>
                  </div>
                  <div class="min-w-0">
                    <p class="font-label-md text-label-md text-on-surface truncate">Federasi Kampus &amp; EduID SSO</p>
                    <p class="font-label-xs text-label-xs text-on-surface-variant">Sinkronisasi repositori lintas fakultas</p>
                  </div>
                </div>
              </div>
            </div>

            <div class="pt-space-lg relative z-10">
              <div class="p-space-sm rounded-xl bg-surface-container-high/40 backdrop-blur-xl flex items-center justify-between cursor-pointer hover:bg-surface-container-high/60 transition-all" onclick="openModal('nodeModal')">
                <div class="flex items-center gap-2">
                  <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-tertiary opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-tertiary"></span>
                  </span>
                  <span class="font-label-xs text-label-xs text-on-surface font-medium">Node Inti Jakarta-1 Aktif</span>
                </div>
                <span class="font-label-xs text-label-xs text-on-surface-variant font-mono bg-white/5 px-2 py-0.5 rounded">PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> • <?= count(db_read('users')) ?> Akun</span>
              </div>
            </div>
          </div>

          <!-- Sisi Kanan: Form Autentikasi -->
          <div class="lg:col-span-7 p-space-lg sm:p-space-xl flex flex-col justify-center bg-surface-container-low/40 backdrop-blur-xl">
            <div class="max-w-md w-full mx-auto space-y-space-md">
              <div class="space-y-1">
                <h2 class="font-headline-md text-headline-md font-bold text-on-surface tracking-tight">Masuk ke Portal</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Pilih profil kredensial untuk melanjutkan eksplorasi pustaka.</p>
              </div>

              <?php if ($flashError !== ''): ?>
                <div class="p-3 rounded-xl bg-error-container/40 border border-error/40 text-error text-xs font-semibold flex items-center gap-2">
                  <span class="material-symbols-outlined text-base">error</span>
                  <span><?= e($flashError) ?></span>
                </div>
              <?php endif; ?>
              <?php if ($flashSuccess !== ''): ?>
                <div class="p-3 rounded-xl bg-tertiary-container/25 border border-tertiary/40 text-tertiary text-xs font-semibold flex items-center gap-2">
                  <span class="material-symbols-outlined text-base">check_circle</span>
                  <span><?= e($flashSuccess) ?></span>
                </div>
              <?php endif; ?>

              <!-- Tab Pemilih Peran -->
              <div class="p-1 rounded-xl bg-surface-container-highest/60 flex items-center gap-1 backdrop-blur-md">
                <button class="flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all <?= $initialRole === 'admin' ? 'bg-primary-container text-on-primary-container font-semibold shadow-[0_0_18px_rgba(6,182,212,0.4)]' : 'text-on-surface-variant hover:text-on-surface' ?> flex items-center justify-center gap-1.5" id="role-admin" onclick="switchRole('admin')" type="button">
                  <span class="material-symbols-outlined text-base">badge</span>
                  Pustakawan / Admin
                </button>
                <button class="flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all <?= $initialRole === 'member' ? 'bg-primary-container text-on-primary-container font-semibold shadow-[0_0_18px_rgba(6,182,212,0.4)]' : 'text-on-surface-variant hover:text-on-surface' ?> flex items-center justify-center gap-1.5" id="role-member" onclick="switchRole('member')" type="button">
                  <span class="material-symbols-outlined text-base">school</span>
                  Sivitas Mahasiswa
                </button>
              </div>

              <!-- Form Login -->
              <form action="index.php" class="space-y-space-md" id="auth-form" method="POST" onsubmit="event.preventDefault(); triggerAuth();">
                <?= csrf_field() ?>
                <input name="action" type="hidden" value="login">
                <input id="role-input" name="role" type="hidden" value="<?= e($initialRole) ?>">

                <div class="space-y-1.5">
                  <label class="font-label-md text-label-md text-on-surface font-medium flex items-center justify-between" for="identity-input" id="identity-label">
                    <?php if ($initialRole === 'member'): ?>
                      <span>Nomor Induk Mahasiswa (NIM)</span>
                      <span class="font-label-xs text-label-xs text-secondary font-mono">Demo: 2108561042</span>
                    <?php else: ?>
                      <span>NIP / ID Pustakawan</span>
                      <span class="font-label-xs text-label-xs text-primary font-mono">Demo: LIB-884029-ADM</span>
                    <?php endif; ?>
                  </label>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3 text-on-surface-variant text-lg pointer-events-none">fingerprint</span>
                    <input class="w-full h-11 pl-10 pr-4 rounded-xl bg-white/[0.05] hover:bg-white/[0.08] focus:bg-white/[0.1] font-body-sm text-body-sm text-on-surface placeholder:text-on-surface-variant/50 outline-none transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.4)] focus:shadow-[0_0_20px_rgba(6,182,212,0.35)]" id="identity-input" name="identity" placeholder="Masukkan NIP atau NIM" required="" type="text" value="<?= e($initialIdentity) ?>">
                  </div>
                </div>

                <div class="space-y-1.5">
                  <div class="flex items-center justify-between">
                    <label class="font-label-md text-label-md text-on-surface font-medium" for="password-input">Kata Sandi</label>
                    <button class="font-label-xs text-label-xs text-primary hover:text-primary-fixed-dim transition-colors" onclick="openModal('forgotModal')" type="button">Lupa Kata Sandi?</button>
                  </div>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3 text-on-surface-variant text-lg pointer-events-none">key</span>
                    <input class="w-full h-11 pl-10 pr-11 rounded-xl bg-white/[0.05] hover:bg-white/[0.08] focus:bg-white/[0.1] font-body-sm text-body-sm text-on-surface placeholder:text-on-surface-variant/50 outline-none transition-all shadow-[inset_0_1px_2px_rgba(0,0,0,0.4)] focus:shadow-[0_0_20px_rgba(6,182,212,0.35)]" id="password-input" name="password" placeholder="••••••••••••" required="" type="password" value="<?= e($initialRole === 'member' ? 'Mahasiswa@2024' : 'MasterArchivist@2024') ?>">
                    <button aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-3 text-on-surface-variant hover:text-on-surface p-1 rounded transition-colors flex items-center justify-center" onclick="togglePasswordVisibility()" type="button">
                      <span class="material-symbols-outlined text-lg" id="pwd-icon">visibility</span>
                    </button>
                  </div>
                </div>

                <!-- Ingat Sesi -->
                <div class="flex items-center justify-between pt-0.5">
                  <label class="flex items-center gap-2 cursor-pointer select-none">
                    <div class="relative flex items-center">
                      <input checked="" class="peer sr-only" id="remember-me" name="remember" type="checkbox" value="1">
                      <div class="w-4 h-4 rounded bg-white/[0.08] peer-checked:bg-primary transition-all flex items-center justify-center">
                        <span class="material-symbols-outlined text-xs text-on-primary font-bold opacity-0 peer-checked:opacity-100 transition-opacity">check</span>
                      </div>
                    </div>
                    <span class="font-label-sm text-label-sm text-on-surface-variant hover:text-on-surface transition-colors">Ingat sesi di perangkat ini</span>
                  </label>
                  <button class="inline-flex items-center gap-1 font-label-xs text-label-xs text-primary hover:underline" onclick="openModal('registerModal')" type="button">
                    <span class="material-symbols-outlined text-xs">person_add</span>
                    Buat Akun Baru
                  </button>
                </div>

                <button class="w-full h-12 rounded-xl bg-gradient-to-r from-primary-container via-primary to-secondary-container text-on-primary-container font-label-md text-label-md font-bold flex items-center justify-center gap-2 shadow-[0_0_24px_rgba(6,182,212,0.45)] hover:shadow-[0_0_36px_rgba(6,182,212,0.65)] hover:-translate-y-0.5 transition-all" id="submit-btn" type="submit">
                  <span><?= $initialRole === 'member' ? 'Masuk ke Ruang Baca' : 'Otorisasi & Masuk Dashboard' ?></span>
                  <span class="material-symbols-outlined text-lg">arrow_forward</span>
                </button>
              </form>

              <div class="relative flex items-center justify-center pt-space-xs">
                <div class="w-full h-[1px] bg-gradient-to-r from-transparent via-white/15 to-transparent"></div>
                <span class="absolute px-3 bg-surface-container-lowest/80 rounded-full font-label-xs text-label-xs text-on-surface-variant uppercase tracking-wider backdrop-blur-md">atau alternatif akses</span>
              </div>

              <form action="index.php" method="POST">
                <?= csrf_field() ?>
                <input name="action" type="hidden" value="sso">
                <button class="w-full h-11 px-space-md rounded-xl bg-white/[0.04] hover:bg-white/[0.08] text-on-surface font-label-md text-label-md flex items-center justify-center gap-2.5 transition-all shadow-[inset_0_1px_1px_rgba(255,255,255,0.1)] hover:shadow-[0_0_20px_rgba(208,188,255,0.25)]" type="submit">
                  <span class="material-symbols-outlined text-secondary text-xl">account_balance</span>
                  <span>Autentikasi SSO EduID / Kemendikbud</span>
                </button>
              </form>

              <div class="p-space-sm rounded-xl bg-white/[0.02] flex items-center justify-between gap-space-sm text-on-surface-variant">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-primary text-base">support_agent</span>
                  <span class="font-body-sm text-body-sm">Kendala otentikasi akun?</span>
                </div>
                <button class="font-label-sm text-label-sm text-primary hover:underline font-medium" onclick="openModal('helpModal')" type="button">Bantuan TI Perpustakaan</button>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </main>

  <div class="toast-container" id="toastContainer"></div>

  <footer class="relative z-10 w-full bg-surface-container-lowest/70 backdrop-blur-xl py-space-md">
    <div class="w-full px-space-md lg:px-margin flex flex-col sm:flex-row items-center justify-between gap-space-sm text-center sm:text-left">
      <div class="flex items-center gap-space-sm">
        <span class="font-body-sm text-body-sm text-on-surface-variant">© <?= e(date('Y')) ?> LibroDigital Platform. Encrypted Research Sanctuary.</span>
      </div>
      <div class="flex items-center gap-space-md">
        <button class="font-label-sm text-label-sm text-on-surface-variant hover:text-on-surface transition-colors" onclick="openModal('infoModal', 'Protokol Keamanan', 'Kepatuhan ISO/IEC 27001 &amp; Perlindungan Privasi Data Riset.')">Security Protocol</button>
        <button class="font-label-sm text-label-sm text-on-surface-variant hover:text-on-surface transition-colors" onclick="openModal('infoModal', 'Ketentuan Akses Pengetahuan', 'Penggunaan e-book dan jurnal dilindungi oleh Lisensi Hak Cipta Perguruan Tinggi.')">Terms of Knowledge Access</button>
        <button class="font-label-sm text-label-sm text-on-surface-variant hover:text-on-surface transition-colors" onclick="openModal('nodeModal')">Telemetry Node</button>
      </div>
    </div>
  </footer>

  <!-- Universal Info Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden opacity-0 transition-opacity duration-300" id="genericModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4 relative transform scale-95 transition-transform duration-300">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2" id="modalTitle">Judul Modal</h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1 rounded-lg" onclick="closeModal('genericModal')"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="text-body-sm text-on-surface-variant leading-relaxed" id="modalBody">Konten modal...</div>
      <div class="pt-2 flex justify-end gap-2">
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" onclick="closeModal('genericModal')">Mengerti</button>
      </div>
    </div>
  </div>

  <!-- 1. Forgot Password Modal (Reset Nyata ke users.json) -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="forgotModal">
    <form action="index.php" class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4" method="POST">
      <?= csrf_field() ?>
      <input name="action" type="hidden" value="reset_password">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">lock_reset</span>
          Reset Kata Sandi
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('forgotModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <p class="text-body-sm text-on-surface-variant">Masukkan NIP/NIM terdaftar dan kata sandi baru Anda.</p>
      <div class="space-y-3">
        <div>
          <label class="font-label-sm text-label-sm text-on-surface">NIP / NIM Terdaftar</label>
          <input class="w-full h-11 px-4 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary mt-1" name="reset_identity" placeholder="contoh: LIB-884029-ADM atau 2108561042" required="" type="text">
        </div>
        <div>
          <label class="font-label-sm text-label-sm text-on-surface">Kata Sandi Baru (min. 6 karakter)</label>
          <input class="w-full h-11 px-4 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary mt-1" minlength="6" name="reset_password" placeholder="••••••••" required="" type="password">
        </div>
      </div>
      <div class="pt-2 flex justify-end gap-3">
        <button class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-on-surface font-label-md text-label-md" onclick="closeModal('forgotModal')" type="button">Batal</button>
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" type="submit">Simpan Kata Sandi Baru</button>
      </div>
    </form>
  </div>

  <!-- 2. Register Modal (Create Sanctuary - Simpan Nyata ke users.json) -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="registerModal">
    <form action="index.php" class="w-full max-w-lg rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4" method="POST">
      <?= csrf_field() ?>
      <input name="action" type="hidden" value="register">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary">domain_add</span>
          Permohonan Akun Sanctuary
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('registerModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-3">
        <div>
          <label class="font-label-sm text-label-sm text-on-surface">Nama Lengkap</label>
          <input class="w-full h-10 px-3 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary text-sm mt-1" name="reg_name" placeholder="Nama &amp; Gelar Akademik" required="" type="text">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="font-label-sm text-label-sm text-on-surface">Peran / Status</label>
            <select class="w-full h-10 px-3 rounded-xl bg-surface-container text-on-surface border border-white/10 outline-none text-sm mt-1" name="reg_type">
              <option value="Mahasiswa">Mahasiswa Aktif</option>
              <option value="Dosen / Peneliti">Dosen / Peneliti</option>
              <option value="Pustakawan">Pustakawan / Admin</option>
            </select>
          </div>
          <div>
            <label class="font-label-sm text-label-sm text-on-surface">NIM / NIP</label>
            <input class="w-full h-10 px-3 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary text-sm mt-1" name="reg_identity" placeholder="Nomor Induk" required="" type="text">
          </div>
        </div>
        <div>
          <label class="font-label-sm text-label-sm text-on-surface">Kata Sandi (min. 6 karakter)</label>
          <input class="w-full h-10 px-3 rounded-xl bg-white/[0.05] text-on-surface border border-white/10 outline-none focus:border-primary text-sm mt-1" minlength="6" name="reg_password" placeholder="Buat kata sandi" required="" type="password">
        </div>
      </div>
      <div class="pt-2 flex justify-end gap-3">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('registerModal')" type="button">Batal</button>
        <button class="px-4 py-2 rounded-xl bg-gradient-to-r from-primary-container to-secondary-container text-on-primary-container font-label-md text-label-md font-bold" type="submit">Daftar Akun</button>
      </div>
    </form>
  </div>

  <!-- 3. Node Telemetry Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="nodeModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-tertiary">dns</span>
          Status Telemetri Server Node
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('nodeModal')"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-2 text-sm">
        <div class="flex justify-between p-2 rounded bg-white/5"><span class="text-on-surface-variant">Cluster Node:</span><span class="font-mono text-tertiary font-bold">Jakarta-1 (ID: JKT-8840)</span></div>
        <div class="flex justify-between p-2 rounded bg-white/5"><span class="text-on-surface-variant">Runtime Server:</span><span class="font-mono text-primary font-bold">PHP <?= e(PHP_VERSION) ?></span></div>
        <div class="flex justify-between p-2 rounded bg-white/5"><span class="text-on-surface-variant">Total Buku / Peminjaman:</span><span class="font-mono text-tertiary font-bold"><?= count(db_read('books')) ?> / <?= count(db_read('loans')) ?></span></div>
        <div class="flex justify-between p-2 rounded bg-white/5"><span class="text-on-surface-variant">Penyimpanan Data:</span><span class="font-mono text-on-surface">JSON Persistent (/data)</span></div>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" onclick="closeModal('nodeModal')">Tutup Telemetri</button>
      </div>
    </div>
  </div>

  <!-- 4. Help Desk Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="helpModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">support_agent</span>
          Bantuan TI &amp; Help Desk
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('helpModal')"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="space-y-3 text-body-sm text-on-surface-variant">
        <p>Akun bawaan untuk pengujian sistem:</p>
        <div class="p-3 rounded-xl bg-white/5 space-y-1.5 text-xs font-mono">
          <p class="text-primary">Admin: LIB-884029-ADM / MasterArchivist@2024</p>
          <p class="text-secondary">Mahasiswa: 2108561042 / Mahasiswa@2024</p>
        </div>
        <p class="text-xs">Atau buat akun baru lewat tombol <strong>Create Sanctuary</strong>.</p>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-primary-container text-on-primary-container font-label-md text-label-md font-bold" onclick="closeModal('helpModal')">Mengerti</button>
      </div>
    </div>
  </div>

  <script>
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

    let currentRole = <?= json_encode($initialRole) ?>;

    document.addEventListener('DOMContentLoaded', () => {
      <?php if ($flashError !== ''): ?>
        showToast(<?= json_encode($flashError) ?>, 'error');
      <?php endif; ?>
      <?php if ($flashSuccess !== ''): ?>
        showToast(<?= json_encode($flashSuccess) ?>, 'success', 4500);
      <?php endif; ?>
      <?php if ($openModalOnLoad !== ''): ?>
        openModal(<?= json_encode($openModalOnLoad) ?>);
      <?php endif; ?>

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          ['genericModal','forgotModal','registerModal','nodeModal','helpModal'].forEach(id => {
            const m = document.getElementById(id);
            if (m && !m.classList.contains('hidden')) closeModal(id);
          });
        }
      });

      ['genericModal','forgotModal','registerModal','nodeModal','helpModal'].forEach(id => {
        const modal = document.getElementById(id);
        if (modal) {
          modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(id);
          });
        }
      });
    });

    function switchRole(role) {
      currentRole = role;
      document.getElementById('role-input').value = role;

      const adminBtn = document.getElementById('role-admin');
      const memberBtn = document.getElementById('role-member');
      const idLabel = document.getElementById('identity-label');
      const idInput = document.getElementById('identity-input');
      const pwdInput = document.getElementById('password-input');
      const submitBtn = document.getElementById('submit-btn');

      if (role === 'admin') {
        adminBtn.className = 'flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all bg-primary-container text-on-primary-container font-semibold shadow-[0_0_18px_rgba(6,182,212,0.4)] flex items-center justify-center gap-1.5';
        memberBtn.className = 'flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all text-on-surface-variant hover:text-on-surface flex items-center justify-center gap-1.5';
        idLabel.innerHTML = '<span>NIP / ID Pustakawan</span><span class="font-label-xs text-label-xs text-primary font-mono">Demo: LIB-884029-ADM</span>';
        idInput.value = 'LIB-884029-ADM';
        pwdInput.value = 'MasterArchivist@2024';
        submitBtn.querySelector('span:first-child').innerText = 'Otorisasi & Masuk Dashboard';
      } else {
        memberBtn.className = 'flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all bg-primary-container text-on-primary-container font-semibold shadow-[0_0_18px_rgba(6,182,212,0.4)] flex items-center justify-center gap-1.5';
        adminBtn.className = 'flex-1 py-2 px-space-sm rounded-lg font-label-md text-label-md text-center transition-all text-on-surface-variant hover:text-on-surface flex items-center justify-center gap-1.5';
        idLabel.innerHTML = '<span>Nomor Induk Mahasiswa (NIM)</span><span class="font-label-xs text-label-xs text-secondary font-mono">Demo: 2108561042</span>';
        idInput.value = '2108561042';
        pwdInput.value = 'Mahasiswa@2024';
        submitBtn.querySelector('span:first-child').innerText = 'Masuk ke Ruang Baca';
      }
    }

    function togglePasswordVisibility() {
      const pwdInput = document.getElementById('password-input');
      const pwdIcon = document.getElementById('pwd-icon');
      if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        pwdIcon.innerText = 'visibility_off';
      } else {
        pwdInput.type = 'password';
        pwdIcon.innerText = 'visibility';
      }
    }

    function triggerAuth() {
      const form = document.getElementById('auth-form');
      const idInput = document.getElementById('identity-input');
      const pwdInput = document.getElementById('password-input');
      const submitBtn = document.getElementById('submit-btn');

      let hasError = false;
      [idInput, pwdInput].forEach(input => {
        input.classList.remove('input-error');
        if (!input.value.trim()) {
          input.classList.add('input-error');
          hasError = true;
        }
      });
      if (hasError) {
        showToast('Harap isi semua kolom kredensial!', 'error');
        return;
      }

      submitBtn.disabled = true;
      submitBtn.style.opacity = '0.8';
      submitBtn.innerHTML = '<span class="material-symbols-outlined animate-spin text-lg">sync</span><span>Memverifikasi Kredensial...</span>';
      form.submit();
    }

    function openModal(id, title = null, body = null) {
      const modal = document.getElementById(id);
      if (!modal) return;
      if (id === 'genericModal') {
        if (title) document.getElementById('modalTitle').innerText = title;
        if (body) document.getElementById('modalBody').innerText = body;
      }
      modal.classList.remove('hidden');
      setTimeout(() => {
        modal.classList.remove('opacity-0');
        const card = modal.querySelector('div, form');
        if (card) card.classList.remove('scale-95');
      }, 10);
    }

    function closeModal(id) {
      const modal = document.getElementById(id);
      if (!modal) return;
      modal.classList.add('opacity-0');
      const card = modal.querySelector('div, form');
      if (card) card.classList.add('scale-95');
      setTimeout(() => {
        modal.classList.add('hidden');
      }, 300);
    }
  </script>
</body>
</html>
