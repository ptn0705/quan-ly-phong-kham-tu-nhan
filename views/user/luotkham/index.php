<?php
$pageTitle = "Quản lý Lượt khám & Tiếp nhận";
require_once __DIR__ . '/../../layouts/user_header.php';

$role          = $_SESSION['user']['VaiTro'] ?? '';
$selectedMaBN  = $selectedMaBN ?? trim($_GET['mabn'] ?? '');
$ngayKham      = ($role === 'LeTan') ? '' : ($ngayKham ?? ($_GET['ngay'] ?? date('Y-m-d')));
$maPK          = $maPK ?? ($_GET['mapk'] ?? '');
$trangThai     = $trangThai ?? ($_GET['trangthai'] ?? '');
$keyword       = $keyword ?? trim($_GET['keyword'] ?? '');
$dsLuotKham    = $dsLuotKham ?? [];
$dsBenhNhan    = $dsBenhNhan ?? [];
$dsPhongKham   = $dsPhongKham ?? [];
$dsBacSi       = $dsBacSi ?? [];
$dsDichVuKham  = $dsDichVuKham ?? [];
$dsLuotTruoc   = $dsLuotTruoc ?? [];

$statusMap = [
    'ChoKham'      => ['label' => 'Chờ khám',       'badge' => 'bg-warning text-dark'],
    'ChoThanhToan' => ['label' => 'Chờ thanh toán', 'badge' => 'bg-info text-dark'],
    'HoanTat'      => ['label' => 'Hoàn tất',       'badge' => 'bg-success'],
    'DaHuy'        => ['label' => 'Đã hủy',         'badge' => 'bg-secondary'],
];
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

