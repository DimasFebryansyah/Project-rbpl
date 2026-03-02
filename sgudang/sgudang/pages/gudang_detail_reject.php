<?php
// pages/gudang_detail_reject.php
require_once 'includes/functions.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("Location: ?page=gudang_laporan_reject&error=ID tidak valid");
    exit;
}

$reject = getLaporanRejectById($id);

if (!$reject) {
    header("Location: ?page=gudang_laporan_reject&error=Laporan tidak ditemukan");
    exit;
}

// Proses approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        prosesLaporanReject($id, 'approved');
        $success = "Laporan reject telah disetujui";
        header("Location: ?page=gudang_detail_reject&id=$id&success=" . urlencode($success));
        exit;
    } elseif (isset($_POST['process'])) {
        prosesLaporanReject($id, 'processed');
        $success = "Laporan reject telah diproses";
        header("Location: ?page=gudang_detail_reject&id=$id&success=" . urlencode($success));
        exit;
    } elseif (isset($_POST['reject'])) {
        prosesLaporanReject($id, 'rejected');
        $success = "Laporan reject ditolak";
        header("Location: ?page=gudang_laporan_reject&success=" . urlencode($success));
        exit;
    }
}

$success_message = $_GET['success'] ?? '';
?>
<!-- Detail Laporan Reject -->
<div class="page-header">
    <div class="flex items-center" style="gap:12px">
        <a href="?page=gudang_laporan_reject" class="btn btn-secondary btn-sm">← Kembali</a>
        <div class="page-title">Detail Laporan Reject</div>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: var(--radius-md); margin-bottom: 20px;">
    ✅ <?= htmlspecialchars($success_message) ?>
</div>
<?php endif; ?>

