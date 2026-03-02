<?php
// pages/gudang_update_stok.php
require_once 'includes/functions.php';

$bahan_baku = getStokBahanBaku();
$success_message = '';
$error_message = '';

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_stok'])) {
    $bahan_id = $_POST['bahan_id'];
    $jumlah = $_POST['jumlah'];
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $tanggal_expired = $_POST['tanggal_expired'] ?: null;
    $keterangan = $_POST['keterangan'];
    $user_id = $_SESSION['user_id'];
    
    // Validasi
    if (empty($bahan_id)) {
        $error_message = "Pilih bahan baku terlebih dahulu!";
    } elseif ($jumlah <= 0) {
        $error_message = "Jumlah stok harus lebih dari 0!";
    } else {
        $result = tambahStokMasuk($bahan_id, $jumlah, $tanggal_masuk, $tanggal_expired, $keterangan, $user_id);
        
        if ($result) {
            $success_message = "Stok berhasil ditambahkan!";
            
            // Redirect setelah sukses
            echo "<script>
                setTimeout(function() {
                    window.location.href = '?page=gudang_stok&success=" . urlencode("Stok berhasil ditambahkan") . "';
                }, 2000);
            </script>";
        } else {
            $error_message = "Gagal menambahkan stok. Silakan coba lagi.";
        }
    }
}

// Proses edit stok (ambil data bahan)
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_bahan = null;
if ($edit_id > 0) {
    $edit_bahan = getStokBahanById($edit_id);
}
?>
<!-- Update Stok Gudang -->
<div class="page-header">
    <div class="page-title"><?= $edit_id ? 'Tambah Stok: ' . htmlspecialchars($edit_bahan['nama_bahan']) : 'Update Stok Gudang' ?></div>
    <div class="page-subtitle"><?= $edit_id ? 'Tambah stok untuk bahan yang dipilih' : 'Perbarui data stok bahan baku masuk' ?></div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #059669;">
    ✅ <?= htmlspecialchars($success_message) ?>
    <div style="font-size: 12px; margin-top: 5px;">Mengalihkan ke halaman stok...</div>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #dc2626;">
    ❌ <?= htmlspecialchars($error_message) ?>
</div>
<?php endif; ?>

