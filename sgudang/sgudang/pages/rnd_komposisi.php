<?php
// pages/rnd_komposisi.php
require_once 'includes/functions.php';

// Ambil semua komposisi
$komposisi_list = getSemuaKomposisi($_GET['filter'] ?? null);
$total_komposisi = count($komposisi_list);

// Hitung statistik
$total_active = 0;
$total_draft = 0;
$total_outdated = 0;

foreach ($komposisi_list as $k) {
    if ($k['status'] == 'active') $total_active++;
    elseif ($k['status'] == 'draft') $total_draft++;
    elseif ($k['status'] == 'outdated') $total_outdated++;
}

// Handle aksi (hapus, duplikat, ubah status)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    if ($_GET['action'] == 'delete') {
        if (hapusKomposisi($id)) {
            $success_message = "Komposisi berhasil dihapus!";
        } else {
            $error_message = "Gagal menghapus komposisi.";
        }
    } elseif ($_GET['action'] == 'duplicate') {
        $new_id = duplikatKomposisi($id, $_SESSION['user_id']);
        if ($new_id) {
            $success_message = "Komposisi berhasil diduplikasi!";
        } else {
            $error_message = "Gagal menduplikasi komposisi.";
        }
    } elseif ($_GET['action'] == 'activate') {
        if (updateStatusKomposisi($id, 'active')) {
            $success_message = "Status komposisi diubah menjadi Active!";
        } else {
            $error_message = "Gagal mengubah status.";
        }
    } elseif ($_GET['action'] == 'deactivate') {
        if (updateStatusKomposisi($id, 'draft')) {
            $success_message = "Status komposisi diubah menjadi Draft!";
        } else {
            $error_message = "Gagal mengubah status.";
        }
    } elseif ($_GET['action'] == 'outdate') {
        if (updateStatusKomposisi($id, 'outdated')) {
            $success_message = "Status komposisi diubah menjadi Outdated!";
        } else {
            $error_message = "Gagal mengubah status.";
        }
    }
    
    // Redirect to remove GET parameters
    echo "<script>
        window.location.href = '?page=rnd_komposisi&success=" . urlencode($success_message ?? '') . "&error=" . urlencode($error_message ?? '') . "';
    </script>";
    exit;
}

// Handle messages from redirect
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
if (isset($_GET['error'])) {
    $error_message = $_GET['error'];
}
?>
<!-- Daftar Komposisi RnD -->
<div class="page-header">
    <div class="flex items-center justify-between">
        <div>
            <div class="page-title">Daftar Komposisi</div>
            <div class="page-subtitle">Formula produk yang tersimpan (Total: <?= $total_komposisi ?>)</div>
        </div>
        <a href="?page=rnd_buat_komposisi" class="btn btn-primary">➕ Buat Komposisi Baru</a>
    </div>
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

<!-- Statistik Cards -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card blue-card fade-in fade-in-1" onclick="window.location='?page=rnd_komposisi&filter=active'">
        <div class="stat-label">Active</div>
        <div class="stat-value"><?= $total_active ?></div>
        <div class="stat-sub">Formula aktif</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-2" onclick="window.location='?page=rnd_komposisi&filter=draft'">
        <div class="stat-label">Draft</div>
        <div class="stat-value"><?= $total_draft ?></div>
        <div class="stat-sub">Dalam pengembangan</div>
    </div>
    <div class="stat-card gray-card fade-in fade-in-3" onclick="window.location='?page=rnd_komposisi&filter=outdated'">
        <div class="stat-label">Outdated</div>
        <div class="stat-value"><?= $total_outdated ?></div>
        <div class="stat-sub">Tidak digunakan</div>
    </div>
</div>

