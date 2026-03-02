<?php
// pages/manager_buat_wo.php
require_once 'includes/functions.php';

$komposisi_list = getKomposisiAktif();
$success_message = '';
$error_message = '';

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_wo'])) {
    $no_wo = 'WO-' . strtoupper(uniqid());
    $komposisi_id = $_POST['komposisi_id'];
    $target_produksi = $_POST['target_produksi'];
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $deadline = $_POST['deadline'];
    $jumlah_sdm = $_POST['jumlah_sdm'];
    $instruksi = $_POST['instruksi'];
    $created_by = $_SESSION['user_id'];
    
    $result = buatWorkOrder([
        'no_wo' => $no_wo,
        'komposisi_id' => $komposisi_id,
        'target_produksi' => $target_produksi,
        'tanggal_mulai' => $tanggal_mulai,
        'deadline' => $deadline,
        'jumlah_sdm' => $jumlah_sdm,
        'instruksi' => $instruksi,
        'created_by' => $created_by
    ]);
    
    if ($result) {
        $success_message = "Work Order berhasil dibuat dengan nomor: $no_wo";
    } else {
        $error_message = "Gagal membuat Work Order. Silakan coba lagi.";
    }
}
?>
<!-- Buat Work Order -->
<div class="page-header">
    <div class="page-title">Buat Work Order</div>
    <div class="page-subtitle">Buat work order baru untuk tim produksi</div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #059669;">
    ✅ <?= $success_message ?>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #dc2626;">
    ❌ <?= $error_message ?>
</div>
<?php endif; ?>

<form method="POST" class="form-card fade-in" onsubmit="return validateForm()">
    <div class="form-actions" style="justify-content:flex-start;margin-bottom:6px">
        <button type="button" class="btn btn-secondary" onclick="resetForm()">✖ Reset</button>
        <button type="submit" name="simpan_wo" class="btn btn-primary">💾 Simpan Work Order</button>
    </div>

    <div class="form-section">
        <div class="form-section-title">📋 Detail Work Order</div>
        <div class="form-grid">
            <div class="form-group full">
                <label>Pilih Komposisi Produk <span style="color: var(--danger)">*</span></label>
                <select name="komposisi_id" required>
                    <option value="">-- Pilih Komposisi --</option>
                    <?php foreach ($komposisi_list as $komposisi): ?>
                    <option value="<?= $komposisi['id'] ?>" data-batch="<?= $komposisi['batch_size'] ?>">
                        <?= $komposisi['nama_produk'] ?> (<?= $komposisi['kode_formula'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tanggal Mulai <span style="color: var(--danger)">*</span></label>
                <input type="date" name="tanggal_mulai" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Deadline <span style="color: var(--danger)">*</span></label>
                <input type="date" name="deadline" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
            </div>
            <div class="form-group">
                <label>Target Produksi (pcs) <span style="color: var(--danger)">*</span></label>
                <input type="number" name="target_produksi" placeholder="Contoh: 1000" min="1" required>
            </div>
            <div class="form-group">
                <label>Jumlah SDM</label>
                <input type="number" name="jumlah_sdm" value="5" min="1">
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">📝 Instruksi Produksi</div>
        <div class="form-group">
            <label>Instruksi & Detail Pekerjaan</label>
            <textarea name="instruksi" rows="8" placeholder="Tuliskan detail instruksi pekerjaan, langkah-langkah produksi, target kualitas, dll..."></textarea>
        </div>
    </div>

    <div class="form-section" id="preview-bahan" style="display:none; background: var(--blue-50); border-color: var(--blue-200)">
        <div class="form-section-title" style="color: var(--blue-700)">📊 Preview Kebutuhan Bahan Baku</div>
        <div id="bahan-list"></div>
        <div style="margin-top:15px; font-weight:600" id="total-kebutuhan"></div>
    </div>

    <div class="form-actions">
        <button type="button" class="btn btn-secondary" onclick="window.location='?page=manager_dashboard'">← Kembali</button>
        <button type="submit" name="simpan_wo" class="btn btn-primary">✔ Buat Work Order</button>
    </div>
</form>

<script>
function validateForm() {
    const tanggalMulai = document.querySelector('[name="tanggal_mulai"]').value;
    const deadline = document.querySelector('[name="deadline"]').value;
    const target = document.querySelector('[name="target_produksi"]').value;
    
    if (new Date(deadline) < new Date(tanggalMulai)) {
        alert('Deadline tidak boleh lebih awal dari tanggal mulai!');
        return false;
    }
    
    if (target < 1) {
        alert('Target produksi minimal 1 pcs');
        return false;
    }
    
    return true;
}

function resetForm() {
    if (confirm('Reset semua field?')) {
        document.querySelector('form').reset();
    }
}

// Preview bahan baku berdasarkan komposisi yang dipilih
document.querySelector('[name="komposisi_id"]').addEventListener('change', function() {
    const komposisiId = this.value;
    if (!komposisiId) return;
    
    // AJAX call to get komposisi details
    fetch(`ajax/get_komposisi_detail.php?id=${komposisiId}`)
        .then(response => response.json())
        .then(data => {
            const preview = document.getElementById('preview-bahan');
            const bahanList = document.getElementById('bahan-list');
            const target = document.querySelector('[name="target_produksi"]').value || 1000;
            
            if (data.bahan && data.bahan.length > 0) {
                let html = '<table class="data-table" style="font-size:12px">';
                html += '<thead><tr><th>Bahan</th><th>Per Batch</th><th>Kebutuhan</th><th>Stok</th><th>Status</th></tr></thead><tbody>';
                
                data.bahan.forEach(bahan => {
                    const kebutuhan = (bahan.berat_gram / 1000) * (target / (data.batch_size / 1000));
                    const status = bahan.stok >= kebutuhan ? '✓ Tersedia' : '⚠️ Tidak Cukup';
                    const statusClass = bahan.stok >= kebutuhan ? 'badge-green' : 'badge-red';
                    
                    html += `<tr>
                        <td>${bahan.nama_bahan}</td>
                        <td>${bahan.berat_gram} g</td>
                        <td>${kebutuhan.toFixed(2)} kg</td>
                        <td>${bahan.stok} ${bahan.satuan}</td>
                        <td><span class="badge ${statusClass}">${status}</span></td>
                    </tr>`;
                });
                
                html += '</tbody></table>';
                bahanList.innerHTML = html;
                preview.style.display = 'block';
            }
        });
});

// Update preview when target changes
document.querySelector('[name="target_produksi"]').addEventListener('input', function() {
    const event = new Event('change');
    document.querySelector('[name="komposisi_id"]').dispatchEvent(event);
});
</script>