<?php
/**
 * Lapisan penyimpanan data berbasis file JSON (folder /data).
 * Setiap "tabel" disimpan sebagai satu file: users.json, books.json, loans.json, settings.json.
 */

if (!defined('DATA_DIR')) {
    define('DATA_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
}
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
}

function db_file(string $name): string
{
    return DATA_DIR . DIRECTORY_SEPARATOR . $name . '.json';
}

function db_read(string $name): array
{
    $file = db_file($name);
    if (!is_file($file)) {
        return [];
    }
    $fp = fopen($file, 'r');
    if ($fp === false) {
        return [];
    }
    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode((string) $content, true);
    return is_array($data) ? $data : [];
}

function db_write(string $name, array $data): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents(db_file($name), $json, LOCK_EX);
}

function db_next_id(array $items): int
{
    if (!$items) {
        return 1;
    }
    return max(array_map(static fn($row) => (int) ($row['id'] ?? 0), $items)) + 1;
}

function db_find(array $items, string $field, $value): ?array
{
    foreach ($items as $item) {
        if (isset($item[$field]) && (string) $item[$field] === (string) $value) {
            return $item;
        }
    }
    return null;
}

function db_settings(): array
{
    $defaults = [
        'fine_per_day'  => 2000,
        'max_loan_days' => 7,
    ];
    return array_merge($defaults, db_read('settings'));
}

/**
 * Mengisi data awal saat aplikasi pertama kali dijalankan.
 */
