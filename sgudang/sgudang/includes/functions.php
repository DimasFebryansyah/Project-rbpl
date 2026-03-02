<?php
// includes/functions.php
require_once dirname(__DIR__) . '/config/database.php';

// ==================== FUNGSI DASAR ====================

function getConnection() {
    $db = new Database();
    return $db->getConnection();
}

function waktuLalu($datetime) {
    if (!$datetime) return 'Tidak diketahui';
    
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return $diff . ' detik lalu';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    return date('d M Y', $time);
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'badge-yellow',
        'approved' => 'badge-green',
        'rejected' => 'badge-red',
        'active' => 'badge-green',
        'draft' => 'badge-gray',
        'outdated' => 'badge-gray',
        'on_progress' => 'badge-blue',
        'completed' => 'badge-green',
        'cancelled' => 'badge-red',
        'on_the_way' => 'badge-blue',
        'delivered' => 'badge-green',
        'processed' => 'badge-blue',
        'waiting' => 'badge-yellow'
    ];
    
    return $badges[$status] ?? 'badge-gray';
}

// ==================== FUNGSI GENERATE NOMOR ====================

function generateNoWO() {
    $conn = getConnection();
    $tahun = date('Y');
    $bulan = date('m');
    
    $query = "SELECT COUNT(*) as total FROM work_order WHERE no_wo LIKE 'WO-$tahun$bulan%'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $no_urut = str_pad($result['total'] + 1, 4, '0', STR_PAD_LEFT);
    return "WO-$tahun$bulan-$no_urut";
}

function generateNoLaporanQC() {
    $conn = getConnection();
    $tahun = date('Y');
    $bulan = date('m');
    
    $query = "SELECT COUNT(*) as total FROM laporan_qc WHERE no_laporan LIKE 'LAP$tahun$bulan%'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $no_urut = str_pad($result['total'] + 1, 3, '0', STR_PAD_LEFT);
    return "LAP$tahun$bulan$no_urut";
}

function generateNoDO() {
    $conn = getConnection();
    $tahun = date('Y');
    $bulan = date('m');
    
    $query = "SELECT COUNT(*) as total FROM laporan_distribusi WHERE no_do LIKE 'DO-$tahun$bulan%'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $no_urut = str_pad($result['total'] + 1, 4, '0', STR_PAD_LEFT);
    return "DO-$tahun$bulan-$no_urut";
}

// ==================== FUNGSI BAHAN BAKU & STOK ====================

