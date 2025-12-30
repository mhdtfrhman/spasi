<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/projectspasi/config.php';

// Proteksi role admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /projectspasi/login.php");
    exit;
}

// Total siswa aktif berdasarkan users.role='siswa' dan status='aktif'
$totalSiswaAktif = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='siswa' AND status='aktif'")->fetchColumn();

// Total guru (semua)
$totalGuru = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='guru'")->fetchColumn();

$totalMapel = (int)$pdo->query("SELECT COUNT(*) FROM mapel")->fetchColumn();
$totalKelas = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();

// ambil data siswa
$stmt = $pdo->query("
    SELECT 
        ju.nama_jurusan AS jurusan,
        k.id_kelas,
        CONCAT(k.tingkat,' ',k.nama_kelas) AS kelas_label,
        SUM(CASE WHEN s.jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki_laki,
        SUM(CASE WHEN s.jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan
    FROM kelas k
    JOIN jurusan ju ON ju.id_jurusan = k.id_jurusan
    LEFT JOIN siswa s ON s.id_kelas = k.id_kelas
    GROUP BY ju.nama_jurusan, k.id_kelas, k.tingkat, k.nama_kelas
    ORDER BY ju.nama_jurusan ASC,
             FIELD(k.tingkat,'10','11','12') ASC,
             k.nama_kelas ASC
");
$dataSiswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSiswaL = 0;
$totalSiswaP = 0;
foreach ($dataSiswa as $r) {
    $totalSiswaL += (int)$r['laki_laki'];
    $totalSiswaP += (int)$r['perempuan'];
}
$totalSiswa = $totalSiswaL + $totalSiswaP;

// List jurusan
$jurusanList = $pdo->query("SELECT nama_jurusan FROM jurusan ORDER BY nama_jurusan ASC")->fetchAll(PDO::FETCH_COLUMN);

function slug_id(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '_', $s);
    return trim($s, '_');
}

// data guru
$guruAktif = 0;


$stmt = $pdo->query("
    SELECT status, COUNT(*) AS jumlah
    FROM users
    WHERE role = 'guru'
    GROUP BY status
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    if ($row['status'] === 'aktif') $guruAktif = (int)$row['jumlah'];
    
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Spasi</title>
    <link rel="stylesheet" href="../../src/output.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-straight/css/uicons-solid-straight.css'>
</head>
<body class="bg-gray-100 font-poppins">

<div class="max-w-7xl mx-auto p-6">
    <div class="flex justify-between items-center ">
        <div class="flex">
            <i class="fi fi-ss-home text-biru text-4xl"></i>
            <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Dashboard</h1>
        </div>
        <div class="text-sm text-gray-600"><?= date('d F Y') ?></div>
        <h2 class="text-gray-600 font-medium font-salsa">SMK NEGERI 3 BENGKALIS</h2>
    </div>
    <!-- TABS -->
    <div class="grid grid-cols-2 gap-4 mb-6">
        <button type="button" onclick="showTab('siswa')" id="btnSiswa"
            class="p-6 rounded-lg font-bold text-lg bg-blue-500 text-white shadow-lg transition-all">
            SISWA
        </button>
        <button type="button" onclick="showTab('guru')" id="btnGuru"
            class="p-6 rounded-lg font-bold text-lg bg-gray-300 text-gray-800 hover:bg-gray-400 transition-all">
            GURU
        </button>
    </div>

    <!-- FILTER JURUSAN  -->
    <div id="jurusanFilter" class="mb-6">
        <div class="bg-white p-4 rounded-lg shadow-lg">
            <h3 class="text-lg font-bold mb-3">Pilih Jurusan:</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <button type="button"
                    class="jurusan-btn px-4 py-3 rounded-lg font-semibold bg-blue-500 text-white shadow transition-all hover:bg-blue-600"
                    onclick="filterJurusan('Semua')"
                    id="filter_semua">
                    Semua Jurusan
                </button>

                <?php foreach ($jurusanList as $j): ?>
                    <button type="button"
                        class="jurusan-btn px-4 py-3 rounded-lg font-semibold bg-gray-200 text-gray-700 shadow transition-all hover:bg-gray-300"
                        onclick="filterJurusan('<?= htmlspecialchars($j, ENT_QUOTES) ?>')"
                        id="filter_<?= slug_id($j) ?>">
                        <?= htmlspecialchars($j) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- diagram batang -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h3 class="text-xl font-bold mb-4" id="barChartTitle">
                Statistik Siswa per Kelas (Laki-laki & Perempuan)
            </h3>
            <div class="relative" style="height: 320px;">
                <canvas id="barChart"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h3 class="text-xl font-bold mb-4" id="pieChartTitle">
                Distribusi (Laki-laki vs Perempuan)
            </h3>
            <div class="relative" style="height: 320px;">
                <canvas id="pieChart"></canvas>
            </div>
        </div>
    </div>

    <!-- jumlah siswa -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h4 class="text-gray-600 mb-2">Total Siswa (Data Master)</h4>
            <p class="text-3xl font-bold text-blue-600" id="totalSiswa"><?= $totalSiswa ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h4 class="text-gray-600 mb-2">Siswa Laki-laki</h4>
            <p class="text-3xl font-bold text-blue-600" id="siswaL"><?= $totalSiswaL ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h4 class="text-gray-600 mb-2">Siswa Perempuan</h4>
            <p class="text-3xl font-bold text-pink-600" id="siswaP"><?= $totalSiswaP ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-lg">
            <h4 class="text-gray-600 mb-2">Total Guru</h4>
            <p class="text-3xl font-bold text-green-600" id="totalGuruCard"><?= $totalGuru ?></p>
        </div>
    </div>
</div>

<script>
    const allDataSiswa = <?php echo json_encode($dataSiswa); ?>;
    let dataSiswa = allDataSiswa;

    const dataGuru = {
        aktif: <?php echo (int)$guruAktif; ?>,
        
    };

    let barChart = null;
    let pieChart = null;

    function slugId(str) {
        return String(str).toLowerCase().trim()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');
    }

    function setActiveJurusanButton(jurusan) {
        document.querySelectorAll('.jurusan-btn').forEach(btn => {
            btn.className = 'jurusan-btn px-4 py-3 rounded-lg font-semibold bg-gray-200 text-gray-700 shadow transition-all hover:bg-gray-300';
        });

        const id = (jurusan === 'Semua') ? 'filter_semua' : 'filter_' + slugId(jurusan);
        const el = document.getElementById(id);
        if (el) {
            el.className = 'jurusan-btn px-4 py-3 rounded-lg font-semibold bg-blue-500 text-white shadow transition-all hover:bg-blue-600';
        }
    }

    function initCharts() {
        const barCanvas = document.getElementById('barChart');
        const pieCanvas = document.getElementById('pieChart');
        if (!barCanvas || !pieCanvas) return;

        const barCtx = barCanvas.getContext('2d');
        const pieCtx = pieCanvas.getContext('2d');

        if (barChart) barChart.destroy();
        if (pieChart) pieChart.destroy();

        barChart = new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: dataSiswa.map(d => d.kelas_label),
                datasets: [
                    {
                        label: 'Laki-laki',
                        data: dataSiswa.map(d => parseInt(d.laki_laki || 0)),
                        backgroundColor: '#3b82f6',
                        borderRadius: 5
                    },
                    {
                        label: 'Perempuan',
                        data: dataSiswa.map(d => parseInt(d.perempuan || 0)),
                        backgroundColor: '#ec4899',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { position: 'top' } }
            }
        });

        pieChart = new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan'],
                datasets: [{
                    data: [
                        dataSiswa.reduce((sum, d) => sum + parseInt(d.laki_laki || 0), 0),
                        dataSiswa.reduce((sum, d) => sum + parseInt(d.perempuan || 0), 0)
                    ],
                    backgroundColor: ['#3b82f6', '#ec4899'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    function updateBarChart(title, labels, datasets) {
        document.getElementById('barChartTitle').textContent = title;
        barChart.data.labels = labels;
        barChart.data.datasets = datasets.map(ds => ({
            label: ds.label,
            data: ds.data,
            backgroundColor: ds.color,
            borderRadius: 5
        }));
        barChart.update();
    }

    function updatePieChart(title, labels, data, colors) {
        document.getElementById('pieChartTitle').textContent = title;
        pieChart.data.labels = labels;
        pieChart.data.datasets[0].data = data;
        if (colors) pieChart.data.datasets[0].backgroundColor = colors;
        pieChart.update();
    }

    function updateSummaryCardsSiswa() {
        const totalL = dataSiswa.reduce((sum, d) => sum + parseInt(d.laki_laki || 0), 0);
        const totalP = dataSiswa.reduce((sum, d) => sum + parseInt(d.perempuan || 0), 0);
        document.getElementById('totalSiswa').textContent = totalL + totalP;
        document.getElementById('siswaL').textContent = totalL;
        document.getElementById('siswaP').textContent = totalP;
    }

    function filterJurusan(jurusan) {
        setActiveJurusanButton(jurusan);

        if (jurusan === 'Semua') dataSiswa = allDataSiswa;
        else dataSiswa = allDataSiswa.filter(d => d.jurusan === jurusan);

        if (dataSiswa.length === 0) {
            updateBarChart(
                'Statistik Siswa per Kelas (Laki-laki & Perempuan) - ' + jurusan,
                [],
                [
                    { label: 'Laki-laki', data: [], color: '#3b82f6' },
                    { label: 'Perempuan', data: [], color: '#ec4899' }
                ]
            );
            updatePieChart(
                'Distribusi (Laki-laki vs Perempuan) - ' + jurusan,
                ['Laki-laki', 'Perempuan'],
                [0, 0],
                ['#3b82f6', '#ec4899']
            );
            updateSummaryCardsSiswa();
            return;
        }

        updateBarChart(
            'Statistik Siswa per Kelas (Laki-laki & Perempuan)' + (jurusan !== 'Semua' ? ' - ' + jurusan : ''),
            dataSiswa.map(d => d.kelas_label),
            [
                { label: 'Laki-laki', data: dataSiswa.map(d => parseInt(d.laki_laki || 0)), color: '#3b82f6' },
                { label: 'Perempuan', data: dataSiswa.map(d => parseInt(d.perempuan || 0)), color: '#ec4899' }
            ]
        );

        updatePieChart(
            'Distribusi (Laki-laki vs Perempuan)' + (jurusan !== 'Semua' ? ' - ' + jurusan : ''),
            ['Laki-laki', 'Perempuan'],
            [
                dataSiswa.reduce((sum, d) => sum + parseInt(d.laki_laki || 0), 0),
                dataSiswa.reduce((sum, d) => sum + parseInt(d.perempuan || 0), 0)
            ],
            ['#3b82f6', '#ec4899']
        );

        updateSummaryCardsSiswa();
    }

    function showTab(tab) {
        document.getElementById('btnSiswa').className =
            'p-6 rounded-lg font-bold text-lg ' + (tab === 'siswa'
            ? 'bg-blue-500 text-white shadow-lg transition-all'
            : 'bg-gray-300 text-gray-800 hover:bg-gray-400 transition-all');

        document.getElementById('btnGuru').className =
            'p-6 rounded-lg font-bold text-lg ' + (tab === 'guru'
            ? 'bg-blue-500 text-white shadow-lg transition-all'
            : 'bg-gray-300 text-gray-800 hover:bg-gray-400 transition-all');

        if (tab === 'siswa') {
            document.getElementById('jurusanFilter').style.display = 'block';
            filterJurusan('Semua');
            return;
        }

        // GURU status akun users 
        document.getElementById('jurusanFilter').style.display = 'none';

        updateBarChart(
            'Jumlah Guru Berdasarkan Status Akun',
            ['Total'],
            [{ label: 'Jumlah Guru', data: [dataGuru.aktif], color: '#fbbf24' }]
        );

        updatePieChart(
            'Persentase Guru',
            ['Total'],
            [dataGuru.aktif],
            ['#10B981', '#EF4444']
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        initCharts();
        showTab('siswa');
    });
</script>

</body>
</html>
