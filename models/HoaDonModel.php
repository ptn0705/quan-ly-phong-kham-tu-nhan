<?php
class HoaDonModel {
    private $conn;
    private $schema;

    public function __construct($db) {
        $this->conn = $db;
        $this->schema = $this->detectSchema();
    }

    // Tự động nhận diện tên cột thực tế của bảng hoadon để tránh lệch schema
    private function detectSchema() {
        $map = [
            'cashierCol' => 'MaThuNgan',
            'methodCol'  => 'PhuongThucTT',
            'statusCol'  => 'TrangThaiTT',
            'isNumericStatus' => false,
            'methodValues' => ['TienMat' => 'TienMat', 'ChuyenKhoan' => 'ChuyenKhoan'],
            'statusValues' => ['unpaid' => 'ChuaThanhToan', 'paid' => 'DaThanhToan']
        ];

        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM hoadon")->fetchAll(PDO::FETCH_ASSOC);
            $colNames = array_column($cols, 'Field');

            if (!in_array('MaThuNgan', $colNames) && in_array('MaND', $colNames)) {
                $map['cashierCol'] = 'MaND';
            } elseif (!in_array('MaThuNgan', $colNames) && !in_array('MaND', $colNames)) {
                $map['cashierCol'] = null;
            }

            if (!in_array('PhuongThucTT', $colNames) && in_array('HinhThucTT', $colNames)) {
                $map['methodCol'] = 'HinhThucTT';
            } elseif (!in_array('PhuongThucTT', $colNames) && !in_array('HinhThucTT', $colNames)) {
                $map['methodCol'] = null;
            }

            if (!in_array('TrangThaiTT', $colNames) && in_array('TrangThai', $colNames)) {
                $map['statusCol'] = 'TrangThai';
            } elseif (!in_array('TrangThaiTT', $colNames) && !in_array('TrangThai', $colNames)) {
                $map['statusCol'] = null;
            }

            foreach ($cols as $c) {
                if ($c['Field'] === $map['statusCol']) {
                    if (stripos($c['Type'], 'int') !== false) {
                        $map['isNumericStatus'] = true;
                        $map['statusValues'] = ['unpaid' => 0, 'paid' => 1];
                    }
                }
                if ($c['Field'] === $map['methodCol'] && stripos($c['Type'], 'Chuyển khoản') !== false) {
                    $map['methodValues'] = ['TienMat' => 'Tiền mặt', 'ChuyenKhoan' => 'Chuyển khoản'];
                }
            }
        } catch (Exception $e) {
            // Giữ nguyên cấu hình mặc định nếu không đọc được metadata
        }

