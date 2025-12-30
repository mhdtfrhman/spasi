<?php
// pages/absen.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/projectspasi/config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru' || !isset($_SESSION['id_guru'])) {
    header("Location: /projectspasi/login.php");
    exit;
}

$id_guru = (int)$_SESSION['id_guru'];

// mapping hari
$hariMap = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

// ambil id_jadwal
$id_jadwal = (int)($_GET['id_jadwal'] ?? 0);

if ($id_jadwal <= 0) {
    $hariIni = $hariMap[(int)date('N')] ?? 'Senin';
    $jam = date('H:i:s');

    $q = $pdo->prepare("
        SELECT id_jadwal
        FROM jadwal
        WHERE id_guru = ?
          AND hari = ?
          AND jam_mulai <= ?
          AND jam_selesai >= ?
        LIMIT 1
    ");
    $q->execute([$id_guru, $hariIni, $jam, $jam]);
    $jadwalAuto = $q->fetch(PDO::FETCH_ASSOC);

    if (!$jadwalAuto) {
        die('Tidak ada jadwal aktif saat ini.');
    }

    $id_jadwal = (int)$jadwalAuto['id_jadwal'];
}

// ambil data jadwal + kelas
$qJadwal = $pdo->prepare("
    SELECT j.*, k.nama_kelas
    FROM jadwal j
    JOIN kelas k ON j.id_kelas = k.id_kelas
    WHERE j.id_jadwal = ? AND j.id_guru = ?
    LIMIT 1
");
$qJadwal->execute([$id_jadwal, $id_guru]);
$jadwal = $qJadwal->fetch(PDO::FETCH_ASSOC);

if (!$jadwal) {
    die('Jadwal tidak ditemukan / bukan milik guru ini.');
}

$nama_kelas_terpilih = $jadwal['nama_kelas'];
$id_kelas = (int)$jadwal['id_kelas'];
$tanggal = date('Y-m-d');

// ambil siswa
$qSiswa = $pdo->prepare("
    SELECT id_siswa, nama_siswa, nisn
    FROM siswa
    WHERE id_kelas = ?
    ORDER BY nama_siswa ASC
");
$qSiswa->execute([$id_kelas]);
$siswa_list = $qSiswa->fetchAll(PDO::FETCH_ASSOC);

// ambil absensi hari ini (status DB: Hadir/Izin/Sakit/Alpa)
$absensi_hari_ini = [];
$qAbsensi = $pdo->prepare("
    SELECT id_siswa, status
    FROM absensi
    WHERE id_jadwal = ? AND tanggal = ?
");
$qAbsensi->execute([$id_jadwal, $tanggal]);
while ($row = $qAbsensi->fetch(PDO::FETCH_ASSOC)) {
    $absensi_hari_ini[(int)$row['id_siswa']] = $row['status'];
}

// map radio -> DB
$statusMap = [
    'H' => 'Hadir',
    'I' => 'Izin',
    'S' => 'Sakit',
    'A' => 'Alpa',
];
$reverseStatusMap = array_flip($statusMap); // DB -> radio

// simpan absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_absensi'])) {
    if (!empty($_POST['absensi']) && is_array($_POST['absensi'])) {

        $pdo->beginTransaction();

        try {
            foreach ($_POST['absensi'] as $id_siswa => $statusShort) {
                $id_siswa = (int)$id_siswa;
                $statusShort = strtoupper(trim((string)$statusShort));

                $statusDB = $statusMap[$statusShort] ?? 'Alpa';

                $cek = $pdo->prepare("
                    SELECT id_absensi
                    FROM absensi
                    WHERE id_siswa = ? AND id_jadwal = ? AND tanggal = ?
                    LIMIT 1
                ");
                $cek->execute([$id_siswa, $id_jadwal, $tanggal]);
                $existingId = $cek->fetchColumn();

                if ($existingId) {
                    $update = $pdo->prepare("
                        UPDATE absensi
                        SET status = ?, metode = 'manual', waktu_absen = NOW()
                        WHERE id_absensi = ?
                    ");
                    $update->execute([$statusDB, $existingId]);
                } else {
                    $insert = $pdo->prepare("
                        INSERT INTO absensi (id_siswa, id_jadwal, tanggal, status, metode, waktu_absen)
                        VALUES (?, ?, ?, ?, 'manual', NOW())
                    ");
                    $insert->execute([$id_siswa, $id_jadwal, $tanggal, $statusDB]);
                }
            }

            $pdo->commit();

            // balik ke rekap lewat router index
            header("Location: index.php?page=rekapabsensi&tanggal=" . urlencode($tanggal) . "&id_jadwal=" . (int)$id_jadwal);
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            die("Gagal simpan absensi: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Absensi</title>
    <link rel="stylesheet" href="../../../output.css">
</head>
<body class="font-poppins">

<div class="container mx-auto px-4 py-8">

    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h1 class="text-2xl font-bold">Absensi</h1>
        <p class="text-lg text-blue-600 font-semibold">
            <?= htmlspecialchars($nama_kelas_terpilih) ?>
        </p>
        <p class="text-sm"><?= date('d F Y') ?></p>
    </div>

    <div class="bg-white rounded-lg shadow-md">
        <form method="POST">
            <table class="w-full">
                <thead class="bg-blue-500 text-white">
                    <tr>
                        <th class="p-3 text-left">No</th>
                        <th class="p-3 text-left">Nama</th>
                        <th class="p-3 text-center">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($siswa_list) > 0): ?>
                        <?php foreach ($siswa_list as $i => $siswa): 
                            $status = $absensi_hari_ini[$siswa['id_siswa']] ?? 'H';
                        ?>
                        <tr class="border-b">
                            <td class="p-3"><?= $i + 1 ?></td>
                            <td class="p-3"><?= htmlspecialchars($siswa['nama_siswa']) ?></td>
                            <td class="p-3 text-center">
                                <?php foreach (['H','I','S','A'] as $s): ?>
                                    <label class="mr-3">
                                        <input type="radio"
                                            name="absensi[<?= $siswa['id_siswa'] ?>]"
                                            value="<?= $s ?>"
                                            <?= $status === $s ? 'checked' : '' ?>>
                                        <?= $s ?>
                                    </label>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="p-6 text-center text-gray-500">
                                Tidak ada siswa di kelas ini
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if (count($siswa_list) > 0): ?>
            <div class="p-4 text-right">
                <button type="submit" name="simpan_absensi"
                    class="bg-green-500 text-white px-6 py-2 rounded">
                    Simpan Absensi
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>

</div>

</body>
</html>
