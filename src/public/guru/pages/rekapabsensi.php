<?php
// pages/rekapabsensi.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/projectspasi/config.php';

// proteksi role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: /projectspasi/login.php");
    exit;
}

$id_guru = (int)($_SESSION['id_guru'] ?? 0);
if ($id_guru <= 0) {
    die("Session guru tidak valid.");
}

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$id_jadwal = (int)($_GET['id_jadwal'] ?? 0);

// ambil list jadwal milik guru
$stmt = $pdo->prepare("
    SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
           k.nama_kelas, m.nama_mapel
    FROM jadwal j
    JOIN kelas k ON k.id_kelas = j.id_kelas
    JOIN mapel m ON m.id_mapel = j.id_mapel
    WHERE j.id_guru = ?
    ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat'),
             j.jam_mulai ASC
");
$stmt->execute([$id_guru]);
$listJadwal = $stmt->fetchAll(PDO::FETCH_ASSOC);

// data rekap
$rekap = [];
$info = null;

if ($id_jadwal > 0) {
    // pastikan jadwal milik guru
    $stmt = $pdo->prepare("
        SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
               k.id_kelas, k.nama_kelas, m.nama_mapel
        FROM jadwal j
        JOIN kelas k ON k.id_kelas = j.id_kelas
        JOIN mapel m ON m.id_mapel = j.id_mapel
        WHERE j.id_jadwal = ? AND j.id_guru = ?
        LIMIT 1
    ");
    $stmt->execute([$id_jadwal, $id_guru]);
    $info = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($info) {
        $stmt = $pdo->prepare("
            SELECT 
                s.id_siswa,
                s.nama_siswa,
                s.nisn,
                COALESCE(a.status, 'Alpa') AS status
            FROM siswa s
            LEFT JOIN absensi a 
                ON a.id_siswa = s.id_siswa
               AND a.id_jadwal = :id_jadwal
               AND a.tanggal  = :tanggal
            WHERE s.id_kelas = :id_kelas
            ORDER BY s.nama_siswa ASC
        ");
        $stmt->execute([
            ':id_jadwal' => $id_jadwal,
            ':tanggal'   => $tanggal,
            ':id_kelas'  => (int)$info['id_kelas'],
        ]);
        $rekap = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="../../../output.css">
  <title>Rekap Absensi</title>
  <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
  
</head>
<body class="font-poppins bg-gray-50">
<div class="max-w-6xl mx-auto p-6">
  <div class="bg-white rounded-xl shadow p-6">
    <div class="flex items-center justify-between mb-5">
      <div class="flex">
        <i class="fi fi-sr-folder-open text-biru text-4xl"></i>
        <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Rekap Absensi</h1>
      </div>
      <div class="text-sm text-gray-600"><?= date('d F Y'); ?></div>
    </div>

    <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <!-- penting: biar tidak balik ke dashboard -->
      <input type="hidden" name="page" value="rekapabsensi">

      <div>
        <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal</label>
        <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggal); ?>"
               class="w-full border rounded-lg px-4 py-2">
      </div>

      <div>
        <label class="block text-sm font-semibold text-gray-700 mb-1">Jadwal</label>
        <select name="id_jadwal" class="w-full border rounded-lg px-4 py-2">
          <option value="0">Pilih jadwal</option>
          <?php foreach ($listJadwal as $j): ?>
            <option value="<?= (int)$j['id_jadwal']; ?>"
              <?= $id_jadwal === (int)$j['id_jadwal'] ? 'selected' : ''; ?>>
              <?= htmlspecialchars($j['hari']); ?> |
              <?= htmlspecialchars(substr($j['jam_mulai'],0,5)); ?>-<?= htmlspecialchars(substr($j['jam_selesai'],0,5)); ?> |
              <?= htmlspecialchars($j['nama_kelas']); ?> |
              <?= htmlspecialchars($j['nama_mapel']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex items-end gap-2">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold">
          Tampilkan
        </button>
        <?php if ($info): ?>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($info): ?>
      <div class="mt-6 p-4 rounded-lg bg-gray-50 border">
        <div class="text-sm text-gray-700">
          <div><b>Kelas:</b> <?= htmlspecialchars($info['nama_kelas']); ?></div>
          <div><b>Mapel:</b> <?= htmlspecialchars($info['nama_mapel']); ?></div>
          <div><b>Jam:</b> <?= htmlspecialchars(substr($info['jam_mulai'],0,5)); ?> - <?= htmlspecialchars(substr($info['jam_selesai'],0,5)); ?></div>
          <div><b>Tanggal:</b> <?= htmlspecialchars($tanggal); ?></div>
        </div>
      </div>

      <div class="mt-5 overflow-x-auto">
        <table class="w-full border-collapse bg-white">
          <thead>
            <tr class="bg-gray-800 text-white">
              <th class="border px-4 py-2 text-left">No</th>
              <th class="border px-4 py-2 text-left">NISN</th>
              <th class="border px-4 py-2 text-left">Nama</th>
              <th class="border px-4 py-2 text-left">Status</th>
            </tr>
          </thead>
          <tbody>
          <?php if (count($rekap) > 0): ?>
            <?php foreach ($rekap as $i => $r): ?>
              <tr class="hover:bg-gray-50">
                <td class="border px-4 py-2"><?= $i+1; ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($r['nisn']); ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($r['nama_siswa']); ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($r['status']); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="4" class="border px-4 py-6 text-center text-gray-500">Tidak ada data.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="mt-6 text-gray-600">Pilih tanggal dan jadwal untuk melihat rekap.</p>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
