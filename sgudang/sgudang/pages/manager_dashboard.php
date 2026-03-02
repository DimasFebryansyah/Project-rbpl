<?php
// pages/manager_dashboard.php
$total_laporan = getTotalLaporanHariIni();
$total_wo = getTotalWorkOrderAktif();
$stok_menipis = getStokMenipis();
$wo_aktif = getWorkOrders('on_progress');
$notifikasi = getNotifikasiTerbaru(5);
?>
<!-- Manager Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard Manager</div>
    <div class="page-subtitle">Selamat datang kembali! Berikut ringkasan aktivitas hari ini.</div>
</div>

<div class="stats-grid">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Laporan Hari Ini</div>
        <div class="stat-value"><?= $total_laporan ?></div>
        <div class="stat-sub">Semua divisi</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Total WO Aktif</div>
        <div class="stat-value"><?= $total_wo ?></div>
        <div class="stat-sub">Work Order berjalan</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-3">
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value"><?= count($stok_menipis) ?></div>
        <div class="stat-sub">Bahan baku</div>
    </div>
</div>

<div class="two-col" style="margin-bottom:24px">
    <div>
        <div class="section-title">📬 Notifikasi Terbaru</div>
        <?php if (empty($notifikasi)): ?>
            <div class="activity-card fade-in">
                <div class="activity-body">
                    <div class="activity-title">Tidak ada notifikasi</div>
                    <div class="activity-desc">Semua sistem berjalan normal</div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($notifikasi as $i => $notif): ?>
            <div class="activity-card fade-in fade-in-<?= $i+1 ?>" onclick="window.location='?page=manager_detail_<?= $notif['tipe'] ?>&id=<?= $notif['id'] ?>'">
                <div class="activity-icon <?= $notif['warna'] ?>"><?= $notif['icon'] ?></div>
                <div class="activity-body">
                    <div class="activity-title"><?= $notif['judul'] ?></div>
                    <div class="activity-desc"><?= $notif['deskripsi'] ?></div>
                    <div class="activity-meta"><?= $notif['waktu'] ?></div>
                </div>
                <span class="activity-badge"><?= $notif['divisi'] ?></span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div>
        <div class="section-title">📋 Work Order Aktif</div>
        <div class="product-list fade-in fade-in-1">
            <div class="product-list-header">Produksi Berjalan</div>
            <?php if (empty($wo_aktif)): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong>Tidak ada WO aktif</strong>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($wo_aktif as $wo): ?>
                <div class="product-item" onclick="window.location='?page=manager_detail_wo&id=<?= $wo['id'] ?>'">
                    <div class="product-name">
                        <strong><?= $wo['nama_produk'] ?></strong>
                        <span><?= $wo['no_wo'] ?></span>
                    </div>
                    <div class="product-progress-bar">
                        <?php
                        $progress = getProgressWO($wo['id']);
                        ?>
                        <div class="product-progress-fill" style="width: <?= $progress ?>%"></div>
                    </div>
                    <span style="font-size:12px;font-weight:600;color:var(--blue-500)"><?= $progress ?>%</span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="section-title" style="margin-top:20px">⚠️ Stok Menipis</div>
        <div class="product-list fade-in fade-in-2">
            <?php if (empty($stok_menipis)): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong>Semua stok aman</strong>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($stok_menipis as $bahan): ?>
                <div class="product-item">
                    <div class="product-name">
                        <strong><?= $bahan['nama_bahan'] ?></strong>
                        <span><?= $bahan['kode_bahan'] ?></span>
                    </div>
                    <div style="font-size:14px;font-weight:600;color:var(--danger)"><?= $bahan['stok'] ?> <?= $bahan['satuan'] ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="flex" style="gap:12px">
    <a href="?page=manager_buat_wo" class="btn btn-primary">📝 Buat Work Order Baru</a>
    <a href="?page=manager_laporan" class="btn btn-secondary">📋 Lihat Semua Laporan</a>
</div>