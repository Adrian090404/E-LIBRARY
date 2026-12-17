<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

require_login();

if (!verify_csrf()) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'save_settings') {
    $name = trim((string) ($_POST['profile_name'] ?? ''));
    if ($name !== '') {
        $users = db_read('users');
        foreach ($users as &$u) {
            if ((int) $u['id'] === (int) $currentUser['id']) {
                $u['name'] = $name;
                break;
            }
        }
        unset($u);
        db_write('users', $users);
    }

    if (is_admin() && (isset($_POST['fine_per_day']) || isset($_POST['max_loan_days']))) {
        $settings = db_settings();
        if (isset($_POST['fine_per_day'])) {
            $fine = (int) preg_replace('/[^0-9]/', '', (string) $_POST['fine_per_day']);
            $settings['fine_per_day'] = max(0, $fine);
        }
        if (isset($_POST['max_loan_days'])) {
            $days = (int) $_POST['max_loan_days'];
            $settings['max_loan_days'] = max(1, min(90, $days));
        }
        db_write('settings', $settings);
    }

    json_response(['ok' => true, 'message' => 'Pengaturan berhasil disimpan secara permanen.']);
}

if ($action === 'return_loan') {
    if (!is_admin()) {
        json_response(['ok' => false, 'message' => 'Akses ditolak: hanya Admin yang dapat memproses pengembalian.'], 403);
    }
    $loanId = (int) ($_POST['loan_id'] ?? 0);
    $loans = db_read('loans');
    $settings = db_settings();
    $found = false;
    $today = date('Y-m-d');

    foreach ($loans as &$loan) {
        if ((int) $loan['id'] === $loanId) {
            $found = true;
            if (empty($loan['return_date'])) {
                $loan['return_date'] = $today;
                if ($today > $loan['due_date']) {
                    $lateDays = (int) ((strtotime($today) - strtotime($loan['due_date'])) / 86400);
                    $loan['fine'] = $lateDays * (int) $settings['fine_per_day'];
                } else {
                    $loan['fine'] = 0;
                }
            }
            break;
        }
    }
    unset($loan);

    if (!$found) {
        json_response(['ok' => false, 'message' => 'Data peminjaman tidak ditemukan.'], 404);
    }

    db_write('loans', $loans);
    json_response(['ok' => true, 'message' => 'Buku berhasil ditandai sudah dikembalikan.']);
}

json_response(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);