function getStokBahanBaku() {
    $conn = getConnection();
    
    $query = "SELECT * FROM bahan_baku ORDER BY 
              CASE 
                WHEN stok <= stok_minimum THEN 0 
                ELSE 1 
              END, 
              stok ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStokBahanById($id) {
    $conn = getConnection();
    
    $query = "SELECT * FROM bahan_baku WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getStokMenipis() {
    $conn = getConnection();
    
    $query = "SELECT * FROM bahan_baku WHERE stok <= stok_minimum ORDER BY stok ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalStok() {
    $conn = getConnection();
    
    $query = "SELECT SUM(stok) as total FROM bahan_baku";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total'] ?? 0;
}

function updateStokBahan($id, $jumlah, $tipe = 'tambah') {
    $conn = getConnection();
    
    if ($tipe == 'tambah') {
        $query = "UPDATE bahan_baku SET stok = stok + :jumlah WHERE id = :id";
    } else {
        $query = "UPDATE bahan_baku SET stok = stok - :jumlah WHERE id = :id";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':jumlah', $jumlah);
    
    return $stmt->execute();
}

function getStokMasukTerbaru($limit = 5) {
    $conn = getConnection();
    
    $query = "SELECT sm.*, b.nama_bahan, b.satuan 
              FROM stok_masuk sm
              JOIN bahan_baku b ON sm.bahan_id = b.id
              ORDER BY sm.tanggal_masuk DESC
              LIMIT " . intval($limit);
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function tambahStokMasuk($bahan_id, $jumlah, $tanggal_masuk, $tanggal_expired, $keterangan, $user_id) {
    $conn = getConnection();
    
    try {
        $conn->beginTransaction();
        
        // Insert ke stok_masuk
        $query = "INSERT INTO stok_masuk (bahan_id, jumlah, tanggal_masuk, tanggal_expired, keterangan, user_id)
                  VALUES (:bahan_id, :jumlah, :tanggal_masuk, :tanggal_expired, :keterangan, :user_id)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':bahan_id', $bahan_id);
        $stmt->bindParam(':jumlah', $jumlah);
        $stmt->bindParam(':tanggal_masuk', $tanggal_masuk);
        $stmt->bindParam(':tanggal_expired', $tanggal_expired);
        $stmt->bindParam(':keterangan', $keterangan);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        // Update stok bahan baku
        $query = "UPDATE bahan_baku SET stok = stok + :jumlah WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':jumlah', $jumlah);
        $stmt->bindParam(':id', $bahan_id);
        $stmt->execute();
        
        $conn->commit();
        return true;
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Error tambahStokMasuk: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI KOMPOSISI ====================

function getKomposisiAktif() {
    $conn = getConnection();
    
    $query = "SELECT * FROM komposisi WHERE status = 'active' ORDER BY nama_produk";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getKomposisiById($id) {
    $conn = getConnection();
    
    $query = "SELECT * FROM komposisi WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getKomposisiDetail($id) {
    $conn = getConnection();
    
    try {
        // Ambil data komposisi
        $query = "SELECT k.*, u.nama_lengkap as pembuat 
                  FROM komposisi k
                  LEFT JOIN users u ON k.created_by = u.id
                  WHERE k.id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $komposisi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$komposisi) {
            return null;
        }
        
        // Ambil detail bahan baku
        $query = "SELECT dk.*, b.nama_bahan, b.kode_bahan, b.stok, b.satuan, b.harga_per_kg
                  FROM detail_komposisi dk
                  JOIN bahan_baku b ON dk.bahan_id = b.id
                  WHERE dk.komposisi_id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $bahan = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'komposisi' => $komposisi,
            'bahan' => $bahan,
            'batch_size' => $komposisi['batch_size']
        ];
    } catch (PDOException $e) {
        error_log("Error getKomposisiDetail: " . $e->getMessage());
        return null;
    }
}

function getDetailKomposisi($komposisi_id) {
    $conn = getConnection();
    
    $query = "SELECT dk.*, b.nama_bahan, b.kode_bahan, b.harga_per_kg, b.satuan
              FROM detail_komposisi dk
              JOIN bahan_baku b ON dk.bahan_id = b.id
              WHERE dk.komposisi_id = :komposisi_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':komposisi_id', $komposisi_id);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalFormulaAktif() {
    $conn = getConnection();
    
    $query = "SELECT COUNT(*) as total FROM komposisi WHERE status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total'] ?? 0;
}

function hitungHPP($komposisi_id) {
    $details = getDetailKomposisi($komposisi_id);
    $total_harga = 0;
    
    foreach ($details as $detail) {
        $harga_per_gram = $detail['harga_per_kg'] / 1000;
        $total_harga += $harga_per_gram * $detail['berat_gram'];
    }
    
    return $total_harga;
}

function buatKomposisiBaru($data) {
    $conn = getConnection();
    
    try {
        $query = "INSERT INTO komposisi (kode_formula, nama_produk, deskripsi, batch_size, status, created_by)
                  VALUES (:kode_formula, :nama_produk, :deskripsi, :batch_size, :status, :created_by)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':kode_formula', $data['kode_formula']);
        $stmt->bindParam(':nama_produk', $data['nama_produk']);
        $stmt->bindParam(':deskripsi', $data['deskripsi']);
        $stmt->bindParam(':batch_size', $data['batch_size']);
        $stmt->bindParam(':status', $data['status']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error buatKomposisiBaru: " . $e->getMessage());
        return false;
    }
}

function tambahDetailKomposisi($komposisi_id, $bahan_id, $persentase, $berat_gram) {
    $conn = getConnection();
    
    try {
        $query = "INSERT INTO detail_komposisi (komposisi_id, bahan_id, persentase, berat_gram)
                  VALUES (:komposisi_id, :bahan_id, :persentase, :berat_gram)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':komposisi_id', $komposisi_id);
        $stmt->bindParam(':bahan_id', $bahan_id);
        $stmt->bindParam(':persentase', $persentase);
        $stmt->bindParam(':berat_gram', $berat_gram);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error tambahDetailKomposisi: " . $e->getMessage());
        return false;
    }
}

function getSemuaKomposisi($filter = null) {
    $conn = getConnection();
    
    $query = "SELECT k.*, u.nama_lengkap as pembuat,
              (SELECT COUNT(*) FROM detail_komposisi WHERE komposisi_id = k.id) as jumlah_bahan
              FROM komposisi k
              LEFT JOIN users u ON k.created_by = u.id";
    
    if ($filter == 'active') {
        $query .= " WHERE k.status = 'active'";
    } elseif ($filter == 'draft') {
        $query .= " WHERE k.status = 'draft'";
    } elseif ($filter == 'outdated') {
        $query .= " WHERE k.status = 'outdated'";
    }
    
    $query .= " ORDER BY k.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateStatusKomposisi($id, $status) {
    $conn = getConnection();
    
    $query = "UPDATE komposisi SET status = :status WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function hapusKomposisi($id) {
    $conn = getConnection();
    
    try {
        $conn->beginTransaction();
        
        // Hapus detail komposisi dulu
        $query = "DELETE FROM detail_komposisi WHERE komposisi_id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        // Hapus komposisi
        $query = "DELETE FROM komposisi WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $conn->commit();
        return true;
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Error hapusKomposisi: " . $e->getMessage());
        return false;
    }
}

function duplikatKomposisi($id, $created_by) {
    $conn = getConnection();
    
    try {
        $conn->beginTransaction();
        
        // Ambil komposisi asli
        $query = "SELECT * FROM komposisi WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $asli = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$asli) {
            return false;
        }
        
        // Buat komposisi baru
        $kode_baru = $asli['kode_formula'] . '-COPY';
        $nama_baru = $asli['nama_produk'] . ' (Copy)';
        
        $query = "INSERT INTO komposisi (kode_formula, nama_produk, deskripsi, batch_size, status, created_by)
                  VALUES (:kode_formula, :nama_produk, :deskripsi, :batch_size, 'draft', :created_by)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':kode_formula', $kode_baru);
        $stmt->bindParam(':nama_produk', $nama_baru);
        $stmt->bindParam(':deskripsi', $asli['deskripsi']);
        $stmt->bindParam(':batch_size', $asli['batch_size']);
        $stmt->bindParam(':created_by', $created_by);
        $stmt->execute();
        
        $komposisi_baru = $conn->lastInsertId();
        
        // Duplikat detail komposisi
        $query = "SELECT * FROM detail_komposisi WHERE komposisi_id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($details as $detail) {
            $query = "INSERT INTO detail_komposisi (komposisi_id, bahan_id, persentase, berat_gram)
                      VALUES (:komposisi_id, :bahan_id, :persentase, :berat_gram)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':komposisi_id', $komposisi_baru);
            $stmt->bindParam(':bahan_id', $detail['bahan_id']);
            $stmt->bindParam(':persentase', $detail['persentase']);
            $stmt->bindParam(':berat_gram', $detail['berat_gram']);
            $stmt->execute();
        }
        
        $conn->commit();
        return $komposisi_baru;
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Error duplikatKomposisi: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI RIWAYAT UJI ====================

