<?php
// pages/gudang_stok.php
require_once 'includes/functions.php';

$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'stok';

$stok = getStokBahanBaku();
$riwayat_stok_masuk = getStokMasukTerbaru(50);
$stok_menipis = getStokMenipis();

// Filter stok menipis
if ($filter == 'menipis') {
    $stok = $stok_menipis;
}

// Search
if ($search) {
    $stok = array_filter($stok, function($item) use ($search) {
        return stripos($item['nama_bahan'], $search) !== false || 
               stripos($item['kode_bahan'], $search) !== false;
    });
}

$success_message = $_GET['success'] ?? '';
$error_message = $_GET['error'] ?? '';
?>
<!-- Stok Bahan Baku - Gudang -->
<div class="page-header">
    <div class="flex items-center justify-between">
        <div>
            <div class="page-title">Stok Bahan Baku</div>
            <div class="page-subtitle">Kelola stok bahan baku gudang</div>
        </div>
        <a href="?page=gudang_update_stok" class="btn btn-primary">➕ Tambah Stok</a>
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

<!-- Tab Navigation -->
<div style="display:flex; gap:10px; margin-bottom:20px; border-bottom:1px solid var(--silver-200); padding-bottom:10px;">
    <a href="?page=gudang_stok&tab=stok" class="btn <?= $tab == 'stok' ? 'btn-primary' : 'btn-secondary' ?>">📦 Stok Saat Ini</a>
    <a href="?page=gudang_stok&tab=masuk" class="btn <?= $tab == 'masuk' ? 'btn-primary' : 'btn-secondary' ?>">📥 Riwayat Stok Masuk</a>
    <a href="?page=gudang_stok&tab=menipis" class="btn <?= $tab == 'menipis' ? 'btn-primary' : 'btn-secondary' ?>">⚠️ Stok Menipis</a>
</div>

<!-- Search Bar -->
<div class="search-bar fade-in">
    <span class="search-icon">🔍</span>
    <input type="text" id="searchInput" placeholder="Cari kode atau nama bahan..." value="<?= htmlspecialchars($search) ?>">
    <span class="filter-icon" onclick="window.location='?page=gudang_stok&tab=<?= $tab ?>'">✖</span>
</div>

<?php if ($tab == 'stok'): ?>
<!-- Tabel Stok -->
<div class="table-wrapper fade-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Bahan</th>
                <th>Stok</th>
                <th>Min Stok</th>
                <th>Satuan</th>
                <th>Status</th>
                <th>Harga/Kg</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stok)): ?>
            <tr>
                <td colspan="8" style="text-align:center; padding:40px;">
                    <div style="font-size:18px; margin-bottom:10px;">📭 Tidak ada data stok</div>
                </td>
            </tr>
            <?php else: ?>
                <?php foreach ($stok as $bahan): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($bahan['kode_bahan']) ?></strong></td>
                    <td><?= htmlspecialchars($bahan['nama_bahan']) ?></td>
                    <td style="font-weight:600; <?= $bahan['stok'] <= $bahan['stok_minimum'] ? 'color:var(--danger)' : '' ?>">
                        <?= number_format($bahan['stok'], 2) ?>
                    </td>
                    <td><?= number_format($bahan['stok_minimum'], 2) ?></td>
                    <td><?= $bahan['satuan'] ?></td>
                    <td>
                        <?php if ($bahan['stok'] <= $bahan['stok_minimum']): ?>
                            <span class="badge badge-red">Menipis</span>
                        <?php elseif ($bahan['stok'] <= $bahan['stok_minimum'] * 2): ?>
                            <span class="badge badge-yellow">Cukup</span>
                        <?php else: ?>
                            <span class="badge badge-green">Tersedia</span>
                        <?php endif; ?>
                    </td>
                    <td><?= formatRupiah($bahan['harga_per_kg']) ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="?page=gudang_update_stok&edit=<?= $bahan['id'] ?>" class="action-btn edit" title="Tambah Stok">➕</a>
                            <a href="#" class="action-btn edit" title="Edit" onclick="editBahan(<?= $bahan['id'] ?>)">✏️</a>
                            <a href="#" class="action-btn delete" title="Hapus" onclick="hapusBahan(<?= $bahan['id'] ?>)">🗑️</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($tab == 'masuk'): ?>
<!-- Tabel Riwayat Stok Masuk -->
<div class="table-wrapper fade-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nama Bahan</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Expired</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($riwayat_stok_masuk)): ?>
            <tr>
                <td colspan="6" style="text-align:center; padding:40px;">
                    <div style="font-size:18px; margin-bottom:10px;">📭 Belum ada riwayat stok masuk</div>
                </td>
            </tr>
            <?php else: ?>
                <?php foreach ($riwayat_stok_masuk as $masuk): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($masuk['tanggal_masuk'])) ?></td>
                    <td><strong><?= htmlspecialchars($masuk['nama_bahan']) ?></strong></td>
                    <td style="font-weight:600; color:var(--success)">+<?= number_format($masuk['jumlah'], 2) ?></td>
                    <td><?= $masuk['satuan'] ?></td>
                    <td><?= $masuk['tanggal_expired'] ? date('d/m/Y', strtotime($masuk['tanggal_expired'])) : '-' ?></td>
                    <td><?= htmlspecialchars($masuk['keterangan'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($tab == 'menipis'): ?>
<!-- Tabel Stok Menipis -->
<div class="table-wrapper fade-in">
    <table class="data-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Bahan</th>
                <th>Stok</th>
                <th>Min Stok</th>
                <th>Satuan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stok_menipis)): ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:40px;">
                    <div style="font-size:18px; margin-bottom:10px;">✅ Semua stok aman</div>
                    <div>Tidak ada bahan baku yang menipis</div>
                </td>
            </tr>
            <?php else: ?>
                <?php foreach ($stok_menipis as $bahan): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($bahan['kode_bahan']) ?></strong></td>
                    <td><?= htmlspecialchars($bahan['nama_bahan']) ?></td>
                    <td style="font-weight:600; color:var(--danger)"><?= number_format($bahan['stok'], 2) ?></td>
                    <td><?= number_format($bahan['stok_minimum'], 2) ?></td>
                    <td><?= $bahan['satuan'] ?></td>
                    <td><span class="badge badge-red">Menipis</span></td>
                    <td>
                        <a href="?page=gudang_update_stok&edit=<?= $bahan['id'] ?>" class="btn btn-sm btn-primary">➕ Tambah Stok</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
    <a href="?page=gudang_dashboard" class="btn btn-secondary">← Kembali ke Dashboard</a>
    <button class="btn btn-secondary" onclick="exportToExcel()">📊 Export Excel</button>
</div>

<script>
function searchTable() {
    const input = document.getElementById('searchInput');
    const searchTerm = input.value.toLowerCase();
    
    if (searchTerm.length > 0) {
        window.location.href = '?page=gudang_stok&tab=<?= $tab ?>&search=' + encodeURIComponent(searchTerm);
    }
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchTable();
    }
});

function editBahan(id) {
    alert('Fitur edit bahan akan segera tersedia');
}

function hapusBahan(id) {
    if (confirm('Hapus bahan baku ini? Aksi ini tidak dapat dibatalkan.')) {
        alert('Fitur hapus akan segera tersedia');
    }
}

function exportToExcel() {
    alert('Mengekspor data ke Excel...');
    // Implementasi export
}
</script>