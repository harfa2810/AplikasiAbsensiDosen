<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Get filter parameters
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';

// Prepare date for filtering
$filter_date = $year . '-' . $month . '-%';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - Aplikasi Absensi Dosen</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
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
                    <li class="nav-item active">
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
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Laporan Absensi Dosen</h5>
                    </div>
                    <div class="card-body">
                        <form method="get" action="reports.php" class="mb-4">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="month">Bulan</label>
                                        <select class="form-control" id="month" name="month">
                                            <?php
                                            for ($i = 1; $i <= 12; $i++) {
                                                $selected = ($i == $month) ? 'selected' : '';
                                                echo "<option value='" . sprintf("%02d", $i) . "' $selected>" . date('F', mktime(0, 0, 0, $i, 1)) . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="year">Tahun</label>
                                        <select class="form-control" id="year" name="year">
                                            <?php
                                            $current_year = date('Y');
                                            for ($i = $current_year - 2; $i <= $current_year; $i++) {
                                                $selected = ($i == $year) ? 'selected' : '';
                                                echo "<option value='$i' $selected>$i</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="user_id">Dosen</label>
                                        <select class="form-control" id="user_id" name="user_id">
                                            <option value="">Semua Dosen</option>
                                            <?php
                                            $stmt = $conn->prepare("SELECT id, nama FROM users WHERE role = 'dosen' ORDER BY nama");
                                            $stmt->execute();
                                            $result = $stmt->get_result();
                                            
                                            while ($row = $result->fetch_assoc()) {
                                                $selected = ($row['id'] == $user_id) ? 'selected' : '';
                                                echo "<option value='" . $row['id'] . "' $selected>" . $row['nama'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                </div>
                                <div class="col-md-6 text-right">
                                    <a href="export_report.php?month=<?php echo $month; ?>&year=<?php echo $year; ?>&user_id=<?php echo $user_id; ?>" class="btn btn-success">
                                        <i class="fas fa-file-excel"></i> Export ke Excel
                                    </a>
                                </div>
                            </div>
                        </form>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Dosen</th>
                                        <th>Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Keluar</th>
                                        <th>Status</th>
                                        <th>Keterangan</th>
                                        <th>Lokasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Build query based on filters
                                    $query = "SELECT a.*, u.nama 
                                              FROM attendance a 
                                              JOIN users u ON a.user_id = u.id 
                                              WHERE tanggal LIKE ? ";
                                    
                                    if (!empty($user_id)) {
                                        $query .= "AND user_id = ? ";
                                    }
                                    
                                    $query .= "ORDER BY tanggal DESC, u.nama ASC";
                                    
                                    $stmt = $conn->prepare($query);
                                    
                                    if (!empty($user_id)) {
                                        $stmt->bind_param("si", $filter_date, $user_id);
                                    } else {
                                        $stmt->bind_param("s", $filter_date);
                                    }
                                    
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    if ($result->num_rows > 0) {
                                        $no = 1;
                                        while ($row = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . $no++ . "</td>";
                                            echo "<td>" . $row['nama'] . "</td>";
                                            echo "<td>" . date('d-m-Y', strtotime($row['tanggal'])) . "</td>";
                                            echo "<td>" . ($row['jam_masuk'] ? date('H:i:s', strtotime($row['jam_masuk'])) : '-') . "</td>";
                                            echo "<td>" . ($row['jam_keluar'] ? date('H:i:s', strtotime($row['jam_keluar'])) : '-') . "</td>";
                                            echo "<td>" . ucfirst($row['status']) . "</td>";
                                            echo "<td>" . $row['keterangan'] . "</td>";
                                            echo "<td>";
                                            if (!empty($row['latitude']) && !empty($row['longitude'])) {
                                                echo "<button type=\"button\" class=\"btn btn-info btn-sm view-map-btn\" data-latitude=\"" . $row['latitude'] . "\" data-longitude=\"" . $row['longitude'] . "\" data-toggle=\"modal\" data-target=\"#locationModal\"><i class=\"fas fa-map-marker-alt\"></i> Lihat Peta</button>";
                                            } else {
                                                echo "N/A";
                                            }
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='8' class='text-center'>Tidak ada data absensi</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Location Modal -->
        <div class="modal fade" id="locationModal" tabindex="-1" role="dialog" aria-labelledby="locationModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="locationModalLabel">Lokasi Absensi</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="mapid" style="height: 400px;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Section -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Ringkasan Absensi</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            // Get summary data
                            $summary_query = "SELECT 
                                u.nama,
                                COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
                                COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
                                COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
                                COUNT(CASE WHEN a.status = 'cuti' THEN 1 END) as cuti,
                                COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha
                            FROM users u
                            LEFT JOIN attendance a ON u.id = a.user_id AND a.tanggal LIKE ?
                            WHERE u.role = 'dosen' ";
                            
                            if (!empty($user_id)) {
                                $summary_query .= "AND u.id = ? ";
                            }
                            
                            $summary_query .= "GROUP BY u.id, u.nama ORDER BY u.nama";
                            
                            $stmt = $conn->prepare($summary_query);
                            
                            if (!empty($user_id)) {
                                $stmt->bind_param("si", $filter_date, $user_id);
                            } else {
                                $stmt->bind_param("s", $filter_date);
                            }
                            
                            $stmt->execute();
                            $summary_result = $stmt->get_result();
                            
                            if ($summary_result->num_rows > 0) {
                                echo '<div class="table-responsive">';
                                echo '<table class="table table-bordered">';
                                echo '<thead class="thead-light">';
                                echo '<tr>';
                                echo '<th>Nama Dosen</th>';
                                echo '<th>Hadir</th>';
                                echo '<th>Izin</th>';
                                echo '<th>Sakit</th>';
                                echo '<th>Cuti</th>';
                                echo '<th>Alpha</th>';
                                echo '</tr>';
                                echo '</thead>';
                                echo '<tbody>';
                                
                                while ($row = $summary_result->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td>' . $row['nama'] . '</td>';
                                    echo '<td>' . $row['hadir'] . '</td>';
                                    echo '<td>' . $row['izin'] . '</td>';
                                    echo '<td>' . $row['sakit'] . '</td>';
                                    echo '<td>' . $row['cuti'] . '</td>';
                                    echo '<td>' . $row['alpha'] . '</td>';
                                    echo '</tr>';
                                }
                                
                                echo '</tbody>';
                                echo '</table>';
                                echo '</div>';
                            } else {
                                echo '<div class="alert alert-info">Tidak ada data ringkasan untuk ditampilkan</div>';
                            }
                            ?>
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
    <script>
        var map = null;

        $('#locationModal').on('shown.bs.modal', function (e) {
            var button = $(e.relatedTarget); // Button that triggered the modal
            var latitude = button.data('latitude');
            var longitude = button.data('longitude');

            if (map !== null) {
                map.remove();
            }

            map = L.map('mapid').setView([latitude, longitude], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            L.marker([latitude, longitude]).addTo(map)
                .bindPopup('Lokasi Absensi')
                .openPopup();
        });

        $('#locationModal').on('hidden.bs.modal', function (e) {
            if (map !== null) {
                map.remove();
                map = null;
            }
        });
    </script>
</body>
</html>