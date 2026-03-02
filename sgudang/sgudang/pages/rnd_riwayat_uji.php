<?php
// pages/rnd_riwayat_uji.php
require_once 'includes/functions.php';

$riwayat_uji = getRiwayatUji();
$bahan_baku = getStokBahanBaku();
$success_message = '';
$error_message = '';

// Handle form submission for new test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_uji'])) {
    // Di sini nanti implementasi simpan ke database
    // Untuk sekarang hanya simulasi
    $success_message = "Data uji berhasil ditambahkan!";
}

// Handle filter
$filter_tanggal = $_GET['tanggal'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_bahan = $_GET['bahan'] ?? '';
?>
<!-- Riwayat Uji -->
<div class="page-header">
    <div class="flex items-center justify-between">
        <div>
            <div class="page-title">Riwayat Uji</div>
            <div class="page-subtitle">Catatan pengujian formula dan bahan baku</div>
        </div>
        <button class="btn btn-primary" onclick="openModal()">➕ Tambah Uji</button>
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

<!-- Filter Section -->
<div class="search-bar fade-in" style="margin-bottom:20px">
    <span class="search-icon">🔍</span>
    <input type="text" id="searchInput" placeholder="Cari berdasarkan bahan atau parameter..." onkeyup="filterTable()">
    <select id="filterStatus" onchange="filterTable()" style="width:150px; border:none; background:transparent;">
        <option value="">Semua Status</option>
        <option value="Pass">Pass</option>
        <option value="Failed">Failed</option>
    </select>
    <select id="filterBahan" onchange="filterTable()" style="width:200px; border:none; background:transparent;">
        <option value="">Semua Bahan</option>
        <option value="Mentega">Mentega</option>
        <option value="Susu">Susu</option>
        <option value="Tepung">Tepung</option>
        <option value="Gula">Gula</option>
        <option value="Coklat">Coklat</option>
    </select>
    <span class="filter-icon">⚙️</span>
</div>

<!-- Summary Cards -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card blue-card fade-in fade-in-1">
        <div class="stat-label">Total Pengujian</div>
        <div class="stat-value">156</div>
        <div class="stat-sub">Semua waktu</div>
    </div>
    <div class="stat-card green-card fade-in fade-in-2">
        <div class="stat-label">Pass Rate</div>
        <div class="stat-value">92%</div>
        <div class="stat-sub">144 pengujian berhasil</div>
    </div>
    <div class="stat-card orange-card fade-in fade-in-3">
        <div class="stat-label">Bulan Ini</div>
        <div class="stat-value">24</div>
        <div class="stat-sub">Pengujian</div>
    </div>
    <div class="stat-card red-card fade-in fade-in-4">
        <div class="stat-label">Failed</div>
        <div class="stat-value">12</div>
        <div class="stat-sub">Perlu evaluasi</div>
    </div>
</div>

<!-- Charts Section -->
<div class="two-col" style="margin-bottom:24px">
    <div class="stat-card">
        <div class="stat-label">Tren Pengujian per Bulan</div>
        <div style="height:200px; display:flex; align-items:flex-end; gap:10px; margin-top:20px;">
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:80px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Jan</div>
            </div>
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:95px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Feb</div>
            </div>
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:110px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Mar</div>
            </div>
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:70px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Apr</div>
            </div>
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:85px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Mei</div>
            </div>
            <div style="flex:1; text-align:center;">
                <div style="height:120px; background:var(--blue-100); border-radius:8px 8px 0 0; position:relative;">
                    <div style="height:60px; width:100%; background:var(--blue-500); border-radius:8px 8px 0 0;"></div>
                </div>
                <div style="margin-top:5px; font-size:11px;">Jun</div>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-label">Distribusi Parameter Uji</div>
        <div style="margin-top:15px;">
            <div style="display:flex; align-items:center; margin-bottom:10px;">
                <div style="width:100px; font-size:12px;">Organoleptik</div>
                <div style="flex:1; height:8px; background:var(--silver-100); border-radius:10px; margin:0 10px;">
                    <div style="width:45%; height:100%; background:var(--blue-500); border-radius:10px;"></div>
                </div>
                <div style="width:50px; font-size:12px; font-weight:600;">45%</div>
            </div>
            <div style="display:flex; align-items:center; margin-bottom:10px;">
                <div style="width:100px; font-size:12px;">Mikrobiologi</div>
                <div style="flex:1; height:8px; background:var(--silver-100); border-radius:10px; margin:0 10px;">
                    <div style="width:30%; height:100%; background:var(--blue-500); border-radius:10px;"></div>
                </div>
                <div style="width:50px; font-size:12px; font-weight:600;">30%</div>
            </div>
            <div style="display:flex; align-items:center; margin-bottom:10px;">
                <div style="width:100px; font-size:12px;">Viskositas/PH</div>
                <div style="flex:1; height:8px; background:var(--silver-100); border-radius:10px; margin:0 10px;">
                    <div style="width:15%; height:100%; background:var(--blue-500); border-radius:10px;"></div>
                </div>
                <div style="width:50px; font-size:12px; font-weight:600;">15%</div>
            </div>
            <div style="display:flex; align-items:center;">
                <div style="width:100px; font-size:12px;">Kimia</div>
                <div style="flex:1; height:8px; background:var(--silver-100); border-radius:10px; margin:0 10px;">
                    <div style="width:10%; height:100%; background:var(--blue-500); border-radius:10px;"></div>
                </div>
                <div style="width:50px; font-size:12px; font-weight:600;">10%</div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Riwayat Uji -->
<div style="display:flex; flex-direction:column; gap:20px;" id="table-container">
<?php 
if (empty($riwayat_uji)) {
    // Dummy data jika tidak ada
    $riwayat_uji = [
        [
            ['02-02-2025','SC-P-V','Mentega','Viskositas/PH','pH: 7.2, visc: 200 cps','Pass','badge-green'],
            ['02-03-2025','SC-P-V','Susu','Mikrobiologi','pH: 5.2, visc: 50 cps','Failed','badge-red'],
        ],
        [
            ['05-02-2025','SC-P-V','Tepung','Viskositas/PH','pH: 6.8, visc: 180 cps','Pass','badge-green'],
            ['08-03-2025','SC-P-V','Gula','Organoleptik','Warna OK, rasa manis normal','Pass','badge-green'],
        ],
        [
            ['12-02-2025','SC-P-V','Coklat','Mikrobiologi','pH: 7.0, count: <100 CFU','Pass','badge-green'],
            ['15-03-2025','SC-P-V','Mentega','Kimia','FFA: 0.8%, moisture: 15%','Failed','badge-red'],
        ],
        [
            ['20-02-2025','SC-P-V','Vanilla','Organoleptik','Aroma kuat, warna normal','Pass','badge-green'],
            ['22-03-2025','SC-P-V','Garam','Kimia','Kadar NaCl: 98.5%','Pass','badge-green'],
        ],
        [
            ['25-02-2025','SC-P-V','Ragi','Mikrobiologi','Aktivitas: 95%','Pass','badge-green'],
            ['28-03-2025','SC-P-V','Minyak','Viskositas/PH','Viskositas: 120 cps','Failed','badge-red'],
        ],
    ];
}

foreach ($riwayat_uji as $index => $group): 
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni'][$index] ?? 'Bulan ' . ($index + 1);
?>
<div class="table-wrapper fade-in fade-in-<?= $index+1 ?>" data-group="<?= $index ?>">
    <div style="padding:15px 20px; background:var(--silver-50); border-bottom:1px solid var(--silver-200); display:flex; justify-content:space-between; align-items:center;">
        <h3 style="font-size:14px; font-weight:600;">Periode <?= $bulan ?> 2025</h3>
        <span class="badge badge-blue"><?= count($group) ?> Pengujian</span>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kode Formula</th>
                <th>Bahan</th>
                <th>Tipe Uji</th>
                <th>Parameter</th>
                <th>Hasil</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($group as $uji): ?>
            <tr class="uji-row" data-bahan="<?= strtolower($uji[2]) ?>" data-status="<?= $uji[5] ?>">
                <td><?= $uji[0] ?></td>
                <td><strong><?= $uji[1] ?></strong></td>
                <td><?= $uji[2] ?></td>
                <td><?= $uji[3] ?></td>
                <td style="font-size:12.5px; max-width:250px;"><?= $uji[4] ?></td>
                <td><span class="badge <?= $uji[6] ?>"><?= $uji[5] ?></span></td>
                <td>
                    <div class="action-btns">
                        <button class="action-btn edit" title="Detail" onclick="viewDetail('<?= $uji[1] ?>')">👁️</button>
                        <button class="action-btn edit" title="Edit" onclick="editTest('<?= $uji[1] ?>')">✏️</button>
                        <button class="action-btn delete" title="Hapus" onclick="deleteTest('<?= $uji[1] ?>')">🗑️</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endforeach; ?>
</div>

<!-- Modal Tambah Uji -->
<div id="modalTambahUji" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:var(--radius-lg); width:90%; max-width:600px; max-height:80vh; overflow-y:auto;">
        <div style="padding:20px; border-bottom:1px solid var(--silver-200); display:flex; justify-content:space-between;">
            <h3 style="font-size:18px;">➕ Tambah Pengujian Baru</h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:20px; cursor:pointer;">✖</button>
        </div>
        <form method="POST" style="padding:20px;">
            <div class="form-grid" style="grid-template-columns:1fr;">
                <div class="form-group">
                    <label>Tanggal Uji</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Kode Formula</label>
                    <input type="text" name="kode_formula" placeholder="Contoh: SC-P-V" required>
                </div>
                <div class="form-group">
                    <label>Bahan Baku</label>
                    <select name="bahan" required>
                        <option value="">-- Pilih Bahan --</option>
                        <?php foreach ($bahan_baku as $bahan): ?>
                        <option value="<?= htmlspecialchars($bahan['nama_bahan']) ?>"><?= htmlspecialchars($bahan['nama_bahan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tipe Uji</label>
                    <select name="tipe_uji" required>
                        <option value="">-- Pilih Tipe Uji --</option>
                        <option value="Organoleptik">Organoleptik</option>
                        <option value="Mikrobiologi">Mikrobiologi</option>
                        <option value="Viskositas/PH">Viskositas/PH</option>
                        <option value="Kimia">Kimia</option>
                        <option value="Fisik">Fisik</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Parameter</label>
                    <input type="text" name="parameter" placeholder="Contoh: pH, viskositas, warna..." required>
                </div>
                <div class="form-group">
                    <label>Hasil Pengujian</label>
                    <textarea name="hasil" rows="3" placeholder="Detail hasil pengujian..." required></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="Pass">Pass (Lulus)</option>
                        <option value="Failed">Failed (Gagal)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Catatan</label>
                    <textarea name="catatan" rows="2" placeholder="Catatan tambahan..."></textarea>
                </div>
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                <button type="submit" name="tambah_uji" class="btn btn-primary">Simpan Pengujian</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail -->
<div id="modalDetail" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:var(--radius-lg); width:90%; max-width:500px;">
        <div style="padding:20px; border-bottom:1px solid var(--silver-200);">
            <h3 style="font-size:18px;">📋 Detail Pengujian</h3>
        </div>
        <div style="padding:20px;" id="detail-content">
            <!-- Detail akan diisi via JavaScript -->
        </div>
        <div style="padding:20px; border-top:1px solid var(--silver-200); text-align:right;">
            <button class="btn btn-secondary" onclick="closeDetailModal()">Tutup</button>
        </div>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTambahUji').style.display = 'flex';
}

function closeModal() {
    document.getElementById('modalTambahUji').style.display = 'none';
}

function closeDetailModal() {
    document.getElementById('modalDetail').style.display = 'none';
}

function filterTable() {
    const searchText = document.getElementById('searchInput').value.toLowerCase();
    const filterStatus = document.getElementById('filterStatus').value;
    const filterBahan = document.getElementById('filterBahan').value;
    
    const rows = document.querySelectorAll('.uji-row');
    
    rows.forEach(row => {
        const bahan = row.getAttribute('data-bahan') || '';
        const status = row.getAttribute('data-status') || '';
        const text = row.textContent.toLowerCase();
        
        let show = true;
        
        if (searchText && !text.includes(searchText)) {
            show = false;
        }
        
        if (filterStatus && status !== filterStatus) {
            show = false;
        }
        
        if (filterBahan && !bahan.includes(filterBahan.toLowerCase())) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
    
    // Update group visibility
    document.querySelectorAll('.table-wrapper').forEach(group => {
        const visibleRows = group.querySelectorAll('.uji-row[style="display: none;"]').length;
        const totalRows = group.querySelectorAll('.uji-row').length;
        
        if (visibleRows === totalRows) {
            group.style.display = 'none';
        } else {
            group.style.display = '';
        }
    });
}

function viewDetail(kode) {
    // Simulasi data detail
    const detail = {
        'SC-P-V': {
            tanggal: '02-02-2025',
            formula: 'SC-P-V',
            bahan: 'Mentega',
            tipe: 'Viskositas/PH',
            parameter: 'pH: 7.2, visc: 200 cps',
            hasil: 'Pass',
            catatan: 'Memenuhi standar SNI'
        }
    };
    
    const data = detail[kode] || {
        tanggal: '-',
        formula: kode,
        bahan: '-',
        tipe: '-',
        parameter: '-',
        hasil: '-',
        catatan: 'Tidak ada data'
    };
    
    const html = `
        <div style="margin-bottom:15px;">
            <div style="font-size:12px; color:var(--text-muted);">Tanggal Uji</div>
            <div style="font-size:16px; font-weight:600;">${data.tanggal}</div>
        </div>
        <div class="two-col" style="margin-bottom:15px;">
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Kode Formula</div>
                <div style="font-size:16px; font-weight:600;">${data.formula}</div>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Bahan</div>
                <div style="font-size:16px; font-weight:600;">${data.bahan}</div>
            </div>
        </div>
        <div style="margin-bottom:15px;">
            <div style="font-size:12px; color:var(--text-muted);">Tipe Uji / Parameter</div>
            <div style="font-size:14px;">${data.tipe} - ${data.parameter}</div>
        </div>
        <div style="margin-bottom:15px;">
            <div style="font-size:12px; color:var(--text-muted);">Hasil</div>
            <div><span class="badge ${data.hasil === 'Pass' ? 'badge-green' : 'badge-red'}">${data.hasil}</span></div>
        </div>
        <div>
            <div style="font-size:12px; color:var(--text-muted);">Catatan</div>
            <div style="font-size:14px;">${data.catatan}</div>
        </div>
    `;
    
    document.getElementById('detail-content').innerHTML = html;
    document.getElementById('modalDetail').style.display = 'flex';
}

function editTest(kode) {
    alert('Edit pengujian: ' + kode);
    // Implementasi edit
}

function deleteTest(kode) {
    if (confirm('Hapus pengujian ini? Aksi ini tidak dapat dibatalkan.')) {
        alert('Pengujian ' + kode + ' telah dihapus');
        // Implementasi hapus
    }
}

// Export to CSV/Excel
function exportToExcel() {
    alert('Mengekspor data ke Excel...');
    // Implementasi export
}

// Print
function printData() {
    window.print();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('modalTambahUji');
    const detailModal = document.getElementById('modalDetail');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
    if (event.target == detailModal) {
        detailModal.style.display = 'none';
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    console.log('Riwayat Uji page loaded');
});
</script>

<!-- Tombol Aksi -->
<div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
    <button class="btn btn-secondary" onclick="exportToExcel()">📊 Export Excel</button>
    <button class="btn btn-secondary" onclick="printData()">🖨️ Print</button>
    <a href="?page=rnd_dashboard" class="btn btn-primary">← Kembali ke Dashboard</a>
</div>