<div class="two-col" style="margin-bottom:20px">
    <div>
        <div class="form-card fade-in">
            <form method="POST" id="form-stok" onsubmit="return validateForm()">
                <div class="form-section">
                    <div class="form-section-title">📦 Informasi Stok Masuk</div>
                    
                    <?php if ($edit_id): ?>
                    <input type="hidden" name="bahan_id" value="<?= $edit_id ?>">
                    <div style="background:var(--blue-50); padding:15px; border-radius:var(--radius-sm); margin-bottom:20px;">
                        <div style="font-weight:600;"><?= htmlspecialchars($edit_bahan['nama_bahan']) ?></div>
                        <div style="display:flex; gap:20px; margin-top:10px; font-size:13px;">
                            <div>Kode: <strong><?= htmlspecialchars($edit_bahan['kode_bahan']) ?></strong></div>
                            <div>Stok Saat Ini: <strong><?= $edit_bahan['stok'] ?> <?= $edit_bahan['satuan'] ?></strong></div>
                            <div>Stok Minimum: <strong><?= $edit_bahan['stok_minimum'] ?> <?= $edit_bahan['satuan'] ?></strong></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="form-group" style="margin-bottom:14px">
                        <label>Pilih Bahan Baku <span style="color: var(--danger)">*</span></label>
                        <select name="bahan_id" id="bahan_id" required onchange="loadBahanDetail()">
                            <option value="">-- Pilih Bahan Baku --</option>
                            <?php foreach ($bahan_baku as $bahan): ?>
                            <option value="<?= $bahan['id'] ?>" data-stok="<?= $bahan['stok'] ?>" data-min="<?= $bahan['stok_minimum'] ?>" data-satuan="<?= $bahan['satuan'] ?>">
                                <?= htmlspecialchars($bahan['nama_bahan']) ?> (Stok: <?= $bahan['stok'] ?> <?= $bahan['satuan'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="bahan-detail" style="display:none; background:var(--silver-50); padding:15px; border-radius:var(--radius-sm); margin-bottom:20px;">
                        <!-- Akan diisi via JavaScript -->
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tanggal Masuk <span style="color: var(--danger)">*</span></label>
                            <input type="date" name="tanggal_masuk" id="tanggal_masuk" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Expired</label>
                            <input type="date" name="tanggal_expired" id="tanggal_expired" value="<?= date('Y-m-d', strtotime('+6 months')) ?>">
                        </div>
                        <div class="form-group full">
                            <label>Jumlah Stok <span style="color: var(--danger)">*</span></label>
                            <input type="number" name="jumlah" id="jumlah" step="0.01" min="0.01" placeholder="Contoh: 100" required onchange="hitungEstimasi()">
                        </div>
                        <div class="form-group full">
                            <label>Keterangan / No. PO</label>
                            <input type="text" name="keterangan" placeholder="Contoh: PO-001 dari Supplier">
                        </div>
                    </div>
                </div>

                <div class="form-section" id="estimasi-section" style="display:none; background:var(--blue-50); border-color:var(--blue-200)">
                    <div class="form-section-title" style="color:var(--blue-700)">📊 Estimasi Stok Setelah Penambahan</div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                        <span>Stok Saat Ini:</span>
                        <span id="stok-lama" style="font-weight:600;">0</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                        <span>Ditambahkan:</span>
                        <span id="stok-tambah" style="font-weight:600; color:var(--success);">0</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:10px; font-size:16px; border-top:1px solid var(--blue-200); padding-top:10px;">
                        <span style="font-weight:700;">Stok Baru:</span>
                        <span id="stok-baru" style="font-weight:800; color:var(--blue-600);">0</span>
                    </div>
                    <div style="margin-top:10px;" id="status-stok"></div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">📷 Dokumentasi (Opsional)</div>
                    <div class="upload-area" style="background:var(--silver-100);border-radius:var(--radius-md);height:150px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text-muted);font-size:13px;border:2px dashed var(--silver-300);cursor:pointer;transition:var(--transition)"
                         onclick="document.getElementById('file-upload').click()"
                         onmouseover="this.style.borderColor='var(--blue-400)'" 
                         onmouseout="this.style.borderColor='var(--silver-300)'">
                        <div style="font-size:28px;margin-bottom:8px">📷</div>
                        <div>Klik untuk upload foto</div>
                        <div style="font-size:11px; margin-top:5px">Format: JPG, PNG (Max 2MB)</div>
                        <input type="file" id="file-upload" accept="image/*" style="display:none" onchange="previewImage(this)">
                    </div>
                    <div id="image-preview" style="display:none; margin-top:15px; text-align:center">
                        <img id="preview-img" src="#" style="max-width:200px; max-height:150px; border-radius:var(--radius-sm)">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="resetForm()">✖ Reset</button>
                    <button type="submit" name="simpan_stok" class="btn btn-primary">✔ Simpan Stok Masuk</button>
                </div>
            </form>
        </div>
    </div>
    
    <div>
        <div class="form-card fade-in">
            <div class="form-section">
                <div class="form-section-title">📊 Stok Terkini</div>
                <div style="max-height:500px; overflow-y:auto">
                    <table class="data-table" style="font-size:12px">
                        <thead>
                            <tr>
                                <th>Bahan</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($bahan_baku, 0, 8) as $bahan): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($bahan['nama_bahan']) ?></strong><br>
                                    <span style="font-size:11px"><?= htmlspecialchars($bahan['kode_bahan']) ?></span>
                                </td>
                                <td><?= $bahan['stok'] ?> <?= $bahan['satuan'] ?></td>
                                <td>
                                    <?php if ($bahan['stok'] <= $bahan['stok_minimum']): ?>
                                    <span class="badge badge-red">Menipis</span>
                                    <?php elseif ($bahan['stok'] <= $bahan['stok_minimum'] * 2): ?>
                                    <span class="badge badge-yellow">Cukup</span>
                                    <?php else: ?>
                                    <span class="badge badge-green">Tersedia</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?page=gudang_update_stok&edit=<?= $bahan['id'] ?>" class="btn btn-sm btn-primary">➕</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align:center; margin-top:15px;">
                    <a href="?page=gudang_stok" class="btn btn-sm btn-secondary">Lihat Semua Stok →</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="flex" style="gap:12px; margin-top:10px">
    <a href="?page=gudang_stok" class="btn btn-secondary">📦 Lihat Semua Stok</a>
    <a href="?page=gudang_laporan_reject" class="btn btn-danger">⚠️ Lihat Laporan Reject</a>
</div>

<script>
function loadBahanDetail() {
    const select = document.getElementById('bahan_id');
    const option = select.options[select.selectedIndex];
    const detailDiv = document.getElementById('bahan-detail');
    const estimasiDiv = document.getElementById('estimasi-section');
    
    if (select.value) {
        const stok = option.dataset.stok;
        const min = option.dataset.min;
        const satuan = option.dataset.satuan;
        const nama = option.text.split('(')[0].trim();
        
        let statusClass = '';
        let statusText = '';
        
        if (parseFloat(stok) <= parseFloat(min)) {
            statusClass = 'badge-red';
            statusText = 'Menipis';
        } else if (parseFloat(stok) <= parseFloat(min) * 2) {
            statusClass = 'badge-yellow';
            statusText = 'Cukup';
        } else {
            statusClass = 'badge-green';
            statusText = 'Tersedia';
        }
        
        detailDiv.innerHTML = `
            <div style="font-weight:600; margin-bottom:10px;">${nama}</div>
            <div style="display:flex; gap:20px; flex-wrap:wrap;">
                <div><span style="color:var(--text-muted);">Stok Saat Ini:</span> <strong>${stok} ${satuan}</strong></div>
                <div><span style="color:var(--text-muted);">Stok Minimum:</span> <strong>${min} ${satuan}</strong></div>
                <div><span style="color:var(--text-muted);">Status:</span> <span class="badge ${statusClass}">${statusText}</span></div>
            </div>
        `;
        detailDiv.style.display = 'block';
        
        // Simpan data untuk estimasi
        document.getElementById('stok-lama').textContent = stok + ' ' + satuan;
        window.stokLama = parseFloat(stok);
        window.satuan = satuan;
        
        hitungEstimasi();
    } else {
        detailDiv.style.display = 'none';
        estimasiDiv.style.display = 'none';
    }
}

function hitungEstimasi() {
    const jumlah = parseFloat(document.getElementById('jumlah').value) || 0;
    const estimasiDiv = document.getElementById('estimasi-section');
    const statusDiv = document.getElementById('status-stok');
    
    if (jumlah > 0 && window.stokLama !== undefined) {
        const stokBaru = window.stokLama + jumlah;
        
        document.getElementById('stok-tambah').textContent = '+' + jumlah + ' ' + (window.satuan || '');
        document.getElementById('stok-baru').textContent = stokBaru.toFixed(2) + ' ' + (window.satuan || '');
        
        // Tentukan status setelah penambahan
        const min = parseFloat(document.querySelector('#bahan_id option:checked').dataset.min);
        
        if (stokBaru <= min) {
            statusDiv.innerHTML = '<span class="badge badge-red">⚠️ Stok masih menipis setelah penambahan</span>';
        } else if (stokBaru <= min * 2) {
            statusDiv.innerHTML = '<span class="badge badge-yellow">📊 Stok cukup setelah penambahan</span>';
        } else {
            statusDiv.innerHTML = '<span class="badge badge-green">✅ Stok aman setelah penambahan</span>';
        }
        
        estimasiDiv.style.display = 'block';
    }
}

function validateForm() {
    const jumlah = document.getElementById('jumlah').value;
    if (jumlah <= 0) {
        alert('Jumlah stok harus lebih dari 0!');
        return false;
    }
    return true;
}

function resetForm() {
    if (confirm('Reset semua field?')) {
        document.getElementById('form-stok').reset();
        document.getElementById('bahan-detail').style.display = 'none';
        document.getElementById('estimasi-section').style.display = 'none';
        document.getElementById('image-preview').style.display = 'none';
    }
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-img').src = e.target.result;
            document.getElementById('image-preview').style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Set default tanggal expired +6 bulan
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const sixMonthsLater = new Date(today.setMonth(today.getMonth() + 6));
    const formattedDate = sixMonthsLater.toISOString().split('T')[0];
    
    if (!document.getElementById('tanggal_expired').value) {
        document.getElementById('tanggal_expired').value = formattedDate;
    }
    
    <?php if ($edit_id): ?>
    // Load data untuk edit
    window.stokLama = <?= $edit_bahan['stok'] ?? 0 ?>;
    window.satuan = '<?= $edit_bahan['satuan'] ?? '' ?>';
    document.getElementById('stok-lama').textContent = window.stokLama + ' ' + window.satuan;
    <?php endif; ?>
});
</script>