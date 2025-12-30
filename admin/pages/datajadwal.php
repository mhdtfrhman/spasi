<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config.php';

$baseUrl = 'index.php?page=datajadwal';

function redirectSafe(string $url): void {
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    }
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '"></noscript>';
    exit;
}
function post_str(string $key): string {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : '';
}
function post_int(string $key): int {
    return isset($_POST[$key]) ? (int)$_POST[$key] : 0;
}

$flashSuccess = $_SESSION['success'] ?? '';
$flashError = $_SESSION['error'] ?? '';
$old        = $_SESSION['old'] ?? [];
$openAdd    = $_SESSION['open_add'] ?? false;

unset($_SESSION['error'], $_SESSION['success'], $_SESSION['old'], $_SESSION['open_add']);
$hariList = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];

// Proses Tambah & Update
if (isset($_POST['tambah']) || isset($_POST['update'])) {

    $id_jadwal   = post_int('id_jadwal');
    $id_kelas    = post_int('id_kelas');
    $id_mapel    = post_int('id_mapel');
    $id_guru     = post_int('id_guru');
    $hari        = post_str('hari');
    $jam_mulai   = post_str('jam_mulai');
    $jam_selesai = post_str('jam_selesai');

    // validasi wajib
    if ($id_kelas <= 0 || $id_mapel <= 0 || $id_guru <= 0 || $hari === '' || $jam_mulai === '' || $jam_selesai === '') {
        $_SESSION['error'] = 'Semua field wajib diisi.';
        $_SESSION['old']   = $_POST;

        if ($id_jadwal > 0) redirectSafe($baseUrl . '&edit=' . $id_jadwal);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    if (!in_array($hari, $hariList, true)) {
        $_SESSION['error'] = 'Hari tidak valid.';
        $_SESSION['old']   = $_POST;

        if ($id_jadwal > 0) redirectSafe($baseUrl . '&edit=' . $id_jadwal);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    // validasi format jam sederhana + urutan jam
    if (!preg_match('/^\d{2}:\d{2}$/', $jam_mulai) || !preg_match('/^\d{2}:\d{2}$/', $jam_selesai)) {
        $_SESSION['error'] = 'Format jam harus HH:MM.';
        $_SESSION['old']   = $_POST;

        if ($id_jadwal > 0) redirectSafe($baseUrl . '&edit=' . $id_jadwal);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    if (strtotime($jam_mulai) >= strtotime($jam_selesai)) {
        $_SESSION['error'] = 'Jam mulai harus lebih kecil dari jam selesai.';
        $_SESSION['old']   = $_POST;

        if ($id_jadwal > 0) redirectSafe($baseUrl . '&edit=' . $id_jadwal);
        $_SESSION['open_add'] = true;
        redirectSafe($baseUrl . '&add=1');
    }

    try {
        if ($id_jadwal > 0) {
            // UPDATE
            $sql = "UPDATE jadwal
                    SET id_kelas=?, id_mapel=?, id_guru=?, hari=?, jam_mulai=?, jam_selesai=?
                    WHERE id_jadwal=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_kelas, $id_mapel, $id_guru, $hari, $jam_mulai, $jam_selesai, $id_jadwal]);
            $_SESSION['success'] = 'Data berhasil disimpan.';
            redirectSafe($baseUrl);
        }

        // INSERT
        $sql = "INSERT INTO jadwal (id_kelas, id_mapel, id_guru, hari, jam_mulai, jam_selesai)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_kelas, $id_mapel, $id_guru, $hari, $jam_mulai, $jam_selesai]);
        $_SESSION['success'] = 'Data berhasil disimpan.';
        redirectSafe($baseUrl);

    } catch (Throwable $e) {
        $_SESSION['error'] = 'Data gagal disimpan: ' . $e->getMessage();
        $_SESSION['old']   = $_POST;

        if ($id_jadwal > 0) {
            redirectSafe($baseUrl . '&edit=' . $id_jadwal);
        } else {
            $_SESSION['open_add'] = true;
            redirectSafe($baseUrl . '&add=1');
        }
    }
}

// Hapus Data
if (isset($_GET['hapus'])) {
    $id = (int)($_GET['hapus'] ?? 0);
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM jadwal WHERE id_jadwal=?");
            $stmt->execute([$id]);
        } catch (Throwable $e) {
            $_SESSION['error'] = 'Gagal hapus: ' . $e->getMessage();
        }
    }
    $_SESSION['success'] = 'Data berhasil disimpan.';
    redirectSafe($baseUrl);
}

