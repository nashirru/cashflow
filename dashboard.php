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
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg-secondary); color: var(--text-primary); line-height: calc(1em * var(--golden-ratio)); }
        .container { width: 100%; padding-left: 1rem; padding-right: 1rem; margin: auto; }
        @media (min-width: 640px) { .container { max-width: calc(640px / var(--golden-ratio)); padding-left: 1.5rem; padding-right: 1.5rem; } }
        @media (min-width: 768px) { .container { max-width: calc(768px / var(--golden-ratio)); } }
        @media (min-width: 1024px) { .container { max-width: calc(1024px / var(--golden-ratio)); } }
        .card { background: var(--bg-primary); border-radius: 1rem; box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); transition: all 0.2s ease-in-out; }
        .card-hover:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
        .card-padding { padding: calc(1rem * var(--golden-ratio) / 2); }
        @media (min-width: 768px) { .card-padding { padding: calc(1rem * var(--golden-ratio)); } }
        .header { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; padding: 1rem; border-radius: 0 0 1.5rem 1.5rem; box-shadow: var(--shadow-lg); }
        @media (min-width: 768px) { .header { padding: calc(1rem * var(--golden-ratio)); border-radius: 0 0 2rem 2rem; } }
        .stats-grid { display: grid; gap: 1rem; grid-template-columns: 1fr; }
        @media (min-width: 640px) { .stats-grid { grid-template-columns: repeat(auto-fit, minmax(calc(200px * var(--golden-ratio)), 1fr)); } }
        .stat-card { padding: calc(1rem * var(--golden-ratio) / 2); border-radius: 1rem; color: white; position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; right: 0; width: 60px; height: 60px; background: rgba(255, 255, 255, 0.1); border-radius: 50%; transform: translate(20px, -20px); }
        .stat-card-income { background: linear-gradient(135deg, var(--success-color), #059669); }
        .stat-card-expense { background: linear-gradient(135deg, var(--danger-color), #dc2626); }
        .stat-card-balance { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 500; font-size: 0.875rem; transition: all 0.2s ease-in-out; border: none; cursor: pointer; text-decoration: none; gap: 0.5rem; }
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: var(--shadow-md); }
        .btn-secondary { background: var(--bg-primary); color: var(--text-primary); border: 1px solid var(--border-color); }
        .btn-secondary:hover { background: var(--bg-secondary); border-color: var(--primary-color); }
        .btn-danger { background: var(--danger-color); color: white; } .btn-danger:hover { background: #dc2626; }
        .btn-info { background: #3b82f6; color: white; } .btn-info:hover { background: #2563eb; }
        .btn-sm { padding: 0.5rem 1rem; font-size: 0.75rem; } .btn-full { width: 100%; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: var(--text-primary); margin-bottom: 0.5rem; }
        .form-input { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 0.75rem; font-size: 1rem; transition: all 0.2s ease-in-out; background: var(--bg-primary); }
        .form-input:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1); }
        .form-grid { display: grid; gap: 1rem; grid-template-columns: 1fr; }
        @media (min-width: 768px) { .form-grid { grid-template-columns: 1fr 1fr; } }
        .transaction-card { background: var(--bg-primary); border-radius: 1rem; padding: 1rem; border-left: 4px solid; box-shadow: var(--shadow-sm); margin-bottom: 0.75rem; transition: all 0.2s ease-in-out; }
        .transaction-card:hover { box-shadow: var(--shadow-md); }
        .transaction-card-income { border-left-color: var(--success-color); } .transaction-card-expense { border-left-color: var(--danger-color); }
        .filter-pills { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .filter-pill { padding: 0.5rem 1rem; border-radius: 2rem; font-size: 0.75rem; font-weight: 500; cursor: pointer; transition: all 0.2s ease-in-out; border: 1px solid var(--border-color); background: var(--bg-primary); }
        .filter-pill.active { background: var(--primary-color); color: white; border-color: var(--primary-color); }
        .chart-container { position: relative; height: calc(200px * var(--golden-ratio)); width: 100%; }
        .form-slide-up { position: fixed; bottom: 0; left: 0; right: 0; background: var(--bg-primary); border-top-left-radius: 1.5rem; border-top-right-radius: 1.5rem; box-shadow: 0 -10px 20px rgba(0, 0, 0, 0.1); transform: translateY(100%); transition: transform 0.3s ease-in-out; z-index: 1000; max-height: 90vh; overflow-y: auto; }
        .form-slide-up.active { transform: translateY(0); }
        .form-backdrop { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.4); z-index: 999; opacity: 0; visibility: hidden; transition: all 0.3s ease-in-out; }
        .form-backdrop.active { opacity: 1; visibility: visible; }
        @media (min-width: 768px) { .form-slide-up { position: static; transform: translateY(0); max-height: none; overflow-y: visible; box-shadow: var(--shadow-sm); border-radius: 1rem; } .form-backdrop { display: none; } .mobile-only { display: none; } }
        @media (max-width: 767px) { .desktop-only { display: none; } }
        .table-container { overflow-x: auto; border-radius: 1rem; border: 1px solid var(--border-color); }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; padding: 1rem; text-align: left; font-weight: 500; font-size: 0.875rem; }
        .table td { padding: 1rem; border-bottom: 1px solid var(--border-color); font-size: 0.875rem; }
        .table tbody tr:hover { background: var(--bg-secondary); }
        .notification { position: fixed; top: 1rem; right: 1rem; z-index: 1001; padding: 1rem 1.5rem; border-radius: 0.75rem; color: white; font-weight: 500; transform: translateX(400px); transition: transform 0.3s ease-in-out; box-shadow: var(--shadow-lg); }
        .notification.show { transform: translateX(0); }
        .notification-success { background: var(--success-color); } .notification-error { background: var(--danger-color); }
        .space-y-golden > * + * { margin-top: calc(1rem * var(--golden-ratio)); }
        .space-y-sm > * + * { margin-top: calc(1rem / var(--golden-ratio)); }
        .fab { position: sticky; bottom: 1rem; padding: 1rem; background: var(--bg-secondary); border-top: 1px solid var(--border-color); border-radius: 1rem 1rem 0 0; }
        .modal-backdrop { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 1000; opacity: 0; visibility: hidden; transition: opacity 0.3s ease-in-out; }
        .modal-backdrop.active { opacity: 1; visibility: visible; }
        .modal { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0.9); background: white; border-radius: 1rem; box-shadow: var(--shadow-lg); z-index: 1001; width: 90%; max-width: 500px; opacity: 0; visibility: hidden; transition: all 0.3s ease-in-out; }
        .modal.active { opacity: 1; visibility: visible; transform: translate(-50%, -50%) scale(1); }
    </style>
</head>
<body data-role="<?= htmlspecialchars($_SESSION['role']) ?>" data-user-id="<?= htmlspecialchars($_SESSION['user_id']) ?>">
    <!-- Notifikasi -->
    <div id="notification" class="notification"></div>

    <!-- Backdrop untuk Form & Modal -->
    <div id="formBackdrop" class="form-backdrop mobile-only"></div>
    <div id="categoryModalBackdrop" class="modal-backdrop"></div>

    <!-- Modal Investasi -->
    <div id="investmentModal" class="modal" style="max-width: 700px;">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Portofolio Investasi</h3>
                <button id="closeInvestmentModalBtn" class="text-gray-500 hover:text-gray-800">&times;</button>
            </div>
            <!-- Form Tambah Investasi -->
            <form id="investmentForm" class="mb-6 p-4 border rounded-lg bg-gray-50">
                 <h4 class="font-semibold mb-3">Tambah Investasi Baru</h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="text" name="name" placeholder="Nama (e.g., Bitcoin, Saham BBCA)" class="form-input" required>
                    <select name="type" class="form-input" required>
                        <option value="stock">Saham</option>
                        <option value="crypto">Kripto</option>
                        <option value="gold">Emas</option>
                        <option value="mutual_fund">Reksadana</option>
                    </select>
                    <input type="number" step="any" name="quantity" placeholder="Kuantitas (Opsional)" class="form-input">
                    <input type="number" step="any" name="purchase_price" placeholder="Harga Beli Total (Rp)" class="form-input" required>
                    <input type="date" name="purchase_date" class="form-input" required>
                    <button type="submit" class="btn btn-primary md:col-span-3">Simpan Investasi</button>
                </div>
            </form>
            <!-- Daftar Investasi -->
            <h4 class="font-semibold mb-2">Aset Tersimpan</h4>
            <div id="investmentList" class="space-y-3 max-h-80 overflow-y-auto"></div>
        </div>
    </div>

    <!-- Modal Update Valuasi -->
    <div id="valuationModal" class="modal" style="max-width: 400px;">
        <div class="p-6">
            <h3 class="text-xl font-semibold mb-4">Update Nilai Aset</h3>
            <form id="valuationForm">
                <input type="hidden" id="valuationInvestmentId" name="investment_id">
                <div class="form-group">
                    <label for="valuationValue" class="form-label">Nilai Terkini (Rp)</label>
                    <input type="number" step="any" id="valuationValue" name="value" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="valuationDate" class="form-label">Tanggal Valuasi</label>
                    <input type="date" id="valuationDate" name="date" class="form-input" required>
                </div>
                <div class="flex gap-4">
                    <button type="button" id="closeValuationModalBtn" class="btn btn-secondary flex-1">Batal</button>
                    <button type="submit" class="btn btn-primary flex-1">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Riwayat Investasi -->
    <div id="historyModal" class="modal" style="max-width: 600px;">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 id="historyModalTitle" class="text-xl font-semibold">Riwayat Nilai Aset</h3>
                <button id="closeHistoryModalBtn" class="text-gray-500 hover:text-gray-800">&times;</button>
            </div>
            <div class="chart-container" style="height: 300px;"><canvas id="historyChart"></canvas></div>
        </div>
    </div>

    <!-- Modal Transaksi Rutin -->
    <div id="recurringModal" class="modal">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Transaksi Rutin</h3>
                <button id="closeRecurringModalBtn" class="text-gray-500 hover:text-gray-800">&times;</button>
            </div>
            <!-- Form Tambah Transaksi Rutin -->
            <form id="recurringForm" class="mb-6 p-4 border rounded-lg bg-gray-50">
                 <h4 class="font-semibold mb-3">Tambah Baru</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="text" name="description" placeholder="Deskripsi (e.g., Gaji, Cicilan)" class="form-input" required>
                    <input type="number" name="amount" placeholder="Jumlah (Rp)" class="form-input" required>
                    <select name="type" class="form-input recurring-type-select" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                    <select name="category_id" class="form-input recurring-category-select" required>
                        <option value="">Pilih Kategori...</option>
                    </select>
                    <select name="frequency" class="form-input" required>
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                    </select>
                    <input type="date" name="start_date" class="form-input" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full mt-4">Simpan Transaksi Rutin</button>
            </form>
            <!-- Daftar Transaksi Rutin -->
            <h4 class="font-semibold mb-2">Daftar Tersimpan</h4>
            <div id="recurringList" class="space-y-3 max-h-60 overflow-y-auto"></div>
        </div>
    </div>

    <!-- Modal Kelola Anggaran -->
    <div id="budgetModal" class="modal">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Anggaran Bulan Ini (<?= date('F Y') ?>)</h3>
                <button id="closeBudgetModalBtn" class="text-gray-500 hover:text-gray-800">&times;</button>
            </div>
            <!-- Form Atur Anggaran -->
            <form id="budgetForm" class="mb-6">
                <input type="hidden" name="month" value="<?= date('Y-m') ?>">
                <div class="form-grid">
                    <select id="budgetCategory" name="category_id" class="form-input" required>
                        <option value="">Pilih Kategori Pengeluaran...</option>
                    </select>
                    <input type="number" id="budgetAmount" name="amount" placeholder="Jumlah Anggaran (Rp)" class="form-input" required>
                </div>
                <button type="submit" class="btn btn-primary btn-full mt-4">Simpan Anggaran</button>
            </form>
            <!-- Daftar Anggaran -->
            <h4 class="font-semibold mb-2">Anggaran Tersimpan</h4>
            <div id="budgetList" class="space-y-2 max-h-60 overflow-y-auto"></div>
        </div>
    </div>

    <!-- Modal Kelola Kategori -->
    <div id="categoryModal" class="modal">
        <div class="p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Kelola Kategori</h3>
                <button id="closeCategoryModalBtn" class="text-gray-500 hover:text-gray-800">&times;</button>
            </div>
            <!-- Form Tambah Kategori -->
            <form id="categoryForm" class="mb-6">
                <input type="hidden" id="categoryId" name="id">
                <div class="form-grid">
                    <input type="text" id="categoryName" name="name" placeholder="Nama Kategori" class="form-input" required>
                    <select id="categoryType" name="type" class="form-input" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full mt-4">Simpan Kategori</button>
            </form>
            <!-- Daftar Kategori -->
            <div id="categoryList" class="space-y-2 max-h-60 overflow-y-auto"></div>
        </div>
    </div>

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
            <div class="stat-card stat-card-income"><p class="text-white/80 text-sm mb-1">Total Pemasukan</p><p id="totalIncome" class="text-lg font-semibold">Rp 0</p></div>
            <div class="stat-card stat-card-expense"><p class="text-white/80 text-sm mb-1">Total Pengeluaran</p><p id="totalExpense" class="text-lg font-semibold">Rp 0</p></div>
            <div class="stat-card stat-card-balance"><p class="text-white/80 text-sm mb-1">Saldo</p><p id="totalBalance" class="text-lg font-semibold">Rp 0</p></div>
        </section>

        <!-- Bagian Grafik -->
        <section class="card card-hover card-padding">
            <h3 class="text-lg font-semibold mb-4 text-gray-800"><i class="fas fa-chart-pie mr-2 text-indigo-600"></i>Grafik Keuangan</h3>
            <div class="chart-container"><canvas id="financeChart"></canvas></div>
        </section>

        <!-- Bagian Prediksi -->
        <section class="card card-hover card-padding">
            <h3 class="text-lg font-semibold mb-4 text-gray-800"><i class="fas fa-wand-magic-sparkles mr-2 text-indigo-600"></i>Prediksi Bulan Depan</h3>
            <div class="chart-container mb-4" style="height: 250px;"><canvas id="forecastChart"></canvas></div>
            <div id="forecastSummary" class="text-center space-y-2">
                <div>
                    <p class="text-sm text-gray-500">Prediksi Pemasukan</p>
                    <p id="forecastedIncome" class="text-lg font-semibold text-green-600">Memuat...</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Prediksi Pengeluaran</p>
                    <p id="forecastedExpense" class="text-lg font-semibold text-red-600">Memuat...</p>
                </div>
            </div>
        </section>

        <!-- Bagian Anggaran -->
        <section class="card card-padding">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fas fa-bullseye mr-2 text-indigo-600"></i>Anggaran Bulan Ini</h3>
                <button id="manageBudgetBtn" class="btn btn-secondary btn-sm"><i class="fas fa-cog"></i> Kelola</button>
            </div>
            <div id="budgetDisplay" class="space-y-4">
                <p class="text-center text-gray-500">Belum ada anggaran yang diatur untuk bulan ini.</p>
            </div>
        </section>

        <!-- Bagian Otomatisasi -->
        <section class="card card-padding">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fas fa-robot mr-2 text-indigo-600"></i>Otomatisasi</h3>
            <div class="flex flex-col md:flex-row gap-4">
                <button id="manageRecurringBtn" class="btn btn-secondary flex-1"><i class="fas fa-sync-alt mr-2"></i>Kelola Transaksi Rutin</button>
                <button id="processRecurringBtn" class="btn btn-primary flex-1"><i class="fas fa-cogs mr-2"></i>Proses Transaksi Jatuh Tempo</button>
            </div>
        </section>

        <!-- Laporan -->
        <section class="card card-padding">
             <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fas fa-file-alt mr-2 text-indigo-600"></i>Laporan</h3>
             <a href="report.php" class="btn btn-secondary w-full"><i class="fas fa-chart-bar mr-2"></i>Buka Pembuat Laporan Custom</a>
        </section>

        <!-- Portofolio Investasi -->
        <section class="card card-padding">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fas fa-chart-line mr-2 text-indigo-600"></i>Portofolio Investasi</h3>
                <button id="manageInvestmentBtn" class="btn btn-secondary btn-sm"><i class="fas fa-cog"></i> Kelola</button>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Nilai Portofolio</p>
                <p id="totalInvestmentValue" class="text-2xl font-bold text-gray-800">Memuat...</p>
            </div>
        </section>

        <!-- Form Input Transaksi -->
        <div id="transactionFormCard" class="card card-padding form-slide-up">
            <h2 id="formTitle" class="text-xl font-semibold mb-4 text-gray-800"><i class="fas fa-plus-circle mr-2 text-indigo-600"></i>Tambah Transaksi Baru</h2>
            <form id="transactionForm" class="space-y-4">
                <input type="hidden" id="transactionId" name="id">
                <div class="form-grid">
                    <div class="form-group"><label for="type" class="form-label">Jenis Transaksi</label><select id="type" name="type" required class="form-input"><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></div>
                    <div class="form-group"><label for="amount" class="form-label">Nominal (Rp)</label><input type="number" id="amount" name="amount" required placeholder="50000" class="form-input"></div>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label for="category_id" class="form-label">Kategori</label><select id="category_id" name="category_id" required class="form-input"><option value="">Pilih Kategori...</option></select></div>
                    <div class="form-group"><label for="date" class="form-label">Tanggal</label><input type="date" id="date" name="date" required value="<?= date('Y-m-d') ?>" class="form-input"></div>
                </div>
                <div class="form-group"><label for="description" class="form-label">Deskripsi</label><input type="text" id="description" name="description" required placeholder="Contoh: Gaji bulanan" class="form-input"></div>
                <div class="form-group"><label for="proof_file" class="form-label">Bukti Transaksi (Opsional)</label><input type="file" id="proof_file" name="proof_file" class="form-input text-sm" accept="image/*,.pdf"><p id="currentProof" class="text-sm text-gray-500 mt-1 hidden"></p><input type="hidden" id="removeProof" name="remove_proof" value="false"></div>
                <button type="submit" id="submitBtn" class="btn btn-primary btn-full"><i class="fas fa-plus"></i> Tambah Transaksi</button>
                <button type="button" id="closeFormBtn" class="btn btn-secondary btn-full mobile-only"><i class="fas fa-times"></i> Tutup Form</button>
            </form>
            <div id="form-error" class="text-red-500 text-sm mt-2"></div>
        </div>

        <!-- Bagian Filter -->
        <section class="card card-padding">
            <div class="flex flex-wrap items-center gap-4">
                <div class="filter-pills flex-grow"><button data-filter="all" class="filter-pill active">Semua</button><button data-filter="today" class="filter-pill">Hari Ini</button><button data-filter="month" class="filter-pill">Bulan Ini</button></div>
                <div class="flex items-center gap-2">
                    <select id="categoryFilter" class="form-input text-sm py-1"><option value="">Semua Kategori</option></select>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <button id="manageCategoryBtn" class="btn btn-secondary btn-sm"><i class="fas fa-tags"></i></button>
                    <?php endif; ?>
                    <!-- Export Dropdown -->
                    <div id="exportContainer" class="relative inline-block text-left">
                        <button id="exportBtn" type="button" class="btn btn-secondary btn-sm">
                            <i class="fas fa-file-export mr-2"></i>Export
                        </button>
                        <div id="exportDropdown" class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 hidden z-10">
                            <div class="py-1" role="menu" aria-orientation="vertical">
                                <a href="#" id="exportExcelLink" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">
                                    <i class="fas fa-file-excel text-green-600 w-5 mr-2"></i> Excel (.xls)
                                </a>
                                <a href="#" id="exportCsvLink" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">
                                    <i class="fas fa-file-csv text-blue-600 w-5 mr-2"></i> CSV
                                </a>
                                <div class="border-t border-gray-100 my-1"></div>
                                <a href="#" id="exportPdfLink" class="flex items-center px-4 py-2 text-sm text-gray-400 cursor-not-allowed" role="menuitem" title="Fitur PDF dalam pengembangan">
                                    <i class="fas fa-file-pdf text-red-600 w-5 mr-2"></i> PDF (Segera)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tampilan Kartu & Tabel -->
        <section class="mobile-only space-y-sm"><div id="mobileTransactionCards"></div></section>
        <section class="card desktop-only">
            <div class="table-container">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Nominal</th><th>Deskripsi</th><?php if ($_SESSION['role'] === 'admin'): ?><th>User</th><?php endif; ?><th>Bukti</th><th>Aksi</th></tr></thead>
                    <tbody id="transactionTableBody"></tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- FAB (Mobile Only) -->
    <div class="fab mobile-only"><button id="toggleFormBtn" class="btn btn-primary btn-full"><i class="fas fa-plus"></i> Tambah Transaksi</button></div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const G = { // Global state and selectors
            userRole: document.body.getAttribute('data-role'),
            userId: document.body.getAttribute('data-user-id'),
            transactionForm: document.getElementById('transactionForm'),
            transactionTableBody: document.getElementById('transactionTableBody'),
            mobileTransactionCards: document.getElementById('mobileTransactionCards'),
            submitBtn: document.getElementById('submitBtn'),
            formError: document.getElementById('form-error'),
            filterButtons: document.querySelectorAll('.filter-pill'),
            exportBtn: document.getElementById('exportBtn'),
            exportDropdown: document.getElementById('exportDropdown'),
            exportExcelLink: document.getElementById('exportExcelLink'),
            exportCsvLink: document.getElementById('exportCsvLink'),
            exportPdfLink: document.getElementById('exportPdfLink'),
            toggleFormBtn: document.getElementById('toggleFormBtn'),
            closeFormBtn: document.getElementById('closeFormBtn'),
            transactionFormCard: document.getElementById('transactionFormCard'),
            formBackdrop: document.getElementById('formBackdrop'),
            notification: document.getElementById('notification'),
            formTitle: document.getElementById('formTitle'),
            transactionIdInput: document.getElementById('transactionId'),
            currentProof: document.getElementById('currentProof'),
            removeProofInput: document.getElementById('removeProof'),
            typeSelect: document.getElementById('type'),
            categorySelect: document.getElementById('category_id'),
            categoryFilter: document.getElementById('categoryFilter'),
            manageCategoryBtn: document.getElementById('manageCategoryBtn'),
            categoryModal: document.getElementById('categoryModal'),
            categoryModalBackdrop: document.getElementById('categoryModalBackdrop'),
            closeCategoryModalBtn: document.getElementById('closeCategoryModalBtn'),
            categoryForm: document.getElementById('categoryForm'),
            categoryList: document.getElementById('categoryList'),
            categoryIdInput: document.getElementById('categoryId'),
            categoryNameInput: document.getElementById('categoryName'),
            categoryTypeSelect: document.getElementById('categoryType'),
            forecastChart: document.getElementById('forecastChart'),
            forecastedIncome: document.getElementById('forecastedIncome'),
            forecastedExpense: document.getElementById('forecastedExpense'),
            budgetModal: document.getElementById('budgetModal'),
            closeBudgetModalBtn: document.getElementById('closeBudgetModalBtn'),
            budgetForm: document.getElementById('budgetForm'),
            budgetCategorySelect: document.getElementById('budgetCategory'),
            budgetList: document.getElementById('budgetList'),
            manageBudgetBtn: document.getElementById('manageBudgetBtn'),
            budgetDisplay: document.getElementById('budgetDisplay'),
            recurringModal: document.getElementById('recurringModal'),
            closeRecurringModalBtn: document.getElementById('closeRecurringModalBtn'),
            recurringForm: document.getElementById('recurringForm'),
            recurringList: document.getElementById('recurringList'),
            manageRecurringBtn: document.getElementById('manageRecurringBtn'),
            processRecurringBtn: document.getElementById('processRecurringBtn'),
            // Investment selectors
            manageInvestmentBtn: document.getElementById('manageInvestmentBtn'),
            totalInvestmentValue: document.getElementById('totalInvestmentValue'),
            investmentModal: document.getElementById('investmentModal'),
            closeInvestmentModalBtn: document.getElementById('closeInvestmentModalBtn'),
            investmentForm: document.getElementById('investmentForm'),
            investmentList: document.getElementById('investmentList'),
            valuationModal: document.getElementById('valuationModal'),
            closeValuationModalBtn: document.getElementById('closeValuationModalBtn'),
            valuationForm: document.getElementById('valuationForm'),
            valuationInvestmentId: document.getElementById('valuationInvestmentId'),
            historyModal: document.getElementById('historyModal'),
            closeHistoryModalBtn: document.getElementById('closeHistoryModalBtn'),
            historyModalTitle: document.getElementById('historyModalTitle'),
            historyChart: document.getElementById('historyChart'),
        };

        let currentFilter = 'all';
        let currentCategoryFilter = '';
        let chart = null;
        let forecastChartInstance = null;
        let allTransactions = [];
        let allCategories = [];

        // --- UTILITY FUNCTIONS ---
        const showNotification = (message, type = 'success') => {
            G.notification.textContent = message;
            G.notification.className = `notification notification-${type} show`;
            setTimeout(() => G.notification.classList.remove('show'), 3000);
        };

        const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);

        const apiCall = async (action, body = null) => {
            try {
                const url = `ajax_handler.php${body ? '' : `?action=${action}`}`;
                const options = body ? { method: 'POST', body } : { method: 'GET' };
                if (body && !(body instanceof FormData)) {
                    const tempBody = new FormData();
                    for (const key in body) { tempBody.append(key, body[key]); }
                    tempBody.append('action', action);
                    options.body = tempBody;
                } else if (body instanceof FormData) {
                    body.append('action', action);
                }

                const response = await fetch(url, options);
                if (!response.ok) {
                    const errorResult = await response.json().catch(() => null);
                    throw new Error(errorResult?.message || 'Terjadi kesalahan jaringan.');
                }
                return await response.json();
            } catch (error) {
                showNotification(error.message, 'error');
                console.error(`API call failed for action: ${action}`, error);
                throw error;
            }
        };

        // --- UI TOGGLE FUNCTIONS ---
        const toggleTransactionForm = (show, isEdit = false) => {
            if (show) {
                G.transactionFormCard.classList.add('active');
                if (window.innerWidth <= 768) G.formBackdrop.classList.add('active');
                document.body.style.overflow = 'hidden';
                G.formTitle.innerHTML = isEdit ? '<i class="fas fa-edit"></i> Edit Transaksi' : '<i class="fas fa-plus-circle"></i> Tambah Transaksi';
                G.submitBtn.innerHTML = isEdit ? '<i class="fas fa-save"></i> Simpan' : '<i class="fas fa-plus"></i> Tambah';
                if (!isEdit) {
                    G.transactionForm.reset();
                    G.transactionIdInput.value = '';
                    document.getElementById('date').value = new Date().toISOString().split('T')[0];
                    G.currentProof.classList.add('hidden');
                    G.removeProofInput.value = 'false';
                    populateCategoryDropdown(G.categorySelect, G.typeSelect.value);
                }
            } else {
                G.transactionFormCard.classList.remove('active');
                if (window.innerWidth <= 768) G.formBackdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        };

        const toggleCategoryModal = (show) => {
            G.categoryModal.classList.toggle('active', show);
            G.categoryModalBackdrop.classList.toggle('active', show);
        };

        // --- CATEGORY MANAGEMENT ---
        const fetchCategories = async () => {
            const data = await apiCall('fetch_categories');
            allCategories = data.categories;
            populateCategoryDropdown(G.categorySelect, G.typeSelect.value);
            populateCategoryDropdown(G.categoryFilter, 'all');
            renderCategoryList();
        };

        const populateCategoryDropdown = (selectElement, type) => {
            const currentValue = selectElement.value;
            selectElement.innerHTML = `<option value="">${selectElement.id === 'categoryFilter' ? 'Semua Kategori' : 'Pilih Kategori...'}</option>`;
            const filtered = type === 'all' ? allCategories : allCategories.filter(c => c.type === type);
            filtered.forEach(c => {
                const option = document.createElement('option');
                option.value = c.id;
                option.textContent = c.name;
                selectElement.appendChild(option);
            });
            selectElement.value = currentValue;
        };

        const renderCategoryList = () => {
            G.categoryList.innerHTML = '';
            if (allCategories.length === 0) {
                G.categoryList.innerHTML = '<p class="text-center text-gray-500">Belum ada kategori.</p>';
                return;
            }
            allCategories.forEach(c => {
                const div = document.createElement('div');
                div.className = 'flex justify-between items-center p-2 rounded-lg hover:bg-gray-100';
                div.innerHTML = `
                    <span><i class="fas ${c.type === 'income' ? 'fa-arrow-up text-green-500' : 'fa-arrow-down text-red-500'} mr-2"></i>${c.name}</span>
                    <div>
                        <button class="text-blue-500 hover:text-blue-700 mr-2" onclick="window.editCategory(${c.id},'${c.name}','${c.type}')"><i class="fas fa-edit"></i></button>
                        <button class="text-red-500 hover:text-red-700" onclick="window.deleteCategory(${c.id})"><i class="fas fa-trash"></i></button>
                    </div>
                `;
                G.categoryList.appendChild(div);
            });
        };

        G.categoryForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = G.categoryIdInput.value;
            const action = id ? 'update_category' : 'add_category';
            const formData = new FormData(G.categoryForm);
            try {
                await apiCall(action, formData);
                showNotification(`Kategori berhasil di${id ? 'perbarui' : 'tambahkan'}!`);
                G.categoryForm.reset();
                G.categoryIdInput.value = '';
                fetchCategories();
            } catch (error) { /* Handled by apiCall */ }
        });

        window.editCategory = (id, name, type) => {
            G.categoryIdInput.value = id;
            G.categoryNameInput.value = name;
            G.categoryTypeSelect.value = type;
            G.categoryNameInput.focus();
        };

        window.deleteCategory = async (id) => {
            if (!confirm('Yakin ingin menghapus kategori ini? Transaksi yang menggunakan kategori ini tidak akan terhapus.')) return;
            try {
                await apiCall('delete_category', { id });
                showNotification('Kategori berhasil dihapus!');
                fetchCategories();
            } catch (error) { /* Handled by apiCall */ }
        };

        // --- TRANSACTION MANAGEMENT ---
        const fetchTransactions = async () => {
            let url = `ajax_handler.php?action=fetch&filter=${currentFilter}&role=${G.userRole}&user_id=${G.userId}`;
            if (currentCategoryFilter) url += `&category_id=${currentCategoryFilter}`;

            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error('Gagal memuat data.');
                const data = await response.json();
                allTransactions = data.transactions;
                renderTransactions(allTransactions);
                updateStats(allTransactions);
            } catch (error) {
                showNotification(error.message, 'error');
                G.transactionTableBody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-red-500">${error.message}</td></tr>`;
            }
        };

        const renderTransactions = (transactions) => {
            const colSpan = G.userRole === 'admin' ? 8 : 7;
            if (transactions.length === 0) {
                G.mobileTransactionCards.innerHTML = '<div class="text-center py-10 text-gray-500"><i class="fas fa-inbox text-4xl mb-4"></i><p>Belum ada transaksi</p></div>';
                G.transactionTableBody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center py-10 text-gray-500">Tidak ada data transaksi.</td></tr>`;
                return;
            }
            G.mobileTransactionCards.innerHTML = transactions.map(createMobileCard).join('');
            G.transactionTableBody.innerHTML = transactions.map(createTableRow).join('');
        };

        const createMobileCard = (tx) => {
            const isIncome = tx.type === 'income';
            return `
                <div class="transaction-card ${isIncome ? 'transaction-card-income' : 'transaction-card-expense'}">
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-800">${tx.description}</p>
                            <p class="text-sm text-gray-500">${tx.date} &bull; ${tx.category_name}</p>
                            ${G.userRole === 'admin' ? `<p class="text-xs text-gray-500 mt-1"><i class="fas fa-user"></i> ${tx.username}</p>` : ''}
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-lg ${isIncome ? 'text-green-600' : 'text-red-600'}">${isIncome ? '+' : '-'} ${tx.amount_formatted}</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center mt-2">
                        ${tx.proof_file ? `<a href="uploads/${tx.proof_file}" target="_blank" class="text-indigo-600 text-sm hover:underline"><i class="fas fa-paperclip"></i> Bukti</a>` : '<div></div>'}
                        ${G.userRole === 'admin' ? `<div><button class="btn btn-info btn-sm" onclick="window.editTransaction(${tx.id})"><i class="fas fa-edit"></i></button> <button class="btn btn-danger btn-sm" onclick="window.deleteTransaction(${tx.id})"><i class="fas fa-trash"></i></button></div>` : ''}
                    </div>
                </div>`;
        };

        const createTableRow = (tx) => {
            const isIncome = tx.type === 'income';
            return `
                <tr class="hover:bg-gray-50">
                    <td>${tx.date}</td>
                    <td><span class="px-2 py-1 rounded-full text-xs ${isIncome ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">${isIncome ? 'Pemasukan' : 'Pengeluaran'}</span></td>
                    <td>${tx.category_name}</td>
                    <td class="font-semibold ${isIncome ? 'text-green-600' : 'text-red-600'}">${isIncome ? '+' : '-'} ${tx.amount_formatted}</td>
                    <td>${tx.description}</td>
                    ${G.userRole === 'admin' ? `<td>${tx.username}</td>` : ''}
                    <td>${tx.proof_file ? `<a href="uploads/${tx.proof_file}" target="_blank" class="text-indigo-600 hover:underline">Lihat</a>` : '-'}</td>
                    <td>${G.userRole === 'admin' ? `<button class="btn btn-info btn-sm" onclick="window.editTransaction(${tx.id})"><i class="fas fa-edit"></i></button> <button class="btn btn-danger btn-sm" onclick="window.deleteTransaction(${tx.id})"><i class="fas fa-trash"></i></button>` : '-'}</td>
                </tr>`;
        };

        G.transactionForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            G.submitBtn.disabled = true;
            const action = G.transactionIdInput.value ? 'edit' : 'add';
            try {
                const result = await apiCall(action, new FormData(G.transactionForm));
                if (result.success) {
                    showNotification(`Transaksi berhasil di${action === 'add' ? 'tambahkan' : 'perbarui'}!`);
                    fetchTransactions();
                    if (window.innerWidth <= 768) toggleTransactionForm(false);
                    else toggleTransactionForm(true, false); // Reset form on desktop
                }
            } catch (error) { /* Handled by apiCall */ }
            finally { G.submitBtn.disabled = false; }
        });

        window.editTransaction = (id) => {
            const tx = allTransactions.find(t => t.id == id);
            if (!tx) return;
            toggleTransactionForm(true, true);
            G.transactionIdInput.value = tx.id;
            G.typeSelect.value = tx.type;
            G.amount.value = tx.amount;
            G.date.value = tx.date;
            G.description.value = tx.description;
            populateCategoryDropdown(G.categorySelect, tx.type);
            G.categorySelect.value = tx.category_id;
            // Proof logic here...
        };

        window.deleteTransaction = async (id) => {
            if (!confirm('Yakin ingin menghapus transaksi ini?')) return;
            try {
                await apiCall('delete', { id });
                showNotification('Transaksi berhasil dihapus!');
                fetchTransactions();
            } catch (error) { /* Handled by apiCall */ }
        };

        // --- INVESTMENT TRACKING ---
        let historyChartInstance = null;

        const toggleInvestmentModal = (show) => {
            G.investmentModal.classList.toggle('active', show);
            G.categoryModalBackdrop.classList.toggle('active', show);
        };
        const toggleValuationModal = (show) => {
            G.valuationModal.classList.toggle('active', show);
            // Don't toggle main backdrop if investment modal is still open
            if (!G.investmentModal.classList.contains('active')) {
                G.categoryModalBackdrop.classList.toggle('active', show);
            }
        };
        const toggleHistoryModal = (show) => {
            G.historyModal.classList.toggle('active', show);
            if (!G.investmentModal.classList.contains('active')) {
                G.categoryModalBackdrop.classList.toggle('active', show);
            }
        };

        const fetchInvestments = async () => {
            try {
                const data = await apiCall('fetch_investments');
                if(data.success) renderInvestments(data.investments);
            } catch (e) {}
        };

        const renderInvestments = (items) => {
            G.investmentList.innerHTML = '';
            let totalValue = 0;
            if (items.length === 0) {
                G.investmentList.innerHTML = '<p class="text-center text-gray-500">Belum ada investasi.</p>';
            } else {
                items.forEach(item => {
                    const latestValue = parseFloat(item.latest_value || item.purchase_price);
                    totalValue += latestValue;
                    const gainLoss = latestValue - parseFloat(item.purchase_price);
                    const gainLossClass = gainLoss >= 0 ? 'text-green-500' : 'text-red-500';

                    const itemDiv = document.createElement('div');
                    itemDiv.className = 'p-3 rounded-lg border bg-white';
                    itemDiv.innerHTML = `
                        <div class="flex justify-between items-center">
                            <div>
                                <div class="font-semibold">${item.name} <span class="text-xs font-normal text-gray-500 bg-gray-100 px-2 py-1 rounded-full">${item.type}</span></div>
                                <div class="text-sm text-gray-600">Nilai: ${formatCurrency(latestValue)}</div>
                            </div>
                            <div>
                                <div class="font-bold ${gainLossClass} text-right">${formatCurrency(gainLoss)}</div>
                                <div class="text-xs text-gray-500 text-right">Untung/Rugi</div>
                            </div>
                        </div>
                        <div class="flex justify-end items-center mt-2 gap-2">
                            <button class="btn btn-secondary btn-sm" onclick="window.showHistory(${item.id}, '${item.name}')">Riwayat</button>
                            <button class="btn btn-info btn-sm" onclick="window.openValuationModal(${item.id})">Update Nilai</button>
                            <button class="btn btn-danger btn-sm" onclick="window.deleteInvestment(${item.id})"><i class="fas fa-trash"></i></button>
                        </div>
                    `;
                    G.investmentList.appendChild(itemDiv);
                });
            }
            G.totalInvestmentValue.textContent = formatCurrency(totalValue);
        };

        window.openValuationModal = (id) => {
            G.valuationInvestmentId.value = id;
            document.getElementById('valuationDate').value = new Date().toISOString().split('T')[0];
            toggleValuationModal(true);
        };

        window.showHistory = async (id, name) => {
            G.historyModalTitle.textContent = `Riwayat Nilai: ${name}`;
            toggleHistoryModal(true);
            try {
                const data = await apiCall(`fetch_investment_history&investment_id=${id}`);
                if (data.success) {
                    if (historyChartInstance) historyChartInstance.destroy();
                    const ctx = G.historyChart.getContext('2d');
                    historyChartInstance = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.history.map(h => h.date),
                            datasets: [{
                                label: 'Nilai (Rp)',
                                data: data.history.map(h => h.value),
                                borderColor: 'rgba(79, 70, 229, 1)',
                                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                                fill: true,
                                tension: 0.1
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }
            } catch (e) {}
        };

        window.deleteInvestment = async(id) => {
            if (!confirm('Yakin ingin menghapus investasi ini? Semua riwayat valuasi akan ikut terhapus.')) return;
            try {
                await apiCall('delete_investment', {id});
                showNotification('Investasi berhasil dihapus!');
                fetchInvestments();
            } catch(e){}
        };

        G.investmentForm.addEventListener('submit', async(e) => {
            e.preventDefault();
            try {
                await apiCall('add_investment', new FormData(G.investmentForm));
                showNotification('Investasi berhasil ditambahkan!');
                fetchInvestments();
                G.investmentForm.reset();
            } catch(e){}
        });

        G.valuationForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await apiCall('add_valuation', new FormData(G.valuationForm));
                showNotification('Nilai aset berhasil diperbarui!');
                fetchInvestments();
                toggleValuationModal(false);
                G.valuationForm.reset();
            } catch(e) {}
        });

        // --- RECURRING TRANSACTIONS ---
        const toggleRecurringModal = (show) => {
            G.recurringModal.classList.toggle('active', show);
            G.categoryModalBackdrop.classList.toggle('active', show); // Reuse backdrop
        };

        const fetchRecurring = async () => {
            try {
                const data = await apiCall('fetch_recurring');
                if(data.success) renderRecurring(data.recurring);
            } catch (error) {
                G.recurringList.innerHTML = '<p class="text-red-500">Gagal memuat data.</p>';
            }
        };

        const renderRecurring = (items) => {
            G.recurringList.innerHTML = '';
            if (items.length === 0) {
                G.recurringList.innerHTML = '<p class="text-center text-gray-500">Belum ada transaksi rutin.</p>';
                return;
            }
            items.forEach(item => {
                const itemDiv = document.createElement('div');
                itemDiv.className = `p-3 rounded-lg border ${item.is_active ? 'bg-white' : 'bg-gray-100 text-gray-500'}`;
                const statusIcon = item.is_active ? '<i class="fas fa-check-circle text-green-500"></i> Aktif' : '<i class="fas fa-pause-circle text-yellow-500"></i> Dijeda';
                const typeIcon = item.type === 'income' ? 'fa-arrow-up text-green-500' : 'fa-arrow-down text-red-500';

                itemDiv.innerHTML = `
                    <div class="flex justify-between items-center">
                        <div class="font-semibold"><i class="fas ${typeIcon} mr-2"></i>${item.description}</div>
                        <div class="font-bold">${formatCurrency(item.amount)}</div>
                    </div>
                    <div class="text-sm text-gray-600 mt-1">
                        <span>Kategori: ${item.category_name || '-'}</span> |
                        <span>Frekuensi: ${item.frequency}</span> |
                        <span>Jatuh Tempo: ${item.next_due_date}</span>
                    </div>
                    <div class="flex justify-between items-center mt-2">
                        <div class="text-sm">${statusIcon}</div>
                        <div>
                            <button class="btn btn-secondary btn-sm" onclick="window.toggleRecurring(${item.id})">${item.is_active ? 'Jeda' : 'Aktifkan'}</button>
                            <button class="btn btn-danger btn-sm" onclick="window.deleteRecurring(${item.id})"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
                G.recurringList.appendChild(itemDiv);
            });
        };

        G.recurringForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                await apiCall('add_recurring', new FormData(G.recurringForm));
                showNotification('Transaksi rutin berhasil ditambahkan!');
                fetchRecurring();
                G.recurringForm.reset();
            } catch (e) {}
        });

        window.toggleRecurring = async (id) => {
            try {
                await apiCall('toggle_recurring_status', {id});
                showNotification('Status berhasil diubah!');
                fetchRecurring();
            } catch (e) {}
        };

        window.deleteRecurring = async (id) => {
            if (!confirm('Yakin ingin menghapus transaksi rutin ini?')) return;
            try {
                await apiCall('delete_recurring', {id});
                showNotification('Transaksi rutin berhasil dihapus!');
                fetchRecurring();
            } catch (e) {}
        };

        G.processRecurringBtn.addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
            try {
                const data = await apiCall('process_recurring');
                if (data.success) {
                    showNotification(`${data.processed_count} transaksi rutin berhasil diproses!`);
                    fetchTransactions(); // Refresh main transaction list
                    fetchRecurring(); // Refresh recurring list to update next_due_date
                }
            } catch (e) {}
            finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-cogs mr-2"></i>Proses Transaksi Jatuh Tempo';
            }
        });

        // --- BUDGET MANAGEMENT ---
        const toggleBudgetModal = (show) => {
            G.budgetModal.classList.toggle('active', show);
            G.categoryModalBackdrop.classList.toggle('active', show); // Reuse backdrop
        };

        const fetchBudgets = async () => {
            const month = new Date().toISOString().slice(0, 7); // YYYY-MM
            try {
                const data = await apiCall(`fetch_budgets&month=${month}`);
                if (data.success) {
                    renderBudgets(data.budgets);
                    // Populate the category dropdown in the budget modal
                    const expenseCategories = allCategories.filter(c => c.type === 'expense');
                    G.budgetCategorySelect.innerHTML = '<option value="">Pilih Kategori...</option>';
                    expenseCategories.forEach(c => {
                        const option = document.createElement('option');
                        option.value = c.id;
                        option.textContent = c.name;
                        G.budgetCategorySelect.appendChild(option);
                    });
                }
            } catch (error) {
                G.budgetDisplay.innerHTML = '<p class="text-center text-red-500">Gagal memuat data anggaran.</p>';
            }
        };

        const renderBudgets = (budgets) => {
            G.budgetDisplay.innerHTML = '';
            G.budgetList.innerHTML = '';
            if (budgets.length === 0) {
                const placeholder = '<p class="text-center text-gray-500">Belum ada anggaran yang diatur.</p>';
                G.budgetDisplay.innerHTML = placeholder;
                G.budgetList.innerHTML = placeholder;
                return;
            }

            let overBudgetNotificationShown = false;
            budgets.forEach(b => {
                const spent = parseFloat(b.spent_amount);
                const budget = parseFloat(b.amount);
                const percentage = budget > 0 ? (spent / budget) * 100 : 0;
                
                let progressBarColor = 'bg-indigo-500';
                if (percentage > 100) {
                    progressBarColor = 'bg-red-500';
                    if (!overBudgetNotificationShown) {
                        showNotification(`Pengeluaran untuk "${b.category_name}" melebihi anggaran!`, 'error');
                        overBudgetNotificationShown = true;
                    }
                } else if (percentage > 80) {
                    progressBarColor = 'bg-yellow-500';
                }

                // Render progress bar for dashboard
                const progressDiv = document.createElement('div');
                progressDiv.innerHTML = `
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-sm font-medium">${b.category_name}</span>
                        <span class="text-sm text-gray-500">${formatCurrency(spent)} / ${formatCurrency(budget)}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div class="${progressBarColor} h-2.5 rounded-full" style="width: ${Math.min(percentage, 100)}%"></div>
                    </div>
                `;
                G.budgetDisplay.appendChild(progressDiv);

                // Render list item for modal
                const listItem = document.createElement('div');
                listItem.className = 'flex justify-between items-center p-2 rounded-lg hover:bg-gray-100';
                listItem.innerHTML = `
                    <span>${b.category_name}: ${formatCurrency(budget)}</span>
                    <button class="text-red-500 hover:text-red-700" onclick="window.deleteBudget(${b.id})"><i class="fas fa-trash"></i></button>
                `;
                G.budgetList.appendChild(listItem);
            });
        };

        G.budgetForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(G.budgetForm);
            try {
                await apiCall('set_budget', formData);
                showNotification('Anggaran berhasil disimpan!');
                fetchBudgets();
                G.budgetForm.reset();
            } catch (error) { /* handled by apiCall */ }
        });

        window.deleteBudget = async (id) => {
            if (!confirm('Yakin ingin menghapus anggaran ini?')) return;
            try {
                await apiCall('delete_budget', { id });
                showNotification('Anggaran berhasil dihapus!');
                fetchBudgets();
            } catch(e) { /* handled by apiCall */ }
        };

        // --- FORECAST CHART ---
        const initForecastChart = () => {
            if (!G.forecastChart) return;
            const ctx = G.forecastChart.getContext('2d');
            forecastChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: [],
                            backgroundColor: 'rgba(16, 185, 129, 0.6)',
                            borderColor: 'rgba(16, 185, 129, 1)',
                            borderWidth: 1
                        },
                        {
                            label: 'Pengeluaran',
                            data: [],
                            backgroundColor: 'rgba(239, 68, 68, 0.6)',
                            borderColor: 'rgba(239, 68, 68, 1)',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, ticks: { callback: function(value) { return 'Rp ' + (value / 1000) + 'k'; } } } },
                    plugins: { tooltip: { callbacks: { label: function(context) { return context.dataset.label + ': ' + formatCurrency(context.raw); } } } }
                }
            });
        };

        const fetchForecastData = async () => {
            if (!G.forecastChart) return;
            try {
                const data = await apiCall('forecast');
                if (data.success) {
                    const { historicalData, forecast } = data;
                    const labels = historicalData.map(d => new Date(d.month + '-02').toLocaleString('id-ID', { month: 'short' }));
                    const incomeData = historicalData.map(d => d.totalIncome);
                    const expenseData = historicalData.map(d => d.totalExpense);

                    labels.push('Prediksi');
                    incomeData.push(forecast.income);
                    expenseData.push(forecast.expense);

                    forecastChartInstance.data.labels = labels;
                    forecastChartInstance.data.datasets[0].data = incomeData;
                    forecastChartInstance.data.datasets[1].data = expenseData;
                    forecastChartInstance.update();

                    G.forecastedIncome.textContent = formatCurrency(forecast.income);
                    G.forecastedExpense.textContent = formatCurrency(forecast.expense);
                }
            } catch (error) {
                G.forecastedIncome.textContent = 'Gagal memuat';
                G.forecastedExpense.textContent = 'Gagal memuat';
            }
        };

        // --- CHART & STATS ---
        const initChart = () => {
            const ctx = document.getElementById('financeChart').getContext('2d');
            chart = new Chart(ctx, { type: 'doughnut', data: { labels: ['Pemasukan', 'Pengeluaran'], datasets: [{ data: [0, 0], backgroundColor: ['#10b981', '#ef4444'], borderWidth: 0, cutout: '70%' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } } });
        };

        const updateStats = (transactions) => {
            let income = 0, expense = 0;
            transactions.forEach(tx => tx.type === 'income' ? income += parseFloat(tx.amount) : expense += parseFloat(tx.amount));
            document.getElementById('totalIncome').textContent = formatCurrency(income);
            document.getElementById('totalExpense').textContent = formatCurrency(expense);
            document.getElementById('totalBalance').textContent = formatCurrency(income - expense);
            if (chart) {
                chart.data.datasets[0].data = [income, expense];
                chart.update();
            }
        };

        // --- EXPORT HANDLING ---
        const toggleExportDropdown = (show) => {
            G.exportDropdown.classList.toggle('hidden', !show);
        };

        const generateExportLink = (format) => {
            let url = `export.php?format=${format}&filter=${currentFilter}&role=${G.userRole}&user_id=${G.userId}`;
            if (currentCategoryFilter) {
                url += `&category_id=${currentCategoryFilter}`;
            }
            return url;
        };

        G.exportBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleExportDropdown(!G.exportDropdown.classList.contains('hidden'));
        });

        G.exportExcelLink.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = generateExportLink('excel');
        });

        G.exportCsvLink.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = generateExportLink('csv');
        });

        G.exportPdfLink.addEventListener('click', (e) => {
            e.preventDefault();
            showNotification('Fitur ekspor PDF belum tersedia.', 'info');
        });

        // --- EVENT LISTENERS ---
        window.addEventListener('click', (e) => {
            // Close dropdown if clicked outside
            if (!G.exportBtn.contains(e.target)) {
                toggleExportDropdown(false);
            }
        });

        G.filterButtons.forEach(btn => btn.addEventListener('click', () => {
            G.filterButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentFilter = btn.dataset.filter;
            fetchTransactions();
        }));

        G.categoryFilter.addEventListener('change', () => {
            currentCategoryFilter = G.categoryFilter.value;
            fetchTransactions();
        });

        G.typeSelect.addEventListener('change', () => populateCategoryDropdown(G.categorySelect, G.typeSelect.value));

        if (G.toggleFormBtn) G.toggleFormBtn.addEventListener('click', () => toggleTransactionForm(true, false));
        if (G.closeFormBtn) G.closeFormBtn.addEventListener('click', () => toggleTransactionForm(false));
        if (G.formBackdrop) G.formBackdrop.addEventListener('click', () => toggleTransactionForm(false));

        if (G.manageCategoryBtn) G.manageCategoryBtn.addEventListener('click', () => toggleCategoryModal(true));
        if (G.closeCategoryModalBtn) G.closeCategoryModalBtn.addEventListener('click', () => toggleCategoryModal(false));
        if (G.categoryModalBackdrop) G.categoryModalBackdrop.addEventListener('click', () => toggleCategoryModal(false));

        G.exportExcelBtn.addEventListener('click', () => {
            let url = `export.php?format=excel&filter=${currentFilter}&role=${G.userRole}&user_id=${G.userId}`;
            if (currentCategoryFilter) url += `&category_id=${currentCategoryFilter}`;
            window.location.href = url;
        });

        if (G.manageBudgetBtn) G.manageBudgetBtn.addEventListener('click', () => toggleBudgetModal(true));
        if (G.closeBudgetModalBtn) G.closeBudgetModalBtn.addEventListener('click', () => toggleBudgetModal(false));

        if (G.manageRecurringBtn) G.manageRecurringBtn.addEventListener('click', () => toggleRecurringModal(true));
        if (G.closeRecurringModalBtn) G.closeRecurringModalBtn.addEventListener('click', () => toggleRecurringModal(false));
        if (G.manageInvestmentBtn) G.manageInvestmentBtn.addEventListener('click', () => toggleInvestmentModal(true));
        if (G.closeInvestmentModalBtn) G.closeInvestmentModalBtn.addEventListener('click', () => toggleInvestmentModal(false));
        if (G.closeValuationModalBtn) G.closeValuationModalBtn.addEventListener('click', () => toggleValuationModal(false));
        if (G.closeHistoryModalBtn) G.closeHistoryModalBtn.addEventListener('click', () => toggleHistoryModal(false));

        document.querySelector('.recurring-type-select').addEventListener('change', (e) => {
            const type = e.target.value;
            const categorySelect = document.querySelector('.recurring-category-select');
            populateCategoryDropdown(categorySelect, type);
        });

        // --- INITIALIZATION ---
        const init = () => {
            initChart();
            initForecastChart();
            fetchCategories().then(() => {
                fetchTransactions();
                fetchForecastData();
                fetchBudgets();
                fetchRecurring();
                fetchInvestments();
            });
            if (window.innerWidth > 768) {
                toggleTransactionForm(true, false);
            }
        };

        init();
    });
    </script>
</body>
</html>