<?php
// pages/qc_dashboard.php
$total_laporan = getTotalLaporanQC();
$laporan_bahan = getLaporanQCByKategori('bahan_baku', 'pending');
$laporan_produk = getLaporanQCByKategori('produksi', 'pending');
$statistik_reject = getStatistikReject();
?>
<!-- QC Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard QC</div>
    <div class="page-subtitle">Ringkasan aktivitas Quality Control hari ini</div>
</div>

<div class="stats-grid">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Laporan</div>
        <div class="stat-value"><?= $total_laporan ?></div>
        <div class="stat-sub">Hari ini</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-2">
        <div class="stat-label">QC Bahan Baku</div>
        <div class="stat-value"><?= count($laporan_bahan) ?></div>
        <div class="stat-sub">Menunggu</div>
    </div>
    <div class="stat-card red-card fade-in fade-in-3">
        <div class="stat-label">QC Produk</div>
        <div class="stat-value"><?= count($laporan_produk) ?></div>
        <div class="stat-sub">Menunggu</div>
    </div>
</div>

<div class="two-col" style="margin-bottom:20px">
    <div class="stat-card fade-in fade-in-4">
        <div class="stat-label">Avg Reject Bahan</div>
        <div class="stat-value" style="font-size:28px;color:<?= $statistik_reject['bahan']['persen'] > 2.5 ? 'var(--danger)' : 'var(--warning)' ?>">
            <?= number_format($statistik_reject['bahan']['persen'], 1) ?>%
        </div>
        <div class="stat-sub" style="color:<?= $statistik_reject['bahan']['persen'] > 2.5 ? 'var(--danger)' : 'var(--text-muted)' ?>">
            Target: 2.5% <?= $statistik_reject['bahan']['persen'] > 2.5 ? '⚠ Melebihi' : '✓ OK' ?>
        </div>
        <div style="margin-top:10px;background:var(--silver-100);border-radius:20px;height:6px;overflow:hidden">
            <div style="width:<?= min(100, ($statistik_reject['bahan']['persen'] / 5) * 100) ?>%;height:100%;background:linear-gradient(90deg,<?= $statistik_reject['bahan']['persen'] > 2.5 ? 'var(--danger)' : 'var(--warning)' ?>,#fcd34d);border-radius:20px"></div>
        </div>
    </div>
    <div class="stat-card fade-in fade-in-5">
        <div class="stat-label">Avg Reject Produk</div>
        <div class="stat-value" style="font-size:28px;color:<?= $statistik_reject['produk']['persen'] < 2.0 ? 'var(--success)' : 'var(--warning)' ?>">
            <?= number_format($statistik_reject['produk']['persen'], 1) ?>%
        </div>
        <div class="stat-sub" style="color:<?= $statistik_reject['produk']['persen'] < 2.0 ? 'var(--text-muted)' : 'var(--danger)' ?>">
            Minimal: 2.0% <?= $statistik_reject['produk']['persen'] < 2.0 ? '✓ OK' : '⚠ Perlu perbaikan' ?>
        </div>
        <div style="margin-top:10px;background:var(--silver-100);border-radius:20px;height:6px;overflow:hidden">
            <div style="width:<?= min(100, ($statistik_reject['produk']['persen'] / 4) * 100) ?>%;height:100%;background:linear-gradient(90deg,<?= $statistik_reject['produk']['persen'] < 2.0 ? 'var(--success)' : 'var(--danger)' ?>,#34d399);border-radius:20px"></div>
        </div>
    </div>
</div>

<div class="flex" style="gap:12px">
    <a href="?page=qc_buat_laporan" class="btn btn-primary">➕ Buat Laporan QC</a>
    <a href="?page=qc_laporan" class="btn btn-secondary">📋 Lihat Semua Laporan</a>
</div>