<div class="detail-card fade-in" style="max-width:800px; margin:0 auto;">
    <div class="detail-header">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h2>Laporan Reject <?= htmlspecialchars($reject['nama_bahan']) ?></h2>
                <div class="detail-meta">
                    Laporan QC: <?= htmlspecialchars($reject['judul_laporan'] ?? 'LAP' . str_pad($reject['laporan_qc_id'], 5, '0', STR_PAD_LEFT)) ?> • 
                    <?= date('d F Y', strtotime($reject['created_at'])) ?>
                </div>
            </div>
            <div>
                <?php
                $badge_class = 'badge-';
                if ($reject['status'] == 'pending') $badge_class .= 'yellow';
                elseif ($reject['status'] == 'approved') $badge_class .= 'green';
                elseif ($reject['status'] == 'processed') $badge_class .= 'blue';
                else $badge_class .= 'gray';
                ?>
                <span class="badge <?= $badge_class ?>" style="font-size:12px; padding:6px 12px;"><?= ucfirst($reject['status']) ?></span>
            </div>
        </div>
    </div>
    
    <div class="detail-body">
        <!-- Informasi Bahan -->
        <div class="detail-row">
            <div class="detail-field">
                <label>ID Laporan</label>
                <div class="field-value">#REJ-<?= str_pad($reject['id'], 5, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="detail-field">
                <label>Tanggal Pelaporan</label>
                <div class="field-value"><?= date('d F Y H:i', strtotime($reject['created_at'])) ?></div>
            </div>
        </div>
        
        <!-- Info Bahan -->
        <div class="detail-row">
            <div class="detail-field">
                <label>Nama Bahan</label>
                <div class="field-value"><?= htmlspecialchars($reject['nama_bahan']) ?></div>
            </div>
            <div class="detail-field">
                <label>Jumlah Reject</label>
                <div class="field-value" style="color:var(--danger); font-weight:700;"><?= $reject['jumlah'] ?> <?= $reject['satuan'] ?></div>
            </div>
        </div>
        
        <!-- Alasan -->
        <div class="form-section-title" style="margin-top:16px; margin-bottom:10px;">📄 Alasan Reject</div>
        <div class="wo-detail-content">
            <?= nl2br(htmlspecialchars($reject['alasan'])) ?>
        </div>
        
        <!-- Detail dari QC -->
        <?php if (!empty($reject['deskripsi_qc'])): ?>
        <div class="form-section-title" style="margin-top:20px; margin-bottom:10px;">🔍 Detail Laporan QC</div>
        <div class="wo-detail-content" style="background:var(--blue-50);">
            <?= nl2br(htmlspecialchars($reject['deskripsi_qc'])) ?>
        </div>
        <?php endif; ?>
        
        <!-- Timeline Status -->
        <div class="form-section-title" style="margin-top:20px; margin-bottom:10px;">📊 Timeline</div>
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;">
            <div style="text-align:center; flex:1;">
                <div style="width:30px; height:30px; background:var(--blue-500); color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 8px;">📝</div>
                <div style="font-size:11px; color:var(--text-muted);">Dibuat</div>
                <div style="font-size:12px; font-weight:600;"><?= date('d/m/Y', strtotime($reject['created_at'])) ?></div>
            </div>
            <div style="flex:1; height:2px; background:<?= in_array($reject['status'], ['approved', 'processed']) ? 'var(--success)' : 'var(--silver-300)' ?>;"></div>
            <div style="text-align:center; flex:1;">
                <div style="width:30px; height:30px; background:<?= in_array($reject['status'], ['approved', 'processed']) ? 'var(--success)' : 'var(--silver-300)' ?>; color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 8px;">✅</div>
                <div style="font-size:11px; color:var(--text-muted);">Disetujui</div>
                <div style="font-size:12px; font-weight:600;"><?= $reject['status'] == 'approved' || $reject['status'] == 'processed' ? date('d/m/Y') : '-' ?></div>
            </div>
            <div style="flex:1; height:2px; background:<?= $reject['status'] == 'processed' ? 'var(--success)' : 'var(--silver-300)' ?>;"></div>
            <div style="text-align:center; flex:1;">
                <div style="width:30px; height:30px; background:<?= $reject['status'] == 'processed' ? 'var(--success)' : 'var(--silver-300)' ?>; color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 8px;">🔄</div>
                <div style="font-size:11px; color:var(--text-muted);">Diproses</div>
                <div style="font-size:12px; font-weight:600;"><?= $reject['status'] == 'processed' ? date('d/m/Y') : '-' ?></div>
            </div>
        </div>
        
        <!-- Form Aksi -->
        <?php if ($reject['status'] == 'pending'): ?>
        <div style="margin-top:30px; padding:20px; background:var(--silver-50); border-radius:var(--radius-md);">
            <h3 style="margin-bottom:15px;">Proses Laporan Reject</h3>
            <form method="POST" style="display:flex; gap:10px; justify-content:center;">
                <button type="submit" name="approve" class="btn btn-success" style="background:var(--success); color:white;" onclick="return confirm('Setujui laporan reject ini?')">✅ Setujui</button>
                <button type="submit" name="process" class="btn btn-primary" onclick="return confirm('Tandai sebagai sudah diproses?')">🔄 Proses</button>
                <button type="submit" name="reject" class="btn btn-danger" onclick="return confirm('Tolak laporan ini?')">✖ Tolak</button>
            </form>
        </div>
        <?php elseif ($reject['status'] == 'approved'): ?>
        <div style="margin-top:30px; text-align:center;">
            <form method="POST">
                <button type="submit" name="process" class="btn btn-primary" onclick="return confirm('Tandai sebagai sudah diproses?')">🔄 Proses Sekarang</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Tanda Tangan -->
        <div class="detail-signature" style="margin-top:30px;">
            <span>Laporan ini diverifikasi oleh,</span>
            <strong>Tim QC & Tim Gudang</strong>
        </div>
        
        <!-- Tombol Kembali -->
        <div style="text-align:center; margin-top:20px;">
            <a href="?page=gudang_laporan_reject" class="btn btn-secondary">← Kembali ke Daftar Reject</a>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi -->
<div id="confirmModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:var(--radius-lg); width:90%; max-width:400px; padding:20px;">
        <h3 style="margin-bottom:15px;">Konfirmasi</h3>
        <p id="confirmMessage">Apakah Anda yakin?</p>
        <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
            <button class="btn btn-secondary" onclick="closeModal()">Batal</button>
            <button class="btn btn-primary" id="confirmAction">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<script>
function openModal(message, action) {
    document.getElementById('confirmMessage').textContent = message;
    document.getElementById('confirmAction').onclick = action;
    document.getElementById('confirmModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('confirmModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('confirmModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>