function db_seed(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    foreach (['books', 'covers'] as $sub) {
        $dir = UPLOAD_DIR . DIRECTORY_SEPARATOR . $sub;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    $now = date('Y-m-d H:i:s');

    if (!is_file(db_file('settings'))) {
        db_write('settings', ['fine_per_day' => 2000, 'max_loan_days' => 7]);
    }

    if (!is_file(db_file('users'))) {
        db_write('users', [
            [
                'id'            => 1,
                'identity'      => 'LIB-884029-ADM',
                'name'          => 'Pustakawan Utama',
                'role'          => 'admin',
                'type'          => 'Pustakawan',
                'password_hash' => password_hash('MasterArchivist@2024', PASSWORD_DEFAULT),
                'created_at'    => $now,
            ],
            [
                'id'            => 2,
                'identity'      => '2108561042',
                'name'          => 'Ahmad Fauzi',
                'role'          => 'member',
                'type'          => 'Mahasiswa',
                'password_hash' => password_hash('Mahasiswa@2024', PASSWORD_DEFAULT),
                'created_at'    => $now,
            ],
        ]);
    }

    if (!is_file(db_file('books'))) {
        $seed = [
            ["Clean Architecture: A Craftsman's Guide", '9780134494166', 'Teknologi', 'Robert C. Martin', 'Prentice Hall', 2018, 'PDF', 'architecture', 'from-primary-container via-surface-container to-secondary-container', 'text-primary'],
            ['Atomic Habits: Perubahan Kecil Hasil Luar Biasa', '9786020633176', 'Bisnis', 'James Clear', 'Gramedia', 2020, 'PDF', 'psychology', 'from-amber-500/20 via-surface-container to-secondary-container', 'text-amber-400'],
            ['Kecerdasan Buatan Modern: Konsep & Implementasi', '9786232934102', 'Sains', 'Dr. Pratama Putra', 'Informatika', 2023, 'EPUB', 'neurology', 'from-tertiary-container/30 via-surface-container to-primary-container', 'text-tertiary'],
            ['Designing Data-Intensive Applications', '9781449373320', 'Teknologi', 'Martin Kleppmann', "O'Reilly", 2021, 'PDF', 'database', 'from-primary/30 via-surface-container to-secondary-container', 'text-primary'],
            ['Laskar Pelangi: Edisi Digital Kolektor', '9789791227780', 'Fiksi', 'Andrea Hirata', 'Bentang Pustaka', 2019, 'PDF', 'auto_stories', 'from-purple-500/30 via-surface-container to-secondary-container', 'text-secondary'],
            ['Refactoring: Improving Existing Code Design', '9780134757599', 'Teknologi', 'Martin Fowler', 'Addison-Wesley', 2019, 'PDF', 'code', 'from-cyan-500/20 via-surface-container to-primary-container', 'text-cyan-400'],
            ["You Don't Know JS Yet: Scope & Closures", '9781491904244', 'Teknologi', 'Kyle Simpson', "O'Reilly", 2020, 'EPUB', 'javascript', 'from-yellow-500/20 via-surface-container to-secondary-container', 'text-yellow-400'],
            ['Introduction to Algorithms (4th Edition)', '9780262046305', 'Sains', 'Thomas H. Cormen', 'MIT Press', 2022, 'PDF', 'functions', 'from-emerald-500/20 via-surface-container to-tertiary-container', 'text-emerald-400'],
            ['The Pragmatic Programmer: 20th Edition', '9780135957059', 'Teknologi', 'Andrew Hunt & David Thomas', 'Addison-Wesley', 2019, 'PDF', 'terminal', 'from-blue-500/20 via-surface-container to-primary-container', 'text-blue-400'],
            ['Head First Design Patterns (2nd Edition)', '9781492078005', 'Teknologi', 'Eric Freeman', "O'Reilly", 2021, 'EPUB', 'extension', 'from-purple-500/20 via-surface-container to-secondary-container', 'text-purple-400'],
            ['Deep Learning with Python (2nd Edition)', '9781617296864', 'Sains', 'François Chollet', 'Manning', 2021, 'PDF', 'memory', 'from-indigo-500/20 via-surface-container to-tertiary-container', 'text-indigo-400'],
            ['Code Complete: A Practical Handbook', '9780735619678', 'Teknologi', 'Steve McConnell', 'Microsoft Press', 2004, 'PDF', 'integration_instructions', 'from-teal-500/20 via-surface-container to-primary-container', 'text-teal-400'],
            ['Software Engineering at Google', '9781492082798', 'Teknologi', 'Titus Winters', "O'Reilly", 2020, 'EPUB', 'cloud_sync', 'from-sky-500/20 via-surface-container to-primary-container', 'text-sky-400'],
            ['Kubernetes in Action (2nd Edition)', '9781617293726', 'Teknologi', 'Marko Lukša', 'Manning', 2022, 'PDF', 'token', 'from-blue-600/20 via-surface-container to-primary-container', 'text-blue-500'],
            ['Database System Concepts (7th Edition)', '9780078022159', 'Sains', 'Abraham Silberschatz', 'McGraw-Hill', 2019, 'PDF', 'schema', 'from-slate-500/20 via-surface-container to-tertiary-container', 'text-slate-300'],
            ['Artificial Intelligence Ethics & Governance', '9780367468125', 'Sains', 'Prof. S. R. Anderson', 'Routledge', 2023, 'PDF', 'policy', 'from-rose-500/20 via-surface-container to-tertiary-container', 'text-rose-400'],
            ['Quantum Computing for Computer Scientists', '9780521879965', 'Sains', 'Noson S. Yanofsky', 'Cambridge', 2022, 'EPUB', 'blur_on', 'from-violet-500/20 via-surface-container to-tertiary-container', 'text-violet-400'],
            ['Cybersecurity Principles and Practices', '9780137343058', 'Teknologi', 'Wm. Arthur Conklin', 'Pearson', 2022, 'PDF', 'security', 'from-emerald-500/20 via-surface-container to-primary-container', 'text-emerald-400'],
            ['Web Development with Node and Express', '9781492053514', 'Teknologi', 'Ethan Brown', "O'Reilly", 2020, 'EPUB', 'web', 'from-lime-500/20 via-surface-container to-primary-container', 'text-lime-400'],
            ['Manajemen Perpustakaan Modern', '9786020631234', 'Edukasi', 'Dra. Rina Astuti', 'Pustaka Edukasi', 2021, 'PDF', 'school', 'from-amber-500/15 via-surface-container to-surface-variant', 'text-amber-400'],
        ];

        $books = [];
        foreach ($seed as $i => $b) {
            $books[] = [
                'id'         => $i + 1,
                'title'      => $b[0],
                'isbn'       => $b[1],
                'category'   => $b[2],
                'author'     => $b[3],
                'publisher'  => $b[4],
                'year'       => $b[5],
                'format'     => $b[6],
                'icon'       => $b[7],
                'gradient'   => $b[8],
                'iconColor'  => $b[9],
                'synopsis'   => '',
                'tags'       => [],
                'file'       => '',
                'cover'      => '',
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (count($seed) - $i) . ' days')),
            ];
        }
        db_write('books', $books);
    }

    if (!is_file(db_file('loans'))) {
        // [nama, nim, book_id, hari_lalu_pinjam, hari_lalu_kembali (null = belum kembali)]
        $seedLoans = [
            ['Ahmad Fauzi', '2108561042', 1, 0, null],
            ['Siti Rahmawati', '2208561088', 4, 1, null],
            ['Budi Wijaya', '1985031201', 3, 5, null],
            ['Muhammad Arifin', '2108561104', 6, 2, null],
            ['Dewi Lestari', '2208561098', 7, 3, null],
            ['Fajar Eka', '2108561077', 10, 10, null],
            ['Hendra Permana', '1982051102', 8, 6, 1],
            ['Anisa Putri', '2308561005', 9, 4, null],
            ['Kartika Sari', '2108561033', 11, 12, 6],
            ['Rina Wulandari', '2208561033', 4, 15, 9],
            ['Dedi Kusuma', '2108561051', 5, 20, 11],
            ['Ahmad Fauzi', '2108561042', 2, 18, 12],
            ['Rizky Pratama', '2208561088', 12, 3, null],
            ['Yulia Ningsih', '2008561044', 13, 9, 3],
            ['Taufik Rahman', '1908561082', 15, 14, 7],
        ];

        $books = db_read('books');
        $settings = db_settings();
        $loans = [];
        $year = date('Y');
        foreach ($seedLoans as $i => $l) {
            $book = db_find($books, 'id', $l[2]);
            $loanDate = date('Y-m-d', strtotime("-{$l[3]} days"));
            $dueDate = date('Y-m-d', strtotime($loanDate . " +{$settings['max_loan_days']} days"));
            $returnDate = $l[4] === null ? null : date('Y-m-d', strtotime("-{$l[4]} days"));
            $fine = 0;
            if ($returnDate !== null && $returnDate > $dueDate) {
                $lateDays = (int) ((strtotime($returnDate) - strtotime($dueDate)) / 86400);
                $fine = $lateDays * (int) $settings['fine_per_day'];
            }
            $loans[] = [
                'id'          => $i + 1,
                'code'        => sprintf('PJ-%s-%04d', $year, 1001 + $i),
                'member_name' => $l[0],
                'member_id'   => $l[1],
                'book_id'     => $l[2],
                'book_title'  => $book['title'] ?? 'E-Book',
                'loan_date'   => $loanDate,
                'due_date'    => $dueDate,
                'return_date' => $returnDate,
                'fine'        => $fine,
                'created_at'  => $loanDate . ' 09:00:00',
            ];
        }
        db_write('loans', $loans);
    }
}
