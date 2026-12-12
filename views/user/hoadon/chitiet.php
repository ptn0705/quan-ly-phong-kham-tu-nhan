<?php
$hd            = $hd ?? [];
$chiTietDichVu = $chiTietDichVu ?? [];
$chiTietThuoc  = $chiTietThuoc ?? [];

$pageTitle = "Chi tiết Hóa đơn - " . htmlspecialchars($hd['MaHD'] ?? '');
require_once __DIR__ . '/../../layouts/user_header.php';

$role       = $_SESSION['user']['VaiTro'] ?? '';
$canCollect = in_array($role, ['ThuNgan', 'Admin']);
$ptLabel    = in_array((string)($hd['PhuongThucRaw'] ?? ''), ['ChuyenKhoan', 'Chuyển khoản']) ? 'Chuyển khoản' : 'Tiền mặt';
?>

<style>
@media print {
    nav, .no-print, .alert { display: none !important; }
    body { background: #fff !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<div class="mb-3 d-flex justify-content-between align-items-center no-print">
    <a href="index.php?page=hoadon" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách hóa đơn
    </a>
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">
        <i class="bi bi-printer-fill me-1"></i> In phiếu thu / Hóa đơn
    </button>
</div>

<?php if (!empty($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show no-print">
        <?= htmlspecialchars($_SESSION['success_msg']); unset($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['err_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show no-print">
        <?= htmlspecialchars($_SESSION['err_msg']); unset($_SESSION['err_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 mx-auto" style="max-width: 860px;">
    <div class="card-body p-4">
        <!-- Tiêu đề phòng khám & Hóa đơn -->
        <div class="row border-bottom pb-3 mb-3 align-items-center">
            <div class="col-7">
                <h5 class="fw-bold text-primary mb-1">PHÒNG KHÁM ĐA KHOA TƯ NHÂN</h5>
                <div class="small text-muted">Phiếu thu viện phí & Đơn thuốc điều trị</div>
            </div>
            <div class="col-5 text-end">
                <h5 class="fw-bold mb-1">HÓA ĐƠN: <?= htmlspecialchars($hd['MaHD'] ?? '') ?></h5>
                <div class="small text-muted">Ngày lập: <?= !empty($hd['NgayLap']) ? date('d/m/Y H:i', strtotime($hd['NgayLap'])) : '' ?></div>
                <div class="mt-1">
                    <?php if (!empty($hd['IsPaid'])): ?>
                        <span class="badge bg-success">ĐÃ THANH TOÁN (<?= $ptLabel ?>)</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">CHƯA THANH TOÁN</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Thông tin hành chính -->
        <div class="row bg-light p-3 rounded border mb-4 small">
            <div class="col-md-6 mb-1"><strong>Bệnh nhân:</strong> <?= htmlspecialchars($hd['TenBenhNhan'] ?? '') ?> (<?= htmlspecialchars($hd['MaBN'] ?? '') ?>)</div>
            <div class="col-md-6 mb-1"><strong>Giới tính / Ngày sinh:</strong> <?= htmlspecialchars(($hd['GioiTinh'] ?? '') . ' - ' . ($hd['NgaySinh'] ?? '')) ?></div>
            <div class="col-md-6 mb-1"><strong>Số điện thoại:</strong> <?= htmlspecialchars($hd['SdtBenhNhan'] ?? '') ?></div>
            <div class="col-md-6 mb-1"><strong>Địa chỉ:</strong> <?= htmlspecialchars($hd['DiaChi'] ?? '') ?></div>
            <div class="col-md-6 mb-1"><strong>Mã lượt khám:</strong> <?= htmlspecialchars($hd['MaLK'] ?? '') ?> — <?= htmlspecialchars($hd['TenPK'] ?? '') ?></div>
            <div class="col-md-6 mb-1"><strong>Bác sĩ khám:</strong> <?= htmlspecialchars($hd['TenBacSi'] ?? '') ?></div>
            <div class="col-12 mt-1"><strong>Chẩn đoán:</strong> <?= htmlspecialchars($hd['ChanDoan'] ?? 'Không ghi nhận') ?></div>
        </div>

        <!-- Bảng kê chi tiết các khoản thu -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;" class="text-center">STT</th>
                        <th>Nội dung dịch vụ / Thuốc điều trị</th>
                        <th class="text-center" style="width: 90px;">ĐVT</th>
                        <th class="text-center" style="width: 70px;">SL</th>
                        <th class="text-end" style="width: 130px;">Đơn giá</th>
                        <th class="text-end" style="width: 140px;">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $stt = 1; ?>
                    <!-- 1. Tiền khám ban đầu -->
                    <tr>
                        <td class="text-center"><?= $stt++ ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($hd['TenDichVuKham'] ?? 'Khám lâm sàng') ?></div>
                            <small class="text-muted">Phí khám bệnh ban đầu</small>
                        </td>
                        <td class="text-center">Lần</td>
                        <td class="text-center">1</td>
                        <td class="text-end"><?= number_format((float)($hd['TienKham'] ?? 0), 0, ',', '.') ?> đ</td>
                        <td class="text-end fw-semibold"><?= number_format((float)($hd['TienKham'] ?? 0), 0, ',', '.') ?> đ</td>
                    </tr>

                    <!-- 2. Dịch vụ cận lâm sàng -->
                    <?php foreach ($chiTietDichVu as $dv): ?>
                        <?php $thanhTienDv = (int)$dv['SoLuong'] * (float)$dv['DonGia']; ?>
                        <tr>
                            <td class="text-center"><?= $stt++ ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($dv['TenDV']) ?></div>
                                <small class="text-muted">Dịch vụ cận lâm sàng</small>
                            </td>
                            <td class="text-center">Lần</td>
                            <td class="text-center"><?= (int)$dv['SoLuong'] ?></td>
                            <td class="text-end"><?= number_format((float)$dv['DonGia'], 0, ',', '.') ?> đ</td>
                            <td class="text-end fw-semibold"><?= number_format($thanhTienDv, 0, ',', '.') ?> đ</td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- 3. Thuốc điều trị -->
                    <?php foreach ($chiTietThuoc as $t): ?>
                        <?php $thanhTienThuoc = (int)$t['SoLuongKe'] * (float)$t['DonGiaBan']; ?>
                        <tr>
                            <td class="text-center"><?= $stt++ ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($t['TenThuoc']) ?> <small class="text-muted">(<?= htmlspecialchars($t['MaThuoc']) ?>)</small></div>
                                <small class="text-muted">Liều dùng: <?= htmlspecialchars($t['LieuDung'] ?? '') ?></small>
                            </td>
                            <td class="text-center"><?= htmlspecialchars($t['DonViTinh'] ?? '') ?></td>
                            <td class="text-center"><?= (int)$t['SoLuongKe'] ?></td>
                            <td class="text-end"><?= number_format((float)$t['DonGiaBan'], 0, ',', '.') ?> đ</td>
                            <td class="text-end fw-semibold"><?= number_format($thanhTienThuoc, 0, ',', '.') ?> đ</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tổng hợp tiền -->
        <div class="row justify-content-end">
            <div class="col-md-6">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Tiền khám bệnh:</td>
                        <td class="text-end fw-semibold"><?= number_format((float)($hd['TienKham'] ?? 0), 0, ',', '.') ?> đ</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tiền dịch vụ cận lâm sàng:</td>
                        <td class="text-end fw-semibold"><?= number_format((float)($hd['TienDichVu'] ?? 0), 0, ',', '.') ?> đ</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tiền thuốc điều trị:</td>
                        <td class="text-end fw-semibold"><?= number_format((float)($hd['TienThuoc'] ?? 0), 0, ',', '.') ?> đ</td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold fs-5 text-dark pt-2">TỔNG CỘNG:</td>
                        <td class="text-end fw-bold fs-5 text-danger pt-2"><?= number_format((float)($hd['TongTien'] ?? 0), 0, ',', '.') ?> đ</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Chân trang chữ ký khi in -->
        <div class="row mt-4 pt-3 border-top text-center small">
            <div class="col-6">
                <div class="fw-semibold">Bệnh nhân / Người nộp tiền</div>
                <div class="text-muted fst-italic">(Ký và ghi rõ họ tên)</div>
            </div>
            <div class="col-6">
                <div class="fw-semibold">Thu ngân lập phiếu</div>
                <div class="text-muted fst-italic mb-4"><?= htmlspecialchars($hd['TenThuNgan'] ?? 'Bộ phận Thu ngân') ?></div>
            </div>
        </div>

        <!-- Nút xác nhận thanh toán nếu hóa đơn chưa thu tiền -->
        <?php if (empty($hd['IsPaid']) && $canCollect): ?>
        <div class="mt-4 pt-3 border-top d-flex justify-content-end no-print">
            <form method="POST" action="index.php?page=hoadon&action=pay" class="d-flex align-items-center gap-2">
                <input type="hidden" name="MaHD" value="<?= htmlspecialchars($hd['MaHD'] ?? '') ?>">
                <select name="PhuongThucTT" class="form-select">
                    <option value="TienMat" <?= ($ptLabel === 'Tiền mặt') ? 'selected' : '' ?>>Tiền mặt</option>
                    <option value="ChuyenKhoan" <?= ($ptLabel === 'Chuyển khoản') ? 'selected' : '' ?>>Chuyển khoản</option>
                </select>
                <button type="submit" class="btn btn-success fw-bold text-nowrap"
                        onclick="return confirm('Xác nhận đã nhận đủ <?= number_format((float)($hd['TongTien'] ?? 0), 0, ',', '.') ?> đ từ bệnh nhân?');">
                    <i class="bi bi-check-circle-fill me-1"></i> Xác nhận đã thanh toán
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/user_footer.php'; ?>