<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin_page();

$activePage = 'form-buku';
$searchInputId = 'global-search';

$saveSuccess = false;
$savedCollectionId = '';
$savedBookTitle = '';
$formError = '';

$formData = [
    'title'     => '',
    'isbn'      => '',
    'author'    => '',
    'publisher' => '',
    'year'      => date('Y'),
    'category'  => 'Teknologi',
    'synopsis'  => '',
    'tags'      => ['SoftwareEngineering', 'Architecture'],
];

$categories = [
    'Teknologi' => 'Teknologi & Komputer',
    'Sains'     => 'Sains & Matematika',
    'Bisnis'    => 'Bisnis & Manajemen',
    'Fiksi'     => 'Sastra & Fiksi',
    'Edukasi'   => 'Pendidikan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $formError = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $formData['title']     = trim((string) ($_POST['title'] ?? ''));
        $formData['isbn']      = trim((string) ($_POST['isbn'] ?? ''));
        $formData['author']    = trim((string) ($_POST['author'] ?? ''));
        $formData['publisher'] = trim((string) ($_POST['publisher'] ?? ''));
        $formData['year']      = trim((string) ($_POST['year'] ?? date('Y')));
        $formData['category']  = trim((string) ($_POST['category'] ?? 'Teknologi'));
        $formData['synopsis']  = trim((string) ($_POST['synopsis'] ?? ''));
        $rawTags               = trim((string) ($_POST['tags'] ?? ''));
        $formData['tags']      = array_values(array_filter(array_map('trim', explode(',', $rawTags))));

        if (!isset($categories[$formData['category']])) {
            $formData['category'] = 'Teknologi';
        }

        $cleanIsbn = preg_replace('/[^0-9]/', '', $formData['isbn']);

        if ($formData['title'] === '' || $formData['author'] === '' || $formData['publisher'] === '') {
            $formError = 'Judul, pengarang, dan penerbit wajib diisi.';
        } elseif (strlen($cleanIsbn) !== 13) {
            $formError = 'ISBN harus berupa 13 digit angka valid (contoh: 9780134494166).';
        } else {
            $uploadedBookFile = '';
            $detectedFormat = 'PDF';

            if (!empty($_FILES['ebook_file']['name']) && $_FILES['ebook_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['ebook_file']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['pdf', 'epub'], true)) {
                    $formError = 'Format berkas harus PDF atau EPUB.';
                } elseif ((int) $_FILES['ebook_file']['size'] > 5 * 1024 * 1024) {
                    $formError = 'Ukuran berkas maksimal 5 MB.';
                } else {
                    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['ebook_file']['name']));
                    $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'books' . DIRECTORY_SEPARATOR . $safeName;
                    if (move_uploaded_file($_FILES['ebook_file']['tmp_name'], $dest)) {
                        $uploadedBookFile = 'uploads/books/' . $safeName;
                        $detectedFormat = strtoupper($ext);
                    }
                }
            }

            $uploadedCoverFile = '';
            if ($formError === '' && !empty($_FILES['cover_file']['name']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['cover_file']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $formError = 'Format cover harus JPG, PNG, atau WEBP.';
                } elseif ((int) $_FILES['cover_file']['size'] > 2 * 1024 * 1024) {
                    $formError = 'Ukuran cover maksimal 2 MB.';
                } else {
                    $safeCover = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['cover_file']['name']));
                    $destCover = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'covers' . DIRECTORY_SEPARATOR . $safeCover;
                    if (move_uploaded_file($_FILES['cover_file']['tmp_name'], $destCover)) {
                        $uploadedCoverFile = 'uploads/covers/' . $safeCover;
                    }
                }
            }

            if ($formError === '') {
                $books = db_read('books');
                $newId = db_next_id($books);
                $style = category_style($formData['category']);

                $books[] = [
                    'id'         => $newId,
                    'title'      => $formData['title'],
                    'isbn'       => $cleanIsbn,
                    'category'   => $formData['category'],
                    'author'     => $formData['author'],
                    'publisher'  => $formData['publisher'],
                    'year'       => (int) $formData['year'],
                    'format'     => $detectedFormat,
                    'icon'       => $style['icon'],
                    'gradient'   => $style['gradient'],
                    'iconColor'  => $style['iconColor'],
                    'synopsis'   => $formData['synopsis'],
                    'tags'       => $formData['tags'],
                    'file'       => $uploadedBookFile,
                    'cover'      => $uploadedCoverFile,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                db_write('books', $books);

                $saveSuccess = true;
                $savedCollectionId = sprintf('LIB-%s-%04d', date('Y'), $newId);
                $savedBookTitle = $formData['title'];
            }
        }
    }
}

