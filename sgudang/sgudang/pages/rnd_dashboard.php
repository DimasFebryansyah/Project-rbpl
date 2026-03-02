<?php
// pages/rnd_dashboard.php
$total_formula = getTotalFormulaAktif();
$uji_berhasil = getPersentaseKeberhasilanUji();
$project_penelitian = getProjectPenelitian();
?>
<!-- RnD Dashboard -->
<div class="page-header">
    <div class="page-title">Dashboard RnD</div>
    <div class="page-subtitle">Riset & pengembangan formula produk</div>
</div>

<div class="stats-grid">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Formula Aktif</div>
        <div class="stat-value"><?= $total_formula ?></div>
        <div class="stat-sub">Digunakan produksi</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Keberhasilan Uji</div>
        <div class="stat-value"><?= $uji_berhasil ?>%</div>
        <div class="stat-sub">Minimal 80%</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-3">
        <div class="stat-label">Project Penelitian</div>
        <div class="stat-value"><?= $project_penelitian['total'] ?></div>
        <div class="stat-sub"><?= $project_penelitian['pending'] ?> pending</div>
    </div>
</div>

<div class="flex" style="gap:12px;margin-top:8px">
    <a href="?page=rnd_buat_komposisi" class="btn btn-primary">➕ Buat Komposisi Baru</a>
    <a href="?page=rnd_riwayat_uji" class="btn btn-secondary">📊 Riwayat Uji</a>
    <a href="?page=rnd_komposisi" class="btn btn-secondary">📋 Daftar Komposisi</a>
</div>