<!-- Filter Tabs -->
<div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
    <a href="?page=rnd_komposisi" class="btn <?= !isset($_GET['filter']) ? 'btn-primary' : 'btn-secondary' ?>">Semua</a>
    <a href="?page=rnd_komposisi&filter=active" class="btn <?= ($_GET['filter'] ?? '') == 'active' ? 'btn-primary' : 'btn-secondary' ?>">Active</a>
    <a href="?page=rnd_komposisi&filter=draft" class="btn <?= ($_GET['filter'] ?? '') == 'draft' ? 'btn-primary' : 'btn-secondary' ?>">Draft</a>
    <a href="?page=rnd_komposisi&filter=outdated" class="btn <?= ($_GET['filter'] ?? '') == 'outdated' ? 'btn-primary' : 'btn-secondary' ?>">Outdated</a>
</div>

<!-- Search Bar -->
<div class="search-bar fade-in">
    <span class="search-icon">🔍</span>
    <input type="text" id="searchInput" placeholder="Cari nama produk, kode formula, atau bahan..." onkeyup="filterTable()">
    <span class="filter-icon">⚙️</span>
</div>

<!-- Tabel Komposisi -->
<div class="table-wrapper fade-in">
    <table class="data-table" id="komposisiTable">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Formula</th>
                <th>Nama Produk</th>
                <th>Jumlah Bahan</th>
                <th>Batch Size</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($komposisi_list)): ?>
            <tr>
                <td colspan="8" style="text-align:center; padding:40px;">
                    <div style="font-size:18px; margin-bottom:10px;">📭 Belum ada komposisi</div>
                    <div style="color:var(--text-muted); margin-bottom:20px;">Mulai dengan membuat komposisi baru</div>
                    <a href="?page=rnd_buat_komposisi" class="btn btn-primary">➕ Buat Komposisi Baru</a>
                </td>
            </tr>
            <?php else: ?>
                <?php foreach ($komposisi_list as $index => $komposisi): 
                    $status_class = '';
                    $status_text = '';
                    
                    if ($komposisi['status'] == 'active') {
                        $status_class = 'badge-green';
                        $status_text = 'Active';
                    } elseif ($komposisi['status'] == 'draft') {
                        $status_class = 'badge-yellow';
                        $status_text = 'Draft';
                    } else {
                        $status_class = 'badge-gray';
                        $status_text = 'Outdated';
                    }
                    
                    // Ambil detail bahan untuk preview
                    $details = getDetailKomposisi($komposisi['id']);
                    $bahan_list = array_slice($details, 0, 3);
                ?>
                <tr class="komposisi-row" onclick="window.location='?page=rnd_detail_komposisi&id=<?= $komposisi['id'] ?>'" style="cursor:pointer;">
                    <td><?= $index + 1 ?></td>
                    <td><strong><?= htmlspecialchars($komposisi['kode_formula']) ?></strong></td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($komposisi['nama_produk']) ?></div>
                        <div style="font-size:11px; color:var(--text-muted);">
                            <?php foreach ($bahan_list as $b): ?>
                                <span><?= htmlspecialchars($b['nama_bahan']) ?><?= $b !== end($bahan_list) ? ', ' : '' ?></span>
                            <?php endforeach; ?>
                            <?php if (count($details) > 3): ?>
                                <span>... +<?= count($details) - 3 ?> lainnya</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= $komposisi['jumlah_bahan'] ?> bahan</td>
                    <td><?= number_format($komposisi['batch_size']) ?> g</td>
                    <td><span class="badge <?= $status_class ?>"><?= $status_text ?></span></td>
                    <td>
                        <div><?= date('d/m/Y', strtotime($komposisi['created_at'])) ?></div>
                        <div style="font-size:11px; color:var(--text-muted);">oleh: <?= htmlspecialchars($komposisi['pembuat'] ?? 'System') ?></div>
                    </td>
                    <td onclick="event.stopPropagation();">
                        <div class="action-btns">
                            <a href="?page=rnd_detail_komposisi&id=<?= $komposisi['id'] ?>" class="action-btn edit" title="Detail">👁️</a>
                            <a href="?page=rnd_buat_komposisi&edit=<?= $komposisi['id'] ?>" class="action-btn edit" title="Edit">✏️</a>
                            <button class="action-btn edit" title="Duplikat" onclick="duplicateKomposisi(<?= $komposisi['id'] ?>)">📋</button>
                            
                            <!-- Status Dropdown -->
                            <div class="dropdown" style="position:relative; display:inline-block;">
                                <button class="action-btn edit" title="Ubah Status" onclick="toggleDropdown(<?= $komposisi['id'] ?>)">⚙️</button>
                                <div id="dropdown-<?= $komposisi['id'] ?>" style="display:none; position:absolute; right:0; background:white; box-shadow:var(--shadow-md); border-radius:var(--radius-sm); z-index:10; min-width:150px;">
                                    <a href="?page=rnd_komposisi&action=activate&id=<?= $komposisi['id'] ?>" style="display:block; padding:8px 12px; text-decoration:none; color:var(--text-primary); border-bottom:1px solid var(--silver-100);" onclick="return confirm('Aktifkan komposisi ini?')">✅ Active</a>
                                    <a href="?page=rnd_komposisi&action=deactivate&id=<?= $komposisi['id'] ?>" style="display:block; padding:8px 12px; text-decoration:none; color:var(--text-primary); border-bottom:1px solid var(--silver-100);" onclick="return confirm('Ubah ke Draft?')">📝 Draft</a>
                                    <a href="?page=rnd_komposisi&action=outdate&id=<?= $komposisi['id'] ?>" style="display:block; padding:8px 12px; text-decoration:none; color:var(--text-primary);" onclick="return confirm('Tandai sebagai Outdated?')">⌛ Outdated</a>
                                </div>
                            </div>
                            
                            <button class="action-btn delete" title="Hapus" onclick="deleteKomposisi(<?= $komposisi['id'] ?>)">🗑️</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination (jika perlu) -->
