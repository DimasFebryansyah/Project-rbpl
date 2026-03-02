<?php
// pages/rnd_buat_komposisi.php
require_once 'includes/functions.php';

$bahan_baku = getStokBahanBaku();
$success_message = '';
$error_message = '';

// Generate kode formula otomatis
$kode_formula = 'FML-' . date('Y') . '-' . strtoupper(substr(uniqid(), -4));

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_komposisi'])) {
    
    // Validasi input
    if (empty($_POST['nama_produk'])) {
        $error_message = "Nama produk harus diisi!";
    } elseif (empty($_POST['bahan_id']) || count(array_filter($_POST['bahan_id'])) == 0) {
        $error_message = "Minimal harus memilih satu bahan baku!";
    } else {
        
        // Hitung total persentase
        $total_persen = 0;
        $bahan_data = [];
        
        for ($i = 0; $i < count($_POST['bahan_id']); $i++) {
            if (!empty($_POST['bahan_id'][$i]) && !empty($_POST['persentase'][$i])) {
                $persen = floatval($_POST['persentase'][$i]);
                $total_persen += $persen;
                
                $bahan_data[] = [
                    'bahan_id' => $_POST['bahan_id'][$i],
                    'persentase' => $persen,
                    'berat_gram' => floatval($_POST['berat_gram'][$i] ?? 0)
                ];
            }
        }
        
        // Validasi total persentase harus 100%
        if (round($total_persen) != 100) {
            $error_message = "Total persentase harus 100%! Saat ini: " . round($total_persen, 2) . "%";
        } else {
            
            // Data komposisi
            $data = [
                'kode_formula' => $_POST['kode_formula'],
                'nama_produk' => $_POST['nama_produk'],
                'deskripsi' => $_POST['deskripsi'] ?? '',
                'batch_size' => $_POST['batch_size'] ?: 1000,
                'status' => $_POST['status'] ?? 'draft',
                'created_by' => $_SESSION['user_id']
            ];
            
            // Buat komposisi baru
            $komposisi_id = buatKomposisiBaru($data);
            
            if ($komposisi_id) {
                // Simpan detail komposisi
                $success_detail = true;
                
                foreach ($bahan_data as $bahan) {
                    $result = tambahDetailKomposisi(
                        $komposisi_id,
                        $bahan['bahan_id'],
                        $bahan['persentase'],
                        $bahan['berat_gram']
                    );
                    
                    if (!$result) {
                        $success_detail = false;
                    }
                }
                
                if ($success_detail) {
                    $success_message = "Komposisi berhasil disimpan dengan kode: " . $_POST['kode_formula'];
                    
                    // Reset form dengan redirect
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = '?page=rnd_detail_komposisi&id=$komposisi_id&success=1';
                        }, 2000);
                    </script>";
                } else {
                    $error_message = "Gagal menyimpan detail komposisi.";
                }
            } else {
                $error_message = "Gagal menyimpan komposisi.";
            }
        }
    }
}

// Ambil data untuk edit jika ada ID
$edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
$edit_data = null;
$edit_details = [];

if ($edit_id > 0) {
    $edit_data = getKomposisiById($edit_id);
    $edit_details = getDetailKomposisi($edit_id);
}
?>
<!-- Membuat Detail Komposisi -->
<div class="page-header">
    <div class="page-title"><?= $edit_id ? 'Edit Komposisi' : 'Membuat Detail Komposisi' ?></div>
    <div class="page-subtitle"><?= $edit_id ? 'Ubah formula bahan baku produk' : 'Buat formula bahan baku produk baru' ?></div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #059669;">
    ✅ <?= htmlspecialchars($success_message) ?>
    <div style="font-size: 12px; margin-top: 5px;">Mengalihkan ke halaman detail...</div>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px; border-left: 4px solid #dc2626;">
    ❌ <?= htmlspecialchars($error_message) ?>
</div>
<?php endif; ?>