$cleanIsbnVal = preg_replace('/[^0-9]/', '', $formData['isbn']);
$isIsbnValid = $cleanIsbnVal !== '' && strlen($cleanIsbnVal) === 13;
?>
<!DOCTYPE html>
<html class="dark" lang="id">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="web_dashboard" name="shell-type">
  <title>LibroDigital - Form Tambah Koleksi E-Book</title>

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

        <div class="relative w-full max-w-6xl mx-auto mb-6">
          <div class="absolute -top-10 left-1/4 w-96 h-96 rounded-full bg-primary-container/15 blur-[120px] pointer-events-none"></div>
          <div class="absolute top-20 right-10 w-80 h-80 rounded-full bg-secondary-container/20 blur-[110px] pointer-events-none"></div>

          <!-- Breadcrumb -->
          <div class="flex flex-wrap items-center justify-between gap-4 mb-4 pt-4">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 font-label-sm text-label-sm text-on-surface-variant">
              <a class="hover:text-primary transition-colors flex items-center gap-1" href="master-buku.php">
                <span class="material-symbols-outlined text-[16px]">menu_book</span>
                <span>Master Buku</span>
              </a>
              <span class="text-outline">/</span>
              <span class="text-primary font-semibold">Tambah Koleksi Baru</span>
            </nav>
            <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container-high/60 backdrop-blur-md shadow-sm">
              <span class="w-2 h-2 rounded-full bg-tertiary shadow-[0_0_8px_#4edea3]"></span>
              <span class="font-label-xs text-label-xs tracking-wider uppercase text-on-surface-variant">Mode Entri Dokumen Digital</span>
            </div>
          </div>

          <!-- Header Block -->
          <div class="relative p-6 md:p-8 rounded-2xl bg-surface-container/40 backdrop-blur-xl shadow-lg mb-8 overflow-hidden">
            <div class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full bg-primary/10 blur-3xl pointer-events-none"></div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
              <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-md bg-primary-container/20 text-primary font-label-xs text-label-xs uppercase tracking-wider mb-2">
                  <span>Repository Ingestion</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">
                  Form Tambah Koleksi E-Book
                </h1>
                <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                  Masukkan informasi metadata buku digital dan unggah berkas master ke dalam repositori pusat.
                </p>
              </div>
              <div class="flex items-center gap-3 self-start md:self-auto bg-surface-container-lowest/50 p-2 rounded-xl backdrop-blur-md">
                <div class="w-10 h-10 rounded-lg bg-surface-variant/80 flex items-center justify-center text-primary">
                  <span class="material-symbols-outlined text-[24px]">auto_stories</span>
                </div>
                <div class="pr-2 text-right">
                  <span class="block font-label-xs text-label-xs uppercase text-outline">Versi Format</span>
                  <span class="font-label-sm text-label-sm font-semibold text-on-surface">PDF / ePub 3.2</span>
                </div>
              </div>
            </div>
          </div>

          <?php if ($formError !== ''): ?>
            <div class="mb-6 p-4 rounded-xl bg-error-container/40 border border-error/40 text-error text-sm font-semibold flex items-center gap-2">
              <span class="material-symbols-outlined">warning</span>
              <span><?= e($formError) ?></span>
            </div>
          <?php endif; ?>

          <!-- Centered Glass Card Form -->
          <div class="relative rounded-2xl bg-surface-container-low/80 backdrop-blur-2xl shadow-2xl p-6 md:p-10 transition-all duration-300">
            <div class="flex items-center justify-between pb-6 mb-8 bg-surface-container/30 px-5 py-3.5 rounded-xl backdrop-blur-md">
              <div class="flex items-center gap-3">
                <span class="flex items-center justify-center w-7 h-7 rounded-full bg-primary text-on-primary font-label-sm text-label-sm font-bold">1</span>
                <span class="font-label-md text-label-md font-semibold text-on-surface">Validasi Data &amp; Lampiran Berkas</span>
              </div>
              <div class="flex items-center gap-2 text-on-surface-variant font-label-xs text-label-xs">
                <span class="text-tertiary flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">lock</span> Penyimpanan Persisten JSON</span>
              </div>
            </div>

            <form action="form-buku.php" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10" enctype="multipart/form-data" id="ebook-form" method="POST">
              <?= csrf_field() ?>
              <input id="tags-hidden" name="tags" type="hidden" value="<?= e(implode(',', $formData['tags'])) ?>">

              <!-- Left Side: File & Cover -->
              <div class="lg:col-span-5 flex flex-col gap-6">
                <div class="flex items-center justify-between">
                  <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">attachment</span>
                    <span>Berkas &amp; Cover</span>
                  </h2>
                  <span class="font-label-xs text-label-xs text-on-surface-variant bg-surface-variant/40 px-2 py-1 rounded">Opsional / Unggah</span>
                </div>

                <!-- Zone 1: PDF/EPUB -->
                <div class="flex flex-col gap-2">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface flex items-center justify-between">
                    <span>Upload File E-Book (PDF / EPUB maks 5MB)</span>
                  </label>
                  <div class="relative group cursor-pointer rounded-2xl bg-surface-container/50 hover:bg-surface-container-high/60 transition-all duration-300 p-6 flex flex-col items-center justify-center text-center" id="pdf-dropzone">
                    <div class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center text-primary group-hover:scale-110 transition-transform duration-300 shadow-[0_0_20px_-4px_rgba(76,215,246,0.5)] mb-3">
                      <span class="material-symbols-outlined text-[28px]">cloud_upload</span>
                    </div>
                    <p class="font-label-md text-label-md font-semibold text-on-surface mb-1">Seret dan lepas file PDF/EPUB di sini</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mb-3">
                      atau <span class="text-primary underline underline-offset-4 decoration-primary/60 font-semibold">klik untuk memilih file</span>
                    </p>
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-surface-container-lowest/60 text-outline font-label-xs text-label-xs">
                      <span class="material-symbols-outlined text-[14px]">info</span>
                      <span>Format: PDF, EPUB. Maksimal 5.0 MB</span>
                    </div>
                    <input accept=".pdf,.epub" aria-label="Unggah File PDF atau EPUB" class="absolute inset-0 opacity-0 cursor-pointer" id="ebook-file-input" name="ebook_file" type="file">
                  </div>

                  <div class="hidden items-center justify-between p-3.5 rounded-xl bg-surface-container-high/90 backdrop-blur-md shadow-md" id="selected-file-box">
                    <div class="flex items-center gap-3 min-w-0">
                      <div class="w-9 h-9 rounded-lg bg-error-container/40 text-error flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                      </div>
                      <div class="min-w-0">
                        <p class="font-label-sm text-label-sm font-semibold text-on-surface truncate" id="selected-file-name">-</p>
                        <p class="font-label-xs text-label-xs text-tertiary flex items-center gap-1" id="selected-file-size"></p>
                      </div>
                    </div>
                    <button aria-label="Hapus file terpilih" class="p-1.5 rounded-lg hover:bg-surface-variant/80 text-on-surface-variant hover:text-error transition-colors" onclick="clearSelectedBookFile()" type="button">
                      <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                  </div>
                </div>

                <!-- Zone 2: Cover -->
                <div class="flex flex-col gap-2">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface flex items-center justify-between">
                    <span>Upload Cover Buku (JPG/PNG)</span>
                    <span class="font-label-xs text-label-xs text-outline">Rekomendasi 3:4</span>
                  </label>
                  <div class="grid grid-cols-5 gap-4 items-center">
                    <div class="col-span-2 relative aspect-[3/4] w-full rounded-xl overflow-hidden bg-surface-container-lowest/80 shadow-inner group flex items-center justify-center" id="cover-preview-box">
                      <div class="w-full h-full bg-gradient-to-br from-primary-container via-surface-container to-secondary-container flex flex-col items-center justify-center p-3 text-center">
                        <span class="material-symbols-outlined text-primary text-3xl mb-1">auto_stories</span>
                        <span class="font-label-xs text-label-xs font-bold text-on-surface">Pratinjau</span>
                      </div>
                    </div>

                    <div class="col-span-3 h-full flex flex-col justify-between p-4 rounded-xl bg-surface-container/40 gap-2">
                      <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-2 text-secondary">
                          <span class="material-symbols-outlined text-[20px]">add_photo_alternate</span>
                          <span class="font-label-sm text-label-sm font-semibold">Sampul Buku</span>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Unggah gambar JPG/PNG (maks. 2MB) atau pilih preset tema.</p>
                      </div>
                      <div class="flex flex-col gap-2 pt-2">
                        <label class="w-full cursor-pointer inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-surface-variant/60 hover:bg-surface-variant text-on-surface font-label-sm text-label-sm font-medium transition-colors shadow-sm">
                          <span class="material-symbols-outlined text-[16px]">upload_file</span>
                          <span>Unggah Gambar</span>
                          <input accept="image/png, image/jpeg, image/webp" class="hidden" id="cover-file-input" name="cover_file" type="file">
                        </label>
                        <button class="w-full inline-flex items-center justify-center gap-2 px-3 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-on-surface-variant font-label-xs text-label-xs transition-colors" onclick="openModal('coverModal')" type="button">
                          <span class="material-symbols-outlined text-[15px]">palette</span>
                          <span>Pilih Preset Tema</span>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="p-3.5 rounded-xl bg-surface-container/30 backdrop-blur-md flex items-start gap-3 mt-auto">
                  <span class="material-symbols-outlined text-primary text-[20px] mt-0.5">verified_user</span>
                  <div class="flex-1">
                    <p class="font-label-sm text-label-sm font-semibold text-on-surface">Validasi &amp; Penyimpanan Langsung</p>
                    <p class="font-label-xs text-label-xs text-on-surface-variant mt-0.5">Buku yang disimpan langsung tercatat di katalog Master Buku dan siap dipinjam dari Dashboard.</p>
                  </div>
                </div>
              </div>

              <!-- Right Side: Metadata -->
              <div class="lg:col-span-7 flex flex-col gap-5">
                <div class="flex items-center justify-between">
                  <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">database</span>
                    <span>Metadata &amp; Rincian Koleksi</span>
                  </h2>
                  <span class="font-label-xs text-label-xs text-error font-medium">* Kolom wajib diisi</span>
                </div>

                <!-- Judul -->
                <div class="flex flex-col gap-1.5">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface flex items-center justify-between" for="book-title">
                    <span>Judul Buku <span class="text-error">*</span></span>
                    <span class="font-label-xs text-label-xs text-outline">Bahasa Utama</span>
                  </label>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">title</span>
                    <input class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="book-title" name="title" placeholder="contoh: Clean Architecture: A Craftsman's Guide" required="" type="text" value="<?= e($formData['title']) ?>">
                  </div>
                </div>

                <!-- ISBN -->
                <div class="flex flex-col gap-1.5">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface flex items-center justify-between" for="book-isbn" id="isbn-label">
                    <span class="flex items-center gap-1.5">
                      <span class="material-symbols-outlined text-[16px]">qr_code_2</span>
                      <span>Nomor ISBN (13 digit) <span class="text-error">*</span></span>
                    </span>
                    <span class="font-label-xs text-label-xs px-2 py-0.5 rounded <?= $isIsbnValid ? 'bg-tertiary-container/30 text-tertiary' : 'bg-surface-variant text-on-surface-variant' ?> font-semibold uppercase tracking-wider" id="isbn-badge"><?= $isIsbnValid ? 'Format Valid' : '13 Digit' ?></span>
                  </label>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none" id="isbn-icon">barcode</span>
                    <input class="w-full h-11 pl-11 pr-11 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="book-isbn" name="isbn" placeholder="contoh: 9780134494166" required="" type="text" value="<?= e($formData['isbn']) ?>">
                  </div>
                  <p class="font-label-sm text-label-sm font-medium <?= $isIsbnValid ? 'text-tertiary' : 'text-on-surface-variant' ?> flex items-center gap-1.5 pt-0.5" id="isbn-error-message">
                    <span class="material-symbols-outlined text-[16px]"><?= $isIsbnValid ? 'check_circle' : 'info' ?></span>
                    <span><?= $isIsbnValid ? 'Format ISBN-13 Valid' : 'Masukkan 13 digit angka ISBN (contoh: 9780134494166)' ?></span>
                  </p>
                </div>

                <!-- Pengarang -->
                <div class="flex flex-col gap-1.5">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface" for="book-author">
                    Pengarang / Penulis <span class="text-error">*</span>
                  </label>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">person_edit</span>
                    <input class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="book-author" name="author" placeholder="Nama lengkap penulis" required="" type="text" value="<?= e($formData['author']) ?>">
                  </div>
                </div>

                <!-- Penerbit & Tahun -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                  <div class="sm:col-span-7 flex flex-col gap-1.5">
                    <label class="font-label-sm text-label-sm font-semibold text-on-surface" for="book-publisher">
                      Penerbit <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                      <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">corporate_fare</span>
                      <input class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="book-publisher" name="publisher" placeholder="Nama institusi penerbit" required="" type="text" value="<?= e($formData['publisher']) ?>">
                    </div>
                  </div>
                  <div class="sm:col-span-5 flex flex-col gap-1.5">
                    <label class="font-label-sm text-label-sm font-semibold text-on-surface" for="book-year">
                      Tahun Terbit <span class="text-error">*</span>
                    </label>
                    <div class="relative flex items-center">
                      <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">calendar_month</span>
                      <input class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner transition-all duration-200" id="book-year" max="2099" min="1800" name="year" required="" type="number" value="<?= e($formData['year']) ?>">
                    </div>
                  </div>
                </div>

                <!-- Kategori -->
                <div class="flex flex-col gap-1.5">
                  <label class="font-label-sm text-label-sm font-semibold text-on-surface" for="book-category">
                    Kategori Buku <span class="text-error">*</span>
                  </label>
                  <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">category</span>
                    <select class="w-full h-11 pl-11 pr-10 rounded-xl bg-surface-container-high/60 text-on-surface font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner appearance-none cursor-pointer transition-all duration-200" id="book-category" name="category">
                      <?php foreach ($categories as $val => $label): ?>
                        <option class="bg-surface-container text-on-surface" <?= $formData['category'] === $val ? 'selected' : '' ?> value="<?= e($val) ?>"><?= e($label) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class="material-symbols-outlined absolute right-3.5 text-on-surface-variant text-[20px] pointer-events-none">expand_more</span>
                  </div>
                </div>

                <!-- Sinopsis -->
                <div class="flex flex-col gap-1.5">
                  <div class="flex items-center justify-between">
                    <label class="font-label-sm text-label-sm font-semibold text-on-surface" for="book-synopsis">Deskripsi Singkat / Sinopsis</label>
                    <span class="font-label-xs text-label-xs text-outline font-mono" id="synopsis-counter"><?= strlen($formData['synopsis']) ?>/500</span>
                  </div>
                  <textarea class="w-full p-3.5 rounded-xl bg-surface-container-high/60 text-on-surface placeholder:text-outline font-body-sm text-body-sm backdrop-blur-md focus:outline-none focus:ring-1 focus:ring-primary shadow-inner resize-none transition-all duration-200" id="book-synopsis" maxlength="500" name="synopsis" placeholder="Tuliskan intisari ringkas buku digital ini..." rows="4"><?= e($formData['synopsis']) ?></textarea>
                </div>

                <!-- Tags -->
                <div class="flex flex-wrap items-center gap-2 pt-1" id="tags-container">
                  <span class="font-label-xs text-label-xs text-outline">Tag:</span>
                  <?php foreach ($formData['tags'] as $tag): ?>
                    <span class="px-2.5 py-1 rounded-full bg-primary-container/20 text-primary font-label-xs text-label-xs font-semibold">#<?= e($tag) ?></span>
                  <?php endforeach; ?>
                  <span class="px-2.5 py-1 rounded-full bg-surface-variant text-on-surface-variant font-label-xs text-label-xs hover:text-on-surface cursor-pointer" onclick="openModal('tagModal')">+ Tambah Tag</span>
                </div>
              </div>
            </form>

            <!-- Action Bar -->
            <div class="mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 bg-surface-container/20 -mx-6 md:-mx-10 -mb-6 md:-mb-10 p-6 md:px-10 rounded-b-2xl">
              <div class="flex items-center gap-2 text-outline font-label-xs text-label-xs">
                <span class="material-symbols-outlined text-[16px] text-primary">cloud_done</span>
                <span>Data disimpan permanen ke repositori JSON</span>
              </div>
              <div class="flex items-center justify-end gap-3 w-full sm:w-auto">
                <a class="w-full sm:w-auto px-6 py-2.5 rounded-xl font-label-md text-label-md font-medium text-on-surface-variant hover:text-on-surface bg-surface-variant/40 hover:bg-surface-variant/70 backdrop-blur-md shadow-sm transition-all duration-200 text-center" href="master-buku.php">
                  Batal
                </a>
                <button class="w-full sm:w-auto px-7 py-2.5 rounded-xl font-label-md text-label-md font-bold text-on-primary bg-gradient-to-r from-primary-container via-primary to-secondary-container hover:brightness-110 active:scale-[0.98] shadow-[0_0_24px_-4px_rgba(6,182,212,0.65)] backdrop-blur-md transition-all duration-300 flex items-center justify-center gap-2 group" form="ebook-form" type="submit">
                  <span class="material-symbols-outlined text-[20px]">save</span>
                  <span>Simpan Koleksi</span>
                </button>
              </div>
            </div>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- Cover Preset Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xl hidden" id="coverModal">
    <div class="w-full max-w-lg rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-secondary">photo_library</span>
          <span>Pilih Theme Cover Buku</span>
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('coverModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="p-3 rounded-xl bg-gradient-to-br from-primary-container via-surface-container to-secondary-container border border-primary/40 cursor-pointer hover:scale-105 transition-transform text-center flex flex-col items-center justify-center h-32" onclick="selectCoverPreset('Teknologi', 'architecture', 'from-primary-container via-surface-container to-secondary-container', 'text-primary')">
          <span class="material-symbols-outlined text-primary text-3xl">architecture</span>
          <span class="font-label-xs text-label-xs font-bold text-on-surface mt-1">Tech / Architecture</span>
        </div>
        <div class="p-3 rounded-xl bg-gradient-to-br from-amber-500/20 via-surface-container to-secondary-container border border-amber-500/40 cursor-pointer hover:scale-105 transition-transform text-center flex flex-col items-center justify-center h-32" onclick="selectCoverPreset('Bisnis', 'psychology', 'from-amber-500/20 via-surface-container to-secondary-container', 'text-amber-400')">
          <span class="material-symbols-outlined text-amber-400 text-3xl">psychology</span>
          <span class="font-label-xs text-label-xs font-bold text-on-surface mt-1">Business / Self-Help</span>
        </div>
        <div class="p-3 rounded-xl bg-gradient-to-br from-tertiary-container/30 via-surface-container to-primary-container border border-tertiary/40 cursor-pointer hover:scale-105 transition-transform text-center flex flex-col items-center justify-center h-32" onclick="selectCoverPreset('Sains', 'neurology', 'from-tertiary-container/30 via-surface-container to-primary-container', 'text-tertiary')">
          <span class="material-symbols-outlined text-tertiary text-3xl">neurology</span>
          <span class="font-label-xs text-label-xs font-bold text-on-surface mt-1">Science / AI</span>
        </div>
        <div class="p-3 rounded-xl bg-gradient-to-br from-purple-500/30 via-surface-container to-secondary-container border border-secondary/40 cursor-pointer hover:scale-105 transition-transform text-center flex flex-col items-center justify-center h-32" onclick="selectCoverPreset('Fiksi', 'auto_stories', 'from-purple-500/30 via-surface-container to-secondary-container', 'text-secondary')">
          <span class="material-symbols-outlined text-secondary text-3xl">auto_stories</span>
          <span class="font-label-xs text-label-xs font-bold text-on-surface mt-1">Fiction / Literature</span>
        </div>
      </div>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('coverModal')" type="button">Batal</button>
      </div>
    </div>
  </div>

  <!-- Add Tag Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xl hidden" id="tagModal">
    <div class="w-full max-w-sm rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">label</span>
          <span>Tambah Tag Baru</span>
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('tagModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <div>
        <label class="font-label-sm text-label-sm text-on-surface font-semibold" for="newTagInput">Nama Tag / Klasifikasi</label>
        <input class="w-full h-10 px-3.5 rounded-xl bg-white/5 text-on-surface border border-white/10 text-sm mt-1 focus:outline-none focus:border-primary" id="newTagInput" placeholder="contoh: ArtificialIntelligence" type="text">
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('tagModal')" type="button">Batal</button>
        <button class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-label-md text-label-md font-bold" onclick="addCustomTag()" type="button">Tambah Tag</button>
      </div>
    </div>
  </div>

  <!-- Notification Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden" id="notificationModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-white/10 p-6 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-primary">notifications</span>
          Notifikasi Form Ingest
        </h3>
        <button class="text-on-surface-variant hover:text-on-surface p-1" onclick="closeModal('notificationModal')" type="button"><span class="material-symbols-outlined text-xl">close</span></button>
      </div>
      <p class="font-body-sm text-body-sm text-on-surface-variant">Validator PDF/EPUB &amp; ISBN-13 aktif. Berkas tersimpan di folder uploads/.</p>
      <div class="pt-2 flex justify-end">
        <button class="px-4 py-2 rounded-xl bg-white/5 text-on-surface font-label-md text-label-md" onclick="closeModal('notificationModal')" type="button">Tutup</button>
      </div>
    </div>
  </div>

  <!-- Settings Modal -->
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

  <!-- Success Modal -->
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-2xl hidden modal-overlay" id="successModal">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-low border border-tertiary/40 p-6 shadow-[0_0_50px_rgba(78,222,163,0.3)] space-y-5 text-center modal-content">
      <div class="w-16 h-16 rounded-full bg-tertiary-container/30 border border-tertiary/50 text-tertiary flex items-center justify-center mx-auto animate-bounce shadow-lg">
        <span class="material-symbols-outlined text-3xl">check_circle</span>
      </div>
      <div>
        <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Koleksi E-Book Berhasil Disimpan!</h3>
        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1.5">
          Buku "<?= e($savedBookTitle) ?>" telah tersimpan permanen ke katalog utama.
        </p>
      </div>
      <div class="p-3.5 rounded-xl bg-surface-container/60 border border-white/5 text-left text-xs text-on-surface-variant font-mono space-y-1">
        <p><strong class="text-on-surface">ID Koleksi:</strong> <?= e($savedCollectionId) ?></p>
        <p><strong class="text-on-surface">Status:</strong> Terverifikasi &amp; Tersimpan</p>
      </div>
      <div class="flex items-center justify-center gap-3 pt-2">
        <a class="px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-on-surface font-label-md text-label-md font-semibold transition-colors" href="form-buku.php">+ Entri Buku Lain</a>
        <a class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-primary-container to-tertiary-container text-on-primary font-label-md text-label-md font-bold shadow-lg hover:brightness-110 transition-all" href="master-buku.php">Ke Katalog Master</a>
      </div>
    </div>
  </div>

  <div class="toast-container" id="toastContainer"></div>

  <script>
    const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;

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
      } else {
        showToast(data.message || 'Gagal menyimpan.', 'error');
      }
    }

    function clearSelectedBookFile() {
      const input = document.getElementById('ebook-file-input');
      const box = document.getElementById('selected-file-box');
      if (input) input.value = '';
      if (box) { box.classList.add('hidden'); box.classList.remove('flex'); }
    }

    (function () {
      const dateElem = document.getElementById('header-current-date');
      function updateClock() {
        if (!dateElem) return;
        const now = new Date();
        const dateStr = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' });
        const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        dateElem.textContent = `${dateStr} • ${timeStr}`;
      }
      updateClock();
      setInterval(updateClock, 1000);

      const synopsisEl = document.getElementById('book-synopsis');
      const counterEl = document.getElementById('synopsis-counter');
      if (synopsisEl && counterEl) {
        synopsisEl.addEventListener('input', (e) => {
          const len = e.target.value.length;
          counterEl.textContent = `${len}/500`;
          counterEl.classList.toggle('text-error', len >= 480);
          counterEl.classList.toggle('text-outline', len < 480);
        });
      }

      const isbnInput = document.getElementById('book-isbn');
      const isbnError = document.getElementById('isbn-error-message');
      const isbnBadge = document.getElementById('isbn-badge');
      if (isbnInput && isbnError && isbnBadge) {
        isbnInput.addEventListener('input', (e) => {
          const cleanVal = e.target.value.replace(/[^0-9]/g, '');
          if (cleanVal.length === 13) {
            isbnBadge.className = 'font-label-xs text-label-xs px-2 py-0.5 rounded bg-tertiary-container/30 text-tertiary font-semibold uppercase tracking-wider';
            isbnBadge.textContent = 'Format Valid';
            isbnError.className = 'font-label-sm text-label-sm font-medium text-tertiary flex items-center gap-1.5 pt-0.5';
            isbnError.innerHTML = '<span class="material-symbols-outlined text-[16px]">check_circle</span> <span>Format ISBN-13 Valid</span>';
          } else {
            isbnBadge.className = 'font-label-xs text-label-xs px-2 py-0.5 rounded bg-error-container text-on-error-container font-semibold uppercase tracking-wider';
            isbnBadge.textContent = `${cleanVal.length}/13 Digit`;
            isbnError.className = 'font-label-sm text-label-sm font-medium text-error flex items-center gap-1.5 pt-0.5';
            isbnError.innerHTML = '<span class="material-symbols-outlined text-[16px]">warning</span> <span>ISBN harus 13 digit angka</span>';
          }
        });
      }

      const fileInput = document.getElementById('ebook-file-input');
      if (fileInput) {
        fileInput.addEventListener('change', (e) => {
          if (e.target.files && e.target.files[0]) {
            const f = e.target.files[0];
            const box = document.getElementById('selected-file-box');
            document.getElementById('selected-file-name').textContent = f.name;
            document.getElementById('selected-file-size').innerHTML = `<span class="material-symbols-outlined text-[12px]">check_circle</span> <span>${(f.size / (1024*1024)).toFixed(2)} MB • Siap diunggah</span>`;
            box.classList.remove('hidden');
            box.classList.add('flex');
          }
        });
      }

      const coverInput = document.getElementById('cover-file-input');
      if (coverInput) {
        coverInput.addEventListener('change', (e) => {
          if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = (ev) => {
              document.getElementById('cover-preview-box').innerHTML = `<img src="${ev.target.result}" alt="Cover" class="w-full h-full object-cover">`;
            };
            reader.readAsDataURL(e.target.files[0]);
          }
        });
      }

      <?php if ($saveSuccess): ?>
        openModal('successModal');
        showToast('Koleksi E-Book berhasil disimpan!', 'success');
      <?php elseif ($formError !== ''): ?>
        showToast(<?= json_encode($formError) ?>, 'error');
      <?php endif; ?>
    })();

    function selectCoverPreset(label, icon, gradient, textCol) {
      const coverContainer = document.getElementById('cover-preview-box');
      if (coverContainer) {
        coverContainer.innerHTML = `
          <div class="w-full h-full bg-gradient-to-br ${gradient} flex flex-col items-center justify-center p-3 text-center">
            <span class="material-symbols-outlined ${textCol} text-3xl mb-1">${icon}</span>
            <span class="font-label-xs text-label-xs font-bold text-on-surface">${label}</span>
          </div>
        `;
      }
      closeModal('coverModal');
    }

    function addCustomTag() {
      const input = document.getElementById('newTagInput');
      const val = input.value.trim().replace(/^#/, '').replace(/,/g, '');
      if (!val) return;

      const tagsRow = document.getElementById('tags-container');
      const hidden = document.getElementById('tags-hidden');
      if (tagsRow) {
        const span = document.createElement('span');
        span.className = 'px-2.5 py-1 rounded-full bg-tertiary-container/20 text-tertiary font-label-xs text-label-xs font-semibold';
        span.textContent = `#${val}`;
        tagsRow.insertBefore(span, tagsRow.lastElementChild);
      }
      if (hidden) {
        const arr = hidden.value ? hidden.value.split(',') : [];
        arr.push(val);
        hidden.value = arr.join(',');
      }
      input.value = '';
      closeModal('tagModal');
    }
  </script>
</body>
</html>
