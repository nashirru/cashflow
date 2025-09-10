<?php
require_once 'config.php';
check_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$action = $_GET['action'] ?? 'dashboard';

// --- ROUTE BASED ON ACTION ---
if ($action === 'report') {
    // ========== CUSTOM REPORT EXPORT ==========
    try {
        $report_type = $_GET['report_type'] ?? 'transactions';
        $start_date = $_GET['start_date'];
        $end_date = $_GET['end_date'];
        $format = $_GET['format'] ?? 'csv';

        if (empty($start_date) || empty($end_date)) {
            throw new Exception("Tanggal mulai dan selesai harus diisi.");
        }

        $report_data = [];
        $report_headers = [];
        $report_summary = [];
        $params = [];

        if ($report_type === 'transactions') {
            $report_headers = ['Tanggal', 'Jenis', 'Kategori', 'Deskripsi', 'Jumlah'];

            $sql = "SELECT t.date AS Tanggal, t.type AS Jenis, c.name AS Kategori, t.description AS Deskripsi, t.amount AS Jumlah
                    FROM transactions t
                    LEFT JOIN categories c ON t.category_id = c.id
                    WHERE t.user_id = ? AND t.date BETWEEN ? AND ?";
            $params = [$user_id, $start_date, $end_date];

            if (isset($_GET['transaction_type']) && in_array($_GET['transaction_type'], ['income', 'expense'])) {
                $sql .= " AND t.type = ?";
                $params[] = $_GET['transaction_type'];
            }

            if (!empty($_GET['categories'])) {
                $categories = is_array($_GET['categories']) ? $_GET['categories'] : [$_GET['categories']];
                $cat_placeholders = implode(',', array_fill(0, count($categories), '?'));
                $sql .= " AND t.category_id IN ($cat_placeholders)";
                $params = array_merge($params, $categories);
            }

            $sql .= " ORDER BY t.date ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $total_income = 0;
            $total_expense = 0;
            foreach($report_data as $row) {
                if ($row['Jenis'] === 'income') $total_income += $row['Jumlah'];
                else $total_expense += $row['Jumlah'];
            }

            $report_summary['Total Pemasukan'] = $total_income;
            $report_summary['Total Pengeluaran'] = $total_expense;
            $report_summary['Selisih'] = $total_income - $total_expense;

        } else {
            throw new Exception("Jenis laporan tidak valid.");
        }

        // --- Output CSV ---
        $filename = "custom_report_{$report_type}_" . date('Ymd') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, $report_headers);
        foreach($report_data as $row) {
            fputcsv($output, $row);
        }
        if(!empty($report_summary)) {
            fputcsv($output, ['']);
            fputcsv($output, ['Ringkasan Laporan']);
            foreach($report_summary as $key => $value) {
                fputcsv($output, [$key, $value]);
            }
        }
        fclose($output);

    } catch (Exception $e) {
        die("Gagal mengekspor laporan: " . $e->getMessage());
    }

} else {
    // ========== DEFAULT DASHBOARD EXPORT ==========
    try {
        $format = $_GET['format'] ?? 'excel';
        $filter = $_GET['filter'] ?? 'all';
        $category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
        $username = $_SESSION['username'] ?? 'Pengguna';

        $sql = "SELECT t.date, t.type, t.amount, t.description, u.username, c.name as category_name
                FROM transactions t
                JOIN users u ON t.user_id = u.id
                LEFT JOIN categories c ON t.category_id = c.id";
        $params = [];
        $whereClauses = [];

        if ($user_role !== 'admin') {
            $whereClauses[] = "t.user_id = ?";
            $params[] = $user_id;
        }

        $filter_title = '';
        switch ($filter) {
            case 'today': $whereClauses[] = "DATE(t.date) = CURDATE()"; $filter_title = 'Hari Ini'; break;
            case 'month': $whereClauses[] = "DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"; $filter_title = 'Bulan Ini'; break;
            default: $filter_title = 'Keseluruhan'; break;
        }

        $category_title = '';
        if ($category_id) {
            $whereClauses[] = "t.category_id = ?";
            $params[] = $category_id;
            $cat_stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
            $cat_stmt->execute([$category_id]);
            if ($cat_info = $cat_stmt->fetch()) {
                $category_title = 'Kategori: ' . htmlspecialchars($cat_info['name']);
            }
        }

        if (!empty($whereClauses)) {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }
        $sql .= " ORDER BY t.date DESC, t.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = "laporan_keuangan_" . strtolower($filter) . "_" . date('Ymd');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            $header = ['Tanggal', 'Jenis', 'Kategori', 'Deskripsi', 'Nominal (IDR)'];
            if ($user_role === 'admin') $header[] = 'User';
            fputcsv($output, $header);
            foreach ($data as $row) {
                $csv_row = [$row['date'], ucfirst($row['type']), $row['category_name'] ?? 'Tanpa Kategori', $row['description'], floatval($row['amount'])];
                if ($user_role === 'admin') $csv_row[] = $row['username'];
                fputcsv($output, $csv_row);
            }
        } else { // excel
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            fputcsv($output, ['LAPORAN TRANSAKSI KEUANGAN'], ';');
            fputcsv($output, ['Periode: ' . $filter_title], ';');
            if ($category_title) fputcsv($output, [$category_title], ';');
            if ($user_role === 'user') fputcsv($output, ['Pengguna: ' . $username], ';');
            fputcsv($output, [''], ';');
            $header = ['Tanggal', 'Jenis', 'Kategori', 'Deskripsi', 'Nominal (IDR)'];
            if ($user_role === 'admin') $header[] = 'User';
            fputcsv($output, $header, ';');
            foreach ($data as $row) {
                $csv_row = [$row['date'], ucfirst($row['type']), $row['category_name'] ?? 'Tanpa Kategori', $row['description'], floatval($row['amount'])];
                if ($user_role === 'admin') $csv_row[] = $row['username'];
                fputcsv($output, $csv_row, ';');
            }
        }
        fclose($output);

    } catch (Exception $e) {
        die("Gagal mengekspor data: " . $e->getMessage());
    }
}
exit();
?>