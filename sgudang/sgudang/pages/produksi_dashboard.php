<?php
// pages/produksi_dashboard.php
$wo_aktif = getWorkOrderAktif();
$statistik_produksi = getStatistikProduksiHariIni();
$laporan_terbaru = getLaporanProduksiTerbaru(3);
?>
<!-- Produksi Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard Produksi</div>
    <div class="page-subtitle">Pantau Work Order dan status produksi berjalan</div>
</div>

<?php if ($wo_aktif): ?>
<div class="activity-card fade-in" style="border-left:4px solid var(--blue-400);margin-bottom:20px" onclick="window.location='?page=produksi_detail_wo&id=<?= $wo_aktif['id'] ?>'">
    <div class="activity-icon blue">📝</div>
    <div class="activity-body">
        <div class="activity-title">Work Order Aktif</div>
        <div style="font-size:11.5px;color:var(--text-muted)">No. Dokumen: <?= $wo_aktif['no_wo'] ?></div>
        <div class="activity-desc"><?= $wo_aktif['nama_produk'] ?> — <?= $wo_aktif['target_produksi'] ?> pcs</div>
    </div>
    <span class="activity-badge">Manager</span>
</div>
<?php endif; ?>

<div class="two-col" style="margin-bottom:20px">
    <div class="stat-card red-card fade-in fade-in-1">
        <div class="stat-label">Produk Reject</div>
        <div class="stat-value"><?= $statistik_produksi['reject'] ?></div>
        <div class="stat-sub">pcs hari ini</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Produk Good</div>
        <div class="stat-value"><?= $statistik_produksi['good'] ?></div>
        <div class="stat-sub">pcs hari ini</div>
    </div>
</div>

<div class="section-title fade-in">📋 Laporan Produksi Terbaru</div>
<?php if (empty($laporan_terbaru)): ?>
    <div class="activity-card fade-in">
        <div class="activity-body">
            <div class="activity-title">Belum ada laporan hari ini</div>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($laporan_terbaru as $laporan): ?>
    <div class="activity-card fade-in">
        <div class="activity-icon blue">📄</div>
        <div class="activity-body">
            <div class="activity-title">Shift <?= $laporan['shift'] ?> - <?= $laporan['operator_leader'] ?></div>
            <div class="activity-desc">Good: <?= $laporan['good_qty'] ?> | Reject: <?= $laporan['reject_qty'] ?></div>
            <div class="activity-meta"><?= date('d M Y H:i', strtotime($laporan['created_at'])) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="flex" style="gap:12px;margin-top:20px">
    <a href="?page=produksi_wo" class="btn btn-primary">📝 Lihat Work Order</a>
    <a href="?page=produksi_buat_laporan" class="btn btn-secondary">📄 Buat Laporan</a>
</div>