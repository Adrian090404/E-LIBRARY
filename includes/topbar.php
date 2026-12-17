<?php
$searchInputId = $searchInputId ?? 'global-search';
$searchPlaceholder = $searchPlaceholder ?? 'Cari judul, ISBN, atau pengarang...';
?>
<!-- Top Header Bar -->
<header class="fixed top-0 left-72 right-0 h-20 z-40 backdrop-blur-2xl bg-surface-dim/75 shadow-[0_8px_32px_0_rgba(0,0,0,0.37)]">
  <div class="h-20 w-full px-8 flex items-center justify-between gap-6">
    <div class="flex-1 max-w-lg">
      <div class="relative flex items-center w-full">
        <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">search</span>
        <input class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container/50 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="<?= e($searchInputId) ?>" placeholder="<?= e($searchPlaceholder) ?>" type="text">
      </div>
    </div>

    <div class="flex items-center gap-5">
      <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-surface-container/40 text-on-surface-variant font-label-sm text-label-sm">
        <span class="material-symbols-outlined text-primary text-[16px]">event</span>
        <span id="header-current-date"><?= e(getIndonesianDate()) ?></span>
      </div>

      <div class="h-6 w-px bg-surface-variant hidden lg:block"></div>

      <button aria-label="Notifikasi" class="relative p-2 rounded-xl bg-surface-container/40 hover:bg-surface-container/70 text-on-surface-variant hover:text-on-surface transition-colors backdrop-blur-md" onclick="openModal('notificationModal')" type="button">
        <span class="material-symbols-outlined text-[22px]">notifications</span>
        <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-primary shadow-[0_0_8px_#4cd7f6]"></span>
      </button>

      <div class="flex items-center gap-3 pl-2 cursor-pointer" onclick="openModal('settingsModal')">
        <div class="text-right hidden sm:block">
          <p class="font-label-sm text-label-sm font-semibold text-on-surface leading-tight">Selamat Datang, <?= e($currentUser['short_name']) ?></p>
          <div class="flex items-center justify-end gap-1.5 mt-0.5">
            <span class="w-1.5 h-1.5 rounded-full bg-tertiary animate-pulse"></span>
            <span class="font-label-xs text-label-xs text-on-surface-variant">Sistem Aktif (PHP)</span>
          </div>
        </div>
        <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
          <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
        </div>
      </div>
    </div>
  </div>
</header>

