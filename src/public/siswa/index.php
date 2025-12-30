<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/projectspasi/config.php';

// Proteksi role siswa
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    header("Location: /projectspasi/login.php");
    exit;
}

// Ambil id_siswa (dukungan: id_siswa atau id_user)
$id_siswa = (int)($_SESSION['id_siswa'] ?? 0);
$id_user  = (int)($_SESSION['id_user'] ?? 0);

if ($id_siswa <= 0 && $id_user <= 0) {
    die("Session siswa tidak valid.");
}

// Ambil data siswa untuk dapat id_kelas
if ($id_siswa > 0) {
    $stmt = $pdo->prepare("
        SELECT s.id_siswa, s.nama_siswa, s.id_kelas, k.nama_kelas, k.tingkat
        FROM siswa s
        JOIN kelas k ON k.id_kelas = s.id_kelas
        WHERE s.id_siswa = ?
        LIMIT 1
    ");
    $stmt->execute([$id_siswa]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.id_siswa, s.nama_siswa, s.id_kelas, k.nama_kelas, k.tingkat
        FROM siswa s
        JOIN kelas k ON k.id_kelas = s.id_kelas
        WHERE s.id_user = ?
        LIMIT 1
    ");
    $stmt->execute([$id_user]);
}

$siswa = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$siswa) {
    die("Data siswa tidak ditemukan.");
}

$id_kelas   = (int)$siswa['id_kelas'];
$kelas_text = trim(($siswa['tingkat'] ?? '') . ' ' . ($siswa['nama_kelas'] ?? ''));

// Mapping hari (harus sama dengan enum jadwal)
$hariMap = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];
$hari_ini = $hariMap[(int)date('N')] ?? 'Senin';

// Ambil jadwal hari ini berdasarkan kelas
$stmt = $pdo->prepare("
    SELECT 
        j.jam_mulai,
        j.jam_selesai,
        m.nama_mapel,
        g.nama_guru
    FROM jadwal j
    JOIN mapel m ON m.id_mapel = j.id_mapel
    JOIN guru  g ON g.id_guru  = j.id_guru
    WHERE j.id_kelas = ?
      AND j.hari     = ?
    ORDER BY j.jam_mulai ASC
");
$stmt->execute([$id_kelas, $hari_ini]);
$jadwal_hari_ini = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jamLabel = [
    1 => 'Jam Pertama',
    2 => 'Jam Kedua',
    3 => 'Jam Ketiga',
    4 => 'Jam Keempat',
    5 => 'Jam Kelima',
    6 => 'Jam Keenam',
    7 => 'Jam Ketujuh',
    8 => 'Jam Kedelapan',
];

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="png" href="../../../assets/foto/Logo Spasi Bulat.png">
    <title>Halaman Utama</title>
    <link rel="stylesheet" href="../../output.css">
</head>

<body class="font-poppins">
    <!-- Navbar -->
    <nav class="bg-biru py-3 w-full fixed top-0 left-0 z-50">
        <div class="px-28 flex">
            <div class="flex items-center">
                <img class="h-9" src="../../../assets/foto/Logo Spasi Bulat.png" alt="logo">
                <h1 class="font-bold text-white ml-5 items-center text-xl pr-[70px]">
                    SPASI
                </h1>
            </div>

            <div class="flex rounded-2xl bg-white/40 backdrop-blur-sm ml-auto">
                    <a href="/projectspasi/logout.php"
                        onclick="return confirm('Yakin ingin logout?')"
                        class="inline-block text-[14px] text-white font-semibold hover:bg-kuning px-8 py-2 rounded-2xl hover:text-biru">
                        Logout
                    </a>
            </div>

            <div class="flex text-white ml-auto">
                <h2 class="font-salsa m-auto">SMK NEGERI 3 BENGKALIS</h2>
            </div>
        </div>
    </nav>

    <!-- hero section -->
    <section style="background-image: url(../../../assets/foto/sekolah.jpg);" class="h-screen w-full bg-center bg-cover fixed">
        <div class="h-full">
            <div class="pt-24">
                <!-- kata -->
                <div class="text-3xl font-bold text-center text-white">
                    <h1>SMK Bisa! <span class="text-biru border-white">Kamu Bisa!</span></h1>
                    <h1><span class="text-biru">Karena anak SMK Semangat</span>nya Tak ada habisnya!</h1>
                </div>

                <!-- jadwal -->
                <div class="mt-10">
                    <div class="justify-items-center">
                        <div class="bg-white/30 backdrop-blur-xs rounded-2xl">

                            <div class="bg-abu text-center py-3 rounded-t-2xl">
                                <h1 class="text-xl font-bold text-white">Jadwal Hari Ini</h1>
                                <p class="text-white/90 text-sm mt-1">
                                    <?= e($hari_ini) ?> • <?= e(date('d F Y')) ?> • Kelas <?= e($kelas_text) ?>
                                </p>
                            </div>

                            <!-- Jadwal Cards -->
                            <div class="px-6 py-6">
                                <?php if (count($jadwal_hari_ini) > 0): ?>
                                    <div class="flex flex-wrap justify-center gap-4">
                                        <?php foreach ($jadwal_hari_ini as $i => $j): 
                                            $no = $i + 1;
                                            $label = $jamLabel[$no] ?? ("Jam Ke-" . $no);
                                            $mulai = substr((string)$j['jam_mulai'], 0, 5);
                                            $selesai = substr((string)$j['jam_selesai'], 0, 5);
                                        ?>
                                            <div class="bg-white w-[220px] rounded-2xl shadow">
                                                <div class="px-3 pt-3">
                                                    <h2 class="py-3 bg-kuning font-medium text-biru text-center rounded-2xl">
                                                        <?= e($label) ?>
                                                    </h2>
                                                </div>

                                                <div class="text-center mt-3 px-4 pb-5">
                                                    <h1 class="font-semibold"><?= e($j['nama_mapel']) ?></h1>

                                                    <h2 class="font-semibold mt-3">Guru</h2>
                                                    <p class="text-gray-700"><?= e($j['nama_guru']) ?></p>

                                                    <h2 class="font-semibold mt-3">WAKTU</h2>
                                                    <p class="text-gray-700"><?= e($mulai) ?> - <?= e($selesai) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-white/70 rounded-xl p-6 text-center">
                                        <p class="font-semibold text-biru">Tidak ada jadwal untuk hari ini.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Absen (opsional, kamu isi sendiri) -->
                <div></div>

            </div>
        </div>
    </section>
</body>
</html>
