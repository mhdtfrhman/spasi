<?php
ob_start();
session_start();
require_once __DIR__ . '/../../config.php';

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
$flashError   = $_SESSION['error'] ?? '';
$old          = $_SESSION['old'] ?? [];
$openAdd      = $_SESSION['open_add'] ?? false;

unset($_SESSION['error'], $_SESSION['success'], $_SESSION['old'], $_SESSION['open_add']);

// Proses Tambah Data
if (isset($_POST['tambah']) || isset($_POST['update'])) {
    $nisn          = post_str('nisn');
    $nama          = post_str('nama_siswa');
    $jenis_kelamin = post_str('jenis_kelamin'); // L / P
    $id_kelas      = (int)post_str('id_kelas');
    $id_jurusan    = (int)post_str('id_jurusan');
    $id_siswa      = post_int('id_siswa');

    // akun manual
    $username      = post_str('username');
    $passwordPlain = post_str('password');

    // validasi wajib
    if ($nisn === '' || $nama === '' || $jenis_kelamin === '' || $id_kelas <= 0 || $id_jurusan <= 0) {
        $_SESSION['error'] = 'Semua field wajib diisi';
        $_SESSION['old']   = $_POST;

        if ($id_siswa > 0) redirectSafe($_SERVER['PHP_SELF'] . '?edit=' . $id_siswa);
        $_SESSION['open_add'] = true;
        redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
    }

    if (!in_array($jenis_kelamin, ['L', 'P'], true)) {
        $_SESSION['error'] = 'Jenis kelamin harus L atau P';
        $_SESSION['old']   = $_POST;

        if ($id_siswa > 0) redirectSafe($_SERVER['PHP_SELF'] . '?edit=' . $id_siswa);
        $_SESSION['open_add'] = true;
        redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
    }

    if (!ctype_digit($nisn)) {
        $_SESSION['error'] = 'NISN harus angka';
        $_SESSION['old']   = $_POST;

        if ($id_siswa > 0) redirectSafe($_SERVER['PHP_SELF'] . '?edit=' . $id_siswa);
        $_SESSION['open_add'] = true;
        redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
    }

    if ($username === '') {
        $_SESSION['error'] = 'Username wajib diisi';
        $_SESSION['old']   = $_POST;

        if ($id_siswa > 0) redirectSafe($_SERVER['PHP_SELF'] . '?edit=' . $id_siswa);
        $_SESSION['open_add'] = true;
        redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
    }

    // saat tambah, password wajib
    if ($id_siswa <= 0 && $passwordPlain === '') {
        $_SESSION['error'] = 'Password wajib diisi untuk akun siswa';
        $_SESSION['old']   = $_POST;

        $_SESSION['open_add'] = true;
        redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
    }

    try {
        // UPDATE
        if ($id_siswa > 0) {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id_user FROM siswa WHERE id_siswa=? LIMIT 1");
            $stmt->execute([$id_siswa]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || empty($row['id_user'])) {
                throw new Exception("Data siswa tidak punya id_user.");
            }
            $id_user = (int)$row['id_user'];

            $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username=? AND id_user<>? LIMIT 1");
            $stmt->execute([$username, $id_user]);
            if ($stmt->fetch()) {
                throw new Exception("Username sudah digunakan akun lain.");
            }

            if ($passwordPlain !== '') {
                $hash = password_hash($passwordPlain, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET username=?, password=? WHERE id_user=?");
                $stmt->execute([$username, $hash, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username=? WHERE id_user=?");
                $stmt->execute([$username, $id_user]);
            }

            $sql = "UPDATE siswa
                    SET nisn=?, nama_siswa=?, jenis_kelamin=?, id_kelas=?, id_jurusan=?
                    WHERE id_siswa=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nisn, $nama, $jenis_kelamin, $id_kelas, $id_jurusan, $id_siswa]);

            $pdo->commit();
            $_SESSION['success'] = 'Data berhasil disimpan.';
            redirectSafe($_SERVER['PHP_SELF'] . '?page=datasiswa');

        }

        // TAMBAH
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE username=? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            throw new Exception("Username sudah digunakan. Gunakan username lain.");
        }

        $hash = password_hash($passwordPlain, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, 'siswa', 'aktif')");
        $stmt->execute([$username, $hash]);
        $id_user = (int)$pdo->lastInsertId();

        $sql = "INSERT INTO siswa (id_user, nisn, nama_siswa, jenis_kelamin, id_jurusan, id_kelas)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_user, $nisn, $nama, $jenis_kelamin, $id_jurusan, $id_kelas]);

        $pdo->commit();
        $_SESSION['success'] = 'Data berhasil disimpan.';
        redirectSafe($_SERVER['PHP_SELF'] . '?page=datasiswa'); 

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        $_SESSION['error'] = 'Data gagal disimpan: ' . $e->getMessage();
        $_SESSION['old']   = $_POST;

        if ($id_siswa > 0) {
            redirectSafe($_SERVER['PHP_SELF'] . '?edit=' . $id_siswa);
        } else {
            $_SESSION['open_add'] = true;
            redirectSafe($_SERVER['PHP_SELF'] . '?add=1');
        }
    }
}