<form method="POST" class="form-card fade-in" id="form-komposisi" onsubmit="return validateForm()">
    <div class="form-actions" style="justify-content:flex-start;margin-bottom:6px">
        <button type="button" class="btn btn-secondary" onclick="resetForm()">✖ Reset</button>
        <button type="submit" name="simpan_komposisi" class="btn btn-primary">💾 Simpan Komposisi</button>
    </div>

    <div class="form-section">
        <div class="form-section-title">📋 Identitas Formula</div>
        <div class="form-grid">
            <div class="form-group">
                <label>Kode Formula</label>
                <input type="text" name="kode_formula" value="<?= htmlspecialchars($edit_data['kode_formula'] ?? $kode_formula) ?>" readonly class="readonly" style="background:var(--silver-50)">
                <small style="color:var(--text-muted); font-size:11px;">Kode otomatis</small>
            </div>
            <div class="form-group">
                <label>Batch Size (gram)</label>
                <input type="number" name="batch_size" value="<?= htmlspecialchars($edit_data['batch_size'] ?? 1000) ?>" min="100" step="100">
            </div>
            <div class="form-group full">
                <label>Nama Formula / Produk <span style="color: var(--danger)">*</span></label>
                <input type="text" name="nama_produk" placeholder="Masukkan nama produk..." value="<?= htmlspecialchars($edit_data['nama_produk'] ?? '') ?>" required>
            </div>
            <div class="form-group full">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="3" placeholder="Deskripsi formula..."><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="draft" <?= ($edit_data['status'] ?? '') == 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="active" <?= ($edit_data['status'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="outdated" <?= ($edit_data['status'] ?? '') == 'outdated' ? 'selected' : '' ?>>Outdated</option>
                </select>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">🧂 Bahan Baku / Raw Material</div>
        
        <div id="bahan-container">
            <?php 
            $bahan_count = 0;
            if ($edit_id && !empty($edit_details)) {
                foreach ($edit_details as $detail) {
                    $bahan_count++;
                    ?>
                    <div class="bahan-item" id="bahan-<?= $bahan_count ?>" style="margin-bottom:15px; padding:15px; background:var(--silver-50); border-radius:var(--radius-sm); border:1px solid var(--silver-200);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <span style="font-weight:600;">Bahan #<?= $bahan_count ?></span>
                            <button type="button" class="btn btn-sm btn-danger" onclick="hapusBahan(<?= $bahan_count ?>)">✖ Hapus</button>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama Bahan Baku</label>
                                <select name="bahan_id[]" required>
                                    <option value="">-- Pilih Bahan --</option>
                                    <?php foreach ($bahan_baku as $bahan): ?>
                                    <option value="<?= $bahan['id'] ?>" <?= $detail['bahan_id'] == $bahan['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($bahan['nama_bahan']) ?> (Stok: <?= $bahan['stok'] ?> <?= $bahan['satuan'] ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Persentase (%)</label>
                                <input type="number" name="persentase[]" step="0.01" min="0" max="100" value="<?= htmlspecialchars($detail['persentase']) ?>" required onchange="hitungBerat(this)">
                            </div>
                            <div class="form-group">
                                <label>Berat (gram)</label>
                                <input type="number" name="berat_gram[]" step="0.01" min="0" value="<?= htmlspecialchars($detail['berat_gram']) ?>" readonly class="berat-gram" style="background:var(--silver-50)">
                            </div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                // Default 3 baris bahan
                for ($i = 1; $i <= 3; $i++):
                    $bahan_count = $i;
            ?>
            <div class="bahan-item" id="bahan-<?= $i ?>" style="margin-bottom:15px; padding:15px; background:var(--silver-50); border-radius:var(--radius-sm); border:1px solid var(--silver-200);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <span style="font-weight:600;">Bahan #<?= $i ?></span>
                    <?php if ($i > 1): ?>
                    <button type="button" class="btn btn-sm btn-danger" onclick="hapusBahan(<?= $i ?>)">✖ Hapus</button>
                    <?php endif; ?>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Bahan Baku</label>
                        <select name="bahan_id[]" required>
                            <option value="">-- Pilih Bahan --</option>
                            <?php foreach ($bahan_baku as $bahan): ?>
                            <option value="<?= $bahan['id'] ?>"><?= htmlspecialchars($bahan['nama_bahan']) ?> (Stok: <?= $bahan['stok'] ?> <?= $bahan['satuan'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Persentase (%)</label>
                        <input type="number" name="persentase[]" step="0.01" min="0" max="100" value="" required onchange="hitungBerat(this)">
                    </div>
                    <div class="form-group">
                        <label>Berat (gram)</label>
                        <input type="number" name="berat_gram[]" step="0.01" min="0" value="" readonly class="berat-gram" style="background:var(--silver-50)">
                    </div>
                </div>
            </div>
            <?php endfor; 
            } ?>
        </div>

        <button type="button" class="btn btn-secondary" style="margin-top:10px;width:100%" onclick="tambahBahan()">
            ➕ Tambah Bahan
        </button>
    </div>

    <div class="form-section" style="background:var(--blue-50);border-color:var(--blue-200)">
        <div class="form-section-title" style="color:var(--blue-700)">💰 Ringkasan Formula</div>
        
        <div style="display:flex; justify-content:space-between; margin-bottom:10px">
            <span>Total Persentase:</span>
            <span id="total-persen" style="font-weight:700; color:var(--blue-600)">0%</span>
        </div>
        
        <div style="height:8px; background:var(--silver-200); border-radius:10px; margin-bottom:10px">
            <div id="progress-persen" style="width:0%; height:100%; background:linear-gradient(90deg, var(--blue-500), var(--blue-400)); border-radius:10px; transition: width 0.3s"></div>
        </div>
        
        <div style="display:flex; align-items:center; justify-content:space-between; margin-top:15px">
            <span style="font-size:15px;font-weight:700;color:var(--text-primary)">Estimasi HPP Material</span>
            <span style="font-family:'Sora',sans-serif;font-size:24px;font-weight:800;color:var(--blue-600)" id="estimasi-hpp">Rp 0</span>
        </div>
        <div style="font-size:12px;color:var(--blue-600); text-align:right">* Belum termasuk biaya packaging & produksi</div>
    </div>

    <div class="form-actions">
        <button type="button" class="btn btn-secondary" onclick="window.location='?page=rnd_komposisi'">← Kembali ke Daftar</button>
        <button type="submit" name="simpan_komposisi" class="btn btn-primary">✔ Simpan Komposisi</button>
    </div>
</form>

<script>
let bahanCounter = <?= $bahan_count ?>;

function tambahBahan() {
    bahanCounter++;
    const container = document.getElementById('bahan-container');
    const html = `
        <div class="bahan-item" id="bahan-${bahanCounter}" style="margin-bottom:15px; padding:15px; background:var(--silver-50); border-radius:var(--radius-sm); border:1px solid var(--silver-200);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <span style="font-weight:600;">Bahan #${bahanCounter}</span>
                <button type="button" class="btn btn-sm btn-danger" onclick="hapusBahan(${bahanCounter})">✖ Hapus</button>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Nama Bahan Baku</label>
                    <select name="bahan_id[]" required>
                        <option value="">-- Pilih Bahan --</option>
                        <?php foreach ($bahan_baku as $bahan): ?>
                        <option value="<?= $bahan['id'] ?>"><?= htmlspecialchars($bahan['nama_bahan']) ?> (Stok: <?= $bahan['stok'] ?> <?= $bahan['satuan'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Persentase (%)</label>
                    <input type="number" name="persentase[]" step="0.01" min="0" max="100" value="" required onchange="hitungBerat(this)">
                </div>
                <div class="form-group">
                    <label>Berat (gram)</label>
                    <input type="number" name="berat_gram[]" step="0.01" min="0" value="" readonly class="berat-gram" style="background:var(--silver-50)">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    hitungTotalPersen();
}

function hapusBahan(id) {
    if (confirm('Hapus bahan ini?')) {
        const element = document.getElementById(`bahan-${id}`);
        if (element) {
            element.remove();
            hitungTotalPersen();
        }
    }
}

function hitungBerat(input) {
    const persen = parseFloat(input.value) || 0;
    const row = input.closest('.bahan-item');
    const beratInput = row.querySelector('.berat-gram');
    const batchSize = parseFloat(document.querySelector('[name="batch_size"]').value) || 1000;
    
    const berat = (persen / 100) * batchSize;
    beratInput.value = berat.toFixed(2);
    
    hitungTotalPersen();
    hitungEstimasiHPP();
}

function hitungTotalPersen() {
    let total = 0;
    const persenInputs = document.querySelectorAll('[name="persentase[]"]');
    
    persenInputs.forEach(input => {
        total += parseFloat(input.value) || 0;
    });
    
    document.getElementById('total-persen').textContent = total.toFixed(2) + '%';
    document.getElementById('progress-persen').style.width = Math.min(total, 100) + '%';
    
    if (Math.abs(total - 100) < 0.01) {
        document.getElementById('total-persen').style.color = 'var(--success)';
        document.getElementById('progress-persen').style.background = 'linear-gradient(90deg, var(--success), #34d399)';
    } else {
        document.getElementById('total-persen').style.color = 'var(--danger)';
        document.getElementById('progress-persen').style.background = 'linear-gradient(90deg, var(--warning), #fcd34d)';
    }
}

function hitungEstimasiHPP() {
    // Ambil semua data bahan
    const bahanIds = document.querySelectorAll('[name="bahan_id[]"]');
    const beratInputs = document.querySelectorAll('.berat-gram');
    
    // Data harga bahan (dikirim dari PHP)
    const hargaBahan = {
        <?php foreach ($bahan_baku as $bahan): ?>
        <?= $bahan['id'] ?>: <?= $bahan['harga_per_kg'] ?>,
        <?php endforeach; ?>
    };
    
    let totalHarga = 0;
    
    for (let i = 0; i < bahanIds.length; i++) {
        const bahanId = bahanIds[i].value;
        const berat = parseFloat(beratInputs[i].value) || 0;
        
        if (bahanId && berat > 0) {
            const hargaPerKg = hargaBahan[bahanId] || 0;
            const hargaPerGram = hargaPerKg / 1000;
            totalHarga += hargaPerGram * berat;
        }
    }
    
    // Format Rupiah
    document.getElementById('estimasi-hpp').textContent = 'Rp ' + totalHarga.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function validateForm() {
    const totalPersen = parseFloat(document.getElementById('total-persen').textContent);
    if (Math.abs(totalPersen - 100) > 0.01) {
        alert('Total persentase harus 100%! Saat ini: ' + totalPersen + '%');
        return false;
    }
    
    // Validasi minimal satu bahan
    const bahanSelects = document.querySelectorAll('[name="bahan_id[]"]');
    let valid = false;
    bahanSelects.forEach(select => {
        if (select.value) valid = true;
    });
    
    if (!valid) {
        alert('Minimal pilih satu bahan baku!');
        return false;
    }
    
    return true;
}

function resetForm() {
    if (confirm('Reset semua field?')) {
        document.getElementById('form-komposisi').reset();
        
        // Reset berat
        document.querySelectorAll('.berat-gram').forEach(input => {
            input.value = '';
        });
        
        hitungTotalPersen();
        hitungEstimasiHPP();
    }
}

// Hitung ulang saat batch size berubah
document.querySelector('[name="batch_size"]').addEventListener('input', function() {
    document.querySelectorAll('[name="persentase[]"]').forEach(input => {
        hitungBerat(input);
    });
});

// Hitung awal
document.addEventListener('DOMContentLoaded', function() {
    hitungTotalPersen();
    hitungEstimasiHPP();
});
</script>