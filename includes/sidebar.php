<?php
$activePage = $activePage ?? 'dashboard';
$userIsAdmin = is_admin();

$navItems = [
    [
        'key'   => 'dashboard',
        'label' => $userIsAdmin ? 'Dashboard' : 'Beranda Pinjaman',
        'icon'  => 'dashboard',
        'href'  => 'layout.php',
        'admin' => false,
    ],
    [
        'key'   => 'master-buku',
        'label' => $userIsAdmin ? 'Master Buku' : 'Katalog E-Book',
        'icon'  => 'menu_book',
        'href'  => 'master-buku.php',
        'admin' => false,
    ],
    [
        'key'   => 'form-buku',
        'label' => 'Form Buku',
        'icon'  => 'library_add',
        'href'  => 'form-buku.php',
        'admin' => true,
    ],
    [
        'key'   => 'laporan',
        'label' => 'Laporan',
        'icon'  => 'bar_chart',
        'href'  => 'laporan.php',
        'admin' => true,
    ],
];
?>
<!-- Sidebar Navigasi Utama -->
<aside class="fixed left-0 top-0 h-screen w-72 z-50 flex flex-col justify-between backdrop-blur-2xl bg-surface-container-low/70 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)]">
  <div class="flex flex-col flex-1">
    <div class="h-20 flex items-center gap-3 px-6">
      <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-primary-container via-primary to-secondary flex items-center justify-center shadow-[0_0_15px_rgba(6,182,212,0.45)]">
        <span class="material-symbols-outlined text-surface-container-lowest text-lg font-bold">menu_book</span>
      </div>
      <div class="flex flex-col">
        <span class="font-headline-sm text-headline-sm font-bold tracking-tight text-on-surface">Libro<span class="text-primary">Digital</span></span>
        <span class="font-label-xs text-label-xs uppercase tracking-wider text-on-surface-variant">Sistem E-Perpustakaan</span>
      </div>
    </div>

    <div class="px-4 py-2">
      <p class="px-3 pb-2 font-label-xs text-label-xs uppercase tracking-wider text-outline">Menu Navigasi</p>
      <nav class="space-y-1.5">
        <?php foreach ($navItems as $item): ?>
          <?php if ($item['admin'] && !$userIsAdmin) { continue; } ?>
          <?php $isActive = ($activePage === $item['key']); ?>
          <?php if ($isActive): ?>
            <a aria-current="page" class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 group bg-primary-container text-on-primary font-bold shadow-[0_0_24px_-4px_rgba(6,182,212,0.45)]" data-path="<?= e($item['key']) ?>" href="<?= e($item['href']) ?>">
              <span class="material-symbols-outlined text-on-primary transition-colors text-[22px]"><?= e($item['icon']) ?></span>
              <span><?= e($item['label']) ?></span>
            </a>
          <?php else: ?>
            <a class="flex items-center gap-3.5 px-4 py-3 rounded-xl font-label-md text-label-md text-on-surface-variant hover:bg-surface-variant/40 hover:text-on-surface transition-all duration-200 group" data-path="<?= e($item['key']) ?>" href="<?= e($item['href']) ?>">
              <span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors text-[22px]"><?= e($item['icon']) ?></span>
              <span><?= e($item['label']) ?></span>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>

  <div class="p-4">
    <div class="p-3.5 rounded-xl bg-surface-container/60 backdrop-blur-xl shadow-[0_4px_16px_0_rgba(0,0,0,0.25)] flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0 cursor-pointer" onclick="openModal('settingsModal')">
        <div class="relative flex-shrink-0">
          <div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center text-primary">
            <span class="material-symbols-outlined text-[20px]"><?= $userIsAdmin ? 'shield_person' : 'school' ?></span>
          </div>
          <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-tertiary ring-2 ring-surface-container"></span>
        </div>
        <div class="min-w-0 flex-1">
          <p class="font-label-md text-label-md font-semibold text-on-surface truncate"><?= e($currentUser['name']) ?></p>
          <span class="inline-block px-1.5 py-0.5 rounded font-label-xs text-label-xs <?= $userIsAdmin ? 'bg-primary-container/20 text-primary' : 'bg-secondary-container/30 text-secondary' ?> font-medium"><?= e($currentUser['role_label']) ?></span>
        </div>
      </div>
      <div class="flex items-center gap-1 text-on-surface-variant">
        <button class="p-1.5 rounded-lg hover:bg-surface-variant/60 hover:text-on-surface transition-colors flex items-center justify-center" onclick="openModal('settingsModal')" title="Pengaturan Akun" type="button">
          <span class="material-symbols-outlined text-[18px]">settings</span>
        </button>
        <a class="p-1.5 rounded-lg hover:bg-error-container/30 hover:text-error transition-colors flex items-center justify-center" title="Keluar" href="logout.php">
          <span class="material-symbols-outlined text-[18px]">logout</span>
        </a>
      </div>
    </div>
  </div>
</aside>
