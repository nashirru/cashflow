<?php
require_once 'config.php';
check_login();

$format = $_GET['format'] ?? 'excel';
$filter = $_GET['filter'] ?? 'all';
$user_role = $_SESSION['role'] ?? 'user';
$current_user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? 'Pengguna'; // Ambil username untuk judul

if ($format !== 'excel') {
    die("Format tidak didukung.");
}

try {
    $sql = "SELECT t.date, t.type, t.amount, t.description, u.username FROM transactions t JOIN users u ON t.user_id = u.id";
    $params = [];
    $whereClauses = [];

    // Filter berdasarkan peran pengguna: Jika bukan admin, hanya tampilkan transaksi user itu sendiri
    if ($user_role !== 'admin') {
        $whereClauses[] = "t.user_id = ?";
        $params[] = $current_user_id;
    }

    $filter_title = ''; // Untuk bagian judul laporan
    switch ($filter) {
        case 'today':
            $whereClauses[] = "DATE(t.date) = CURDATE()";
            $filter_title = 'Hari Ini';
            break;
        case 'month':
            $whereClauses[] = "DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
            $filter_title = 'Bulan Ini';
            break;
        case 'all':
        default:
            $filter_title = 'Keseluruhan';
            break;
    }

    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    
    $sql .= " ORDER BY t.date DESC, t.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set header untuk download file agar dikenal sebagai Excel oleh browser
    $filename = "laporan_keuangan_" . date('Y-m-d_His') . ".xls"; // Ganti ekstensi ke .xls
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8'); // Tipe MIME untuk Excel lama
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header("Expires: 0");

    $output = fopen('php://output', 'w');

    // Tambahkan Byte Order Mark (BOM) untuk UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // --- Bagian Judul Laporan ---
    // Baris kosong untuk spacing
    fputcsv($output, [''], ';'); 
    // Judul utama laporan
    fputcsv($output, ['LAPORAN TRANSAKSI KEUANGAN'], ';');
    fputcsv($output, ['Periode: ' . $filter_title], ';');
    if ($user_role === 'user') {
        fputcsv($output, ['Pengguna: ' . $username], ';');
    }
    fputcsv($output, ['Diekspor pada: ' . date('d-m-Y H:i:s')], ';');
    // Baris kosong untuk spacing
    fputcsv($output, [''], ';'); 

    // Tulis header kolom
    $header = ['Tanggal', 'Jenis', 'Nominal (IDR)', 'Deskripsi'];
    if ($user_role === 'admin') {
        $header[] = 'User';
    }
    fputcsv($output, $header, ';'); // Gunakan semicolon sebagai delimiter

    // Tulis data baris
    foreach ($data as $row) {
        // Pastikan nominal adalah angka saja agar Excel bisa memformatnya
        $amount_numeric = floatval($row['amount']); 

        $csv_row = [
            $row['date'],
            ucfirst($row['type']), // Kapitalisasi jenis (Income/Expense)
            $amount_numeric,
            $row['description']
        ];
        if ($user_role === 'admin') {
            $csv_row[] = $row['username'];
        }
        fputcsv($output, $csv_row, ';'); // Gunakan semicolon sebagai delimiter
    }

    fclose($output);
    exit();

} catch (Exception $e) {
    die("Gagal mengekspor data: " . $e->getMessage());
}
?>