function getRiwayatUji($limit = null) {
    // Ini adalah dummy data untuk demo
    // Di implementasi sebenarnya, data akan diambil dari database
    
    $riwayat = [
        [
            ['02-02-2025','SC-P-V','Mentega','Viskositas/PH','pH: 7.2, visc: 200 cps','Pass','badge-green'],
            ['03-02-2025','SC-P-V','Susu','Mikrobiologi','pH: 5.2, visc: 50 cps, coliform: negative','Failed','badge-red'],
            ['05-02-2025','SC-P-V','Mentega','Organoleptik','Warna: normal, aroma: normal, tekstur: baik','Pass','badge-green'],
        ],
        [
            ['10-02-2025','SC-P-V','Tepung','Viskositas/PH','pH: 6.8, visc: 180 cps','Pass','badge-green'],
            ['12-02-2025','SC-P-V','Gula','Organoleptik','Warna putih, rasa manis normal, tidak menggumpal','Pass','badge-green'],
            ['15-02-2025','SC-P-V','Tepung','Mikrobiologi','Total plate count: 50 CFU/g','Pass','badge-green'],
        ],
        [
            ['20-02-2025','SC-P-V','Coklat','Mikrobiologi','pH: 7.0, count: <100 CFU, yeast: negative','Pass','badge-green'],
            ['22-02-2025','SC-P-V','Mentega','Kimia','FFA: 0.8%, moisture: 15%, peroxide: 2 meq/kg','Failed','badge-red'],
            ['25-02-2025','SC-P-V','Coklat','Organoleptik','Warna coklat tua, aroma khas coklat','Pass','badge-green'],
        ],
        [
            ['01-03-2025','SC-P-V','Vanilla','Organoleptik','Aroma kuat, warna normal, tidak ada kotoran','Pass','badge-green'],
            ['03-03-2025','SC-P-V','Garam','Kimia','Kadar NaCl: 98.5%, yodium: 30 ppm','Pass','badge-green'],
            ['05-03-2025','SC-P-V','Vanilla','Mikrobiologi','Total plate count: <10 CFU/g','Pass','badge-green'],
        ],
        [
            ['08-03-2025','SC-P-V','Ragi','Mikrobiologi','Aktivitas: 95%, kontaminasi: negative','Pass','badge-green'],
            ['10-03-2025','SC-P-V','Minyak','Viskositas/PH','Viskositas: 120 cps, pH: 6.5','Failed','badge-red'],
            ['12-03-2025','SC-P-V','Ragi','Fisik','Warna cream, butiran halus','Pass','badge-green'],
        ],
    ];
    
    if ($limit) {
        return array_slice($riwayat, 0, $limit);
    }
    
    return $riwayat;
}

function getStatistikUji() {
    return [
        'total' => 156,
        'pass' => 144,
        'failed' => 12,
        'pass_rate' => 92,
        'bulan_ini' => 24,
        'parameter' => [
            'Organoleptik' => 45,
            'Mikrobiologi' => 30,
            'Viskositas/PH' => 15,
            'Kimia' => 10
        ]
    ];
}

