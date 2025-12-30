<?php
session_start();
require_once __DIR__ . '/../../../../config.php';

// WAJIB: timezone Indonesia supaya date('l') sesuai hari di Indonesia
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['id_guru'])) {
    header("Location: /projectspasi/login.php");
    exit;
}

$id_guru = (int)$_SESSION['id_guru'];

// ===============================
// Query data statistik (dashboard)
// ===============================
$stats = [
    'siswa' => (int)$pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn(),
    'guru'  => (int)$pdo->query("SELECT COUNT(*) FROM guru")->fetchColumn(),
    'mapel' => (int)$pdo->query("SELECT COUNT(*) FROM mapel")->fetchColumn(),
    'kelas' => (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn()
];

// ===============================
// Pie chart: distribusi siswa per kelas
// ===============================
$stmt = $pdo->query("
    SELECT 
        k.id_kelas,
        k.nama_kelas,
        COUNT(s.id_siswa) AS jumlah
    FROM kelas k
    LEFT JOIN siswa s ON s.id_kelas = k.id_kelas
    GROUP BY k.id_kelas, k.nama_kelas
");
$pieData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===============================
// Bar chart: absensi per bulan (tahun ini)
// PERBAIKAN: status 'Alpa' bukan 'Alpha'
// ===============================
$stmt = $pdo->query("
    SELECT 
        MONTH(tanggal) AS bulan,
        SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
        SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
        SUM(CASE WHEN status = 'Izin'  THEN 1 ELSE 0 END) AS izin,
        SUM(CASE WHEN status = 'Alpa'  THEN 1 ELSE 0 END) AS alpa
    FROM absensi
    WHERE YEAR(tanggal) = YEAR(CURDATE())
    GROUP BY MONTH(tanggal)
    ORDER BY bulan
");
$barData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===============================
// Jadwal mengajar guru hari ini
// PERBAIKAN: format harus sama dengan ENUM jadwal.hari
// jadwal.hari = 'Senin','Selasa','Rabu','Kamis','Jumat'
// ===============================
$hariMapDb = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu'
];

$hari_ini = $hariMapDb[date('l')] ?? 'Senin';

$sql = "
    SELECT 
        j.id_jadwal,
        k.nama_kelas,
        ju.nama_jurusan,
        m.nama_mapel,
        j.jam_mulai,
        j.jam_selesai
    FROM jadwal j
    JOIN kelas k   ON j.id_kelas = k.id_kelas
    JOIN jurusan ju ON k.id_jurusan = ju.id_jurusan
    JOIN mapel m   ON j.id_mapel = m.id_mapel
    WHERE j.id_guru = ?
      AND j.hari = ?
    ORDER BY j.jam_mulai ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_guru, $hari_ini]);
$jadwal_hari_ini = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SMK NEGERI 3 BENGKALIS</title>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-straight/css/uicons-solid-straight.css'>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="../../../output.css">
    <style>
        .calendar-day { transition: all 0.2s; }
        .calendar-day:hover { transform: scale(1.05); }
    </style>
</head>