// Data Master
$data_kelas = $pdo->query("
    SELECT id_kelas, tingkat, nama_kelas
    FROM kelas
    ORDER BY tingkat, nama_kelas
")->fetchAll(PDO::FETCH_ASSOC);

$data_mapel = $pdo->query("
    SELECT id_mapel, nama_mapel
    FROM mapel
    ORDER BY nama_mapel
")->fetchAll(PDO::FETCH_ASSOC);

$data_guru = $pdo->query("
    SELECT id_guru, nama_guru, nip
    FROM guru
    ORDER BY nama_guru
")->fetchAll(PDO::FETCH_ASSOC);

// List Jadwal
$jadwal_data = $pdo->query("
    SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
           k.tingkat, k.nama_kelas,
           m.nama_mapel,
           g.nama_guru, g.nip
    FROM jadwal j
    JOIN kelas k ON k.id_kelas = j.id_kelas
    JOIN mapel m ON m.id_mapel = j.id_mapel
    JOIN guru  g ON g.id_guru  = j.id_guru
    ORDER BY
      FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'),
      j.jam_mulai ASC,
      k.tingkat ASC, k.nama_kelas ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Edit Data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM jadwal WHERE id_jadwal=? LIMIT 1");
        $stmt->execute([$id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$openAdd = $openAdd || (isset($_GET['add']) && $_GET['add'] === '1');
$popupActive = ($edit_data !== null) || $openAdd;

function old_value(array $old, ?array $edit, string $key): string {
    if (array_key_exists($key, $old)) return (string)$old[$key];
    if ($edit && array_key_exists($key, $edit)) return (string)$edit[$key];
    return '';
}
function old_selected(array $old, ?array $edit, string $key, string $value): string {
    $current = '';
    if (array_key_exists($key, $old)) $current = (string)$old[$key];
    elseif ($edit && array_key_exists($key, $edit)) $current = (string)$edit[$key];
    return ($current === $value) ? 'selected' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jadwal - Spasi</title>
    <link rel="stylesheet" href="../../src/output.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
</head>

<div class="font-poppins relative">
    <!-- popup berhasil -->
     <div id="popupSuccess"
        class="<?= $flashSuccess ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-60">
        <div class="bg-white p-6 rounded-xl w-96 text-center shadow-lg">
            <h2 class="text-xl font-bold text-blue-500 mb-3">Berhasil</h2>
            <p class="text-gray-700 mb-5"><?= htmlspecialchars($flashSuccess); ?></p>
            <button type="button" onclick="closeSuccessPopup()"
                    class="bg-blue-500 hover:bg-blue-700 transition text-white px-6 py-2 rounded-lg">
            OK
            </button>
        </div>
    </div>


    <!-- POPUP ERROR -->
    <div id="popupError"
         class="<?= $flashError ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-60">
        <div class="bg-white p-6 rounded-xl w-96 text-center shadow-lg">
            <h2 class="text-xl font-bold text-red-600 mb-3">Peringatan</h2>
            <p class="text-gray-700 mb-5"><?= htmlspecialchars($flashError); ?></p>
            <button type="button" onclick="closeErrorPopup()"
                    class="bg-blue-600 hover:bg-blue-700 transition text-white px-6 py-2 rounded-lg">
                OK
            </button>
        </div>
    </div>

    <!-- KONTEN -->
    <div id="pageContent" class="<?= $popupActive ? 'blur-sm' : ''; ?> transition">
        <div class="bg-white rounded-lg shadow-lg p-6">

            <div class="flex justify-between items-center mb-6">
                <div class="flex">
                    <i class="fi fi-sr-calendar-clock text-biru text-4xl"></i>
                    <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Data Jadwal</h1>
                </div>
                <div class="text-sm text-gray-600">Admin</div>
            </div>

            <div class="flex justify-end mb-6">
                <button type="button" onclick="openJadwalPopup()"
                        class="bg-cyan-400 hover:bg-cyan-500 text-white px-6 py-2 rounded-lg font-semibold">
                    Tambah Jadwal
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                    <tr class="bg-gray-700 text-white">
                        <th class="border border-gray-600 px-4 py-3 text-left">No</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Hari</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Jam</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Kelas</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Mapel</th>
                        <th class="border border-gray-600 px-4 py-3 text-left">Guru</th>
                        <th class="border border-gray-600 px-4 py-3 text-center">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; ?>
                    <?php if (!empty($jadwal_data)): ?>
                        <?php foreach ($jadwal_data as $j): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="border border-gray-300 px-4 py-3"><?= $no++; ?></td>
                                <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($j['hari']); ?></td>
                                <td class="border border-gray-300 px-4 py-3">
                                    <?= htmlspecialchars(substr($j['jam_mulai'],0,5) . ' - ' . substr($j['jam_selesai'],0,5)); ?>
                                </td>
                                <td class="border border-gray-300 px-4 py-3">
                                    <?= htmlspecialchars($j['tingkat'] . ' ' . $j['nama_kelas']); ?>
                                </td>
                                <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($j['nama_mapel']); ?></td>
                                <td class="border border-gray-300 px-4 py-3">
                                    <?= htmlspecialchars($j['nama_guru']); ?>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($j['nip']); ?></div>
                                </td>
                                <td class="border border-gray-300 px-4 py-3 text-center">
                                    <a href="<?= htmlspecialchars($baseUrl); ?>&edit=<?= (int)$j['id_jadwal']; ?>"
                                       class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded text-sm inline-block mr-1">
                                        Edit
                                    </a>
                                    <a href="<?= htmlspecialchars($baseUrl); ?>&hapus=<?= (int)$j['id_jadwal']; ?>"
                                       onclick="return confirm('Yakin ingin menghapus jadwal ini?')"
                                       class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm inline-block">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="border border-gray-300 px-4 py-8 text-center text-gray-500">
                                Tidak ada data jadwal
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <!-- POPUP FORM -->
    <div id="jadwalPopup"
         class="fixed inset-0 bg-black/50 items-center justify-center z-50 <?= $popupActive ? 'flex' : 'hidden'; ?>">

        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 shadow-lg">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">
                <?= $edit_data ? 'Edit Jadwal' : 'Tambah Jadwal'; ?>
            </h2>

            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_jadwal" value="<?= (int)$edit_data['id_jadwal']; ?>">
                <?php endif; ?>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Hari</label>
                    <select name="hari"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Hari</option>
                        <?php foreach ($hariList as $h): ?>
                            <option value="<?= htmlspecialchars($h); ?>"
                                <?= old_selected($old, $edit_data, 'hari', $h); ?>>
                                <?= htmlspecialchars($h); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Jam Mulai</label>
                        <input type="time" name="jam_mulai"
                               value="<?= htmlspecialchars(old_value($old, $edit_data, 'jam_mulai')); ?>"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Jam Selesai</label>
                        <input type="time" name="jam_selesai"
                               value="<?= htmlspecialchars(old_value($old, $edit_data, 'jam_selesai')); ?>"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Kelas</label>
                    <select name="id_kelas"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Kelas</option>
                        <?php foreach ($data_kelas as $k): ?>
                            <option value="<?= (int)$k['id_kelas']; ?>"
                                <?= old_selected($old, $edit_data, 'id_kelas', (string)$k['id_kelas']); ?>>
                                <?= htmlspecialchars($k['tingkat'] . ' ' . $k['nama_kelas']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Mapel</label>
                    <select name="id_mapel"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Mapel</option>
                        <?php foreach ($data_mapel as $m): ?>
                            <option value="<?= (int)$m['id_mapel']; ?>"
                                <?= old_selected($old, $edit_data, 'id_mapel', (string)$m['id_mapel']); ?>>
                                <?= htmlspecialchars($m['nama_mapel']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Guru</label>
                    <select name="id_guru"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Guru</option>
                        <?php foreach ($data_guru as $g): ?>
                            <option value="<?= (int)$g['id_guru']; ?>"
                                <?= old_selected($old, $edit_data, 'id_guru', (string)$g['id_guru']); ?>>
                                <?= htmlspecialchars($g['nama_guru'] . ' (' . $g['nip'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="<?= $edit_data ? 'update' : 'tambah'; ?>"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold">
                        <?= $edit_data ? 'Update' : 'Simpan'; ?>
                    </button>
                    <button type="button" onclick="closeJadwalPopup()"
                            class="flex-1 bg-gray-400 hover:bg-gray-500 text-white px-6 py-2 rounded-lg font-semibold">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openJadwalPopup() {
        const popup = document.getElementById('jadwalPopup');
        const content = document.getElementById('pageContent');

        popup.classList.remove('hidden');
        popup.classList.add('flex');
        content.classList.add('blur-sm');
    }

    function closeJadwalPopup() {
        window.location.href = <?= json_encode($baseUrl); ?>;
    }

    function closeErrorPopup() {
        document.getElementById('popupError').classList.add('hidden');
    }

    function closeSuccessPopup() {
        document.getElementById('popupSuccess').classList.add('hidden');
    }


    document.addEventListener('DOMContentLoaded', function () {
        // kalau URL sudah bersih (tidak ada add/edit), pastikan overlay hilang total
        const url = new URL(window.location.href);
        const hasAdd = url.searchParams.get('add');
        const hasEdit = url.searchParams.get('edit');

        if (!hasAdd && !hasEdit) {
            const popup = document.getElementById('jadwalPopup');
            const content = document.getElementById('pageContent');

            if (popup) {
                popup.classList.add('hidden');
                popup.classList.remove('flex');
            }
            if (content) content.classList.remove('blur-sm');
        }
    });
</script>

<?php ob_end_flush(); ?>

</html>