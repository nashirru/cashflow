<?php
require_once 'config.php';
check_login(); // Pastikan pengguna sudah login
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Laporan Keuangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --golden-ratio: 1.618;
            --primary-color: #4f46e5;
            --primary-dark: #3730a3;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --bg-primary: #ffffff;
            --bg-secondary: #f9fafb;
            --border-color: #e5e7eb;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-secondary);
            color: var(--text-primary);
            line-height: calc(1em * var(--golden-ratio));
        }

        /* Mobile-first Container System using Golden Ratio */
        .container {
            width: 100%;
            padding-left: 1rem;
            padding-right: 1rem;
            margin-left: auto;
            margin-right: auto;
        }

        @media (min-width: 640px) {
            .container {
                max-width: calc(640px / var(--golden-ratio));
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
        }

        @media (min-width: 768px) {
            .container {
                max-width: calc(768px / var(--golden-ratio));
            }
        }

        @media (min-width: 1024px) {
            .container {
                max-width: calc(1024px / var(--golden-ratio));
            }
        }

        /* Card System with Golden Ratio proportions */
        .card {
            background: var(--bg-primary);
            border-radius: 1rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
            transition: all 0.2s ease-in-out;
        }

        .card-hover:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .card-padding {
            padding: calc(1rem * var(--golden-ratio) / 2);
        }

        @media (min-width: 768px) {
            .card-padding {
                padding: calc(1rem * var(--golden-ratio));
            }
        }

        /* Header with optimal mobile height */
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 1rem;
            border-radius: 0 0 1.5rem 1.5rem;
            box-shadow: var(--shadow-lg);
        }

        @media (min-width: 768px) {
            .header {
                padding: calc(1rem * var(--golden-ratio));
                border-radius: 0 0 2rem 2rem;
            }
        }

        /* Stats Cards using Golden Ratio grid */
        .stats-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: 1fr;
        }

        @media (min-width: 640px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(calc(200px * var(--golden-ratio)), 1fr));
            }
        }

        .stat-card {
            padding: calc(1rem * var(--golden-ratio) / 2);
            border-radius: 1rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(20px, -20px);
        }

        .stat-card-income {
            background: linear-gradient(135deg, var(--success-color), #059669);
        }

        .stat-card-expense {
            background: linear-gradient(135deg, var(--danger-color), #dc2626);
        }

        .stat-card-balance {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        }

        /* Button System */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.2s ease-in-out;
            border: none;
            cursor: pointer;
            text-decoration: none;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background: var(--bg-primary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--bg-secondary);
            border-color: var(--primary-color);
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-info {
            background: #3b82f6; /* Blue for info/edit */
            color: white;
        }

        .btn-info:hover {
            background: #2563eb;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
        }

        .btn-full {
            width: 100%;
        }

        /* Form System */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.2s ease-in-out;
            background: var(--bg-primary);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .form-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: 1fr;
        }

        @media (min-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Mobile Transaction Cards */
        .transaction-card {
            background: var(--bg-primary);
            border-radius: 1rem;
            padding: 1rem;
            border-left: 4px solid;
            box-shadow: var(--shadow-sm);
            margin-bottom: 0.75rem;
            transition: all 0.2s ease-in-out;
        }

        .transaction-card:hover {
            box-shadow: var(--shadow-md);
        }

        .transaction-card-income {
            border-left-color: var(--success-color);
        }

        .transaction-card-expense {
            border-left-color: var(--danger-color);
        }

        /* Filter Pills */
        .filter-pills {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .filter-pill {
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            border: 1px solid var(--border-color);
            background: var(--bg-primary);
        }

        .filter-pill.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: calc(200px * var(--golden-ratio));
            width: 100%;
        }

        /* Mobile Form Slide Up */
        .form-slide-up {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-primary);
            border-top-left-radius: 1.5rem;
            border-top-right-radius: 1.5rem;
            box-shadow: 0 -10px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(100%);
            transition: transform 0.3s ease-in-out;
            z-index: 1000;
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-slide-up.active {
            transform: translateY(0);
        }

        .form-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease-in-out;
        }

        .form-backdrop.active {
            opacity: 1;
            visibility: visible;
        }

        /* Desktop adjustments */
        @media (min-width: 768px) {
            .form-slide-up {
                position: static;
                transform: translateY(0);
                max-height: none;
                overflow-y: visible;
                box-shadow: var(--shadow-sm);
                border-radius: 1rem;
            }

            .form-backdrop {
                display: none;
            }

            .mobile-only {
                display: none;
            }
        }

        @media (max-width: 767px) {
            .desktop-only {
                display: none;
            }
        }

        /* Table improvements */
        .table-container {
            overflow-x: auto;
            border-radius: 1rem;
            border: 1px solid var(--border-color);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 500;
            font-size: 0.875rem;
        }

        .table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.875rem;
        }

        .table tbody tr:hover {
            background: var(--bg-secondary);
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1001;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            color: white;
            font-weight: 500;
            transform: translateX(400px);
            transition: transform 0.3s ease-in-out;
            box-shadow: var(--shadow-lg);
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification-success {
            background: var(--success-color);
        }

        .notification-error {
            background: var(--danger-color);
        }

        /* Spacing utilities using golden ratio */
        .space-y-golden > * + * {
            margin-top: calc(1rem * var(--golden-ratio));
        }

        .space-y-sm > * + * {
            margin-top: calc(1rem / var(--golden-ratio));
        }

        /* Floating action button */
        .fab {
            position: sticky;
            bottom: 1rem;
            padding: 1rem;
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
            border-radius: 1rem 1rem 0 0;
        }
    </style>
</head>
<body data-role="<?= htmlspecialchars($_SESSION['role']) ?>" data-user-id="<?= htmlspecialchars($_SESSION['user_id']) ?>">
    <!-- Notifikasi -->
    <div id="notification" class="notification notification-success">
        <i class="fas fa-check-circle mr-2"></i>
        <span id="notification-text">Transaksi berhasil ditambahkan!</span>
    </div>

    <!-- Backdrop untuk Form Slide-up (Mobile Only) -->
    <div id="formBackdrop" class="form-backdrop mobile-only"></div>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-semibold mb-1">Laporan Keuangan</h1>
                    <p class="text-white/80 text-sm">Hai, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
                </div>
                <a href="logout.php" class="bg-white/20 backdrop-blur px-3 py-2 rounded-lg text-white hover:bg-white/30 transition-all">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </a>
            </div>
        </div>
    </header>

    <main class="container space-y-golden" style="padding-top: 1.5rem; padding-bottom: 6rem;">
        <!-- Kartu Statistik -->
        <section class="stats-grid">
            <div class="stat-card stat-card-income">
                <div class="flex items-center justify-between">
                    <div class="relative z-10">
                        <p class="text-white/80 text-sm mb-1">Total Pemasukan</p>
                        <p id="totalIncome" class="text-lg font-semibold">Rp 0</p>
                    </div>
                    <i class="fas fa-arrow-up text-2xl text-white/70"></i>
                </div>
            </div>

            <div class="stat-card stat-card-expense">
                <div class="flex items-center justify-between">
                    <div class="relative z-10">
                        <p class="text-white/80 text-sm mb-1">Total Pengeluaran</p>
                        <p id="totalExpense" class="text-lg font-semibold">Rp 0</p>
                    </div>
                    <i class="fas fa-arrow-down text-2xl text-white/70"></i>
                </div>
            </div>

            <div class="stat-card stat-card-balance">
                <div class="flex items-center justify-between">
                    <div class="relative z-10">
                        <p class="text-white/80 text-sm mb-1">Saldo</p>
                        <p id="totalBalance" class="text-lg font-semibold">Rp 0</p>
                    </div>
                    <i class="fas fa-wallet text-2xl text-white/70"></i>
                </div>
            </div>
        </section>

        <!-- Bagian Grafik -->
        <section class="card card-hover card-padding">
            <h3 class="text-lg font-semibold mb-4 text-gray-800">
                <i class="fas fa-chart-pie mr-2 text-indigo-600"></i>
                Grafik Keuangan
            </h3>
            <div class="chart-container">
                <canvas id="financeChart"></canvas>
            </div>
        </section>

        <!-- Form Input Transaksi -->
        <div id="transactionFormCard" class="card card-padding form-slide-up">
            <h2 id="formTitle" class="text-xl font-semibold mb-4 text-gray-800">
                <i class="fas fa-plus-circle mr-2 text-indigo-600"></i>
                Tambah Transaksi Baru
            </h2>
            <form id="transactionForm" class="space-y-4">
                <input type="hidden" id="transactionId" name="id"> <!-- Hidden input for transaction ID for editing -->
                <div class="form-grid">
                    <div class="form-group">
                        <label for="type" class="form-label">Jenis Transaksi</label>
                        <select id="type" name="type" required class="form-input">
                            <option value="income">Pemasukan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount" class="form-label">Nominal (Rp)</label>
                        <input type="number" id="amount" name="amount" required placeholder="50,000" class="form-input">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="date" class="form-label">Tanggal</label>
                        <input type="date" id="date" name="date" required value="<?= date('Y-m-d') ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="description" class="form-label">Deskripsi</label>
                        <input type="text" id="description" name="description" required placeholder="Contoh: Gaji bulanan" class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="proof_file" class="form-label">Bukti Transaksi (Opsional)</label>
                    <input type="file" id="proof_file" name="proof_file" class="form-input text-sm" accept="image/*,.pdf">
                    <p id="currentProof" class="text-sm text-gray-500 mt-1 hidden"></p>
                    <input type="hidden" id="removeProof" name="remove_proof" value="false"> <!-- Added for explicit proof removal -->
                </div>

                <button type="submit" id="submitBtn" class="btn btn-primary btn-full">
                    <i class="fas fa-plus"></i> Tambah Transaksi
                </button>
                
                <!-- Tombol Tutup Form hanya untuk mobile -->
                <button type="button" id="closeFormBtn" class="btn btn-secondary btn-full mobile-only">
                    <i class="fas fa-times"></i> Tutup Form
                </button>
            </form>
            <div id="form-error" class="text-red-500 text-sm mt-2"></div>
        </div>

        <!-- Bagian Filter -->
        <section class="card card-padding">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <div class="filter-pills">
                    <button data-filter="all" class="filter-pill active">Semua</button>
                    <button data-filter="today" class="filter-pill">Hari Ini</button>
                    <button data-filter="month" class="filter-pill">Bulan Ini</button>
                </div>
                <button id="exportExcel" class="btn btn-secondary btn-sm">
                    <i class="fas fa-file-excel"></i> Export
                </button>
            </div>
        </section>

        <!-- Tampilan Kartu Mobile -->
        <section class="mobile-only space-y-sm">
            <div id="mobileTransactionCards">
                <!-- Kartu akan dimuat oleh JavaScript -->
            </div>
        </section>

        <!-- Tampilan Tabel Desktop -->
        <section class="card desktop-only">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Deskripsi</th>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <th>User</th>
                            <?php endif; ?>
                            <th>Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="transactionTableBody">
                        <tr><td colspan="7" class="text-center py-10 text-gray-500">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Floating Action Button untuk Tambah Transaksi (Mobile Only) -->
    <div class="fab mobile-only">
        <button id="toggleFormBtn" class="btn btn-primary btn-full">
            <i class="fas fa-plus"></i> Tambah Transaksi
        </button>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const transactionForm = document.getElementById('transactionForm');
        const transactionTableBody = document.getElementById('transactionTableBody');
        const mobileTransactionCards = document.getElementById('mobileTransactionCards');
        const submitBtn = document.getElementById('submitBtn');
        const formError = document.getElementById('form-error');
        const userRole = document.body.getAttribute('data-role');
        const filterButtons = document.querySelectorAll('.filter-pill');
        const exportExcelBtn = document.getElementById('exportExcel');
        const toggleFormBtn = document.getElementById('toggleFormBtn');
        const closeFormBtn = document.getElementById('closeFormBtn');
        const transactionFormCard = document.getElementById('transactionFormCard');
        const formBackdrop = document.getElementById('formBackdrop');
        const notification = document.getElementById('notification');
        const notificationText = document.getElementById('notification-text');
        const formTitle = document.getElementById('formTitle');
        const transactionIdInput = document.getElementById('transactionId');
        const currentProofText = document.getElementById('currentProof');
        const removeProofInput = document.getElementById('removeProof'); // New: Added for explicit proof removal

        let currentFilter = 'all';
        let chart = null;
        let allTransactions = []; // Menyimpan semua transaksi yang diambil

        // Fungsi untuk menampilkan/menyembunyikan formulir transaksi
        function toggleTransactionForm(show, isEdit = false) {
            if (show) {
                transactionFormCard.classList.add('active');
                formBackdrop.classList.add('active');
                document.body.style.overflow = 'hidden'; // Mencegah scroll body
                if (isEdit) {
                    formTitle.innerHTML = '<i class="fas fa-edit mr-2 text-indigo-600"></i> Edit Transaksi';
                    submitBtn.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
                    submitBtn.classList.remove('btn-primary');
                    submitBtn.classList.add('btn-info');
                } else {
                    formTitle.innerHTML = '<i class="fas fa-plus-circle mr-2 text-indigo-600"></i> Tambah Transaksi Baru';
                    submitBtn.innerHTML = '<i class="fas fa-plus"></i> Tambah Transaksi';
                    submitBtn.classList.remove('btn-info');
                    submitBtn.classList.add('btn-primary');
                    transactionForm.reset(); // Reset form hanya jika bukan mode edit
                    transactionIdInput.value = ''; // Kosongkan ID transaksi
                    document.getElementById('date').value = '<?= date('Y-m-d') ?>';
                    currentProofText.classList.add('hidden'); // Sembunyikan teks bukti saat menambah
                    removeProofInput.value = 'false'; // Reset remove proof flag
                }
            } else {
                transactionFormCard.classList.remove('active');
                formBackdrop.classList.remove('active');
                document.body.style.overflow = ''; // Mengizinkan scroll body kembali
            }
        }

        // Event listener untuk tombol toggle form (Mobile Only)
        if (toggleFormBtn) {
            toggleFormBtn.addEventListener('click', () => {
                toggleTransactionForm(true, false); // Membuka form untuk tambah
            });
        }

        // Event listener untuk tombol tutup form (Mobile Only)
        if (closeFormBtn) {
            closeFormBtn.addEventListener('click', () => {
                toggleTransactionForm(false);
            });
        }

        // Event listener untuk backdrop form (Mobile Only)
        if (formBackdrop) {
            formBackdrop.addEventListener('click', () => {
                toggleTransactionForm(false);
            });
        }

        // Tampilkan notifikasi
        function showNotification(message, type = 'success') {
            notificationText.textContent = message;
            notification.className = `notification notification-${type} show`;

            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // Inisialisasi grafik
        function initChart() {
            const ctx = document.getElementById('financeChart').getContext('2d');
            chart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Pemasukan', 'Pengeluaran'],
                    datasets: [{
                        data: [0, 0],
                        backgroundColor: ['#10b981', '#ef4444'],
                        hoverBackgroundColor: ['#059669', '#dc2626'],
                        borderWidth: 0,
                        cutout: '70%'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                font: { size: 12 }
                            }
                        }
                    }
                }
            });
        }

        // Perbarui statistik dan grafik
        function updateStats(transactions) {
            let totalIncome = 0;
            let totalExpense = 0;

            transactions.forEach(tx => {
                const amount = parseFloat(tx.amount);
                if (tx.type === 'income') {
                    totalIncome += amount;
                } else {
                    totalExpense += amount;
                }
            });

            const totalBalance = totalIncome - totalExpense;

            document.getElementById('totalIncome').textContent = formatCurrency(totalIncome);
            document.getElementById('totalExpense').textContent = formatCurrency(totalExpense);
            document.getElementById('totalBalance').textContent = formatCurrency(totalBalance);

            if (chart) {
                chart.data.datasets[0].data = [totalIncome, totalExpense];
                chart.update();
            }
        }

        // Format mata uang
        function formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        }

        // Buat kartu mobile
        function createMobileCard(tx) {
            const isIncome = tx.type === 'income';
            const borderClass = isIncome ? 'transaction-card-income' : 'transaction-card-expense';
            const amountClass = isIncome ? 'text-green-600' : 'text-red-600';
            const amountSign = isIncome ? '+' : '-';
            const typeIcon = isIncome ? '<i class="fas fa-arrow-circle-down text-green-500"></i>' : '<i class="fas fa-arrow-circle-up text-red-500"></i>';

            let proofLink = '';
            if (tx.proof_file) {
                proofLink = `<a href="uploads/${tx.proof_file}" target="_blank" class="text-indigo-600 text-sm hover:underline"><i class="fas fa-paperclip mr-1"></i>Lihat Bukti</a>`;
            }

            let adminInfo = '';
            // Hanya tampilkan user untuk admin
            if (userRole === 'admin') {
                adminInfo = `<p class="text-xs text-gray-500 mt-1"><i class="fas fa-user mr-1"></i>${tx.username}</p>`;
            }

            let actionButtons = '';
            // Tombol edit dan hapus hanya untuk admin
            if (userRole === 'admin') {
                actionButtons = `
                    <button class="btn btn-info btn-sm mr-2" onclick="editTransaction(${tx.id})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteTransaction(${tx.id})">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                `;
            }

            return `
                <div class="transaction-card ${borderClass}">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <div class="flex items-center mb-1">
                                <span class="text-lg mr-2">${typeIcon}</span>
                                <span class="font-semibold text-gray-800">${tx.description}</span>
                            </div>
                            <p class="text-sm text-gray-500">${tx.date}</p>
                            ${adminInfo}
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-lg ${amountClass}">
                                ${amountSign} ${tx.amount_formatted}
                            </p>
                            <span class="text-xs text-gray-500">
                                ${isIncome ? 'Pemasukan' : 'Pengeluaran'}
                            </span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <div>${proofLink}</div>
                        <div>${actionButtons}</div>
                    </div>
                </div>
            `;
        }

        // Ambil transaksi
        async function fetchTransactions(filter = 'all') {
            currentFilter = filter;

            // Perbarui tombol filter
            filterButtons.forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.filter === filter) {
                    btn.classList.add('active');
                }
            });

            try {
                // Tambahkan parameter user_id dan role untuk filtering di sisi server
                const userId = document.body.getAttribute('data-user-id');
                const response = await fetch(`ajax_handler.php?action=fetch&filter=${filter}&role=${userRole}&user_id=${userId}`);
                if (!response.ok) throw new Error('Respons jaringan tidak OK.');

                const data = await response.json();
                allTransactions = data.transactions; // Simpan transaksi yang diambil

                // Perbarui kartu mobile
                if (data.transactions.length === 0) {
                    mobileTransactionCards.innerHTML = `
                        <div class="text-center py-10 text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-4"></i>
                            <p>Belum ada transaksi</p>
                        </div>
                    `;
                } else {
                    mobileTransactionCards.innerHTML = data.transactions.map(createMobileCard).join('');
                }

                // Perbarui tabel desktop
                transactionTableBody.innerHTML = '';
                if (data.transactions.length === 0) {
                    const colSpan = userRole === 'admin' ? 7 : 6;
                    transactionTableBody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center py-10 text-gray-500">Tidak ada data transaksi.</td></tr>`;
                } else {
                    data.transactions.forEach(tx => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-gray-50 transition-colors';
                        const isIncome = tx.type === 'income';
                        const amountClass = isIncome ? 'text-green-600' : 'text-red-600';
                        const amountSign = isIncome ? '+' : '-';

                        let proofLink = '<span class="text-gray-400">-</span>';
                        if (tx.proof_file) {
                            proofLink = `<a href="uploads/${tx.proof_file}" target="_blank" class="text-indigo-600 hover:underline">Lihat</a>`;
                        }

                        let adminCols = '';
                        if (userRole === 'admin') {
                            adminCols = `<td class="px-4 py-3 text-sm text-gray-500">${tx.username}</td>`;
                        }

                        let actionButtons = '<span class="text-gray-400">-</span>';
                        // Tombol edit dan hapus hanya untuk admin
                        if (userRole === 'admin') {
                            actionButtons = `
                                <button class="btn btn-info btn-sm mr-2" onclick="editTransaction(${tx.id})">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteTransaction(${tx.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            `;
                        }

                        row.innerHTML = `
                            <td class="px-4 py-3 text-sm text-gray-500">${tx.date}</td>
                            <td class="px-4 py-3 text-sm font-medium">
                                <span class="px-2 py-1 rounded-full text-xs ${isIncome ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                    ${isIncome ? 'Pemasukan' : 'Pengeluaran'}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold ${amountClass}">${amountSign} ${tx.amount_formatted}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">${tx.description}</td>
                            ${adminCols}
                            <td class="px-4 py-3 text-sm">${proofLink}</td>
                            <td class="px-4 py-3">${actionButtons}</td>
                        `;
                        transactionTableBody.appendChild(row);
                    });
                }

                // Perbarui statistik dan grafik
                updateStats(data.transactions);

            } catch (error) {
                console.error('Error fetching transactions:', error);
                mobileTransactionCards.innerHTML = `
                    <div class="text-center py-10 text-red-500">
                        <i class="fas fa-exclamation-triangle text-4xl mb-4"></i>
                        <p>Gagal memuat data</p>
                    </div>
                `;
                transactionTableBody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-red-500">Gagal memuat data.</td></tr>`;
            }
        }

        // Tambah/Edit transaksi
        transactionForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            formError.textContent = '';
            submitBtn.disabled = true;
            
            const transactionId = transactionIdInput.value;
            const action = transactionId ? 'edit' : 'add'; // Tentukan aksi (edit atau tambah)

            submitBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> ${action === 'add' ? 'Menyimpan...' : 'Memperbarui...'}`;

            const formData = new FormData(transactionForm);
            formData.append('action', action);
            if (transactionId) {
                formData.append('id', transactionId);
            }

            try {
                const response = await fetch('ajax_handler.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    transactionForm.reset();
                    transactionIdInput.value = ''; // Reset hidden ID
                    document.getElementById('date').value = '<?= date('Y-m-d') ?>';
                    currentProofText.classList.add('hidden'); // Sembunyikan teks bukti
                    removeProofInput.value = 'false'; // Reset remove proof flag
                    fetchTransactions(currentFilter);
                    showNotification(`Transaksi berhasil di${action === 'add' ? 'tambahkan' : 'perbarui'}!`);

                    // Sembunyikan form di mobile setelah sukses
                    if (window.innerWidth <= 768) {
                        toggleTransactionForm(false);
                    }
                } else {
                    formError.textContent = result.message || 'Terjadi kesalahan.';
                    showNotification(`Gagal me${action === 'add' ? 'nambah' : 'mperbarui'} transaksi!`, 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                formError.textContent = 'Tidak dapat terhubung ke server.';
                showNotification('Tidak dapat terhubung ke server!', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-${action === 'add' ? 'plus' : 'save'} mr-2"></i> ${action === 'add' ? 'Tambah Transaksi' : 'Simpan Perubahan'}`;
                if (action === 'edit') {
                    submitBtn.classList.remove('btn-primary');
                    submitBtn.classList.add('btn-info');
                } else {
                    submitBtn.classList.remove('btn-info');
                    submitBtn.classList.add('btn-primary');
                }
            }
        });

        // Edit transaksi (fungsi global agar bisa dipanggil dari HTML)
        window.editTransaction = function(id) {
            // Hanya izinkan admin untuk mengedit
            if (userRole !== 'admin') {
                showNotification('Anda tidak memiliki izin untuk mengedit transaksi.', 'error');
                return;
            }

            const transactionToEdit = allTransactions.find(tx => tx.id == id);
            if (transactionToEdit) {
                document.getElementById('transactionId').value = transactionToEdit.id;
                document.getElementById('type').value = transactionToEdit.type;
                document.getElementById('amount').value = transactionToEdit.amount;
                document.getElementById('date').value = transactionToEdit.date;
                document.getElementById('description').value = transactionToEdit.description;
                
                // Tampilkan bukti transaksi saat ini jika ada
                if (transactionToEdit.proof_file) {
                    currentProofText.innerHTML = `Bukti saat ini: <a href="uploads/${transactionToEdit.proof_file}" target="_blank" class="text-indigo-600 hover:underline">Lihat Bukti</a>`;
                    currentProofText.classList.remove('hidden');
                    // Add a button to remove existing proof if user wishes
                    const removeProofButton = document.createElement('button');
                    removeProofButton.type = 'button';
                    removeProofButton.textContent = 'Hapus Bukti';
                    removeProofButton.className = 'ml-2 text-red-500 hover:text-red-700 text-sm';
                    removeProofButton.onclick = () => {
                        currentProofText.innerHTML = 'Tidak ada bukti.';
                        removeProofInput.value = 'true'; // Set flag to remove proof on save
                        removeProofButton.remove(); // Remove button itself
                    };
                    currentProofText.appendChild(removeProofButton);

                } else {
                    currentProofText.classList.add('hidden');
                }
                removeProofInput.value = 'false'; // Ensure flag is false by default when opening for edit


                toggleTransactionForm(true, true); // Membuka form untuk edit
            } else {
                showNotification('Transaksi tidak ditemukan untuk diedit.', 'error');
            }
        };


        // Hapus transaksi (fungsi global agar bisa dipanggil dari HTML)
        window.deleteTransaction = async function(id) {
            // Hanya izinkan admin untuk menghapus
            if (userRole !== 'admin') {
                showNotification('Anda tidak memiliki izin untuk menghapus transaksi.', 'error');
                return;
            }

            // Modal konfirmasi kustom
            const confirmationModal = document.createElement('div');
            confirmationModal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[1001] p-4';
            confirmationModal.innerHTML = `
                <div class="bg-white rounded-xl p-6 shadow-xl max-w-sm w-full">
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                        <h3 class="text-lg font-semibold mb-2 text-gray-800">Konfirmasi Hapus</h3>
                        <p class="text-gray-600 mb-6">Apakah Anda yakin ingin menghapus transaksi ini?</p>
                        <div class="flex gap-3">
                            <button id="cancelDelete" class="btn btn-secondary flex-1">Batal</button>
                            <button id="confirmDelete" class="btn btn-danger flex-1">Hapus</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(confirmationModal);

            const confirmDeleteBtn = document.getElementById('confirmDelete');
            const cancelDeleteBtn = document.getElementById('cancelDelete');

            confirmDeleteBtn.addEventListener('click', async () => {
                document.body.removeChild(confirmationModal);
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('id', id);

                    const response = await fetch('ajax_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        fetchTransactions(currentFilter);
                        showNotification('Transaksi berhasil dihapus!');
                    } else {
                        showNotification(result.message || 'Gagal menghapus transaksi!', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification('Tidak dapat terhubung ke server!', 'error');
                }
            });

            cancelDeleteBtn.addEventListener('click', () => {
                document.body.removeChild(confirmationModal);
            });
        };

        // Event listeners untuk filter
        filterButtons.forEach(button => {
            button.addEventListener('click', () => {
                fetchTransactions(button.dataset.filter);
            });
        });

        // Event listener untuk export Excel
        exportExcelBtn.addEventListener('click', () => {
            window.location.href = `export.php?format=excel&filter=${currentFilter}&role=${userRole}&user_id=${document.body.getAttribute('data-user-id')}`;
        });

        // Tangani perubahan ukuran jendela (untuk responsivitas formulir)
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                transactionFormCard.classList.add('active');
                formBackdrop.classList.remove('active');
                document.body.style.overflow = '';
            } else {
                // Pastikan form tertutup jika diubah ke mobile dan tidak aktif
                if (!transactionFormCard.classList.contains('active')) {
                   transactionFormCard.classList.remove('active');
                   formBackdrop.classList.remove('active');
                }
            }
        });

        // Inisialisasi awal
        initChart();
        fetchTransactions();

        // Tampilkan formulir di desktop secara default
        if (window.innerWidth > 768) {
            transactionFormCard.classList.add('active');
        }
    });
    </script>
</body>
</html>