// Hapus Data
if (isset($_GET['hapus'])) {
    $id = (int)($_GET['hapus'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM siswa WHERE id_siswa=?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Data berhasil dihapus.';
    }
    redirectSafe($_SERVER['PHP_SELF'] . '?page=datasiswa');
}

// Data Master
$data_kelas   = $pdo->query("SELECT * FROM kelas ORDER BY tingkat, nama_kelas")->fetchAll();
$data_jurusan = $pdo->query("SELECT * FROM jurusan ORDER BY nama_jurusan")->fetchAll();

// Filter Data Siswa
$kelas_filter = $_GET['kelas'] ?? '';

if ($kelas_filter !== '') {
    $sql = "SELECT s.*, k.tingkat, k.nama_kelas, j.nama_jurusan
            FROM siswa s
            JOIN kelas k ON s.id_kelas = k.id_kelas
            JOIN jurusan j ON s.id_jurusan = j.id_jurusan
            WHERE s.id_kelas = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$kelas_filter]);
} else {
    $sql = "SELECT s.*, k.tingkat, k.nama_kelas, j.nama_jurusan
            FROM siswa s
            JOIN kelas k ON s.id_kelas = k.id_kelas
            JOIN jurusan j ON s.id_jurusan = j.id_jurusan";
    $stmt = $pdo->query($sql);
}
$siswa_data = $stmt->fetchAll();

// Edit Data
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_siswa = (int)$_GET['edit'];
    if ($id_siswa > 0) {
        // Ambil data siswa berdasarkan id_siswa untuk menampilkan di form edit
        $sql = "SELECT s.*, u.username
                FROM siswa s
                LEFT JOIN users u ON u.id_user = s.id_user
                WHERE s.id_siswa = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_siswa]);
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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="png" href="../../assets/foto/Logo Spasi Bulat.png">
    <title>Data siswa - Halaman Admin</title>
    <link rel="stylesheet" href="../../src/output.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
    <style>
        .popup { display: none; }
        .popup.active { display: flex; }
    </style>
</head>
<body class="font-poppins">

<!-- POPUP SUCCESS -->
<div id="popupSuccess"
     class="<?= $flashSuccess ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50">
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
     class="<?= $flashError ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded-xl w-96 text-center shadow-lg">
        <h2 class="text-xl font-bold text-red-600 mb-3">Peringatan</h2>
        <p class="text-gray-700 mb-5"><?= htmlspecialchars($flashError); ?></p>
        <button type="button" onclick="closeErrorPopup()"
                class="bg-blue-600 hover:bg-blue-700 transition text-white px-6 py-2 rounded-lg">
            OK
        </button>
    </div>
</div>