<div class="row g-4">
    <!-- Cột trái: Form Tiếp nhận bệnh nhân (Dành cho Lễ tân) -->
    <?php if ($role === 'LeTan'): ?>
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white fw-bold">
                <i class="bi bi-person-plus-fill me-1"></i> TIẾP NHẬN LƯỢT KHÁM MỚI
            </div>
            <div class="card-body">
                <form method="POST" action="index.php?page=luotkham&action=create">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Bệnh nhân (*)</label>
                        <select name="MaBN" class="form-select" required
                                onchange="window.location.href='index.php?page=luotkham&mabn=' + encodeURIComponent(this.value);">
                            <option value="">-- Chọn bệnh nhân --</option>
                            <?php foreach ($dsBenhNhan as $bn): ?>
                                <option value="<?= htmlspecialchars($bn['MaBN']) ?>" <?= ($selectedMaBN === $bn['MaBN']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bn['MaBN'] . ' - ' . $bn['HoTen'] . ' (' . $bn['SoDienThoai'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Chưa có hồ sơ? <a href="index.php?page=benhnhan">Thêm bệnh nhân mới</a></div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Phòng khám bệnh (*)</label>
                        <select name="MaPK" class="form-select" required>
                            <option value="">-- Chọn phòng khám bệnh --</option>
                            <?php foreach ($dsPhongKham as $pk): ?>
                                <option value="<?= htmlspecialchars($pk['MaPK']) ?>">
                                    <?= htmlspecialchars($pk['TenPK']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Dịch vụ khám ban đầu (*)</label>
                        <select name="MaDV" class="form-select" required>
                            <option value="">-- Chọn dịch vụ khám --</option>
                            <?php foreach ($dsDichVuKham as $dv): ?>
                                <option value="<?= htmlspecialchars($dv['MaDV']) ?>">
                                    <?= htmlspecialchars($dv['TenDV']) ?> (<?= number_format((float)($dv['DonGiaDV'] ?? $dv['GiaDV'] ?? $dv['DonGia'] ?? 0), 0, ',', '.') ?> đ)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ngày khám</label>
                            <input type="date" name="NgayKham" class="form-control"
                                   value="<?= date('Y-m-d') ?>"
                                   min="<?= date('Y-m-d') ?>"
                                   max="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Bác sĩ chỉ định</label>
                            <select name="MaBacSi" class="form-select">
                                <option value="">-- Tự nhận --</option>
                                <?php foreach ($dsBacSi as $bs): ?>
                                    <option value="<?= htmlspecialchars($bs['MaND']) ?>">
                                        <?= htmlspecialchars($bs['HoTen']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <?php if (!empty($dsLuotTruoc)): ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-primary">Tái khám từ lượt trước (Tùy chọn)</label>
                        <select name="MaLKTruoc" class="form-select">
                            <option value="">-- Khám mới (Không phải tái khám) --</option>
                            <?php foreach ($dsLuotTruoc as $prev): ?>
                                <option value="<?= htmlspecialchars($prev['MaLK']) ?>">
                                    <?= htmlspecialchars($prev['MaLK'] . ' (' . date('d/m/Y', strtotime($prev['NgayKham'])) . ') - ' . ($prev['ChanDoan'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Triệu chứng ban đầu</label>
                        <textarea name="TrieuChung" class="form-control" rows="2" placeholder="VD: Sốt nhẹ, đau họng 2 ngày..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Cấp số & Tạo lượt khám
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Cột phải: Danh sách lượt khám -->
    <div class="<?= ($role === 'LeTan') ? 'col-lg-8' : 'col-12' ?>">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <form method="GET" action="index.php" class="row g-2 align-items-center">
                    <input type="hidden" name="page" value="luotkham">

                    <?php if ($role !== 'LeTan'): ?>
                    <div class="col-md-3">
                        <input type="date" name="ngay" class="form-control form-control-sm" value="<?= htmlspecialchars($ngayKham) ?>">
                    </div>
                    <?php endif; ?>

                    <div class="<?= ($role === 'LeTan') ? 'col-md-4' : 'col-md-3' ?>">
                        <select name="mapk" class="form-select form-select-sm">
                            <option value="">-- Tất cả phòng --</option>
                            <?php foreach ($dsPhongKham as $pk): ?>
                                <option value="<?= htmlspecialchars($pk['MaPK']) ?>" <?= ($maPK === $pk['MaPK']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pk['TenPK']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="<?= ($role === 'LeTan') ? 'col-md-4' : 'col-md-3' ?>">
                        <select name="trangthai" class="form-select form-select-sm">
                            <option value="">-- Tất cả trạng thái --</option>
                            <?php foreach ($statusMap as $k => $st): ?>
                                <option value="<?= $k ?>" <?= ($trangThai === $k) ? 'selected' : '' ?>><?= $st['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="<?= ($role === 'LeTan') ? 'col-md-4' : 'col-md-3' ?> d-flex gap-1">
                        <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Mã LK / Tên BN..." value="<?= htmlspecialchars($keyword) ?>">
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap">Lọc</button>
                        <a href="index.php?page=luotkham<?= ($role !== 'LeTan') ? '&ngay=' : '' ?>" class="btn btn-sm btn-outline-secondary text-nowrap">Tất cả</a>
                    </div>
                </form>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>STT</th>
                                <th>Mã LK</th>
                                <th>Bệnh nhân</th>
                                <th>Phòng khám / Bác sĩ</th>
                                <th>Dịch vụ khám</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dsLuotKham)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Không có lượt khám nào phù hợp bộ lọc.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dsLuotKham as $lk): ?>
                                    <?php $st = $statusMap[$lk['TrangThaiLK']] ?? ['label' => $lk['TrangThaiLK'], 'badge' => 'bg-secondary']; ?>
                                    <tr>
                                        <td><span class="badge bg-dark fs-6">#<?= (int)$lk['SoThuTu'] ?></span></td>
                                        <td class="fw-bold text-primary">
                                            <?= htmlspecialchars($lk['MaLK']) ?>
                                            <div class="small text-muted fw-normal"><?= date('d/m/Y', strtotime($lk['NgayKham'])) ?></div>
                                            <?php if (!empty($lk['MaLKTruoc'])): ?>
                                                <div class="small text-muted">Tái khám: <?= htmlspecialchars($lk['MaLKTruoc']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($lk['TenBenhNhan']) ?></div>
                                            <div class="small text-muted"><?= htmlspecialchars($lk['MaBN'] . ' - ' . $lk['SdtBenhNhan']) ?></div>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars($lk['TenPK']) ?></div>
                                            <div class="small text-muted">BS: <?= htmlspecialchars($lk['TenBacSi'] ?? 'Chưa gán') ?></div>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars($lk['TenDichVuKham']) ?></div>
                                            <div class="small text-success fw-semibold"><?= number_format((float)$lk['GiaKham'], 0, ',', '.') ?> đ</div>
                                        </td>
                                        <td><span class="badge <?= $st['badge'] ?>"><?= $st['label'] ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <?php if ($role === 'BacSi' && $lk['TrangThaiLK'] !== 'DaHuy'): ?>
                                                <a href="index.php?page=luotkham&action=kham&id=<?= urlencode($lk['MaLK']) ?>" class="btn btn-sm btn-primary fw-semibold">
                                                    <i class="bi bi-stethoscope me-1"></i>
                                                    <?= ($lk['TrangThaiLK'] === 'ChoKham') ? 'Khám bệnh' : 'Xem phiếu' ?>
                                                </a>
                                            <?php elseif ($role === 'LeTan'): ?>
                                                <a href="index.php?page=luotkham&action=kham&id=<?= urlencode($lk['MaLK']) ?>" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                                                <?php if ($lk['TrangThaiLK'] === 'ChoKham'): ?>
                                                    <a href="index.php?page=luotkham&action=cancel&id=<?= urlencode($lk['MaLK']) ?>"
                                                       class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('Xác nhận hủy lượt khám <?= htmlspecialchars($lk['MaLK']) ?>?');">Hủy</a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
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

<?php require_once __DIR__ . '/../../layouts/user_footer.php'; ?>