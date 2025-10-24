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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if file was uploaded without errors
    if (isset($_FILES["file"]) && $_FILES["file"]["error"] == 0) {
        $allowed = array("csv" => "text/csv", "xlsx" => "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", "xls" => "application/vnd.ms-excel");
        $filename = $_FILES["file"]["name"];
        $filetype = $_FILES["file"]["type"];
        $filesize = $_FILES["file"]["size"];
        
        // Verify file extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) {
            $error_message = "Error: Format file tidak didukung. Silakan upload file CSV atau Excel.";
        }
        
        // Verify file size - 5MB maximum
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) {
            $error_message = "Error: Ukuran file terlalu besar. Maksimal 5MB.";
        }
        
        // Verify MIME type of the file
        if(in_array($filetype, $allowed)) {
            // Check if file exists before uploading it
            $target_dir = "uploads/";
            
            // Create directory if it doesn't exist
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . basename($filename);
            
            if(move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
                // Process the file
                if($ext == "csv") {
                    $success = processCSV($target_file, $conn);
                } else {
                    // For Excel files, we need PHPExcel library
                    // This is a simplified version, in production you'd use a library like PhpSpreadsheet
                    $success = processExcel($target_file, $conn);
                }
                
                if($success) {
                    $success_message = "Data dosen berhasil diimpor!";
                } else {
                    $error_message = "Terjadi kesalahan saat memproses file.";
                }
                
                // Delete the file after processing
                unlink($target_file);
            } else {
                $error_message = "Error: Terjadi kesalahan saat mengunggah file.";
            }
        } else {
            $error_message = "Error: Format file tidak didukung. Silakan upload file CSV atau Excel.";
        }
    } else {
        $error_message = "Error: " . $_FILES["file"]["error"];
    }
}

// Function to process CSV file
function processCSV($file, $conn) {
    $row = 1;
    $success = false;
    $imported = 0;
    
    if (($handle = fopen($file, "r")) !== FALSE) {
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            // Skip header row
            if ($row == 1) {
                $row++;
                continue;
            }
            
            // Check if we have enough columns
            if (count($data) >= 2) {
                $nama = $conn->real_escape_string(trim($data[0]));
                $username = $conn->real_escape_string(trim($data[1]));
                
                // Generate a default password (you might want to change this)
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
            $row++;
        }
        fclose($handle);
    }
    
    return $success;
}

// Function to process Excel file (simplified)
function processExcel($file, $conn) {
    // In a real application, you would use a library like PhpSpreadsheet
    // This is a simplified version that assumes the Excel file is in CSV format
    return processCSV($file, $conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data Dosen - Aplikasi Absensi Dosen</title>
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
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">Kelola Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Laporan</a>
                    </li>
                    <li class="nav-item active">
                        <a class="nav-link" href="import_data.php">Import Data</a>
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
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Import Data Dosen</h5>
                    </div>
                    <div class="card-body">
                        <?php if(!empty($success_message)): ?>
                            <div class="alert alert-success">
                                <?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($error_message)): ?>
                            <div class="alert alert-danger">
                                <?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="file">Pilih File (CSV, XLS, XLSX)</label>
                                <input type="file" class="form-control-file" id="file" name="file" required>
                                <small class="form-text text-muted">
                                    Format file: Kolom pertama untuk Nama, kolom kedua untuk Username
                                </small>
                            </div>
                            
                            <div class="alert alert-info">
                                <h6>Petunjuk:</h6>
                                <ol>
                                    <li>File harus dalam format CSV atau Excel</li>
                                    <li>Baris pertama adalah header (akan dilewati)</li>
                                    <li>Kolom pertama: Nama Dosen</li>
                                    <li>Kolom kedua: Username</li>
                                    <li>Password default: dosen123</li>
                                </ol>
                            </div>
                            
                            <div class="form-group text-right">
                                <a href="manage_users.php" class="btn btn-secondary">Kembali</a>
                                <button type="submit" class="btn btn-primary">Import</button>
                            </div>
                        </form>
                        
                        <div class="mt-4">
                            <h6>Template:</h6>
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Username</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Nama Dosen 1</td>
                                        <td>username1</td>
                                    </tr>
                                    <tr>
                                        <td>Nama Dosen 2</td>
                                        <td>username2</td>
                                    </tr>
                                </tbody>
                            </table>
                            <a href="template/template_import_dosen.csv" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-download"></i> Download Template CSV
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light mt-5 py-3">
        <div class="container text-center">
            <small>&copy; <?php echo date('Y'); ?> - Aplikasi Absensi Dosen</small>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>