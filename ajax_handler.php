<?php
require_once 'config.php';
check_login();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];
$action = $_REQUEST['action'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['role'] ?? null;

if (!$user_id || !$user_role) {
    $response['message'] = 'Sesi tidak valid atau pengguna belum login.';
    echo json_encode($response);
    exit();
}

try {
    switch ($action) {
        // ========== TRANSACTION ACTIONS ==========
        case 'fetch':
            $filter = $_GET['filter'] ?? 'all';
            $category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
            
            $sql = "SELECT t.*, u.username, c.name as category_name
                    FROM transactions t
                    JOIN users u ON t.user_id = u.id
                    LEFT JOIN categories c ON t.category_id = c.id";
            $whereClauses = [];
            $params = [];
            
            if ($user_role !== 'admin') {
                $whereClauses[] = "t.user_id = ?";
                $params[] = $user_id;
            }

            switch ($filter) {
                case 'today':
                    $whereClauses[] = "DATE(t.date) = CURDATE()";
                    break;
                case 'month':
                    $whereClauses[] = "DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
                    break;
            }

            if ($category_id) {
                $whereClauses[] = "t.category_id = ?";
                $params[] = $category_id;
            }

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(" AND ", $whereClauses);
            }
            
            $sql .= " ORDER BY t.date DESC, t.created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($transactions as &$tx) {
                $tx['amount_formatted'] = format_rupiah($tx['amount']);
                $tx['category_name'] = $tx['category_name'] ?? 'Tanpa Kategori';
            }
            unset($tx);

            $response = [
                'success' => true,
                'transactions' => $transactions,
            ];
            break;

        case 'add':
            $type = $_POST['type'] ?? '';
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $date = $_POST['date'] ?? '';
            $description = trim($_POST['description'] ?? '');
            $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            if (empty($category_id)) $category_id = null;

            if (!in_array($type, ['income', 'expense']) || $amount === false || $amount <= 0 || empty($date) || empty($description)) {
                throw new Exception("Data input tidak valid.");
            }

            $proof_file = null;
            if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['proof_file'];
                if ($file['size'] > 2 * 1024 * 1024) throw new Exception("Ukuran file tidak boleh lebih dari 2MB.");
                $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
                $file_type = mime_content_type($file['tmp_name']);
                if (!in_array($file_type, $allowed_types)) throw new Exception("Tipe file harus JPG, PNG, atau PDF.");

                $filename = uniqid(rand(), true) . '-' . basename($file['name']);
                if (move_uploaded_file($file['tmp_name'], UPLOADS_DIR . '/' . $filename)) {
                    $proof_file = $filename;
                } else {
                    throw new Exception("Gagal mengupload file.");
                }
            }

            $sql = "INSERT INTO transactions (user_id, category_id, type, amount, date, description, proof_file) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $category_id, $type, $amount, $date, $description, $proof_file]);
            
            $response = ['success' => true];
            break;

        case 'edit':
            if ($user_role !== 'admin') throw new Exception("Anda tidak memiliki izin untuk mengedit transaksi.");

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) throw new Exception("ID transaksi tidak valid.");

            $stmt = $pdo->prepare("SELECT proof_file FROM transactions WHERE id = ?");
            $stmt->execute([$id]);
            $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$transaction_data) throw new Exception("Transaksi tidak ditemukan.");

            $type = $_POST['type'] ?? '';
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $date = $_POST['date'] ?? '';
            $description = trim($_POST['description'] ?? '');
            $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            if (empty($category_id)) $category_id = null;


            if (!in_array($type, ['income', 'expense']) || $amount === false || $amount <= 0 || empty($date) || empty($description)) {
                throw new Exception("Data input tidak valid.");
            }

            $proof_file = $transaction_data['proof_file'];

            if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
                // Same validation as 'add' case
                if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                    unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
                }
                $filename = uniqid(rand(), true) . '-' . basename($_FILES['proof_file']['name']);
                if (move_uploaded_file($_FILES['proof_file']['tmp_name'], UPLOADS_DIR . '/' . $filename)) {
                    $proof_file = $filename;
                } else {
                    throw new Exception("Gagal mengupload file bukti baru.");
                }
            } else if (isset($_POST['remove_proof']) && $_POST['remove_proof'] === 'true') {
                if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                    unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
                }
                $proof_file = null;
            }

            $sql = "UPDATE transactions SET type = ?, amount = ?, date = ?, description = ?, proof_file = ?, category_id = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$type, $amount, $date, $description, $proof_file, $category_id, $id]);
            
            $response = ['success' => true];
            break;

        case 'delete':
            if ($user_role !== 'admin') throw new Exception("Anda tidak memiliki izin untuk menghapus transaksi.");

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) throw new Exception("ID transaksi tidak valid.");
            
            $stmt = $pdo->prepare("SELECT proof_file FROM transactions WHERE id = ?");
            $stmt->execute([$id]);
            $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$transaction_data) throw new Exception("Transaksi tidak ditemukan.");

            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
            $stmt->execute([$id]);

            if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
            }
            
            $response = ['success' => true];
            break;

        // ========== CATEGORY ACTIONS ==========
        case 'fetch_categories':
            // Admin sees all, user sees their own
            $sql = "SELECT id, name, type FROM categories";
            $params = [];
            if ($user_role !== 'admin') {
                $sql .= " WHERE user_id = ?";
                $params[] = $user_id;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['success' => true, 'categories' => $categories];
            break;

        case 'add_category':
            $name = trim($_POST['name'] ?? '');
            $type = $_POST['type'] ?? '';
            if (empty($name) || !in_array($type, ['income', 'expense'])) {
                throw new Exception("Nama dan tipe kategori harus diisi.");
            }
            $sql = "INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $name, $type]);
            $response = ['success' => true, 'id' => $pdo->lastInsertId()];
            break;

        case 'update_category':
            if ($user_role !== 'admin') throw new Exception("Anda tidak memiliki izin untuk mengedit kategori.");
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $name = trim($_POST['name'] ?? '');
            $type = $_POST['type'] ?? '';
            if (!$id || empty($name) || !in_array($type, ['income', 'expense'])) {
                throw new Exception("Data kategori tidak lengkap.");
            }
            // Admin can edit any category, a user could only edit their own
            $sql = "UPDATE categories SET name = ?, type = ? WHERE id = ?";
            $params = [$name, $type, $id];
            if ($user_role !== 'admin') {
                $sql .= " AND user_id = ?";
                $params[] = $user_id;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response = ['success' => true];
            break;

        case 'delete_category':
            if ($user_role !== 'admin') throw new Exception("Anda tidak memiliki izin untuk menghapus kategori.");
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new Exception("ID kategori tidak valid.");
            }
            // Add check: ensure category is not in use before deleting? For now, we allow it.
            // ON DELETE SET NULL will handle the FK in transactions table.
            $sql = "DELETE FROM categories WHERE id = ?";
            $params = [$id];
            if ($user_role !== 'admin') {
                $sql .= " AND user_id = ?";
                $params[] = $user_id;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response = ['success' => true];
            break;

        // ========== BUDGET ACTIONS ==========
        case 'set_budget':
            $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $month = $_POST['month'] ?? date('Y-m'); // Expects 'YYYY-MM'

            if (!$category_id || $amount === false || $amount < 0 || !preg_match('/^\d{4}-\d{2}$/', $month)) {
                throw new Exception("Data anggaran tidak valid.");
            }

            // Check if category belongs to user and is an expense category
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ? AND type = 'expense'");
            $stmt->execute([$category_id, $user_id]);
            if ($stmt->fetch() === false) {
                throw new Exception("Kategori tidak valid atau bukan kategori pengeluaran.");
            }

            $sql = "INSERT INTO budgets (user_id, category_id, amount, month) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE amount = VALUES(amount)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $category_id, $amount, $month]);

            $response = ['success' => true];
            break;

        case 'fetch_budgets':
            $month = $_GET['month'] ?? date('Y-m');
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                 throw new Exception("Format bulan tidak valid.");
            }

            // 1. Get all budgets for the user for the given month
            $sql = "SELECT b.id, b.amount, b.category_id, c.name as category_name
                    FROM budgets b
                    JOIN categories c ON b.category_id = c.id
                    WHERE b.user_id = ? AND b.month = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $month]);
            $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 2. For each budget, get the total spending
            $spent_stmt = $pdo->prepare(
                "SELECT SUM(amount) as total_spent FROM transactions
                 WHERE user_id = ? AND category_id = ? AND type = 'expense' AND DATE_FORMAT(date, '%Y-%m') = ?"
            );

            foreach ($budgets as &$budget) {
                $spent_stmt->execute([$user_id, $budget['category_id'], $month]);
                $spent_data = $spent_stmt->fetch();
                $budget['spent_amount'] = $spent_data['total_spent'] ?? 0.00;
            }
            unset($budget);

            $response = ['success' => true, 'budgets' => $budgets];
            break;

        case 'delete_budget':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new Exception("ID Anggaran tidak valid.");
            }
            $sql = "DELETE FROM budgets WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id, $user_id]);

            if ($stmt->rowCount() > 0) {
                $response = ['success' => true];
            } else {
                throw new Exception("Anggaran tidak ditemukan atau Anda tidak memiliki izin.");
            }
            break;

        // ========== RECURRING TRANSACTIONS ACTIONS ==========
        case 'fetch_recurring':
            $sql = "SELECT rt.*, c.name as category_name
                    FROM recurring_transactions rt
                    LEFT JOIN categories c ON rt.category_id = c.id
                    WHERE rt.user_id = ? ORDER BY rt.next_due_date ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id]);
            $recurring = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['success' => true, 'recurring' => $recurring];
            break;

        case 'add_recurring':
            $description = trim($_POST['description']);
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $type = $_POST['type'];
            $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: null;
            $frequency = $_POST['frequency'];
            $start_date = $_POST['start_date'];

            if (empty($description) || !$amount || !in_array($type, ['income', 'expense']) || !in_array($frequency, ['daily', 'weekly', 'monthly', 'yearly']) || empty($start_date)) {
                throw new Exception("Data transaksi rutin tidak lengkap.");
            }

            $sql = "INSERT INTO recurring_transactions (user_id, description, amount, type, category_id, frequency, start_date, next_due_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $description, $amount, $type, $category_id, $frequency, $start_date, $start_date]);
            $response = ['success' => true];
            break;

        case 'toggle_recurring_status':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) throw new Exception("ID tidak valid.");
            $sql = "UPDATE recurring_transactions SET is_active = !is_active WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id, $user_id]);
            $response = ['success' => true];
            break;

        case 'delete_recurring':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) throw new Exception("ID tidak valid.");
            $sql = "DELETE FROM recurring_transactions WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id, $user_id]);
            $response = ['success' => true];
            break;

        case 'process_recurring':
            $today = date('Y-m-d');
            $sql = "SELECT * FROM recurring_transactions WHERE user_id = ? AND next_due_date <= ? AND is_active = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $today]);
            $due_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $processed_count = 0;
            $pdo->beginTransaction();

            try {
                $insert_sql = "INSERT INTO transactions (user_id, category_id, type, amount, date, description) VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $pdo->prepare($insert_sql);
                $update_sql = "UPDATE recurring_transactions SET next_due_date = ? WHERE id = ?";
                $update_stmt = $pdo->prepare($update_sql);

                foreach ($due_transactions as $rt) {
                    $insert_stmt->execute([$rt['user_id'], $rt['category_id'], $rt['type'], $rt['amount'], $rt['next_due_date'], $rt['description']]);
                    $next_due_date = new DateTime($rt['next_due_date']);
                    $interval_map = ['daily' => 'P1D', 'weekly' => 'P1W', 'monthly' => 'P1M', 'yearly' => 'P1Y'];
                    $next_due_date->add(new DateInterval($interval_map[$rt['frequency']]));
                    $update_stmt->execute([$next_due_date->format('Y-m-d'), $rt['id']]);
                    $processed_count++;
                }

                $pdo->commit();
                $response = ['success' => true, 'processed_count' => $processed_count];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        // ========== INVESTMENT ACTIONS ==========
        case 'fetch_investments':
            $sql = "SELECT i.*, v.value as latest_value, v.date as latest_date
                    FROM investments i
                    LEFT JOIN (
                        SELECT iv.investment_id, iv.value, iv.date
                        FROM investment_valuations iv
                        INNER JOIN (
                            SELECT investment_id, MAX(date) as max_date
                            FROM investment_valuations
                            GROUP BY investment_id
                        ) max_dates ON iv.investment_id = max_dates.investment_id AND iv.date = max_dates.max_date
                    ) v ON i.id = v.investment_id
                    WHERE i.user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id]);
            $investments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['success' => true, 'investments' => $investments];
            break;

        case 'add_investment':
            $pdo->beginTransaction();
            try {
                $name = trim($_POST['name']);
                $type = $_POST['type'];
                $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: null;
                $purchase_price = filter_input(INPUT_POST, 'purchase_price', FILTER_VALIDATE_FLOAT);
                $purchase_date = $_POST['purchase_date'];

                if (empty($name) || empty($type) || $purchase_price === false || empty($purchase_date)) {
                    throw new Exception("Data investasi tidak lengkap.");
                }

                $sql = "INSERT INTO investments (user_id, name, type, quantity, purchase_price, purchase_date) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$user_id, $name, $type, $quantity, $purchase_price, $purchase_date]);
                $investment_id = $pdo->lastInsertId();

                $sql_val = "INSERT INTO investment_valuations (investment_id, date, value) VALUES (?, ?, ?)";
                $stmt_val = $pdo->prepare($sql_val);
                $stmt_val->execute([$investment_id, $purchase_date, $purchase_price]);

                $pdo->commit();
                $response = ['success' => true];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        case 'add_valuation':
            $investment_id = filter_input(INPUT_POST, 'investment_id', FILTER_VALIDATE_INT);
            $value = filter_input(INPUT_POST, 'value', FILTER_VALIDATE_FLOAT);
            $date = $_POST['date'] ?? date('Y-m-d');

            if (!$investment_id || $value === false) throw new Exception("Data valuasi tidak valid.");

            $stmt = $pdo->prepare("SELECT id FROM investments WHERE id = ? AND user_id = ?");
            $stmt->execute([$investment_id, $user_id]);
            if ($stmt->fetch() === false) throw new Exception("Investasi tidak ditemukan.");

            $sql = "INSERT INTO investment_valuations (investment_id, date, value) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE value = VALUES(value)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$investment_id, $date, $value]);
            $response = ['success' => true];
            break;

        case 'fetch_investment_history':
            $investment_id = filter_input(INPUT_GET, 'investment_id', FILTER_VALIDATE_INT);
            if (!$investment_id) throw new Exception("ID Investasi tidak valid.");

            $stmt = $pdo->prepare("SELECT id FROM investments WHERE id = ? AND user_id = ?");
            $stmt->execute([$investment_id, $user_id]);
            if ($stmt->fetch() === false) throw new Exception("Investasi tidak ditemukan.");

            $sql = "SELECT date, value FROM investment_valuations WHERE investment_id = ? ORDER BY date ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$investment_id]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['success' => true, 'history' => $history];
            break;

        case 'delete_investment':
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) throw new Exception("ID tidak valid.");

            $sql = "DELETE FROM investments WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id, $user_id]);
            $response = ['success' => $stmt->rowCount() > 0];
            break;

        case 'forecast':
            $sql = "SELECT
                        DATE_FORMAT(date, '%Y-%m') as month,
                        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as totalIncome,
                        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as totalExpense
                    FROM
                        transactions
                    WHERE
                        user_id = ?
                        AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY
                        DATE_FORMAT(date, '%Y-%m')
                    ORDER BY
                        month ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id]);
            $historicalData = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $total_income = 0;
            $total_expense = 0;
            $month_count = count($historicalData);

            if ($month_count > 0) {
                foreach ($historicalData as $month) {
                    $total_income += $month['totalIncome'];
                    $total_expense += $month['totalExpense'];
                }
                $forecastedIncome = $total_income / $month_count;
                $forecastedExpense = $total_expense / $month_count;
            } else {
                $forecastedIncome = 0;
                $forecastedExpense = 0;
            }

            $response = [
                'success' => true,
                'historicalData' => $historicalData,
                'forecast' => [
                    'income' => $forecastedIncome,
                    'expense' => $forecastedExpense
                ]
            ];
            break;

        case 'generate_report':
            $report_type = $_POST['report_type'] ?? 'transactions';
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];

            if(empty($start_date) || empty($end_date)) {
                throw new Exception("Tanggal mulai dan selesai harus diisi.");
            }

            $report_data = [];
            $report_headers = [];
            $report_summary = [];

            if ($report_type === 'transactions') {
                $report_headers = ['Tanggal', 'Jenis', 'Kategori', 'Deskripsi', 'Jumlah'];

                $sql = "SELECT t.date, t.type, c.name as Kategori, t.description as Deskripsi, t.amount as Jumlah
                        FROM transactions t
                        LEFT JOIN categories c ON t.category_id = c.id
                        WHERE t.user_id = ? AND t.date BETWEEN ? AND ?";
                $params = [$user_id, $start_date, $end_date];

                if (isset($_POST['transaction_type']) && in_array($_POST['transaction_type'], ['income', 'expense'])) {
                    $sql .= " AND t.type = ?";
                    $params[] = $_POST['transaction_type'];
                    $report_headers = ['Tanggal', 'Kategori', 'Deskripsi', 'Jumlah']; // remove 'Jenis' if filtered
                }

                if (!empty($_POST['categories']) && is_array($_POST['categories'])) {
                    $cat_placeholders = implode(',', array_fill(0, count($_POST['categories']), '?'));
                    $sql .= " AND t.category_id IN ($cat_placeholders)";
                    $params = array_merge($params, $_POST['categories']);
                }

                $sql .= " ORDER BY t.date ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $total_income = 0;
                $total_expense = 0;
                foreach($data as $row) {
                    if ($row['Jenis'] === 'income') $total_income += $row['Jumlah'];
                    else $total_expense += $row['Jumlah'];
                }
                $report_data = $data;

                $report_summary['Total Pemasukan'] = format_rupiah($total_income);
                $report_summary['Total Pengeluaran'] = format_rupiah($total_expense);
                $report_summary['Selisih'] = format_rupiah($total_income - $total_expense);

            } elseif ($report_type === 'investment_performance') {
                $report_headers = ['Investasi', 'Nilai Awal', 'Nilai Akhir', 'Perubahan (Rp)', 'Perubahan (%)'];
                $investment_ids = $_POST['investments'] ?? [];

                if(empty($investment_ids)) throw new Exception("Pilih setidaknya satu investasi.");

                foreach($investment_ids as $inv_id) {
                    $stmt_start = $pdo->prepare("SELECT value FROM investment_valuations WHERE investment_id = ? AND date <= ? ORDER BY date DESC LIMIT 1");
                    $stmt_start->execute([$inv_id, $start_date]);
                    $start_val = $stmt_start->fetchColumn() ?: 0;

                    $stmt_end = $pdo->prepare("SELECT value FROM investment_valuations WHERE investment_id = ? AND date <= ? ORDER BY date DESC LIMIT 1");
                    $stmt_end->execute([$inv_id, $end_date]);
                    $end_val = $stmt_end->fetchColumn() ?: $start_val;

                    $stmt_name = $pdo->prepare("SELECT name FROM investments WHERE id = ?");
                    $stmt_name->execute([$inv_id]);
                    $inv_name = $stmt_name->fetchColumn();

                    $change_abs = $end_val - $start_val;
                    $change_pct = $start_val > 0 ? ($change_abs / $start_val) * 100 : 0;

                     $report_data[] = [
                        'Investasi' => $inv_name,
                        'Nilai Awal' => format_rupiah($start_val),
                        'Nilai Akhir' => format_rupiah($end_val),
                        'Perubahan (Rp)' => format_rupiah($change_abs),
                        'Perubahan (%)' => number_format($change_pct, 2) . '%'
                    ];
                }
            }

            $response = ['success' => true, 'report' => [
                'headers' => $report_headers,
                'data' => $report_data,
                'summary' => $report_summary
            ]];
            break;

        default:
            $response['message'] = 'Aksi tidak valid.';
            break;
    }
} catch (Exception $e) {
    // Log the error for debugging
    // error_log($e->getMessage());
    http_response_code(400); // Bad Request
    $response['message'] = $e->getMessage();
}

echo json_encode($response);