<?php
session_start();
// Hapus semua data session
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - SITARIS</title>
    
    <link rel="icon" href="../assets/img/logositaris.png" type="image/png">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* Menyesuaikan warna background agar transisinya halus */
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
    </style>
</head>
<body>

    <script>
        // Memunculkan SweetAlert saat halaman logout diakses
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Sampai Jumpa!',
                text: 'Anda telah berhasil keluar dari sistem SITARIS.',
                showConfirmButton: false,
                timer: 1500, // Notifikasi tampil selama 1,5 detik
                timerProgressBar: true
            }).then(() => {
                // Setelah 1,5 detik, Javascript yang akan mengarahkan user ke halaman login
                window.location.href = 'login.php'; // Sesuaikan jika path-nya beda (misal: '../login.php')
            });
        });
    </script>

</body>
</html>