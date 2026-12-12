<?php
$pageTitle = "Quản lý Hóa đơn & Thu ngân";
require_once __DIR__ . '/../../layouts/user_header.php';

$role           = $_SESSION['user']['VaiTro'] ?? '';
$canCollect     = in_array($role, ['ThuNgan', 'Admin']);
$trangThai      = $trangThai ?? ($_GET['trangthai'] ?? '');
$keyword        = $keyword ?? trim($_GET['keyword'] ?? '');
$dsChoThanhToan = $dsChoThanhToan ?? [];
$dsHoaDon       = $dsHoaDon ?? [];
?>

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

<!-- Khối 1: Lượt khám đã khám xong - Chờ lập hóa đơn -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-warning text-dark fw-bold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-hourglass-split me-1"></i> LƯỢT KHÁM CHỜ LẬP HÓA ĐƠN & THU TIỀN</span>
        <span class="badge bg-dark"><?= count($dsChoThanhToan) ?> lượt chờ</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã LK</th>
                        <th>Bệnh nhân</th>
                        <th>Phòng / Bác sĩ</th>
                        <th class="text-end">Tiền khám</th>
                        <th class="text-end">Cận lâm sàng</th>
                        <th class="text-end">Tiền thuốc</th>
                        <th class="text-end">Tổng cộng</th>
                        <?php if ($canCollect): ?><th class="text-end">Thao tác thu ngân</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsChoThanhToan)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Không có lượt khám nào đang chờ thanh toán.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsChoThanhToan as $lk): ?>
                            <tr>
                                <td class="fw-bold text-primary">
                                    <?= htmlspecialchars($lk['MaLK']) ?>
                                    <div class="small text-muted fw-normal"><?= date('d/m/Y', strtotime($lk['NgayKham'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($lk['TenBenhNhan']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($lk['MaBN'] . ' - ' . $lk['SdtBenhNhan']) ?></div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($lk['TenPK']) ?></div>
                                    <div class="small text-muted">BS: <?= htmlspecialchars($lk['TenBacSi'] ?? 'Chưa gán') ?></div>
                                </td>
                                <td class="text-end"><?= number_format($lk['TienKham'], 0, ',', '.') ?> đ</td>
                                <td class="text-end"><?= number_format($lk['TienDichVu'], 0, ',', '.') ?> đ</td>
                                <td class="text-end"><?= number_format($lk['TienThuoc'], 0, ',', '.') ?> đ</td>
                                <td class="text-end fw-bold text-danger fs-6"><?= number_format($lk['TongTien'], 0, ',', '.') ?> đ</td>
                                <?php if ($canCollect): ?>
                                <td class="text-end text-nowrap">
                                    <form method="POST" action="index.php?page=hoadon&action=create" class="d-inline-flex align-items-center gap-1">
                                        <input type="hidden" name="MaLK" value="<?= htmlspecialchars($lk['MaLK']) ?>">
                                        <select name="PhuongThucTT" class="form-select form-select-sm" style="width: 130px;">
                                            <option value="TienMat">Tiền mặt</option>
                                            <option value="ChuyenKhoan">Chuyển khoản</option>
                                        </select>
                                        <button type="submit" name="pay_now" value="0" class="btn btn-sm btn-outline-primary fw-semibold">
                                            Lập HĐ
                                        </button>
                                        <button type="submit" name="pay_now" value="1" class="btn btn-sm btn-success fw-bold"
                                                onclick="return confirm('Xác nhận đã thu đủ <?= number_format($lk['TongTien'], 0, ',', '.') ?> đ cho lượt khám <?= htmlspecialchars($lk['MaLK']) ?>?');">
                                            Thu tiền ngay
                                        </button>
                                    </form>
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

<!-- Khối 2: Danh sách hóa đơn đã lập -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold text-primary"><i class="bi bi-receipt-cutoff me-1"></i> DANH SÁCH HÓA ĐƠN ĐÃ LẬP</span>
        <form method="GET" action="index.php" class="d-flex gap-2">
            <input type="hidden" name="page" value="hoadon">
            <select name="trangthai" class="form-select form-select-sm">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="unpaid" <?= ($trangThai === 'unpaid') ? 'selected' : '' ?>>Chưa thanh toán</option>
                <option value="paid" <?= ($trangThai === 'paid') ? 'selected' : '' ?>>Đã thanh toán</option>
            </select>
            <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã HĐ / Mã LK / Tên BN..." value="<?= htmlspecialchars($keyword) ?>">
            <button type="submit" class="btn btn-sm btn-primary text-nowrap">Lọc</button>
            <a href="index.php?page=hoadon" class="btn btn-sm btn-outline-secondary text-nowrap">Tất cả</a>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã HĐ</th>
                        <th>Mã LK</th>
                        <th>Ngày lập</th>
                        <th>Bệnh nhân</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsHoaDon)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Chưa có hóa đơn nào phù hợp.</td></tr>
                    <?php else: ?>
                        <?php foreach ($dsHoaDon as $hd): ?>
                            <?php
                                $ptLabel = in_array((string)$hd['PhuongThucRaw'], ['ChuyenKhoan', 'Chuyển khoản']) ? 'Chuyển khoản' : 'Tiền mặt';
                            ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($hd['MaHD']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($hd['MaLK']) ?></span></td>
                                <td><?= !empty($hd['NgayLap']) ? date('d/m/Y H:i', strtotime($hd['NgayLap'])) : '' ?></td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($hd['TenBenhNhan']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($hd['MaBN'] . ' - ' . $hd['SdtBenhNhan']) ?></div>
                                </td>
                                <td class="text-end fw-bold text-success"><?= number_format((float)$hd['TongTien'], 0, ',', '.') ?> đ</td>
                                <td><span class="small"><?= $ptLabel ?></span></td>
                                <td>
                                    <?php if ($hd['IsPaid']): ?>
                                        <span class="badge bg-success">Đã thanh toán</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Chưa thanh toán</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="index.php?page=hoadon&action=detail&id=<?= urlencode($hd['MaHD']) ?>" class="btn btn-sm btn-outline-primary fw-semibold">
                                        <i class="bi bi-printer me-1"></i> Chi tiết / In
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/user_footer.php'; ?>