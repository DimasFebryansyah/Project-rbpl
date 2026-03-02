<?php
// pages/distributor_dashboard.php
$statistik_distribusi = getStatistikDistribusiHariIni();
$pengiriman_berjalan = getPengirimanBerjalan();
?>
<!-- Distributor Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard Distributor</div>
    <div class="page-subtitle">Pantau pengiriman dan distribusi produk</div>
</div>

<div class="stats-grid" style="margin-bottom:20px">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Pengiriman</div>
        <div class="stat-value"><?= $statistik_distribusi['total'] ?></div>
        <div class="stat-sub">hari ini</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Terkirim</div>
        <div class="stat-value"><?= $statistik_distribusi['terkirim'] ?></div>
        <div class="stat-sub">Berhasil</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-3">
        <div class="stat-label">Dalam Perjalanan</div>
        <div class="stat-value"><?= $statistik_distribusi['on_the_way'] ?></div>
        <div class="stat-sub">On the way</div>
    </div>
    <div class="stat-card red-card fade-in fade-in-4">
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?= $statistik_distribusi['pending'] ?></div>
        <div class="stat-sub">Menunggu</div>
    </div>
</div>

<div class="section-title fade-in">🚚 Pengiriman Berjalan</div>
<div class="line-grid">
<?php if (empty($pengiriman_berjalan)): ?>
    <div class="line-card fade-in">
        <div class="line-product">Tidak ada pengiriman aktif</div>
    </div>
<?php else: ?>
    <?php foreach ($pengiriman_berjalan as $i => $kirim): ?>
    <div class="line-card fade-in fade-in-<?=$i+1?>">
        <div class="line-header">
            <span class="line-name"><?= $kirim['no_do'] ?></span>
            <span class="badge badge-blue" style="font-size:10.5px"><?= $kirim['status'] ?></span>
        </div>
        <div class="line-product"><?= $kirim['customer'] ?></div>
        <div class="line-batch"><?= $kirim['produk'] ?> | <?= $kirim['armada'] ?></div>
        <div class="progress-bar">
            <div class="progress-fill" style="width:<?= $kirim['progress'] ?>%"></div>
        </div>
        <div class="progress-label">Estimasi: <?= $kirim['estimasi'] ?></div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<div class="flex" style="gap:12px;margin-top:8px">
    <a href="?page=distributor_buat_laporan" class="btn btn-primary">📄 Buat Laporan</a>
    <a href="?page=distributor_update_status" class="btn btn-secondary">🔄 Update Status</a>
</div>