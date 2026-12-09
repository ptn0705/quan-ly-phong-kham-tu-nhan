<?php
$lk             = $lk ?? [];
$dsCanLamSang   = $dsCanLamSang ?? [];
$chiTietDichVu  = $chiTietDichVu ?? [];
$chiTietThuoc   = $chiTietThuoc ?? [];
$dsThuocKhaDung = $dsThuocKhaDung ?? [];
$luotKhamTruoc  = $luotKhamTruoc ?? [];

$pageTitle = "Phiếu Khám bệnh - " . htmlspecialchars($lk['MaLK'] ?? '');
require_once __DIR__ . '/../../layouts/user_header.php';

$isBacSi  = (($_SESSION['user']['VaiTro'] ?? '') === 'BacSi');
$isLocked = in_array($lk['TrangThaiLK'] ?? '', ['ChoThanhToan', 'HoanTat', 'DaHuy']);
$canEdit  = ($isBacSi && !$isLocked);
?>

<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="index.php?page=luotkham" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách lượt khám
    </a>
    <span class="badge bg-primary fs-6">STT #<?= (int)($lk['SoThuTu'] ?? 0) ?> — <?= htmlspecialchars($lk['TenPK'] ?? '') ?></span>
</div>

<?php if (!empty($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['success_msg']); unset($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['err_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($_SESSION['err_msg']); unset($_SESSION['err_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Khối 1: Thông tin bệnh nhân & Khám lâm sàng -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between">
        <span>1. THÔNG TIN HÀNH CHÍNH & KHÁM LÂM SÀNG (<?= htmlspecialchars($lk['MaLK'] ?? '') ?>)</span>
        <span>Ngày khám: <?= !empty($lk['NgayKham']) ? date('d/m/Y', strtotime($lk['NgayKham'])) : '' ?></span>
    </div>
    <div class="card-body">
        <div class="row mb-3 bg-light p-3 rounded border">
            <div class="col-md-4"><strong>Bệnh nhân:</strong> <?= htmlspecialchars($lk['TenBenhNhan'] ?? '') ?> (<?= htmlspecialchars($lk['MaBN'] ?? '') ?>)</div>
            <div class="col-md-4"><strong>Giới tính / Ngày sinh:</strong> <?= htmlspecialchars(($lk['GioiTinh'] ?? '') . ' - ' . ($lk['NgaySinh'] ?? '')) ?></div>
            <div class="col-md-4"><strong>SĐT:</strong> <?= htmlspecialchars($lk['SdtBenhNhan'] ?? '') ?></div>
            <div class="col-md-6 mt-2"><strong>Dịch vụ khám ban đầu:</strong> <?= htmlspecialchars($lk['TenDichVuKham'] ?? '') ?> (<?= number_format((float)($lk['GiaKham'] ?? 0), 0, ',', '.') ?> đ)</div>
            <div class="col-md-6 mt-2"><strong>Bác sĩ phụ trách:</strong> <?= htmlspecialchars($lk['TenBacSi'] ?? 'Chưa gán') ?></div>
            <div class="col-12 mt-2 text-danger">
                <strong>Tiền sử bệnh / Dị ứng:</strong> <?= htmlspecialchars($lk['TienSuBenh'] ?? 'Chưa ghi nhận') ?>
            </div>
            <?php if (!empty($luotKhamTruoc)): ?>
                <div class="col-12 mt-2 text-primary">
                    <strong>Tái khám từ lượt <?= htmlspecialchars($luotKhamTruoc['MaLK']) ?> (<?= date('d/m/Y', strtotime($luotKhamTruoc['NgayKham'])) ?>):</strong>
                    Chẩn đoán cũ: <em><?= htmlspecialchars($luotKhamTruoc['ChanDoan'] ?? 'Không ghi nhận') ?></em>
                </div>
            <?php endif; ?>
        </div>

        <form id="formKhamLamSang" method="POST" action="index.php?page=luotkham&action=save_kham">
            <input type="hidden" name="MaLK" value="<?= htmlspecialchars($lk['MaLK'] ?? '') ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Triệu chứng lâm sàng</label>
                    <textarea name="TrieuChung" class="form-control" rows="3" <?= $canEdit ? '' : 'readonly' ?>><?= htmlspecialchars($lk['TrieuChung'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Chẩn đoán bệnh (*)</label>
                    <textarea name="ChanDoan" class="form-control" rows="3" placeholder="Nhập kết luận chẩn đoán và lời dặn..." <?= $canEdit ? '' : 'readonly' ?>><?= htmlspecialchars($lk['ChanDoan'] ?? '') ?></textarea>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <!-- Khối 2: Chỉ định dịch vụ cận lâm sàng -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-info text-dark fw-bold">
                2. CHỈ ĐỊNH CẬN LÂM SÀNG (XÉT NGHIỆM / SIÊU ÂM)
            </div>
            <div class="card-body">
                <?php if ($canEdit): ?>
                <form method="POST" action="index.php?page=luotkham&action=add_dv" class="row g-2 mb-3">
                    <input type="hidden" name="MaLK" value="<?= htmlspecialchars($lk['MaLK'] ?? '') ?>">
                    <input type="hidden" name="TrieuChung" class="sync-trieuchung">
                    <input type="hidden" name="ChanDoan" class="sync-chandoan">
                    <div class="col-7">
                        <select name="MaDV" class="form-select form-select-sm" required>
                            <option value="">-- Chọn dịch vụ cận lâm sàng --</option>
                            <?php foreach ($dsCanLamSang as $dv): ?>
                                <option value="<?= htmlspecialchars($dv['MaDV']) ?>">
                                    <?= htmlspecialchars($dv['TenDV']) ?> (<?= number_format((float)($dv['DonGiaDV'] ?? $dv['GiaDV'] ?? $dv['DonGia'] ?? 0), 0, ',', '.') ?> đ)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-2">
                        <input type="number" name="SoLuong" class="form-control form-control-sm" value="1" min="1" required>
                    </div>
                    <div class="col-3">
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">+ Chỉ định</button>
                    </div>
                </form>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Dịch vụ</th>
                                <th class="text-center">SL</th>
                                <th>Kết quả</th>
                                <?php if ($canEdit): ?><th class="text-center">Xóa</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($chiTietDichVu)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Chưa có chỉ định cận lâm sàng.</td></tr>
                            <?php else: ?>
                                <?php foreach ($chiTietDichVu as $ct): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($ct['TenDV']) ?></div>
                                            <small class="text-muted"><?= number_format((float)$ct['DonGia'], 0, ',', '.') ?> đ</small>
                                        </td>
                                        <td class="text-center"><?= (int)$ct['SoLuong'] ?></td>
                                        <td>
                                            <?php if ($canEdit): ?>
                                                <form method="POST" action="index.php?page=luotkham&action=save_kq_dv" class="d-flex gap-1">
                                                    <input type="hidden" name="MaLK" value="<?= htmlspecialchars($lk['MaLK'] ?? '') ?>">
                                                    <input type="hidden" name="MaDV" value="<?= htmlspecialchars($ct['MaDV']) ?>">
                                                    <input type="hidden" name="TrieuChung" class="sync-trieuchung">
                                                    <input type="hidden" name="ChanDoan" class="sync-chandoan">
                                                    <input type="text" name="KetQua" class="form-control form-control-sm" placeholder="Nhập kết quả..." value="<?= htmlspecialchars($ct['KetQua'] ?? '') ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Lưu</button>
                                                </form>
                                            <?php else: ?>
                                                <?= htmlspecialchars($ct['KetQua'] ?? 'Chưa có') ?>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($canEdit): ?>
                                        <td class="text-center">
                                            <a href="index.php?page=luotkham&action=del_dv&id=<?= urlencode($lk['MaLK'] ?? '') ?>&madv=<?= urlencode($ct['MaDV']) ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Xóa dịch vụ này?');">×</a>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Khối 3: Kê đơn thuốc theo nguyên tắc FEFO -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-success text-white fw-bold">
                3. ĐƠN THUỐC ĐIỀU TRỊ (<?= htmlspecialchars($lk['MaLK'] ?? '') ?>)
            </div>
            <div class="card-body">
                <?php if ($canEdit): ?>
                <form method="POST" action="index.php?page=luotkham&action=add_thuoc" class="row g-2 mb-3">
                    <input type="hidden" name="MaLK" value="<?= htmlspecialchars($lk['MaLK'] ?? '') ?>">
                    <input type="hidden" name="TrieuChung" class="sync-trieuchung">
                    <input type="hidden" name="ChanDoan" class="sync-chandoan">
                    <div class="col-12">
                        <select name="MaThuoc" class="form-select form-select-sm" required>
                            <option value="">-- Chọn lô thuốc --</option>
                            <?php foreach ($dsThuocKhaDung as $t): ?>
                                <option value="<?= htmlspecialchars($t['MaThuoc']) ?>">
                                    <?= htmlspecialchars($t['TenThuoc']) ?> [<?= $t['MaThuoc'] ?> | HSD: <?= date('d/m/Y', strtotime($t['HanSuDung'])) ?> | Tồn: <?= $t['SoLuongTon'] ?> <?= htmlspecialchars($t['DonViTinh']) ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <input type="number" name="SoLuongKe" class="form-control form-control-sm" value="10" min="1" placeholder="SL" required>
                    </div>
                    <div class="col-6">
                        <input type="text" name="LieuDung" class="form-control form-control-sm" placeholder="VD: Sáng 1 viên, tối 1 viên sau ăn">
                    </div>
                    <div class="col-3">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">+ Kê thuốc</button>
                    </div>
                </form>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tên thuốc / Lô</th>
                                <th class="text-center">SL</th>
                                <th>Liều dùng</th>
                                <?php if ($canEdit): ?><th class="text-center">Xóa</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($chiTietThuoc)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Chưa kê đơn thuốc.</td></tr>
                            <?php else: ?>
                                <?php foreach ($chiTietThuoc as $ct): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($ct['TenThuoc']) ?> <small class="text-muted">(<?= htmlspecialchars($ct['MaThuoc']) ?>)</small></div>
                                            <small class="text-muted">HSD: <?= date('d/m/Y', strtotime($ct['HanSuDung'])) ?> — <?= number_format((float)$ct['DonGiaBan'], 0, ',', '.') ?> đ/<?= htmlspecialchars($ct['DonViTinh']) ?></small>
                                        </td>
                                        <td class="text-center fw-bold"><?= (int)$ct['SoLuongKe'] ?></td>
                                        <td><?= htmlspecialchars($ct['LieuDung'] ?? '') ?></td>
                                        <?php if ($canEdit): ?>
                                        <td class="text-center">
                                            <a href="index.php?page=luotkham&action=del_thuoc&id=<?= urlencode($lk['MaLK'] ?? '') ?>&mathuoc=<?= urlencode($ct['MaThuoc']) ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Xóa thuốc này khỏi đơn và hoàn lại tồn kho?');">×</a>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Thanh chốt phiếu khám ở cuối trang -->
<?php if ($canEdit): ?>
<div class="card shadow-sm border-0 mt-4">
    <div class="card-body d-flex justify-content-end gap-2">
        <button type="submit" form="formKhamLamSang" name="TrangThaiLK" value="ChoKham" class="btn btn-outline-primary fw-semibold">
            <i class="bi bi-save me-1"></i> Lưu tạm phiếu khám
        </button>
        <button type="submit" form="formKhamLamSang" name="TrangThaiLK" value="ChoThanhToan" class="btn btn-success fw-bold"
                onclick="return confirm('Xác nhận hoàn thành khám bệnh để chuyển sang bộ phận Thu ngân thanh toán?');">
            <i class="bi bi-check2-all me-1"></i> Hoàn thành khám & Chuyển thu ngân
        </button>
    </div>
</div>

<script>
document.addEventListener('submit', function () {
    const tc = document.querySelector('textarea[name="TrieuChung"]');
    const cd = document.querySelector('textarea[name="ChanDoan"]');
    if (!tc || !cd) return;

    document.querySelectorAll('.sync-trieuchung').forEach(el => el.value = tc.value);
    document.querySelectorAll('.sync-chandoan').forEach(el => el.value = cd.value);
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layouts/user_footer.php'; ?>