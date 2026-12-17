<?php
/**
 * Fungsi bantu umum: escaping, tanggal, autentikasi, CSRF, status peminjaman.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function id_month_short(int $month): string
{
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $months[$month] ?? '';
}

function getIndonesianDate(?int $timestamp = null): string
{
    $timestamp = $timestamp ?? time();
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return sprintf(
        '%s, %d %s %s',
        $days[(int) date('w', $timestamp)],
        (int) date('j', $timestamp),
        id_month_short((int) date('n', $timestamp)),
        date('Y', $timestamp)
    );
}

function format_date_id(?string $ymd): string
{
    if (!$ymd) {
        return '-';
    }
    $ts = strtotime($ymd);
    if ($ts === false) {
        return '-';
    }
    return sprintf('%02d %s %s', (int) date('j', $ts), id_month_short((int) date('n', $ts)), date('Y', $ts));
}

function relative_time_id(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru Saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' Menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' Jam lalu';
    }
    $days = (int) floor($diff / 86400);
    return $days === 1 ? 'Kemarin' : $days . ' Hari lalu';
}

function rupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $p) {
        if ($p !== '' && ctype_alpha($p[0])) {
            $letters .= strtoupper($p[0]);
        }
        if (strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : 'PM';
}

/* ------------------------------------------------------------------ */
/* Autentikasi                                                         */
/* ------------------------------------------------------------------ */

