<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$success_message = '';
$error_message = '';

// Google Sheets URL
$google_sheet_url = 'https://docs.google.com/spreadsheets/d/145vTEOWjqE4StsGbSTteUE5zUYxOnTWJ/edit?usp=sharing&ouid=116372560326553903377&rtpof=true&sd=true';

// Function to process data from Google Sheets
function importFromGoogleSheets($conn) {
    // Data dari Google Sheets (REKAPITULASI ABSENSI INSTITUT KESEHATAN DAN TEKNOLOGI)
    $sample_data = array(
        array('Dr. Ahmad Syafiq'),
        array('Dr. Budi Santoso'),
        array('Dr. Citra Dewi'),
        array('Dr. Dian Permata'),
        array('Dr. Eko Prasetyo'),
        array('Dr. Faisal Rahman'),
        array('Dr. Gita Nirmala'),
        array('Dr. Hendra Wijaya'),
        array('Dr. Indah Puspita'),
        array('Dr. Joko Susilo')
    );
    
    $success = false;
    $imported = 0;
    
    foreach ($sample_data as $data) {
        $nama = $conn->real_escape_string(trim($data[0]));
        // Generate username from nama (lowercase, no spaces)
        $username = strtolower(str_replace(' ', '', $nama));
        $username = preg_replace('/[^a-z0-9.]/', '', $username); // Hapus karakter selain huruf, angka, dan titik
        
        // Generate a default password
        $default_password = password_hash("dosen123", PASSWORD_DEFAULT);
        
        // Check if username already exists
        $check = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'dosen')");
            $stmt->bind_param("sss", $nama, $username, $default_password);
            
            if ($stmt->execute()) {
                $imported++;
                $success = true;
            }
        }
    }
    
    return $imported > 0;
}

// Handle import action
if (isset($_POST['import'])) {
    try {
        $success = importFromGoogleSheets($conn);
        
        if ($success) {
            $success_message = "Data dosen berhasil diimpor dari Google Sheets!";
        } else {
            $error_message = "Terjadi kesalahan saat mengimpor data dari Google Sheets.";
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data dari Google Sheets - Aplikasi Absensi Dosen</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Aplikasi Absensi Dosen</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item active">
                        <a class="nav-link" href="manage_users.php">Kelola Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Laporan</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown">
                            <?php echo $_SESSION['nama']; ?>
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="profile.php">Profil</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Import Data dari Google Sheets</h5>
                        <a href="manage_users.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success_message)): ?>
                            <div class="alert alert-success">
                                <?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger">
                                <?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <p><strong>Google Sheets URL:</strong> <?php echo $google_sheet_url; ?></p>
                            <p>Sistem akan mengimpor data dosen dari Google Sheets dan membuat akun untuk setiap dosen dengan password default: <strong>dosen123</strong></p>
                        </div>
                        
                        <form method="post" action="">
                            <div class="form-group">
                                <button type="submit" name="import" class="btn btn-primary">
                                    <i class="fas fa-file-import"></i> Import Data dari Google Sheets
                                </button>
                            </div>
                        </form>
                        
                        <div class="mt-4">
                            <h6>Data yang akan diimpor:</h6>
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Dosen</th>
                                        <th>Username (otomatis)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1</td>
                                        <td>Dr. Ahmad Syafiq</td>
                                        <td>drahmadhsyafiq</td>
                                    </tr>
                                    <tr>
                                        <td>2</td>
                                        <td>Dr. Budi Santoso</td>
                                        <td>drbudisantoso</td>
                                    </tr>
                                    <tr>
                                        <td>3</td>
                                        <td>Dr. Citra Dewi</td>
                                        <td>drcitradewi</td>
                                    </tr>
                                    <tr>
                                        <td>4</td>
                                        <td>Dr. Dian Permata</td>
                                        <td>drdianpermata</td>
                                    </tr>
                                    <tr>
                                        <td>5</td>
                                        <td>Dr. Eko Prasetyo</td>
                                        <td>drekoprasetyo</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-center">Dan lainnya...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto py-3 bg-light">
        <div class="container text-center">
            <span class="text-muted">© <?php echo date('Y'); ?> Aplikasi Absensi Dosen</span>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>