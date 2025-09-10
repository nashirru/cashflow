<?php
require_once 'config.php';
check_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Reports - Laporan Keuangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.2s ease-in-out;
            background: #ffffff;
        }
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
        .btn-primary { background: #4f46e5; color: white; }
        .btn-primary:hover { background: #3730a3; }
        .btn-secondary { background: #ffffff; color: #1f2937; border: 1px solid #e5e7eb; }
        .btn-secondary:hover { background: #f9fafb; }
        .card { background: white; border-radius: 1rem; box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); border: 1px solid #e5e7eb; padding: 1.5rem; }
    </style>
</head>
<body data-role="<?= htmlspecialchars($_SESSION['role']) ?>" data-user-id="<?= htmlspecialchars($_SESSION['user_id']) ?>">

    <!-- Header -->
    <header class="bg-indigo-600 text-white shadow-lg">
        <div class="container mx-auto p-4 flex justify-between items-center">
            <h1 class="text-xl font-semibold">Pembuat Laporan Custom</h1>
            <a href="dashboard.php" class="bg-white/20 backdrop-blur px-3 py-2 rounded-lg text-white hover:bg-white/30 transition-all">
                <i class="fas fa-arrow-left mr-2"></i>Kembali ke Dashboard
            </a>
        </div>
    </header>

    <main class="container mx-auto p-4 space-y-6">
        <!-- Report Builder Form -->
        <section class="card">
            <form id="reportForm">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Report Type -->
                    <div>
                        <label for="reportType" class="block text-sm font-medium text-gray-700 mb-1">Jenis Laporan</label>
                        <select id="reportType" name="report_type" class="form-input">
                            <option value="transactions">Transaksi</option>
                            <option value="investment_performance">Kinerja Investasi</option>
                        </select>
                    </div>
                    <!-- Date Range -->
                    <div>
                        <label for="startDate" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
                        <input type="date" id="startDate" name="start_date" class="form-input" required>
                    </div>
                    <div>
                        <label for="endDate" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai</label>
                        <input type="date" id="endDate" name="end_date" class="form-input" required>
                    </div>
                </div>

                <!-- Transaction Specific Filters -->
                <div id="transactionFilters" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="transactionType" class="block text-sm font-medium text-gray-700 mb-1">Jenis Transaksi</label>
                        <select id="transactionType" name="transaction_type" class="form-input">
                            <option value="all">Semua</option>
                            <option value="income">Pemasukan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>
                    </div>
                    <div>
                        <label for="transactionCategories" class="block text-sm font-medium text-gray-700 mb-1">Kategori (pilih satu atau lebih)</label>
                        <select id="transactionCategories" name="categories[]" class="form-input" multiple size="3"></select>
                    </div>
                </div>

                <!-- Investment Specific Filters -->
                <div id="investmentFilters" class="hidden mt-4">
                     <div>
                        <label for="investments" class="block text-sm font-medium text-gray-700 mb-1">Investasi (pilih satu atau lebih)</label>
                        <select id="investments" name="investments[]" class="form-input" multiple size="3"></select>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-4">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-play-circle mr-2"></i>Buat Laporan</button>
                    <button type="button" id="exportReportBtn" class="btn btn-secondary hidden"><i class="fas fa-file-export mr-2"></i>Export</button>
                </div>
            </form>
        </section>

        <!-- Report Display Area -->
        <section id="reportDisplay" class="hidden card">
            <h2 class="text-xl font-semibold mb-4">Hasil Laporan</h2>
            <div id="reportTableContainer" class="overflow-x-auto">
                <!-- Table will be generated by JS -->
            </div>
             <div id="reportSummary" class="mt-4 text-right font-bold"></div>
        </section>
    </main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const G = {
        reportForm: document.getElementById('reportForm'),
        reportType: document.getElementById('reportType'),
        transactionFilters: document.getElementById('transactionFilters'),
        investmentFilters: document.getElementById('investmentFilters'),
        transactionCategories: document.getElementById('transactionCategories'),
        investments: document.getElementById('investments'),
        reportDisplay: document.getElementById('reportDisplay'),
        reportTableContainer: document.getElementById('reportTableContainer'),
        reportSummary: document.getElementById('reportSummary'),
        exportReportBtn: document.getElementById('exportReportBtn'),
    };

    // --- INITIAL DATA FETCH ---
    const apiCall = async (action, body = null, method = 'POST') => {
        try {
            const url = `ajax_handler.php${method === 'GET' ? `?action=${action}` : ''}`;
            const options = { method };
             if (method === 'POST') {
                const formData = body instanceof FormData ? body : new FormData();
                if (!(body instanceof FormData)) {
                    for (const key in body) formData.append(key, body[key]);
                }
                formData.append('action', action);
                options.body = formData;
            }
            const response = await fetch(url, options);
            if (!response.ok) throw new Error('Network response was not ok.');
            return await response.json();
        } catch (error) {
            console.error(`API call failed for action: ${action}`, error);
            alert('Gagal memuat data: ' + error.message);
            throw error;
        }
    };

    const populateFilters = async () => {
        try {
            const catData = await apiCall('fetch_categories', null, 'GET');
            if (catData.success) {
                G.transactionCategories.innerHTML = '';
                catData.categories.forEach(c => {
                    const option = new Option(`${c.name} (${c.type})`, c.id);
                    G.transactionCategories.add(option);
                });
            }
            const invData = await apiCall('fetch_investments', null, 'GET');
            if (invData.success) {
                G.investments.innerHTML = '';
                invData.investments.forEach(i => {
                    const option = new Option(i.name, i.id);
                    G.investments.add(option);
                });
            }
        } catch (e) {}
    };

    // --- UI LOGIC ---
    G.reportType.addEventListener('change', () => {
        const isTransaction = G.reportType.value === 'transactions';
        G.transactionFilters.style.display = isTransaction ? 'grid' : 'none';
        G.investmentFilters.style.display = isTransaction ? 'none' : 'block';
    });

    // --- REPORT GENERATION ---
    G.reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(G.reportForm);
        try {
            const data = await apiCall('generate_report', formData);
            if (data.success) {
                renderReport(data.report);
                G.reportDisplay.classList.remove('hidden');
                G.exportReportBtn.classList.remove('hidden');
            } else {
                alert('Gagal membuat laporan: ' + data.message);
            }
        } catch (e) {}
    });

    const renderReport = (report) => {
        G.reportTableContainer.innerHTML = '';
        G.reportSummary.innerHTML = '';
        if (!report.data || report.data.length === 0) {
            G.reportTableContainer.innerHTML = '<p>Tidak ada data yang cocok dengan kriteria Anda.</p>';
            return;
        }

        const table = document.createElement('table');
        table.className = 'min-w-full divide-y divide-gray-200';
        const thead = document.createElement('thead');
        thead.className = 'bg-gray-50';
        const tbody = document.createElement('tbody');
        tbody.className = 'bg-white divide-y divide-gray-200';

        // Headers
        const headerRow = document.createElement('tr');
        report.headers.forEach(h => {
            const th = document.createElement('th');
            th.className = 'px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider';
            th.textContent = h;
            headerRow.appendChild(th);
        });
        thead.appendChild(headerRow);

        // Body
        report.data.forEach(rowData => {
            const tr = document.createElement('tr');
            report.headers.forEach(headerKey => {
                const td = document.createElement('td');
                td.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-900';
                td.textContent = rowData[headerKey] || '-';
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });

        table.append(thead, tbody);
        G.reportTableContainer.appendChild(table);

        // Summary
        if(report.summary) {
            let summaryHtml = '';
            for(const [key, value] of Object.entries(report.summary)) {
                summaryHtml += `<p>${key}: <span class="text-indigo-600">${value}</span></p>`;
            }
            G.reportSummary.innerHTML = summaryHtml;
        }
    };

    // --- EXPORT LOGIC ---
    G.exportReportBtn.addEventListener('click', () => {
        const params = new URLSearchParams(new FormData(G.reportForm)).toString();
        // For now, let's just support CSV export for simplicity
        window.location.href = `export.php?action=report&format=csv&${params}`;
    });

    // --- INIT ---
    populateFilters();
    document.getElementById('endDate').value = new Date().toISOString().split('T')[0];
});
</script>
</body>
</html>
