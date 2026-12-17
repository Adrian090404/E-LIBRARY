<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin_page();

$format = strtolower((string) ($_GET['format'] ?? 'csv'));
$statusFilter = (string) ($_GET['status'] ?? 'all');
$catFilter = (string) ($_GET['cat'] ?? 'all');
$startDate = (string) ($_GET['start'] ?? '');
$endDate = (string) ($_GET['end'] ?? '');

$loans = array_values(array_filter(all_loan_views(), static function ($l) use ($statusFilter, $catFilter, $startDate, $endDate) {
    if ($statusFilter !== 'all' && $l['status_grp'] !== $statusFilter) {
        return false;
    }
    if ($catFilter !== 'all' && strcasecmp($l['category'], $catFilter) !== 0) {
        return false;
    }
    if ($startDate !== '' && $l['loan_date'] < $startDate) {
        return false;
    }
    if ($endDate !== '' && $l['loan_date'] > $endDate) {
        return false;
    }
    return true;
}));

if ($format === 'csv' || $format === 'excel') {
    $filename = 'laporan-sirkulasi-librodigital-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    // BOM UTF-8 agar Microsoft Excel membaca karakter dengan benar
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID Pinjam', 'Nama Anggota', 'NIM/NIP', 'Judul Buku', 'Kategori', 'Tgl Pinjam', 'Jatuh Tempo', 'Tgl Kembali', 'Status', 'Denda (Rp)']);
    foreach ($loans as $l) {
        fputcsv($out, [
            $l['code'],
            $l['member'],
            $l['nim'],
            $l['book'],
            $l['category'],
            $l['pinjam'],
            $l['tempo'],
            $l['kembali'],
            $l['status'],
            $l['fine'],
        ]);
    }
    fclose($out);
    exit;
}

// Format cetak / PDF (siap Save as PDF dari browser)
$hash = strtoupper(substr(hash('sha256', json_encode($loans) . date('Y-m-d')), 0, 16));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Sirkulasi LibroDigital - <?= e(date('d/m/Y')) ?></title>
  <style>
    body { font-family: Inter, Arial, sans-serif; color: #111827; margin: 28px; font-size: 12px; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .meta { color: #4b5563; margin-bottom: 16px; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #d1d5db; padding: 7px 8px; text-align: left; }
    th { background: #f3f4f6; font-weight: 700; font-size: 11px; text-transform: uppercase; }
    .footer { margin-top: 20px; display: flex; justify-content: space-between; font-size: 11px; color: #4b5563; }
    .no-print { margin-bottom: 16px; }
    @media print { .no-print { display: none; } body { margin: 12px; } }
  </style>
</head>
<body>
  <div class="no-print">
    <button onclick="window.print()" style="padding:8px 14px;background:#0891b2;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:bold;">Cetak / Simpan sebagai PDF</button>
    <button onclick="window.close()" style="padding:8px 14px;background:#e5e7eb;color:#111;border:none;border-radius:6px;cursor:pointer;margin-left:8px;">Tutup</button>
  </div>
  <h1>Laporan Sirkulasi &amp; Audit Perpustakaan — LibroDigital</h1>
  <div class="meta">
    Dicetak pada: <?= e(getIndonesianDate()) ?>, <?= e(date('H:i')) ?> WIB |
    Petugas: <?= e($currentUser['name']) ?> |
    Total Data: <?= count($loans) ?> transaksi
  </div>
  <table>
    <thead>
      <tr>
        <th>ID Pinjam</th>
        <th>Anggota</th>
        <th>NIM/NIP</th>
        <th>Judul Buku</th>
        <th>Tgl Pinjam</th>
        <th>Jatuh Tempo</th>
        <th>Tgl Kembali</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$loans): ?>
        <tr><td colspan="8" style="text-align:center;">Tidak ada data transaksi pada filter ini.</td></tr>
      <?php else: ?>
        <?php foreach ($loans as $l): ?>
          <tr>
            <td><?= e($l['code']) ?></td>
            <td><?= e($l['member']) ?></td>
            <td><?= e($l['nim']) ?></td>
            <td><?= e($l['book']) ?></td>
            <td><?= e($l['pinjam']) ?></td>
            <td><?= e($l['tempo']) ?></td>
            <td><?= e($l['kembali']) ?></td>
            <td><?= e($l['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
  <div class="footer">
    <span>HASH Integritas: <?= e($hash) ?></span>
    <span>Otoritas: Kepala Biro Pustaka Digital</span>
  </div>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>

