<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Utama Guru - Spasi</title>
    <link rel="icon" type="png" href="../../../assets/foto/Logo Spasi Bulat.png">
    <link rel="stylesheet" href="../../output.css">
</head>

<body class="h-screen overflow-hidden font-poppins bg-gray-50">
    <div class="flex h-full">

        <!-- sidebar -->
        <aside class="w-64 fixed inset-y-0 left-0 bg-blue-700 text-white">
            <?php include 'sidebar.html'; ?>
        </aside>

        <!-- tampilan -->
        <div class="ml-64 flex flex-col h-full w-full">
            <!--main konten-->
            <main class="flex-1 overflow-y-auto p-5">
                <?php
                $page = $_GET['page'] ?? 'dashboard';

                switch ($page) {
                    case 'dashboard':
                        include 'pages/dashboard.php';
                        break;

                    case 'absen':
                        include 'pages/absen.php';
                        break;

                    case 'rekapabsensi':
                        include 'pages/rekapabsensi.php';
                        break;

                    default:
                        echo "<h1 class='text-red-500'>Halaman tidak ditemukan</h1>";
                }
                ?>
            </main>

        </div>
    </div>
</body>
</html>