<!-- KONTEN UTAMA (akan blur jika popup tambah/edit aktif) -->
<div id="pageContent" class="<?= $popupActive ? 'blur-sm' : ''; ?> transition">
    <div class="flex h-screen">
        <div class="flex-1 p-8 overflow-auto">
            <div class="bg-white rounded-lg shadow-lg p-6">

                <div class="flex justify-between items-center mb-6">
                    <div class="flex">
                        <i class="fi fi-sr-users-alt text-biru text-4xl"></i>
                        <h1 class="ml-5 text-3xl font-bold text-abu mb-8">Data Siswa</h1>
                    </div>
                    <div class="text-sm text-gray-600">SMK NEGERI 3 BENGKALIS</div>
                </div>

                <div class="flex justify-between items-center mb-6">
                    <div class="flex items-center space-x-2">
                        <select onchange="window.location.href='<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>?kelas=' + this.value"
                                class="border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Pilih Kelas</option>
                            <?php foreach ($data_kelas as $k): ?>
                                <option value="<?= (int)$k['id_kelas']; ?>"
                                    <?= ($kelas_filter == $k['id_kelas']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($k['nama_kelas']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="button" onclick="openSiswaPopup()"
                            class="bg-cyan-400 hover:bg-cyan-500 text-white px-6 py-2 rounded-lg font-semibold">
                        Tambah
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                        <tr class="bg-gray-700 text-white">
                            <th class="border border-gray-600 px-4 py-3 text-left">NO</th>
                            <th class="border border-gray-600 px-4 py-3 text-left">NISN</th>
                            <th class="border border-gray-600 px-4 py-3 text-left">Nama Siswa</th>
                            <th class="border border-gray-600 px-4 py-3 text-left">Kelas</th>
                            <th class="border border-gray-600 px-4 py-3 text-left">Jenis Kelamin</th>
                            <th class="border border-gray-600 px-4 py-3 text-left">Jurusan</th>
                            <th class="border border-gray-600 px-4 py-3 text-center">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php $no = 1; ?>
                        <?php if (!empty($siswa_data)): ?>
                            <?php foreach ($siswa_data as $siswa): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="border border-gray-300 px-4 py-3"><?= $no++; ?></td>
                                    <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($siswa['nisn']); ?></td>
                                    <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                                    <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($siswa['nama_kelas']); ?></td>
                                    <td class="border border-gray-300 px-4 py-3"><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                    <td class="border border-gray-300 px-4 py-3"><?= htmlspecialchars($siswa['nama_jurusan']); ?></td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">
                                        <a href="?page=datasiswa&edit=<?= (int)$siswa['id_siswa']; ?>"
                                            class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded text-sm inline-block mr-1">
                                            Edit
                                        </a>

                                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>?hapus=<?= (int)$siswa['id_siswa']; ?>"
                                           onclick="return confirm('Yakin ingin menghapus data ini?')"
                                           class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm inline-block">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="border border-gray-300 px-4 py-8 text-center text-gray-500">
                                    Tidak ada data siswa
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- POPUP FORM (Tambah/Edit) -->
<div id="siswaPopup"
     class="popup fixed inset-0 bg-black/50 items-center justify-center z-50 <?= $popupActive ? 'active' : ''; ?>">

    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4 shadow-lg">
        <h2 class="text-2xl font-bold mb-6 text-gray-800">
            <?= $edit_data ? 'Edit Data Siswa' : 'Tambah Data Siswa'; ?>
        </h2>

        <form method="POST" action="">
            <?php if ($edit_data): ?>
                <input type="hidden" name="id_siswa" value="<?= (int)$edit_data['id_siswa']; ?>">
            <?php endif; ?>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">NISN</label>
                <input type="text" name="nisn"
                       value="<?= htmlspecialchars(old_value($old, $edit_data, 'nisn')); ?>"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Nama Siswa</label>
                <input type="text" name="nama_siswa"
                       value="<?= htmlspecialchars(old_value($old, $edit_data, 'nama_siswa')); ?>"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Username</label>
                <input type="text" name="username"
                       value="<?= htmlspecialchars(old_value($old, $edit_data, 'username')); ?>"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Password</label>
                <input type="password" name="password"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="<?= $edit_data ? 'Kosongkan jika tidak ganti password' : 'Masukkan password' ?>">
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Jurusan</label>
                <select name="id_jurusan"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Pilih Jurusan</option>
                    <?php foreach ($data_jurusan as $jurusan): ?>
                        <option value="<?= (int)$jurusan['id_jurusan']; ?>"
                            <?= old_selected($old, $edit_data, 'id_jurusan', (string)$jurusan['id_jurusan']); ?>>
                            <?= htmlspecialchars($jurusan['nama_jurusan']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2">Kelas</label>
                <select name="id_kelas"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Pilih Kelas</option>
                    <?php foreach ($data_kelas as $k): ?>
                        <option value="<?= (int)$k['id_kelas']; ?>"
                            <?= old_selected($old, $edit_data, 'id_kelas', (string)$k['id_kelas']); ?>>
                            <?= htmlspecialchars($k['nama_kelas']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2">Jenis Kelamin</label>
                <select name="jenis_kelamin"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="L" <?= old_selected($old, $edit_data, 'jenis_kelamin', 'L'); ?>>Laki-laki</option>
                    <option value="P" <?= old_selected($old, $edit_data, 'jenis_kelamin', 'P'); ?>>Perempuan</option>
                </select>
            </div>

            <div class="flex space-x-3">
                <button type="submit" name="<?= $edit_data ? 'update' : 'tambah'; ?>"
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold">
                    <?= $edit_data ? 'Update' : 'Simpan'; ?>
                </button>

                <button type="button" onclick="closeSiswaPopup()"
                    class="flex-1 bg-gray-400 hover:bg-gray-500 text-white px-6 py-2 rounded-lg font-semibold">
                    <a href=""
                    Batal
                </button>

            </div>
        </form>
    </div>
</div>

<script>
    function openSiswaPopup() {
        document.getElementById('siswaPopup').classList.add('active');
        document.getElementById('pageContent').classList.add('blur-sm');
    }

    function closeSiswaPopup() {
        // bersihkan add/edit supaya popup tidak muncul lagi
        window.location.href = '<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>';
    }

    function closeErrorPopup() {
        document.getElementById('popupError').classList.add('hidden');
    }

    function closeSuccessPopup() {
        document.getElementById('popupSuccess').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Kalau URL sudah bersih (tidak ada add/edit), pastikan overlay hilang total
        const url = new URL(window.location.href);
        const hasAdd = url.searchParams.get('add');
        const hasEdit = url.searchParams.get('edit');

        if (!hasAdd && !hasEdit) {
            const popup = document.getElementById('siswaPopup');
            const content = document.getElementById('pageContent');

            if (popup) {
                popup.classList.remove('active');
                popup.classList.add('hidden');
            }
            if (content) content.classList.remove('blur-sm');
        }
    })
</script>

</body>
</html>
<?php ob_end_flush(); ?>
