<?php
session_start();
require_once __DIR__ . '/config.php';

$error = ''; // Menyimpan pesan error jika ada

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cek apakah username dan password sudah diisi
    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi!";
    } else {
        // Query untuk mengambil user berdasarkan username dan status aktif
        $stmt = $pdo->prepare("SELECT id_user, username, password, role FROM users WHERE username = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Cek apakah user ditemukan dan password valid
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true); // Regenerasi ID session untuk keamanan

            // Menyimpan informasi user ke session
            $_SESSION['id_user'] = (int)$user['id_user'];
            $_SESSION['role']    = $user['role'];

            // Redirect berdasarkan role user
            if ($user['role'] === 'guru') {

                // Ambil id_guru
                $q = $pdo->prepare("SELECT id_guru FROM guru WHERE id_user=? LIMIT 1");
                $q->execute([$user['id_user']]);
                $_SESSION['id_guru'] = (int)$q->fetchColumn();

                header("Location: src/public/guru/index.php");
                exit;

            } elseif ($user['role'] === 'siswa') {

                // Ambil id_siswa
                $q = $pdo->prepare("SELECT id_siswa FROM siswa WHERE id_user=? LIMIT 1");
                $q->execute([$user['id_user']]);
                $_SESSION['id_siswa'] = (int)$q->fetchColumn();

                header("Location: src/public/siswa/index.php");
                exit;

            } else {
                $error = "Role tidak dikenali.";
            }

        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SPASI</title>
    <link rel="icon" href="assets/foto/Logo Spasi Bulat.png">
    <link rel="stylesheet" href="src/output.css">
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-solid-rounded/css/uicons-solid-rounded.css'>
</head>
<body class="font-poppins">

<!-- Navbar -->
<nav class="bg-black/10 backdrop-blur-sm py-3 w-full fixed top-0 left-0 z-50">
    <div class="flex px-28">
        <div class="flex items-center">
            <img class="h-9" src="assets/foto/Logo Spasi Bulat.png" alt="logo">
            <h1 class="font-bold text-white ml-5 text-xl">SPASI</h1>
        </div>

        <div class="flex bg-kuning items-center ml-auto rounded-2xl font-bold">
            <a href="index.php">
                <button class="px-6 py-1.5 text-biru">KEMBALI</button>
            </a>
        </div>
    </div>
</nav>

<section class="bg-linear-to-r from-biru via-[#69BFEB] to-white w-screen h-screen fixed">
    <div class="flex">

        <div class="h-screen">
            <h1 class="font-bold text-3xl text-white ml-[166px] mt-28">
                Mempermudah interaksi antara <br>Guru & Siswa.
            </h1>
            <img class="absolute bottom-0" src="assets/foto/guru dan Siswa.png" alt="">
        </div>

        <!-- LOGIN FORM -->
        <div class="ml-40 flex mt-28 mb-12">
            <div class="px-8 bg-[#C2E4F6] py-10 rounded-3xl w-[500px] hover:shadow-2xl hover:shadow-abu">

                <h1 class="text-center text-3xl font-bold text-abu">LOGIN</h1>

                <!-- FORM LOGIN -->
                <form method="POST" class="mt-12 ">

                    <label class="font-bold text-abu">Username</label>
                    <div class="flex">
                        <i class="fi fi-sr-id-card-clip-alt text-3xl mt-3 text-abu"></i>
                        <input
                            name="username"
                            required
                            class="ml-3 border-2 border-abu rounded-[10px] w-full h-[45px] mt-2 px-3"
                            type="text"
                            placeholder="Username">
                    </div>

                    <label class="font-bold text-abu mt-9 block">Password</label>
                    <div class="flex">
                        <i class="fi fi-sr-lock text-3xl mt-3 text-abu"></i>
                        <input
                            name="password"
                            required
                            class="ml-3 border-2 border-abu rounded-[10px] w-full h-[45px] mt-2 px-3"
                            type="password"
                            placeholder="Password">
                    </div>

                    <?php if (isset($error)) : ?>
                        <p class="text-red-500 mt-3"><?= $error ?></p>
                    <?php endif; ?>
                    <div class="w-full flex items-center justify-center"> 
                    <button type="submit"
                        class="bg-abu text-white mt-10 w-[300px] py-2 rounded-2xl font-bold text-xl">
                        MASUK
                    </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</section>

</body>
</html>
