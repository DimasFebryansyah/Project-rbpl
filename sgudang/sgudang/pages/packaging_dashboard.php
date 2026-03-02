<?php
// pages/packaging_dashboard.php
$statistik_packaging = getStatistikPackagingHariIni();
$lines_produksi = getLinesProduksiAktif();
?>
<!-- Packaging Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard Packaging</div>
    <div class="page-subtitle">Pantau proses packaging semua lini produksi</div>
</div>

<div class="stats-grid" style="margin-bottom:20px">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Output Hari ini</div>
        <div class="stat-value"><?= number_format($statistik_packaging['total_output']) ?></div>
        <div class="stat-sub">unit/bottles</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Efisiensi Line</div>
        <div class="stat-value"><?= $statistik_packaging['efisiensi'] ?>%</div>
        <div class="stat-sub">Rata-rata semua line</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-3">
        <div class="stat-label">Pending Transfer</div>
        <div class="stat-value"><?= $statistik_packaging['pending'] ?></div>
        <div class="stat-sub">Box di Staging area</div>
    </div>
    <div class="stat-card red-card fade-in fade-in-4">
        <div class="stat-label">Reject Rate</div>
        <div class="stat-value"><?= $statistik_packaging['reject_rate'] ?>%</div>
        <div class="stat-sub">Target &lt; 1.0%</div>
    </div>
</div>

<div class="section-title fade-in">🏭 Status Lini Produksi</div>
<div class="line-grid">
<?php if (empty($lines_produksi)): ?>
    <div class="line-card fade-in">
        <div class="line-product">Tidak ada line aktif</div>
    </div>
<?php else: ?>
    <?php foreach ($lines_produksi as $i => $line): ?>
    <div class="line-card fade-in fade-in-<?=$i+1?>">
        <div class="line-header">
            <span class="line-name"><?= $line['nama_line'] ?></span>
            <span class="badge badge-blue" style="font-size:10.5px"><?= $line['status'] ?></span>
        </div>
        <div class="line-product"><?= $line['produk'] ?></div>
        <div class="line-batch"><?= $line['batch'] ?></div>
        <div class="progress-bar">
            <div class="progress-fill" style="width:<?= $line['progress'] ?>%"></div>
        </div>
        <div class="progress-label"><?= $line['progress'] ?>% selesai</div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<div class="flex" style="gap:12px;margin-top:8px">
    <a href="?page=packaging_buat_laporan" class="btn btn-primary">📄 Buat Laporan</a>
    <a href="?page=packaging_update_status" class="btn btn-secondary">🔄 Update Status</a>
</div>