<?php if (count($komposisi_list) > 20): ?>
<div style="display:flex; justify-content:center; gap:10px; margin-top:20px;">
    <button class="btn btn-sm btn-secondary">« Prev</button>
    <button class="btn btn-sm btn-primary">1</button>
    <button class="btn btn-sm btn-secondary">2</button>
    <button class="btn btn-sm btn-secondary">3</button>
    <button class="btn btn-sm btn-secondary">Next »</button>
</div>
<?php endif; ?>

<script>
function filterTable() {
    const searchText = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('.komposisi-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchText)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function toggleDropdown(id) {
    event.stopPropagation();
    const dropdown = document.getElementById('dropdown-' + id);
    const isHidden = dropdown.style.display === 'none';
    
    // Sembunyikan semua dropdown lain
    document.querySelectorAll('[id^="dropdown-"]').forEach(el => {
        el.style.display = 'none';
    });
    
    dropdown.style.display = isHidden ? 'block' : 'none';
}

function duplicateKomposisi(id) {
    event.stopPropagation();
    if (confirm('Duplikat komposisi ini?')) {
        window.location.href = '?page=rnd_komposisi&action=duplicate&id=' + id;
    }
}

function deleteKomposisi(id) {
    event.stopPropagation();
    if (confirm('Hapus komposisi ini? Aksi ini tidak dapat dibatalkan.')) {
        window.location.href = '?page=rnd_komposisi&action=delete&id=' + id;
    }
}

// Tutup dropdown ketika klik di luar
document.addEventListener('click', function() {
    document.querySelectorAll('[id^="dropdown-"]').forEach(el => {
        el.style.display = 'none';
    });
});

// Preview HPP saat hover
document.querySelectorAll('.komposisi-row').forEach(row => {
    row.addEventListener('mouseenter', function() {
        // Bisa ditambahkan tooltip HPP
    });
});
</script>

<style>
.dropdown a:hover {
    background: var(--silver-100);
}

.gray-card::before {
    background: linear-gradient(90deg, var(--silver-500), var(--silver-400));
}

.action-btns {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}
</style>