        return $map;
    }

    // Sinh mã hóa đơn tự động (HD001, HD002...)
    public function generateNewId() {
        $stmt = $this->conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaHD, 3) AS UNSIGNED)), 0) + 1 FROM hoadon");
        $next = $stmt->fetchColumn();
        return 'HD' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    // Lấy danh sách lượt khám đã khám xong (ChoThanhToan) nhưng chưa lập hóa đơn
    public function getLuotKhamChoThanhToan() {
        $sql = "SELECT lk.MaLK, lk.NgayKham, lk.SoThuTu, lk.ChanDoan, lk.GiaKham AS TienKham,
                       bn.MaBN, bn.HoTenBN AS TenBenhNhan, bn.SoDienThoai AS SdtBenhNhan,
                       pk.TenPK,
                       nd.HoTen AS TenBacSi,
                       dv.TenDV AS TenDichVuKham,
                       COALESCE((SELECT SUM(ctdv.SoLuong * ctdv.DonGia) FROM chitiet_dichvu ctdv WHERE ctdv.MaLK = lk.MaLK), 0) AS TienDichVu,
                       COALESCE((SELECT SUM(ctdt.SoLuongKe * ctdt.DonGiaBan) FROM chitiet_donthuoc ctdt WHERE ctdt.MaLK = lk.MaLK), 0) AS TienThuoc
                FROM luotkham lk
                JOIN benhnhan bn ON lk.MaBN = bn.MaBN
                JOIN phongkham pk ON lk.MaPK = pk.MaPK
                JOIN dichvu dv ON lk.MaDV = dv.MaDV
                LEFT JOIN nguoidung nd ON lk.MaBacSi = nd.MaND
                LEFT JOIN hoadon hd ON lk.MaLK = hd.MaLK
                WHERE lk.TrangThaiLK = 'ChoThanhToan' AND hd.MaHD IS NULL
                ORDER BY lk.NgayKham DESC, lk.MaLK DESC";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['TienKham']   = (float)$r['TienKham'];
            $r['TienDichVu'] = (float)$r['TienDichVu'];
            $r['TienThuoc']  = (float)$r['TienThuoc'];
            $r['TongTien']   = $r['TienKham'] + $r['TienDichVu'] + $r['TienThuoc'];
        }
        return $rows;
    }

    // Lấy danh sách hóa đơn đã lập
    public function getAll($trangThai = '', $keyword = '') {
        $cashierCol = $this->schema['cashierCol'];
        $methodCol  = $this->schema['methodCol'];
        $statusCol  = $this->schema['statusCol'];

        $selectCashier = $cashierCol ? "tn.HoTen AS TenThuNgan," : "NULL AS TenThuNgan,";
        $joinCashier   = $cashierCol ? "LEFT JOIN nguoidung tn ON hd.{$cashierCol} = tn.MaND" : "";
        $selectMethod  = $methodCol ? "hd.{$methodCol} AS PhuongThucRaw," : "'TienMat' AS PhuongThucRaw,";
        $selectStatus  = $statusCol ? "hd.{$statusCol} AS TrangThaiRaw," : "'DaThanhToan' AS TrangThaiRaw,";

        $sql = "SELECT hd.*,
                       {$selectCashier}
                       {$selectMethod}
                       {$selectStatus}
                       lk.NgayKham,
                       bn.MaBN, bn.HoTenBN AS TenBenhNhan, bn.SoDienThoai AS SdtBenhNhan,
                       pk.TenPK
                FROM hoadon hd
                JOIN luotkham lk ON hd.MaLK = lk.MaLK
                JOIN benhnhan bn ON lk.MaBN = bn.MaBN
                JOIN phongkham pk ON lk.MaPK = pk.MaPK
                {$joinCashier}
                WHERE 1=1";
        $params = [];

        if ($trangThai !== '' && $statusCol) {
            $dbStatusVal = ($trangThai === 'paid')
                ? $this->schema['statusValues']['paid']
                : $this->schema['statusValues']['unpaid'];
            $sql .= " AND hd.{$statusCol} = :trangThai";
            $params[':trangThai'] = $dbStatusVal;
        }

        if ($keyword !== '') {
            $sql .= " AND (hd.MaHD LIKE :kw OR hd.MaLK LIKE :kw OR bn.MaBN LIKE :kw OR bn.HoTenBN LIKE :kw OR bn.SoDienThoai LIKE :kw)";
            $params[':kw'] = "%$keyword%";
        }

        $sql .= " ORDER BY hd.NgayLap DESC, hd.MaHD DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['IsPaid'] = $this->normalizeIsPaid($r['TrangThaiRaw']);
        }
        return $rows;
    }

    // Lấy chi tiết 1 hóa đơn
    public function getById($maHD) {
        $cashierCol = $this->schema['cashierCol'];
        $methodCol  = $this->schema['methodCol'];
        $statusCol  = $this->schema['statusCol'];

        $selectCashier = $cashierCol ? "tn.HoTen AS TenThuNgan," : "NULL AS TenThuNgan,";
        $joinCashier   = $cashierCol ? "LEFT JOIN nguoidung tn ON hd.{$cashierCol} = tn.MaND" : "";
        $selectMethod  = $methodCol ? "hd.{$methodCol} AS PhuongThucRaw," : "'TienMat' AS PhuongThucRaw,";
        $selectStatus  = $statusCol ? "hd.{$statusCol} AS TrangThaiRaw," : "'DaThanhToan' AS TrangThaiRaw,";

        $sql = "SELECT hd.*,
                       {$selectCashier}
                       {$selectMethod}
                       {$selectStatus}
                       lk.NgayKham, lk.SoThuTu, lk.TrieuChung, lk.ChanDoan, lk.TrangThaiLK,
                       bn.MaBN, bn.HoTenBN AS TenBenhNhan, bn.GioiTinh, bn.NgaySinh, bn.SoDienThoai AS SdtBenhNhan, bn.DiaChi,
                       pk.TenPK,
                       bs.HoTen AS TenBacSi,
                       dv.TenDV AS TenDichVuKham
                FROM hoadon hd
                JOIN luotkham lk ON hd.MaLK = lk.MaLK
                JOIN benhnhan bn ON lk.MaBN = bn.MaBN
                JOIN phongkham pk ON lk.MaPK = pk.MaPK
                JOIN dichvu dv ON lk.MaDV = dv.MaDV
                LEFT JOIN nguoidung bs ON lk.MaBacSi = bs.MaND
                {$joinCashier}
                WHERE hd.MaHD = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maHD]);
        $hd = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($hd) {
            $hd['IsPaid'] = $this->normalizeIsPaid($hd['TrangThaiRaw']);
        }
        return $hd;
    }

    private function normalizeIsPaid($rawVal) {
        if ($this->schema['isNumericStatus']) {
            return ((int)$rawVal === 1);
        }
        return in_array((string)$rawVal, ['DaThanhToan', 'Đã thanh toán', '1'], true);
    }

    // Lập hóa đơn từ lượt khám (hỗ trợ cả lập hóa đơn chờ thu và thu tiền ngay)
    public function createFromVisit($maLK, $maThuNgan, $phuongThuc = 'TienMat', $payNow = false) {
        $this->conn->beginTransaction();
        try {
            $stmtLk = $this->conn->prepare("SELECT MaLK, GiaKham, TrangThaiLK FROM luotkham WHERE MaLK = ? FOR UPDATE");
            $stmtLk->execute([$maLK]);
            $lk = $stmtLk->fetch(PDO::FETCH_ASSOC);

            if (!$lk) {
                throw new Exception("Không tìm thấy lượt khám {$maLK}!");
            }
            if ($lk['TrangThaiLK'] !== 'ChoThanhToan') {
                throw new Exception("Lượt khám {$maLK} không ở trạng thái Chờ thanh toán!");
            }

            $stmtCheck = $this->conn->prepare("SELECT MaHD FROM hoadon WHERE MaLK = ?");
            $stmtCheck->execute([$maLK]);
            if ($existing = $stmtCheck->fetch(PDO::FETCH_ASSOC)) {
                $this->conn->commit();
                return $existing['MaHD'];
            }

            $stmtDv = $this->conn->prepare("SELECT COALESCE(SUM(SoLuong * DonGia), 0) FROM chitiet_dichvu WHERE MaLK = ?");
            $stmtDv->execute([$maLK]);
            $tienDichVu = round((float)$stmtDv->fetchColumn(), 2);

            $stmtThuoc = $this->conn->prepare("SELECT COALESCE(SUM(SoLuongKe * DonGiaBan), 0) FROM chitiet_donthuoc WHERE MaLK = ?");
            $stmtThuoc->execute([$maLK]);
            $tienThuoc = round((float)$stmtThuoc->fetchColumn(), 2);

            $tienKham = round((float)$lk['GiaKham'], 2);
            // Đảm bảo khớp tuyệt đối ràng buộc CHECK (TongTien = TienKham + TienDichVu + TienThuoc)
            $tongTien = round($tienKham + $tienDichVu + $tienThuoc, 2);

            $maHD = $this->generateNewId();

            $cols   = ['MaHD', 'NgayLap', 'TienKham', 'TienDichVu', 'TienThuoc', 'TongTien', 'MaLK'];
            $holders = [':MaHD', 'NOW()', ':TienKham', ':TienDichVu', ':TienThuoc', ':TongTien', ':MaLK'];
            $params = [
                ':MaHD'       => $maHD,
                ':TienKham'   => $tienKham,
                ':TienDichVu' => $tienDichVu,
                ':TienThuoc'  => $tienThuoc,
                ':TongTien'   => $tongTien,
                ':MaLK'       => $maLK
            ];

            if ($this->schema['cashierCol']) {
                $cols[] = $this->schema['cashierCol'];
                $holders[] = ':MaThuNgan';
                $params[':MaThuNgan'] = ($maThuNgan !== '') ? $maThuNgan : null;
            }

            if ($this->schema['methodCol']) {
                $methodKey = ($phuongThuc === 'ChuyenKhoan') ? 'ChuyenKhoan' : 'TienMat';
                $cols[] = $this->schema['methodCol'];
                $holders[] = ':PhuongThuc';
                $params[':PhuongThuc'] = $this->schema['methodValues'][$methodKey];
            }

            if ($this->schema['statusCol']) {
                $cols[] = $this->schema['statusCol'];
                $holders[] = ':TrangThai';
                $params[':TrangThai'] = $payNow
                    ? $this->schema['statusValues']['paid']
                    : $this->schema['statusValues']['unpaid'];
            }

            $sqlIns = "INSERT INTO hoadon (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $holders) . ")";
            $stmtIns = $this->conn->prepare($sqlIns);
            $stmtIns->execute($params);

            if ($payNow) {
                $stmtUpdLk = $this->conn->prepare("UPDATE luotkham SET TrangThaiLK = 'HoanTat' WHERE MaLK = ?");
                $stmtUpdLk->execute([$maLK]);
            }

            $this->conn->commit();
            return $maHD;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    // Xác nhận đã thanh toán cho hóa đơn đang chờ thu tiền
    public function confirmPayment($maHD, $maThuNgan, $phuongThuc = 'TienMat') {
        $this->conn->beginTransaction();
        try {
            $stmtHd = $this->conn->prepare("SELECT MaHD, MaLK FROM hoadon WHERE MaHD = ? FOR UPDATE");
            $stmtHd->execute([$maHD]);
            $hd = $stmtHd->fetch(PDO::FETCH_ASSOC);

            if (!$hd) {
                throw new Exception("Không tìm thấy hóa đơn {$maHD}!");
            }

            $sets   = [];
            $params = [':MaHD' => $maHD];

            if ($this->schema['statusCol']) {
                $sets[] = "{$this->schema['statusCol']} = :TrangThai";
                $params[':TrangThai'] = $this->schema['statusValues']['paid'];
            }
            if ($this->schema['methodCol']) {
                $methodKey = ($phuongThuc === 'ChuyenKhoan') ? 'ChuyenKhoan' : 'TienMat';
                $sets[] = "{$this->schema['methodCol']} = :PhuongThuc";
                $params[':PhuongThuc'] = $this->schema['methodValues'][$methodKey];
            }
            if ($this->schema['cashierCol'] && $maThuNgan !== '') {
                $sets[] = "{$this->schema['cashierCol']} = :MaThuNgan";
                $params[':MaThuNgan'] = $maThuNgan;
            }

            if (!empty($sets)) {
                $sqlUpd = "UPDATE hoadon SET " . implode(', ', $sets) . " WHERE MaHD = :MaHD";
                $stmtUpd = $this->conn->prepare($sqlUpd);
                $stmtUpd->execute($params);
            }

            $stmtLk = $this->conn->prepare("UPDATE luotkham SET TrangThaiLK = 'HoanTat' WHERE MaLK = ?");
            $stmtLk->execute([$hd['MaLK']]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}