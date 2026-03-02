<?php
// pages/gudang_dashboard.php
require_once 'includes/functions.php';

$stok = getStokBahanBaku();
$total_stok = getTotalStok();
$laporan_reject = getLaporanReject(5);
$stok_menipis = getStokMenipis();
$riwayat_stok_masuk = getStokMasukTerbaru(5);
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}
?>
<!-- Gudang Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard Gudang</div>
    <div class="page-subtitle">Pantau stok dan aktivitas gudang hari ini</div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #059669;">
    ✅ <?= htmlspecialchars($success_message) ?>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #dc2626;">
    ❌ <?= htmlspecialchars($error_message) ?>
</div>
<?php endif; ?>

<?php if (!empty($laporan_reject)): ?>
<div class="activity-card fade-in" style="border-left:4px solid var(--danger);margin-bottom:20px; cursor:pointer" 
     onclick="window.location='?page=gudang_laporan_reject'">
    <div class="activity-icon" style="background:#fef2f2;color:#dc2626">🚨</div>
    <div class="activity-body">
        <div class="activity-title">Laporan Reject Bahan Baku (dari QC)</div>
        <div style="font-size:13px;color:var(--text-secondary);margin-top:6px;line-height:1.7">
            <?php foreach ($laporan_reject as $i => $reject): ?>
                <?php if ($i < 3): ?>
                <span style="display:inline-block; margin-right:15px">
                    <strong><?= htmlspecialchars($reject['nama_bahan']) ?>:</strong> <?= $reject['jumlah'] ?> <?= $reject['satuan'] ?>
                </span>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (count($laporan_reject) > 3): ?>
            <span>+<?= count($laporan_reject) - 3 ?> lainnya</span>
            <?php endif; ?>
        </div>
    </div>
    <span class="activity-badge" style="background:#fef2f2;color:#dc2626">QC</span>
</div>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom:20px">
    <div class="stat-card blue-card fade-in fade-in-1" onclick="window.location='?page=gudang_stok'">
        <div class="stat-label">Total Stok</div>
        <div class="stat-value"><?= number_format($total_stok, 0) ?></div>
        <div class="stat-sub">Kg/Liter</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-2" onclick="window.location='?page=gudang_stok&filter=menipis'">
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value"><?= count($stok_menipis) ?></div>
        <div class="stat-sub">Perlu reorder</div>
    </div>
    <div class="stat-card red-card fade-in fade-in-3" onclick="window.location='?page=gudang_laporan_reject'">
        <div class="stat-label">Laporan Reject</div>
        <div class="stat-value"><?= count($laporan_reject) ?></div>
        <div class="stat-sub">Menunggu proses</div>
    </div>
</div>

<div class="two-col" style="margin-bottom:20px">
    <div>
        <div class="section-title fade-in">📦 Stok Gudang Hari Ini</div>
        <div class="product-list fade-in">
            <?php if (empty($stok)): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong>Tidak ada data stok</strong>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($stok, 0, 5) as $bahan): ?>
                <div class="product-item" onclick="window.location='?page=gudang_stok&id=<?= $bahan['id'] ?>'">
                    <div class="product-name">
                        <strong><?= htmlspecialchars($bahan['nama_bahan']) ?></strong>
                        <span><?= htmlspecialchars($bahan['kode_bahan']) ?></span>
                    </div>
                    <div class="product-progress-bar">
                        <?php
                        $persentase = min(100, ($bahan['stok'] / max($bahan['stok_minimum'] * 2, 1)) * 100);
                        $warna = $bahan['stok'] <= $bahan['stok_minimum'] ? 'var(--danger)' : 'var(--blue-500)';
                        ?>
                        <div class="product-progress-fill" style="width:<?= $persentase ?>%; background: <?= $warna ?>"></div>
                    </div>
                    <span style="font-size:13px;font-weight:700;color:<?= $warna ?>;min-width:70px;text-align:right">
                        <?= $bahan['stok'] ?> <?= $bahan['satuan'] ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div style="text-align:right; margin-top:10px">
            <a href="?page=gudang_stok" class="btn btn-sm btn-secondary">Lihat Semua Stok →</a>
        </div>
    </div>
    
    <div>
        <div class="section-title fade-in">📥 Riwayat Stok Masuk</div>
        <div class="product-list fade-in">
            <?php if (empty($riwayat_stok_masuk)): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong>Belum ada stok masuk</strong>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($riwayat_stok_masuk as $stok_masuk): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong><?= htmlspecialchars($stok_masuk['nama_bahan']) ?></strong>
                        <span><?= date('d M Y', strtotime($stok_masuk['tanggal_masuk'])) ?></span>
                    </div>
                    <div style="font-size:13px;font-weight:600;color:var(--success)">
                        +<?= $stok_masuk['jumlah'] ?> <?= $stok_masuk['satuan'] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div style="text-align:right; margin-top:10px">
            <a href="?page=gudang_stok&tab=masuk" class="btn btn-sm btn-secondary">Lihat Semua →</a>
        </div>
    </div>
</div>

<div class="flex" style="gap:12px;margin-top:20px">
    <a href="?page=gudang_update_stok" class="btn btn-primary">🔄 Update Stok</a>
    <a href="?page=gudang_stok" class="btn btn-secondary">📦 Lihat Semua Stok</a>
    <a href="?page=gudang_laporan_reject" class="btn btn-danger">⚠️ Proses Reject (<?= count($laporan_reject) ?>)</a>
</div>