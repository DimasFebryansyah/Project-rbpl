<?php
// pages/gudang_laporan_reject.php
require_once 'includes/functions.php';

$laporan_reject = getLaporanReject();
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Filter berdasarkan status
if ($filter_status) {
    $laporan_reject = array_filter($laporan_reject, function($item) use ($filter_status) {
        return $item['status'] == $filter_status;
    });
}

// Search
if ($search) {
    $laporan_reject = array_filter($laporan_reject, function($item) use ($search) {
        return stripos($item['nama_bahan'], $search) !== false || 
               stripos($item['judul_laporan'], $search) !== false ||
               stripos($item['alasan'], $search) !== false;
    });
}

// Hitung statistik
$total_pending = 0;
$total_approved = 0;
$total_processed = 0;

foreach ($laporan_reject as $l) {
    if ($l['status'] == 'pending') $total_pending++;
    elseif ($l['status'] == 'approved') $total_approved++;
    elseif ($l['status'] == 'processed') $total_processed++;
}

$success_message = $_GET['success'] ?? '';
$error_message = $_GET['error'] ?? '';
?>
<!-- Laporan Bahan Reject -->
<div class="page-header">
    <div class="flex items-center justify-between">
        <div>
            <div class="page-title">Laporan Bahan Reject</div>
            <div class="page-subtitle">Riwayat laporan bahan baku yang ditolak</div>
        </div>
        <a href="?page=gudang_dashboard" class="btn btn-secondary">← Kembali</a>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px;">
    ✅ <?= htmlspecialchars($success_message) ?>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px;">
    ❌ <?= htmlspecialchars($error_message) ?>
</div>
<?php endif; ?>

<!-- Statistik Cards -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card blue-card fade-in fade-in-1" onclick="window.location='?page=gudang_laporan_reject'">
        <div class="stat-label">Total Reject</div>
        <div class="stat-value"><?= count($laporan_reject) ?></div>
        <div class="stat-sub">Semua laporan</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-2" onclick="window.location='?page=gudang_laporan_reject&status=pending'">
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= $total_pending ?></div>
        <div class="stat-sub">Menunggu proses</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-3" onclick="window.location='?page=gudang_laporan_reject&status=approved'">
        <div class="stat-label">Approved</div>
        <div class="stat-value"><?= $total_approved ?></div>
        <div class="stat-sub">Disetujui</div>
    </div>
    <div class="stat-card gray-card fade-in fade-in-4" onclick="window.location='?page=gudang_laporan_reject&status=processed'">
        <div class="stat-label">Processed</div>
        <div class="stat-value"><?= $total_processed ?></div>
        <div class="stat-sub">Selesai diproses</div>
    </div>
</div>

<!-- Filter Tabs -->
<div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
    <a href="?page=gudang_laporan_reject" class="btn <?= !$filter_status ? 'btn-primary' : 'btn-secondary' ?>">Semua</a>
    <a href="?page=gudang_laporan_reject&status=pending" class="btn <?= $filter_status == 'pending' ? 'btn-primary' : 'btn-secondary' ?>">Pending</a>
    <a href="?page=gudang_laporan_reject&status=approved" class="btn <?= $filter_status == 'approved' ? 'btn-primary' : 'btn-secondary' ?>">Approved</a>
    <a href="?page=gudang_laporan_reject&status=processed" class="btn <?= $filter_status == 'processed' ? 'btn-primary' : 'btn-secondary' ?>">Processed</a>
</div>

<!-- Search Bar -->
<div class="search-bar fade-in">
    <span class="search-icon">🔍</span>
    <input type="text" id="searchInput" placeholder="Cari bahan, alasan, atau laporan..." value="<?= htmlspecialchars($search) ?>">
    <span class="filter-icon" onclick="window.location='?page=gudang_laporan_reject<?= $filter_status ? '&status=' . $filter_status : '' ?>'">✖</span>
</div>

<!-- Tabel Laporan Reject -->
<div style="display:flex; flex-direction:column; gap:12px;">
    <?php if (empty($laporan_reject)): ?>
    <div class="table-wrapper fade-in">
        <div style="text-align:center; padding:50px;">
            <div style="font-size:24px; margin-bottom:15px;">📭</div>
            <div style="font-size:18px; margin-bottom:10px;">Tidak ada laporan reject</div>
            <div style="color:var(--text-muted);">Belum ada laporan reject dari QC</div>
        </div>
    </div>
    <?php else: ?>
        <?php foreach ($laporan_reject as $index => $reject): ?>
        <div class="table-wrapper fade-in fade-in-<?= $index+1 ?>">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Laporan</th>
                        <th>Bahan</th>
                        <th>Jumlah</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr onclick="window.location='?page=gudang_detail_reject&id=<?= $reject['id'] ?>'" style="cursor:pointer">
                        <td><?= date('d/m/Y', strtotime($reject['created_at'])) ?></td>
                        <td><strong><?= htmlspecialchars($reject['judul_laporan'] ?? 'LAP' . str_pad($reject['id'], 5, '0', STR_PAD_LEFT)) ?></strong></td>
                        <td><?= htmlspecialchars($reject['nama_bahan']) ?></td>
                        <td style="font-weight:600; color:var(--danger)"><?= $reject['jumlah'] ?> <?= $reject['satuan'] ?></td>
                        <td><?= htmlspecialchars(substr($reject['alasan'], 0, 50)) ?>...</td>
                        <td>
                            <?php
                            $badge_class = 'badge-';
                            if ($reject['status'] == 'pending') $badge_class .= 'yellow';
                            elseif ($reject['status'] == 'approved') $badge_class .= 'green';
                            elseif ($reject['status'] == 'processed') $badge_class .= 'blue';
                            else $badge_class .= 'gray';
                            ?>
                            <span class="badge <?= $badge_class ?>"><?= ucfirst($reject['status']) ?></span>
                        </td>
                        <td onclick="event.stopPropagation();">
                            <div class="action-btns">
                                <a href="?page=gudang_detail_reject&id=<?= $reject['id'] ?>" class="action-btn edit" title="Detail">👁️</a>
                                <?php if ($reject['status'] == 'pending'): ?>
                                <a href="?page=gudang_proses_reject&id=<?= $reject['id'] ?>&action=approve" class="action-btn edit" title="Setujui" onclick="return confirm('Setujui laporan reject ini?')">✅</a>
                                <a href="?page=gudang_proses_reject&id=<?= $reject['id'] ?>&action=process" class="action-btn edit" title="Proses" onclick="return confirm('Tandai sebagai diproses?')">🔄</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Tombol Aksi -->
<div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
    <button class="btn btn-secondary" onclick="exportToExcel()">📊 Export Excel</button>
</div>

<script>
function searchTable() {
    const input = document.getElementById('searchInput');
    const searchTerm = input.value.toLowerCase();
    
    if (searchTerm.length > 0) {
        window.location.href = '?page=gudang_laporan_reject<?= $filter_status ? '&status=' . $filter_status : '' ?>&search=' + encodeURIComponent(searchTerm);
    }
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchTable();
    }
});

function exportToExcel() {
    alert('Mengekspor data reject ke Excel...');
    // Implementasi export
}
</script>