<main class="flex-1 overflow-y-auto font-poppins relative bg-gray-50">
    <div class="p-8">
        <div class="flex justify-between items-center">
            <div class="flex">
                <i class="fi fi-ss-home text-biru text-4xl"></i>
                <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Dashboard</h1>
            </div>
            <h2 class="text-gray-600 font-medium font-salsa">SMK NEGERI 3 BENGKALIS</h2>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-linear-to-br from-blue-500 to-purple-500 rounded-xl p-6 text-white shadow-lg flex transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                <div>
                    <h3 class="text-lg font-semibold mb-2">SISWA</h3>
                    <p class="text-4xl font-bold"><?= e($stats['siswa']); ?></p>
                    <p class="text-sm mt-2 opacity-90">Total Siswa Aktif</p>
                </div>
                <div>
                    <i class="fi fi-rr-user-pen text-8xl absolute text-gray-200 ml-5"></i>
                </div>
            </div>

            <div class="bg-linear-to-br from-blue-500 to-purple-500 rounded-xl p-6 text-white shadow-lg flex transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                <div>
                    <h3 class="text-lg font-semibold mb-2">GURU</h3>
                    <p class="text-4xl font-bold"><?= e($stats['guru']); ?></p>
                    <p class="text-sm mt-2 opacity-90">Total Guru</p>
                </div>
                <div>
                    <i class="fi fi-rr-workshop text-8xl absolute text-gray-200 ml-9"></i>
                </div>
            </div>

            <div class="bg-linear-to-br from-blue-500 to-purple-500 rounded-xl p-6 text-white shadow-lg flex transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                <div>
                    <h3 class="text-lg font-semibold mb-2">MAPEL</h3>
                    <p class="text-4xl font-bold"><?= e($stats['mapel']); ?></p>
                    <p class="text-sm mt-2 opacity-90">Mata Pelajaran</p>
                </div>
                <div>
                    <i class="fi fi-rr-ballot text-8xl absolute text-gray-200 ml-5"></i>
                </div>
            </div>

            <div class="bg-linear-to-br from-blue-500 to-purple-500 rounded-xl p-6 text-white shadow-lg flex transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                <div>
                    <h3 class="text-lg font-semibold mb-2">KELAS</h3>
                    <p class="text-4xl font-bold"><?= e($stats['kelas']); ?></p>
                    <p class="text-sm mt-2 opacity-90">Total Kelas</p>
                </div>
                <div>
                    <i class="fi fi-rr-lesson text-8xl absolute text-gray-200 ml-9"></i>
                </div>
            </div>
        </div>

        <!-- Diagram Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Pie Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Distribusi Siswa per Kelas</h2>
                <div class="flex items-center justify-center transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                    <canvas id="pieChart" width="280" height="280"></canvas>
                </div>
                <div id="legend" class="mt-4 space-y-2"></div>
            </div>

            <!-- Bar Chart -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Statistik Absensi Tahun Ini</h2>
                <div class="flex items-end justify-center h-80 transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                    <canvas id="barChart" width="600" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Bottom Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kalender -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Kalender</h2>
                <div id="calendar">
                    <div class="flex justify-between items-center mb-4">
                        <button id="prevMonth" class="p-2 hover:bg-gray-100 rounded-lg transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <h3 id="monthYear" class="font-bold text-lg"></h3>
                        <button id="nextMonth" class="p-2 hover:bg-gray-100 rounded-lg transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                    <div class="grid grid-cols-7 gap-2 text-center">
                        <div class="text-xs font-semibold text-gray-600">Min</div>
                        <div class="text-xs font-semibold text-gray-600">Sen</div>
                        <div class="text-xs font-semibold text-gray-600">Sel</div>
                        <div class="text-xs font-semibold text-gray-600">Rab</div>
                        <div class="text-xs font-semibold text-gray-600">Kam</div>
                        <div class="text-xs font-semibold text-gray-600">Jum</div>
                        <div class="text-xs font-semibold text-gray-600">Sab</div>
                    </div>
                    <div id="calendarDays" class="grid grid-cols-7 gap-2 text-center mt-2"></div>
                </div>
            </div>

            <!-- Jadwal Mengajar -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    Jadwal Mengajar Hari Ini (<?= e($hari_ini) ?>)
                </h2>

                <div class="space-y-3 transition delay-45 duration-250 ease-in-out hover:-translate-y-1 hover:scale-105">
                    <?php if (count($jadwal_hari_ini) > 0): ?>
                        <?php foreach ($jadwal_hari_ini as $jadwal): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                <div>
                                    <p class="font-semibold text-gray-800">
                                        <?= e($jadwal['nama_kelas']); ?> - <?= e($jadwal['nama_jurusan']); ?>
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        <?= e($jadwal['nama_mapel']); ?> |
                                        <?= e(substr($jadwal['jam_mulai'], 0, 5)); ?> - <?= e(substr($jadwal['jam_selesai'], 0, 5)); ?>
                                    </p>
                                </div>

                                <a href="index.php?page=absen&id_jadwal=<?= (int)$jadwal['id_jadwal']; ?>"
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                    Mulai Absen
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-500">
                            Tidak ada jadwal mengajar hari ini
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
    const pieData = <?php echo json_encode($pieData); ?>;
    const barData = <?php echo json_encode($barData); ?>;

    // Warna
    const colors = [
        '#3B82F6', '#10B981', '#8B5CF6', '#F59E0B',
        '#EF4444', '#06B6D4', '#EC4899', '#14B8A6',
        '#F97316', '#6366F1', '#84CC16', '#F43F5E'
    ];

    // PERBAIKAN: alpa, bukan alpha
    const barColors = {
        hadir: '#3B82F6',
        sakit: '#F59E0B',
        izin:  '#10B981',
        alpa:  '#EF4444'
    };

    const namaBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    function drawPieChart() {
        const canvas = document.getElementById('pieChart');
        const ctx = canvas.getContext('2d');
        const centerX = canvas.width / 2;
        const centerY = canvas.height / 2;
        const radius = Math.min(centerX, centerY) - 30;

        const total = pieData.reduce((sum, item) => sum + parseInt(item.jumlah), 0);
        let currentAngle = -Math.PI / 2;

        if (!total) {
            ctx.fillStyle = '#666';
            ctx.font = '16px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Tidak ada data', canvas.width / 2, canvas.height / 2);
            return;
        }

        pieData.forEach((item, index) => {
            const sliceAngle = (parseInt(item.jumlah) / total) * 2 * Math.PI;

            ctx.beginPath();
            ctx.fillStyle = colors[index % colors.length];
            ctx.moveTo(centerX, centerY);
            ctx.arc(centerX, centerY, radius, currentAngle, currentAngle + sliceAngle);
            ctx.closePath();
            ctx.fill();

            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();

            const middleAngle = currentAngle + sliceAngle / 2;
            const textX = centerX + (radius * 0.6) * Math.cos(middleAngle);
            const textY = centerY + (radius * 0.6) * Math.sin(middleAngle);

            const percentage = ((parseInt(item.jumlah) / total) * 100).toFixed(1);
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 14px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(percentage + '%', textX, textY);

            currentAngle += sliceAngle;
        });

        const legendContainer = document.getElementById('legend');
        legendContainer.innerHTML = '';

        pieData.forEach((item, index) => {
            const legendItem = document.createElement('div');
            legendItem.className = 'flex items-center gap-2 text-sm';
            legendItem.innerHTML = `
                <div class="w-4 h-4 rounded" style="background-color: ${colors[index % colors.length]}"></div>
                <span class="text-gray-700">${item.nama_kelas}: <span class="font-semibold">${item.jumlah}</span></span>
            `;
            legendContainer.appendChild(legendItem);
        });
    }

    function drawBarChart() {
        const canvas = document.getElementById('barChart');
        const ctx = canvas.getContext('2d');
        const padding = 60;
        const chartWidth = canvas.width - padding * 2;
        const chartHeight = canvas.height - padding * 2;

        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (barData.length === 0) {
            ctx.fillStyle = '#666';
            ctx.font = '16px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Tidak ada data absensi', canvas.width / 2, canvas.height / 2);
            return;
        }

        let maxValue = 0;
        barData.forEach(month => {
            const total = parseInt(month.hadir) + parseInt(month.sakit) + parseInt(month.izin) + parseInt(month.alpa);
            if (total > maxValue) maxValue = total;
        });

        if (maxValue === 0) {
            ctx.fillStyle = '#666';
            ctx.font = '16px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Belum ada absensi tahun ini', canvas.width / 2, canvas.height / 2);
            return;
        }

        const barWidth = chartWidth / (barData.length * 5);
        const barGap = barWidth / 2;

        ctx.strokeStyle = '#E5E7EB';
        ctx.lineWidth = 1;
        for (let i = 0; i <= 5; i++) {
            const y = padding + (chartHeight / 5) * i;
            ctx.beginPath();
            ctx.moveTo(padding, y);
            ctx.lineTo(canvas.width - padding, y);
            ctx.stroke();

            ctx.fillStyle = '#6B7280';
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'right';
            ctx.fillText(Math.round(maxValue - (maxValue / 5) * i), padding - 10, y + 4);
        }

        barData.forEach((month, index) => {
            const x = padding + (index * (barWidth * 5));
            const categories = ['hadir', 'sakit', 'izin', 'alpa'];

            categories.forEach((cat, catIndex) => {
                const value = parseInt(month[cat] || 0);
                const barH = (value / maxValue) * chartHeight;
                const barX = x + (catIndex * barWidth) + (catIndex * barGap);
                const barY = padding + chartHeight - barH;

                ctx.fillStyle = barColors[cat];
                ctx.fillRect(barX, barY, barWidth, barH);

                if (value > 0) {
                    ctx.fillStyle = '#374151';
                    ctx.font = 'bold 10px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(value, barX + barWidth / 2, barY - 5);
                }
            });

            ctx.fillStyle = '#374151';
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(namaBulan[month.bulan - 1], x + (barWidth * 2), canvas.height - padding + 20);
        });

        const legendY = canvas.height - 15;
        const legendX = canvas.width / 2 - 150;
        const categories = ['hadir', 'sakit', 'izin', 'alpa'];

        categories.forEach((cat, index) => {
            const x = legendX + (index * 80);
            ctx.fillStyle = barColors[cat];
            ctx.fillRect(x, legendY, 15, 15);

            ctx.fillStyle = '#374151';
            ctx.font = '11px sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText(cat.charAt(0).toUpperCase() + cat.slice(1), x + 20, legendY + 12);
        });
    }

    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();

    function drawCalendar() {
        const monthYear = document.getElementById('monthYear');
        const calendarDays = document.getElementById('calendarDays');

        monthYear.textContent = `${namaBulan[currentMonth]} ${currentYear}`;

        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
        const today = new Date();

        calendarDays.innerHTML = '';

        for (let i = 0; i < firstDay; i++) {
            const emptyCell = document.createElement('div');
            calendarDays.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dayCell = document.createElement('div');
            dayCell.className = 'calendar-day p-2 text-sm rounded-lg cursor-pointer';

            if (day === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear()) {
                dayCell.className += ' bg-blue-600 text-white font-bold';
            } else {
                dayCell.className += ' hover:bg-gray-100';
            }

            dayCell.textContent = day;
            calendarDays.appendChild(dayCell);
        }
    }

    document.getElementById('prevMonth').addEventListener('click', () => {
        currentMonth--;
        if (currentMonth < 0) { currentMonth = 11; currentYear--; }
        drawCalendar();
    });

    document.getElementById('nextMonth').addEventListener('click', () => {
        currentMonth++;
        if (currentMonth > 11) { currentMonth = 0; currentYear++; }
        drawCalendar();
    });

    window.addEventListener('load', () => {
        drawPieChart();
        drawBarChart();
        drawCalendar();
    });
</script>
</html>
