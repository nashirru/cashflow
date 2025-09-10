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
        case 'fetch':
            $filter = $_GET['filter'] ?? 'all';
            
            // Query untuk mengambil transaksi dengan username
            $sql = "SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id";
            $whereClauses = [];
            $params = [];
            
            // Kondisi WHERE berdasarkan role: Jika bukan admin, hanya tampilkan transaksi user itu sendiri
            if ($user_role !== 'admin') {
                $whereClauses[] = "t.user_id = ?";
                $params[] = $user_id;
            }

            // Kondisi WHERE berdasarkan filter tanggal
            switch ($filter) {
                case 'today':
                    $whereClauses[] = "DATE(t.date) = CURDATE()"; // Gunakan DATE() untuk tanggal saja
                    break;
                case 'month':
                    $whereClauses[] = "DATE_FORMAT(t.date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')";
                    break;
            }

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(" AND ", $whereClauses);
            }
            
            $sql .= " ORDER BY t.date DESC, t.created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC); // Pastikan fetch sebagai associative array

            // Format nominal dan hitung total di PHP
            foreach ($transactions as &$tx) {
                $tx['amount_formatted'] = format_rupiah($tx['amount']);
            }
            unset($tx); // Putuskan referensi terakhir

            $response = [
                'success' => true,
                'transactions' => $transactions,
            ];
            break;

        case 'add':
            // Validasi input
            $type = $_POST['type'] ?? '';
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $date = $_POST['date'] ?? '';
            $description = trim($_POST['description'] ?? '');

            if (!in_array($type, ['income', 'expense']) || $amount === false || $amount <= 0 || empty($date) || empty($description)) {
                throw new Exception("Data input tidak valid.");
            }

            // Handle file upload
            $proof_file = null;
            if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['proof_file'];
                // Validasi ukuran (maks 2MB)
                if ($file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran file tidak boleh lebih dari 2MB.");
                }
                // Validasi tipe file
                $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
                $file_type = mime_content_type($file['tmp_name']);
                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception("Tipe file harus JPG, PNG, atau PDF.");
                }
                // Buat nama file unik dan pindahkan
                $filename = uniqid() . '-' . basename($file['name']);
                if (move_uploaded_file($file['tmp_name'], UPLOADS_DIR . '/' . $filename)) {
                    $proof_file = $filename;
                } else {
                    throw new Exception("Gagal mengupload file.");
                }
            }

            $sql = "INSERT INTO transactions (user_id, type, amount, date, description, proof_file) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $type, $amount, $date, $description, $proof_file]);
            
            $response = ['success' => true];
            break;

        case 'edit':
            // Verifikasi otorisasi: Hanya admin yang bisa mengedit
            if ($user_role !== 'admin') {
                throw new Exception("Anda tidak memiliki izin untuk mengedit transaksi.");
            }

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new Exception("ID transaksi tidak valid.");
            }

            // Ambil data transaksi yang akan diedit untuk mendapatkan proof_file lama
            $stmt = $pdo->prepare("SELECT proof_file FROM transactions WHERE id = ?");
            $stmt->execute([$id]);
            $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$transaction_data) {
                throw new Exception("Transaksi tidak ditemukan.");
            }

            // Validasi input
            $type = $_POST['type'] ?? '';
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $date = $_POST['date'] ?? '';
            $description = trim($_POST['description'] ?? '');

            if (!in_array($type, ['income', 'expense']) || $amount === false || $amount <= 0 || empty($date) || empty($description)) {
                throw new Exception("Data input tidak valid.");
            }

            $proof_file = $transaction_data['proof_file']; // Default: pertahankan file lama

            // Handle file upload baru
            if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['proof_file'];
                // Validasi ukuran (maks 2MB)
                if ($file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran file tidak boleh lebih dari 2MB.");
                }
                // Validasi tipe file
                $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
                $file_type = mime_content_type($file['tmp_name']);
                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception("Tipe file harus JPG, PNG, atau PDF.");
                }

                // Hapus file lama jika ada dan file baru berhasil diunggah
                if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                    unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
                }

                // Buat nama file unik dan pindahkan
                $filename = uniqid() . '-' . basename($file['name']);
                if (move_uploaded_file($file['tmp_name'], UPLOADS_DIR . '/' . $filename)) {
                    $proof_file = $filename;
                } else {
                    throw new Exception("Gagal mengupload file bukti baru.");
                }
            } else if (isset($_POST['remove_proof']) && $_POST['remove_proof'] === 'true') {
                // Jika ada instruksi untuk menghapus bukti yang sudah ada
                if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                    unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
                }
                $proof_file = null;
            }


            $sql = "UPDATE transactions SET type = ?, amount = ?, date = ?, description = ?, proof_file = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$type, $amount, $date, $description, $proof_file, $id]);
            
            $response = ['success' => true];
            break;

        case 'delete':
            // Verifikasi otorisasi: Hanya admin yang bisa menghapus
            if ($user_role !== 'admin') {
                throw new Exception("Anda tidak memiliki izin untuk menghapus transaksi.");
            }

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new Exception("ID transaksi tidak valid.");
            }
            
            // Ambil proof_file dari transaksi yang akan dihapus
            $stmt = $pdo->prepare("SELECT proof_file FROM transactions WHERE id = ?");
            $stmt->execute([$id]);
            $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$transaction_data) {
                throw new Exception("Transaksi tidak ditemukan.");
            }

            // Hapus record dari database
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
            $stmt->execute([$id]);

            // Hapus file bukti jika ada
            if ($transaction_data['proof_file'] && file_exists(UPLOADS_DIR . '/' . $transaction_data['proof_file'])) {
                unlink(UPLOADS_DIR . '/' . $transaction_data['proof_file']);
            }
            
            $response = ['success' => true];
            break;

        default:
            $response['message'] = 'Aksi tidak valid.';
            break;
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);