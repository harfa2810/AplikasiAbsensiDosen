<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}

// Get user data
$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$role = $_SESSION['role'];

// Get current date
$today = date('Y-m-d');

// Check if attendance already recorded for today
$check_attendance = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND tanggal = ?");
$check_attendance->bind_param("is", $user_id, $today);
$check_attendance->execute();
$result = $check_attendance->get_result();
$attendance_today = $result->fetch_assoc();
$already_checked_in = ($result->num_rows > 0 && !empty($attendance_today['jam_masuk']));
$already_checked_out = ($result->num_rows > 0 && !empty($attendance_today['jam_keluar']));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Aplikasi Absensi Dosen</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                Aplikasi Absensi Dosen
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <?php if ($role == 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">Kelola Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">Laporan</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown">
                            <?php echo $nama; ?>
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
        <?php
        if (isset($_GET['status']) && isset($_GET['message'])) {
            $status = $_GET['status'];
            $message = $_GET['message'];
            $alert_class = ($status == 'success') ? 'alert-success' : 'alert-danger';
            echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
            echo $message;
            echo '<button type="button" class="close" data-dismiss="alert" aria-label="Close">';
            echo '<span aria-hidden="true">&times;</span>';
            echo '</button>';
            echo '</div>';
        }
        ?>
        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Selamat Datang, <?php echo $nama; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6>Tanggal: <?php echo date('d F Y'); ?></h6>
                                    <h6>Waktu: <span id="clock"></span></h6>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-center">
                                    <?php if (!$already_checked_in && !$already_checked_out): ?>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <form action="attendance_process.php" method="post">
                                                <input type="hidden" name="action" value="checkin">
                                                <input type="hidden" name="latitude" id="checkin_latitude">
                                                <input type="hidden" name="longitude" id="checkin_longitude">
                                                <div class="form-group text-left">
                                                    <label for="checkin_activity" class="mb-1">Pilih opsi saat Absen Masuk</label>
                                                    <select class="form-control" id="checkin_activity" name="activity" required>
                                                        <option value="">-- Pilih Opsi --</option>
                                                        <option value="Izin Belajar">Izin Belajar</option>
                                                        <option value="Bimbingan Praktek">Bimbingan Praktek</option>
                                                        <option value="Tugas Luar">Tugas Luar</option>
                                                        <option value="Tugas Belajar">Tugas Belajar</option>
                                                    </select>
                                                </div>
                                                <button type="submit" class="btn btn-success btn-lg btn-block mb-2">
                                                    <i class="fas fa-sign-in-alt"></i> Absen Masuk
                                                </button>
                                            </form>
                                        </div>
                                        <div class="col-md-6">
                                            <button type="button" class="btn btn-warning btn-lg btn-block mb-2" data-toggle="modal" data-target="#absenceModal">
                                                <i class="fas fa-calendar-times"></i> Ajukan Ketidakhadiran
                                            </button>
                                        </div>
                                    </div>
                                    <?php elseif (!$already_checked_out): ?>
                                    <form action="attendance_process.php" method="post">
                                        <input type="hidden" name="action" value="checkout">
                                        <input type="hidden" name="latitude" id="checkout_latitude">
                                        <input type="hidden" name="longitude" id="checkout_longitude">
                                        <button type="submit" class="btn btn-danger btn-lg">
                                            <i class="fas fa-sign-out-alt"></i> Absen Pulang
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <div class="alert alert-success">
                                        <h5>Anda sudah melakukan absensi hari ini</h5>
                                        <p>Masuk: <?php echo date('H:i:s', strtotime($attendance_today['jam_masuk'])); ?></p>
                                        <p>Pulang: <?php echo date('H:i:s', strtotime($attendance_today['jam_keluar'])); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Attendance -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Riwayat Absensi Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Pulang</th>
                                        <th>Status</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get recent attendance records
                                    $stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? ORDER BY tanggal DESC LIMIT 10");
                                    $stmt->bind_param("i", $user_id);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . date('d-m-Y', strtotime($row['tanggal'])) . "</td>";
                                            echo "<td>" . ($row['jam_masuk'] ? date('H:i:s', strtotime($row['jam_masuk'])) : '-') . "</td>";
                                            echo "<td>" . ($row['jam_keluar'] ? date('H:i:s', strtotime($row['jam_keluar'])) : '-') . "</td>";
                                            echo "<td>" . ucfirst($row['status']) . "</td>";
                                            echo "<td>" . $row['keterangan'] . "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='5' class='text-center'>Belum ada data absensi</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabel Ketidakhadiran -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Daftar Ketidakhadiran</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jenis Ketidakhadiran</th>
                                        <th>Keterangan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get absence records
                                    $absence_stmt = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND status = 'absent' ORDER BY tanggal DESC LIMIT 10");
                                    $absence_stmt->bind_param("i", $user_id);
                                    $absence_stmt->execute();
                                    $absence_result = $absence_stmt->get_result();
                                    
                                    if ($absence_result->num_rows > 0) {
                                        while ($absence_row = $absence_result->fetch_assoc()) {
                                            // Map absence type codes to full names
                                            $absence_types = [
                                                'C' => 'Cuti',
                                                'S' => 'Sakit',
                                                'I' => 'Izin',
                                                'A' => 'Tanpa Pemberitahuan',
                                                'IB' => 'Izin Belajar',
                                                'KS' => 'Kelas Sore',
                                                'BP' => 'Bimbingan Praktek',
                                                'TL' => 'Tugas Luar',
                                                'TB' => 'Tugas Belajar',
                                                'IS' => 'Izin Sakit'
                                            ];
                                            
                                            $absence_type = isset($absence_types[$absence_row['absence_type']]) ? 
                                                $absence_types[$absence_row['absence_type']] : $absence_row['absence_type'];
                                            
                                            echo "<tr>";
                                            echo "<td>" . date('d-m-Y', strtotime($absence_row['tanggal'])) . "</td>";
                                            echo "<td>" . $absence_type . "</td>";
                                            echo "<td>" . $absence_row['keterangan'] . "</td>";
                                            echo "<td><span class='badge badge-warning'>Ketidakhadiran</span></td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='4' class='text-center'>Belum ada data ketidakhadiran</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Absence Modal -->
    <div class="modal fade" id="absenceModal" tabindex="-1" role="dialog" aria-labelledby="absenceModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="absenceModalLabel">Ajukan Ketidakhadiran</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="attendance_process.php" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="absence">
                        <input type="hidden" name="latitude" id="latitude">
                        <input type="hidden" name="longitude" id="longitude">
                        
                        <div class="form-group">
                            <label for="absence_type">Jenis Ketidakhadiran</label>
                            <select class="form-control" id="absence_type" name="absence_type" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="C">Cuti</option>
                                <option value="S">Sakit</option>
                                <option value="I">Izin</option>
                                <option value="A">Tanpa Pemberitahuan</option>
                                <option value="IB">Izin Belajar</option>
                                <option value="KS">Kelas Sore</option>
                                <option value="BP">Bimbingan Praktek</option>
                                <option value="TL">Tugas Luar</option>
                                <option value="TB">Tugas Belajar</option>
                                <option value="IS">Izin Sakit</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="absence_date">Tanggal</label>
                            <input type="date" class="form-control" id="absence_date" name="absence_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="absence_reason">Keterangan</label>
                            <textarea class="form-control" id="absence_reason" name="absence_reason" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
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
    <script>
        // Live clock
        function updateClock() {
            var now = new Date();
            var hours = now.getHours();
            var minutes = now.getMinutes();
            var seconds = now.getSeconds();
            
            // Add leading zeros
            hours = (hours < 10) ? "0" + hours : hours;
            minutes = (minutes < 10) ? "0" + minutes : minutes;
            seconds = (seconds < 10) ? "0" + seconds : seconds;
            
            // Display the time
            document.getElementById('clock').innerHTML = hours + ":" + minutes + ":" + seconds;
            
            // Update every second
            setTimeout(updateClock, 1000);
        }
        
        // Start the clock when the page loads
        window.onload = function() {
            updateClock();
            getLocation(); // Call getLocation when the page loads
        };

        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(showPosition, showError);
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }

        function showPosition(position) {
            document.getElementById("latitude").value = position.coords.latitude;
            document.getElementById("longitude").value = position.coords.longitude;
            // Also set for checkin/checkout forms
            var checkinLatitude = document.getElementById("checkin_latitude");
            var checkinLongitude = document.getElementById("checkin_longitude");
            var checkoutLatitude = document.getElementById("checkout_latitude");
            var checkoutLongitude = document.getElementById("checkout_longitude");

            if (checkinLatitude) checkinLatitude.value = position.coords.latitude;
            if (checkinLongitude) checkinLongitude.value = position.coords.longitude;
            if (checkoutLatitude) checkoutLatitude.value = position.coords.latitude;
            if (checkoutLongitude) checkoutLongitude.value = position.coords.longitude;
        }

        function showError(error) {
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    alert("Pengguna menolak permintaan Geolocation. Mohon izinkan akses lokasi di browser Anda.");
                    break;
                case error.POSITION_UNAVAILABLE:
                    alert("Informasi lokasi tidak tersedia.");
                    break;
                case error.TIMEOUT:
                    alert("Permintaan untuk mendapatkan lokasi pengguna melebihi batas waktu.");
                    break;
                case error.UNKNOWN_ERROR:
                    alert("Terjadi kesalahan yang tidak diketahui saat mendapatkan lokasi.");
                    break;
            }
            // Clear latitude and longitude fields if location cannot be obtained
            var ids = ['checkin_latitude','checkin_longitude','checkout_latitude','checkout_longitude','latitude','longitude'];
            ids.forEach(function(id){
                var el = document.getElementById(id);
                if (el) el.value = '';
            });
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(showPosition, showError);
        } else {
            alert("Geolocation tidak didukung oleh browser ini.");
        }
    </script>
</body>
</html>