function find_user_by_identity(string $identity): ?array
{
    foreach (db_read('users') as $user) {
        if (strcasecmp($user['identity'], trim($identity)) === 0) {
            return $user;
        }
    }
    return null;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = db_find(db_read('users'), 'id', $_SESSION['user_id']);
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $firstName = explode(' ', trim($user['name']))[0] ?: $user['name'];
    return [
        'id'         => (int) $user['id'],
        'identity'   => $user['identity'],
        'name'       => $user['name'],
        'short_name' => $user['role'] === 'admin' ? 'Admin' : $firstName,
        'role'       => $user['role'],
        'type'       => $user['type'] ?? '',
        'role_label' => $user['role'] === 'admin' ? 'Admin' : ($user['type'] ?: 'Anggota'),
        'session_id' => '#LB-' . strtoupper(substr(session_id(), 0, 4)),
    ];
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function require_login(): void
{
    if (current_user() === null) {
        header('Location: index.php?auth=required');
        exit;
    }
}

function require_admin_page(): void
{
    require_login();
    if (!is_admin()) {
        header('Location: layout.php?denied=1');
        exit;
    }
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ------------------------------------------------------------------ */
/* Buku                                                                */
/* ------------------------------------------------------------------ */

function book_categories(): array
{
    return ['Teknologi', 'Sains', 'Bisnis', 'Fiksi', 'Edukasi'];
}

function category_style(string $category): array
{
    $map = [
        'Teknologi' => ['catBg' => 'bg-primary-container/20 text-primary', 'icon' => 'menu_book', 'gradient' => 'from-primary-container/30 via-surface-container to-secondary-container', 'iconColor' => 'text-primary'],
        'Sains'     => ['catBg' => 'bg-tertiary-container/30 text-tertiary', 'icon' => 'science', 'gradient' => 'from-tertiary-container/30 via-surface-container to-primary-container', 'iconColor' => 'text-tertiary'],
        'Bisnis'    => ['catBg' => 'bg-secondary-container/30 text-secondary', 'icon' => 'psychology', 'gradient' => 'from-amber-500/20 via-surface-container to-secondary-container', 'iconColor' => 'text-amber-400'],
        'Fiksi'     => ['catBg' => 'bg-secondary-container/25 text-secondary-fixed', 'icon' => 'auto_stories', 'gradient' => 'from-purple-500/30 via-surface-container to-secondary-container', 'iconColor' => 'text-secondary'],
        'Edukasi'   => ['catBg' => 'bg-surface-variant/40 text-on-surface-variant', 'icon' => 'school', 'gradient' => 'from-cyan-500/15 via-surface-container to-surface-variant', 'iconColor' => 'text-primary'],
    ];
    return $map[$category] ?? $map['Edukasi'];
}

function book_view(array $book): array
{
    $style = category_style($book['category'] ?? 'Edukasi');
    return [
        'id'        => (int) $book['id'],
        'title'     => $book['title'],
        'isbn'      => $book['isbn'],
        'cat'       => $book['category'],
        'catBg'     => $style['catBg'],
        'author'    => $book['author'],
        'publisher' => $book['publisher'] ?? '',
        'year'      => (string) $book['year'],
        'fmt'       => $book['format'] ?? 'PDF',
        'icon'      => $book['icon'] ?: $style['icon'],
        'gradient'  => $book['gradient'] ?: $style['gradient'],
        'iconColor' => $book['iconColor'] ?: $style['iconColor'],
        'synopsis'  => $book['synopsis'] ?? '',
        'tags'      => $book['tags'] ?? [],
        'file'      => $book['file'] ?? '',
        'cover'     => $book['cover'] ?? '',
        'created'   => $book['created_at'] ?? '',
    ];
}

function dir_size(string $dir): int
{
    if (!is_dir($dir)) {
        return 0;
    }
    $size = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $size += $file->getSize();
    }
    return $size;
}

function human_size(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/* ------------------------------------------------------------------ */
/* Peminjaman                                                          */
/* ------------------------------------------------------------------ */

function loan_status(array $loan, array $settings): array
{
    $today = date('Y-m-d');
    $finePerDay = (int) $settings['fine_per_day'];
    $due = $loan['due_date'];

    if (!empty($loan['return_date'])) {
        if ($loan['return_date'] > $due) {
            $fine = (int) ($loan['fine'] ?? 0);
            return ['key' => 'returned_late', 'group' => 'late', 'label' => 'Terlambat (Denda ' . rupiah($fine) . ')', 'short' => 'Kembali Terlambat', 'fine' => $fine];
        }
        return ['key' => 'returned', 'group' => 'done', 'label' => 'Selesai / Kembali', 'short' => 'Dikembalikan', 'fine' => 0];
    }

    if ($today > $due) {
        $lateDays = (int) ((strtotime($today) - strtotime($due)) / 86400);
        $fine = $lateDays * $finePerDay;
        return ['key' => 'overdue', 'group' => 'late', 'label' => 'Terlambat (Denda ' . rupiah($fine) . ')', 'short' => 'Terlambat', 'fine' => $fine];
    }

    $daysLeft = (int) ((strtotime($due) - strtotime($today)) / 86400);
    if ($daysLeft <= 2) {
        return ['key' => 'due_soon', 'group' => 'active', 'label' => 'Aktif / Mendekati Tempo', 'short' => 'Mendekati Tempo', 'fine' => 0];
    }
    return ['key' => 'active', 'group' => 'active', 'label' => 'Aktif / Dipinjam', 'short' => 'Dipinjam', 'fine' => 0];
}

function loan_view(array $loan, array $booksById, array $settings): array
{
    $status = loan_status($loan, $settings);
    $book = $booksById[$loan['book_id']] ?? null;
    $category = $book['category'] ?? 'Lainnya';

    $styles = [
        'returned'      => ['badge' => 'bg-tertiary-container/20 text-tertiary border-tertiary/30', 'statusBg' => 'bg-tertiary-container/20 text-tertiary', 'dot' => 'bg-tertiary', 'icon' => 'text-tertiary'],
        'returned_late' => ['badge' => 'bg-error-container/40 text-error border-error/30', 'statusBg' => 'bg-error-container/30 text-error', 'dot' => 'bg-error', 'icon' => 'text-error'],
        'overdue'       => ['badge' => 'bg-error-container/40 text-error border-error/30', 'statusBg' => 'bg-error-container/30 text-error', 'dot' => 'bg-error animate-pulse', 'icon' => 'text-error'],
        'due_soon'      => ['badge' => 'bg-amber-500/20 text-amber-400 border-amber-500/30', 'statusBg' => 'bg-amber-500/20 text-amber-400', 'dot' => 'bg-amber-400 animate-pulse', 'icon' => 'text-amber-400'],
        'active'        => ['badge' => 'bg-primary-container/20 text-primary border-primary/30', 'statusBg' => 'bg-primary-container/20 text-primary', 'dot' => 'bg-primary animate-pulse', 'icon' => 'text-primary'],
    ];
    $style = $styles[$status['key']];

    return [
        'id'          => (int) $loan['id'],
        'code'        => $loan['code'],
        'member'      => $loan['member_name'],
        'nim'         => $loan['member_id'],
        'initial'     => initials($loan['member_name']),
        'book_id'     => (int) $loan['book_id'],
        'book'        => $book['title'] ?? $loan['book_title'],
        'isbn'        => $book['isbn'] ?? '-',
        'category'    => $category,
        'loan_date'   => $loan['loan_date'],
        'due_date'    => $loan['due_date'],
        'return_date' => $loan['return_date'],
        'pinjam'      => format_date_id($loan['loan_date']),
        'tempo'       => format_date_id($loan['due_date']),
        'kembali'     => format_date_id($loan['return_date']),
        'time'        => relative_time_id($loan['created_at'] ?? $loan['loan_date']),
        'created_at'  => $loan['created_at'] ?? $loan['loan_date'],
        'status_key'  => $status['key'],
        'status_grp'  => $status['group'],
        'status'      => $status['label'],
        'status_short'=> $status['short'],
        'fine'        => $status['fine'],
        'badge'       => $style['badge'],
        'statusBg'    => $style['statusBg'],
        'dot'         => $style['dot'],
        'iconColor'   => $style['icon'],
    ];
}

/**
 * Semua peminjaman dalam format siap tampil, urut terbaru.
 */
function all_loan_views(): array
{
    $settings = db_settings();
    $booksById = [];
    foreach (db_read('books') as $b) {
        $booksById[$b['id']] = $b;
    }
    $views = array_map(static fn($l) => loan_view($l, $booksById, $settings), db_read('loans'));
    usort($views, static fn($a, $b) => strcmp($b['created_at'], $a['created_at']) ?: $b['id'] <=> $a['id']);
    return $views;
}