function getTrenPengujian() {
    return [
        'Jan' => 18,
        'Feb' => 22,
        'Mar' => 25,
        'Apr' => 16,
        'Mei' => 20,
        'Jun' => 14
    ];
}

// ==================== FUNGSI WORK ORDER ====================

function getWorkOrders($status = null) {
    $conn = getConnection();
    
    $query = "SELECT wo.*, k.nama_produk, k.kode_formula 
              FROM work_order wo
              JOIN komposisi k ON wo.komposisi_id = k.id";
    
    if ($status) {
        $query .= " WHERE wo.status = :status";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':status', $status);
    } else {
        $stmt = $conn->prepare($query);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getWorkOrderById($id) {
    $conn = getConnection();
    
    $query = "SELECT wo.*, k.nama_produk, k.kode_formula, k.deskripsi as deskripsi_produk,
              k.batch_size
              FROM work_order wo
              JOIN komposisi k ON wo.komposisi_id = k.id
              WHERE wo.id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getWorkOrderDetail($id) {
    $conn = getConnection();
    
    try {
        $query = "SELECT wo.*, k.nama_produk, k.kode_formula, k.deskripsi as deskripsi_produk, k.batch_size,
                  u.nama_lengkap as pembuat
                  FROM work_order wo
                  JOIN komposisi k ON wo.komposisi_id = k.id
                  LEFT JOIN users u ON wo.created_by = u.id
                  WHERE wo.id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getWorkOrderDetail: " . $e->getMessage());
        return null;
    }
}

function getWorkOrderAktif() {
    $conn = getConnection();
    
    $query = "SELECT wo.*, k.nama_produk 
              FROM work_order wo
              JOIN komposisi k ON wo.komposisi_id = k.id
              WHERE wo.status = 'on_progress'
              ORDER BY wo.created_at DESC LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getTotalWorkOrderAktif() {
    $conn = getConnection();
    
    $query = "SELECT COUNT(*) as total FROM work_order WHERE status IN ('pending', 'on_progress')";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total'] ?? 0;
}

function getProgressWO($wo_id) {
    $conn = getConnection();
    
    try {
        // Total produksi
        $query = "SELECT COALESCE(SUM(good_qty), 0) as total FROM laporan_produksi WHERE wo_id = :wo_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':wo_id', $wo_id);
        $stmt->execute();
        $produksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Target produksi
        $query = "SELECT target_produksi FROM work_order WHERE id = :wo_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':wo_id', $wo_id);
        $stmt->execute();
        $wo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($wo && $wo['target_produksi'] > 0) {
            return min(100, round(($produksi['total'] / $wo['target_produksi']) * 100));
        }
        return 0;
    } catch (PDOException $e) {
        error_log("Error getProgressWO: " . $e->getMessage());
        return 0;
    }
}

function buatWorkOrder($data) {
    $conn = getConnection();
    
    try {
        $query = "INSERT INTO work_order (no_wo, komposisi_id, target_produksi, tanggal_mulai, deadline, jumlah_sdm, instruksi, created_by, status)
                  VALUES (:no_wo, :komposisi_id, :target_produksi, :tanggal_mulai, :deadline, :jumlah_sdm, :instruksi, :created_by, 'pending')";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':no_wo', $data['no_wo']);
        $stmt->bindParam(':komposisi_id', $data['komposisi_id']);
        $stmt->bindParam(':target_produksi', $data['target_produksi']);
        $stmt->bindParam(':tanggal_mulai', $data['tanggal_mulai']);
        $stmt->bindParam(':deadline', $data['deadline']);
        $stmt->bindParam(':jumlah_sdm', $data['jumlah_sdm']);
        $stmt->bindParam(':instruksi', $data['instruksi']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        return true;
    } catch (PDOException $e) {
        error_log("Error buatWorkOrder: " . $e->getMessage());
        return false;
    }
}

function updateStatusWO($wo_id, $status) {
    $conn = getConnection();
    
    try {
        $query = "UPDATE work_order SET status = :status";
        if ($status == 'completed') {
            $query .= ", tanggal_selesai = CURDATE()";
        }
        $query .= " WHERE id = :id";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $wo_id);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updateStatusWO: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI LAPORAN PRODUKSI ====================

function getLaporanProduksi() {
    $conn = getConnection();
    
    $query = "SELECT lp.*, wo.no_wo, k.nama_produk, u.nama_lengkap as operator
              FROM laporan_produksi lp
              JOIN work_order wo ON lp.wo_id = wo.id
              JOIN komposisi k ON wo.komposisi_id = k.id
              LEFT JOIN users u ON lp.created_by = u.id
              ORDER BY lp.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLaporanProduksiTerbaru($limit = 5) {
    $conn = getConnection();
    
    $query = "SELECT lp.*, wo.no_wo, k.nama_produk
              FROM laporan_produksi lp
              JOIN work_order wo ON lp.wo_id = wo.id
              JOIN komposisi k ON wo.komposisi_id = k.id
              ORDER BY lp.created_at DESC LIMIT " . intval($limit);
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatistikProduksiHariIni() {
    $conn = getConnection();
    
    $query = "SELECT 
                COALESCE(SUM(good_qty), 0) as total_good,
                COALESCE(SUM(reject_qty), 0) as total_reject
              FROM laporan_produksi 
              WHERE DATE(created_at) = CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'good' => $result['total_good'] ?? 0,
        'reject' => $result['total_reject'] ?? 0
    ];
}

function buatLaporanProduksi($data) {
    $conn = getConnection();
    
    try {
        $conn->beginTransaction();
        
        // Insert laporan produksi
        $query = "INSERT INTO laporan_produksi (wo_id, shift, operator_leader, good_qty, reject_qty, catatan, created_by)
                  VALUES (:wo_id, :shift, :operator_leader, :good_qty, :reject_qty, :catatan, :created_by)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':wo_id', $data['wo_id']);
        $stmt->bindParam(':shift', $data['shift']);
        $stmt->bindParam(':operator_leader', $data['operator_leader']);
        $stmt->bindParam(':good_qty', $data['good_qty']);
        $stmt->bindParam(':reject_qty', $data['reject_qty']);
        $stmt->bindParam(':catatan', $data['catatan']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        $laporan_id = $conn->lastInsertId();
        
        // Cek progress WO
        $progress = getProgressWO($data['wo_id']);
        if ($progress >= 100) {
            $query = "UPDATE work_order SET status = 'completed', tanggal_selesai = CURDATE() WHERE id = :wo_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':wo_id', $data['wo_id']);
            $stmt->execute();
        }
        
        $conn->commit();
        return $laporan_id;
        
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Error buatLaporanProduksi: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI LAPORAN QC ====================

function getLaporanQC() {
    $conn = getConnection();
    
    $query = "SELECT lq.*, u.nama_lengkap as pembuat,
              bb.nama_bahan as bahan_nama
              FROM laporan_qc lq
              LEFT JOIN users u ON lq.created_by = u.id
              LEFT JOIN bahan_baku bb ON lq.bahan_id = bb.id
              ORDER BY lq.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLaporanQCById($id) {
    $conn = getConnection();
    
    $query = "SELECT lq.*, u.nama_lengkap as pembuat,
              bb.nama_bahan as bahan_nama
              FROM laporan_qc lq
              LEFT JOIN users u ON lq.created_by = u.id
              LEFT JOIN bahan_baku bb ON lq.bahan_id = bb.id
              WHERE lq.id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getLaporanQCByKategori($kategori, $status = null) {
    $conn = getConnection();
    
    $query = "SELECT * FROM laporan_qc WHERE kategori = :kategori";
    if ($status) {
        $query .= " AND status = :status";
    }
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':kategori', $kategori);
    if ($status) {
        $stmt->bindParam(':status', $status);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLaporanQCTerbaru($limit = 5) {
    $conn = getConnection();
    
    $query = "SELECT * FROM laporan_qc 
              ORDER BY created_at DESC 
              LIMIT " . intval($limit);
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalLaporanHariIni() {
    $conn = getConnection();
    
    $query = "SELECT COUNT(*) as total FROM laporan_qc WHERE DATE(created_at) = CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total'] ?? 0;
}

function getTotalLaporanQC() {
    return getTotalLaporanHariIni();
}

function getStatistikReject() {
    $conn = getConnection();
    
    // Statistik reject bahan baku
    $query = "SELECT AVG(jumlah_reject) as avg_reject FROM laporan_qc 
              WHERE kategori = 'bahan_baku' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $bahan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Statistik reject produk
    $query = "SELECT AVG(jumlah_reject) as avg_reject FROM laporan_qc 
              WHERE kategori = 'produksi' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $produk = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'bahan' => ['persen' => $bahan['avg_reject'] ?? 1.8],
        'produk' => ['persen' => $produk['avg_reject'] ?? 1.2]
    ];
}

function buatLaporanQC($data) {
    $conn = getConnection();
    
    try {
        $conn->beginTransaction();
        
        // Insert laporan QC
        $query = "INSERT INTO laporan_qc (no_laporan, judul, kategori, bahan_id, wo_id, deskripsi, jumlah_reject, created_by, status)
                  VALUES (:no_laporan, :judul, :kategori, :bahan_id, :wo_id, :deskripsi, :jumlah_reject, :created_by, 'pending')";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':no_laporan', $data['no_laporan']);
        $stmt->bindParam(':judul', $data['judul']);
        $stmt->bindParam(':kategori', $data['kategori']);
        $stmt->bindParam(':bahan_id', $data['bahan_id']);
        $stmt->bindParam(':wo_id', $data['wo_id']);
        $stmt->bindParam(':deskripsi', $data['deskripsi']);
        $stmt->bindParam(':jumlah_reject', $data['jumlah_reject']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        $laporan_id = $conn->lastInsertId();
        
        // Jika kategori bahan baku dan ada reject, buat laporan reject
        if ($data['kategori'] == 'bahan_baku' && $data['jumlah_reject'] > 0 && $data['bahan_id']) {
            $query = "INSERT INTO laporan_reject (laporan_qc_id, bahan_id, jumlah, alasan, status)
                      VALUES (:laporan_qc_id, :bahan_id, :jumlah, :alasan, 'pending')";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':laporan_qc_id', $laporan_id);
            $stmt->bindParam(':bahan_id', $data['bahan_id']);
            $stmt->bindParam(':jumlah', $data['jumlah_reject']);
            $stmt->bindParam(':alasan', $data['deskripsi']);
            $stmt->execute();
        }
        
        $conn->commit();
        return $laporan_id;
        
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log("Error buatLaporanQC: " . $e->getMessage());
        return false;
    }
}

function updateStatusLaporanQC($id, $status) {
    $conn = getConnection();
    
    $query = "UPDATE laporan_qc SET status = :status WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

// ==================== FUNGSI LAPORAN REJECT ====================

function getLaporanReject($limit = null) {
    $conn = getConnection();
    
    $query = "SELECT lr.*, bb.nama_bahan, bb.satuan, lq.judul as judul_laporan
              FROM laporan_reject lr
              JOIN bahan_baku bb ON lr.bahan_id = bb.id
              JOIN laporan_qc lq ON lr.laporan_qc_id = lq.id
              ORDER BY lr.created_at DESC";
    
    if ($limit) {
        $query .= " LIMIT " . intval($limit);
    }
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLaporanRejectById($id) {
    $conn = getConnection();
    
    $query = "SELECT lr.*, bb.nama_bahan, bb.satuan, lq.judul as judul_laporan, lq.deskripsi as deskripsi_qc
              FROM laporan_reject lr
              JOIN bahan_baku bb ON lr.bahan_id = bb.id
              JOIN laporan_qc lq ON lr.laporan_qc_id = lq.id
              WHERE lr.id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function prosesLaporanReject($reject_id, $status = 'processed') {
    $conn = getConnection();
    
    $query = "UPDATE laporan_reject SET status = :status WHERE id = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $reject_id);
    
    return $stmt->execute();
}

// ==================== FUNGSI LAPORAN PACKAGING ====================

function getLaporanPackaging() {
    $conn = getConnection();
    
    $query = "SELECT lp.*, wo.no_wo, k.nama_produk
              FROM laporan_packaging lp
              JOIN work_order wo ON lp.wo_id = wo.id
              JOIN komposisi k ON wo.komposisi_id = k.id
              ORDER BY lp.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatistikPackagingHariIni() {
    $conn = getConnection();
    
    $query = "SELECT 
                COALESCE(SUM(good_qty), 0) as total_good,
                COALESCE(SUM(reject_qty), 0) as total_reject,
                COUNT(*) as total_laporan
              FROM laporan_packaging 
              WHERE DATE(created_at) = CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total = $result['total_good'] + $result['total_reject'];
    $reject_rate = $total > 0 ? round(($result['total_reject'] / $total) * 100, 1) : 0;
    
    return [
        'total_output' => $total,
        'total_good' => $result['total_good'],
        'total_reject' => $result['total_reject'],
        'reject_rate' => $reject_rate,
        'total_laporan' => $result['total_laporan'],
        'efisiensi' => 92,
        'pending' => 140
    ];
}

function getLinesProduksiAktif() {
    $conn = getConnection();
    
    $query = "SELECT wo.*, k.nama_produk 
              FROM work_order wo
              JOIN komposisi k ON wo.komposisi_id = k.id
              WHERE wo.status = 'on_progress'
              ORDER BY wo.created_at DESC
              LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $wo_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $lines = [];
    $line_names = ['Line A', 'Line B', 'Line C'];
    
    foreach ($wo_list as $i => $wo) {
        $progress = getProgressWO($wo['id']);
        $lines[] = [
            'nama_line' => $line_names[$i] ?? 'Line ' . chr(65 + $i),
            'produk' => $wo['nama_produk'],
            'batch' => $wo['no_wo'] . ' | Batch: ' . date('ymd', strtotime($wo['created_at'])),
            'progress' => $progress,
            'status' => 'Running'
        ];
    }
    
    // Jika tidak ada WO aktif, tampilkan dummy data
    if (empty($lines)) {
        $lines = [
            [
                'nama_line' => 'Line A',
                'produk' => 'Mie Lemonilo Aceh 45gr',
                'batch' => 'wr-2023-1 | Batch: B-8918',
                'progress' => 65,
                'status' => 'Running'
            ],
            [
                'nama_line' => 'Line B',
                'produk' => 'Mie Lemonilo Rendang 45gr',
                'batch' => 'wr-2023-1 | Batch: B-8918',
                'progress' => 45,
                'status' => 'Running'
            ],
            [
                'nama_line' => 'Line C',
                'produk' => 'Mie Lemonilo Geprek 45gr',
                'batch' => 'wr-2023-1 | Batch: B-8918',
                'progress' => 70,
                'status' => 'Running'
            ]
        ];
    }
    
    return $lines;
}

function buatLaporanPackaging($data) {
    $conn = getConnection();
    
    try {
        $query = "INSERT INTO laporan_packaging (wo_id, shift, operator_leader, good_qty, reject_qty, catatan, created_by)
                  VALUES (:wo_id, :shift, :operator_leader, :good_qty, :reject_qty, :catatan, :created_by)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':wo_id', $data['wo_id']);
        $stmt->bindParam(':shift', $data['shift']);
        $stmt->bindParam(':operator_leader', $data['operator_leader']);
        $stmt->bindParam(':good_qty', $data['good_qty']);
        $stmt->bindParam(':reject_qty', $data['reject_qty']);
        $stmt->bindParam(':catatan', $data['catatan']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error buatLaporanPackaging: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI LAPORAN DISTRIBUSI ====================

function getLaporanDistribusi() {
    $conn = getConnection();
    
    $query = "SELECT ld.*, wo.no_wo, k.nama_produk
              FROM laporan_distribusi ld
              JOIN work_order wo ON ld.wo_id = wo.id
              JOIN komposisi k ON wo.komposisi_id = k.id
              ORDER BY ld.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatistikDistribusiHariIni() {
    $conn = getConnection();
    
    $query = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as terkirim,
                SUM(CASE WHEN status = 'on_the_way' THEN 1 ELSE 0 END) as on_the_way,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
              FROM laporan_distribusi 
              WHERE DATE(created_at) = CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'total' => $result['total'] ?? 0,
        'terkirim' => $result['terkirim'] ?? 0,
        'on_the_way' => $result['on_the_way'] ?? 0,
        'pending' => $result['pending'] ?? 0
    ];
}

function getPengirimanBerjalan() {
    $conn = getConnection();
    
    $query = "SELECT ld.*, wo.no_wo, k.nama_produk
              FROM laporan_distribusi ld
              JOIN work_order wo ON ld.wo_id = wo.id
              JOIN komposisi k ON wo.komposisi_id = k.id
              WHERE ld.status IN ('pending', 'on_the_way')
              ORDER BY ld.estimasi_tiba ASC
              LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $pengiriman = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [];
    foreach ($pengiriman as $p) {
        $estimasi = $p['estimasi_tiba'] ? date('H.i', strtotime($p['estimasi_tiba'])) . ' WIB' : '-';
        $result[] = [
            'no_do' => $p['no_do'],
            'customer' => $p['customer'],
            'produk' => $p['nama_produk'],
            'armada' => $p['armada'],
            'progress' => rand(30, 90),
            'estimasi' => $estimasi,
            'status' => ucfirst(str_replace('_', ' ', $p['status']))
        ];
    }
    
    // Jika tidak ada pengiriman, tampilkan dummy data
    if (empty($result)) {
        $result = [
            [
                'no_do' => 'DO-2023-1',
                'customer' => 'Toko Maju Jaya',
                'produk' => 'Mie Lemonilo Aceh',
                'armada' => 'Truck Box B-9201',
                'progress' => 65,
                'estimasi' => '14.30 WIB',
                'status' => 'On The Way'
            ],
            [
                'no_do' => 'DO-2023-2',
                'customer' => 'Indomaret Pusat',
                'produk' => 'Mie Lemonilo Rendang',
                'armada' => 'Truck Box B-7820',
                'progress' => 45,
                'estimasi' => '15.00 WIB',
                'status' => 'On The Way'
            ],
            [
                'no_do' => 'DO-2023-3',
                'customer' => 'Alfamart Jakarta',
                'produk' => 'Mie Lemonilo Geprek',
                'armada' => 'Pick-up B-1234',
                'progress' => 80,
                'estimasi' => '16.00 WIB',
                'status' => 'On The Way'
            ]
        ];
    }
    
    return $result;
}

function buatLaporanDistribusi($data) {
    $conn = getConnection();
    
    try {
        $query = "INSERT INTO laporan_distribusi (no_do, wo_id, customer, alamat, supir, armada, estimasi_tiba, catatan, created_by, status)
                  VALUES (:no_do, :wo_id, :customer, :alamat, :supir, :armada, :estimasi_tiba, :catatan, :created_by, 'pending')";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':no_do', $data['no_do']);
        $stmt->bindParam(':wo_id', $data['wo_id']);
        $stmt->bindParam(':customer', $data['customer']);
        $stmt->bindParam(':alamat', $data['alamat']);
        $stmt->bindParam(':supir', $data['supir']);
        $stmt->bindParam(':armada', $data['armada']);
        $stmt->bindParam(':estimasi_tiba', $data['estimasi_tiba']);
        $stmt->bindParam(':catatan', $data['catatan']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->execute();
        
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error buatLaporanDistribusi: " . $e->getMessage());
        return false;
    }
}

function updateStatusDistribusi($id, $status) {
    $conn = getConnection();
    
    try {
        $query = "UPDATE laporan_distribusi SET status = :status WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Error updateStatusDistribusi: " . $e->getMessage());
        return false;
    }
}

// ==================== FUNGSI NOTIFIKASI ====================

function getNotifikasiTerbaru($limit = 5) {
    $conn = getConnection();
    $notifikasi = [];
    
    // Notifikasi dari laporan QC pending
    $query = "SELECT lq.* FROM laporan_qc lq 
              WHERE lq.status = 'pending' 
              ORDER BY lq.created_at DESC LIMIT " . intval($limit);
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $qc = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($qc as $q) {
        $notifikasi[] = [
            'id' => $q['id'],
            'tipe' => 'laporan',
            'judul' => $q['judul'],
            'deskripsi' => substr($q['deskripsi'], 0, 50) . '...',
            'waktu' => waktuLalu($q['created_at']),
            'divisi' => 'QC',
            'icon' => '🔍',
            'warna' => 'blue'
        ];
    }
    
    // Notifikasi dari stok menipis
    $stok = getStokMenipis();
    foreach ($stok as $s) {
        $notifikasi[] = [
            'id' => $s['id'],
            'tipe' => 'stok',
            'judul' => 'Stok ' . $s['nama_bahan'] . ' Menipis',
            'deskripsi' => 'Stok tersisa ' . $s['stok'] . ' ' . $s['satuan'],
            'waktu' => 'Sekarang',
            'divisi' => 'Gudang',
            'icon' => '⚠️',
            'warna' => 'orange'
        ];
    }
    
    // Notifikasi dari laporan reject
    $reject = getLaporanReject(3);
    foreach ($reject as $r) {
        $notifikasi[] = [
            'id' => $r['id'],
            'tipe' => 'reject',
            'judul' => 'Reject ' . $r['nama_bahan'],
            'deskripsi' => $r['alasan'],
            'waktu' => waktuLalu($r['created_at']),
            'divisi' => 'QC',
            'icon' => '🚨',
            'warna' => 'red'
        ];
    }
    
    // Notifikasi dari work order
    $query = "SELECT wo.*, k.nama_produk FROM work_order wo
              JOIN komposisi k ON wo.komposisi_id = k.id
              WHERE wo.status = 'pending' 
              ORDER BY wo.created_at DESC LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $wo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($wo as $w) {
        $notifikasi[] = [
            'id' => $w['id'],
            'tipe' => 'wo',
            'judul' => 'WO Baru: ' . $w['nama_produk'],
            'deskripsi' => 'Target: ' . $w['target_produksi'] . ' pcs',
            'waktu' => waktuLalu($w['created_at']),
            'divisi' => 'Produksi',
            'icon' => '📝',
            'warna' => 'green'
        ];
    }
    
    // Urutkan berdasarkan waktu
    usort($notifikasi, function($a, $b) {
        return strtotime($b['waktu']) - strtotime($a['waktu']);
    });
    
    return array_slice($notifikasi, 0, $limit);
}

function getProduksiBerjalan() {
    $statistik = getStatistikProduksiHariIni();
    $total = $statistik['good'] + $statistik['reject'];
    $reject_rate = $total > 0 ? round(($statistik['reject'] / $total) * 100, 1) : 0;
    
    return [
        'total' => $total,
        'good' => $statistik['good'],
        'reject' => $statistik['reject'],
        'reject_rate' => $reject_rate
    ];
}

// ==================== FUNGSI UNTUK RND ====================

function getPersentaseKeberhasilanUji() {
    return 98;
}

function getProjectPenelitian() {
    return [
        'total' => 7,
        'pending' => 3
    ];
}

// ==================== HANDLER AJAX ====================

// Jika file ini dipanggil langsung melalui AJAX
if (basename($_SERVER['PHP_SELF']) == 'get_komposisi_detail.php') {
    header('Content-Type: application/json');
    
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $result = getKomposisiDetail($id);
        
        if ($result) {
            echo json_encode($result);
        } else {
            echo json_encode(['error' => 'Komposisi tidak ditemukan']);
        }
    } else {
        echo json_encode(['error' => 'ID tidak diberikan']);
    }
    exit;
}
?>