<?php
class LuotKhamModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Lấy danh sách lượt khám theo ngày, phòng khám, trạng thái và từ khóa
    public function getAll($ngayKham = '', $maPK = '', $trangThai = '', $keyword = '') {
        $sql = "SELECT lk.*,
                       bn.HoTenBN AS TenBenhNhan,
                       bn.SoDienThoai AS SdtBenhNhan,
                       pk.TenPK,
                       nd.HoTen AS TenBacSi,
                       dv.TenDV AS TenDichVuKham
                FROM luotkham lk
                JOIN benhnhan bn ON lk.MaBN = bn.MaBN
                JOIN phongkham pk ON lk.MaPK = pk.MaPK
                JOIN dichvu dv ON lk.MaDV = dv.MaDV
                LEFT JOIN nguoidung nd ON lk.MaBacSi = nd.MaND
                WHERE 1=1";
        $params = [];

        if ($ngayKham !== '') {
            $sql .= " AND DATE(lk.NgayKham) = :ngayKham";
            $params[':ngayKham'] = $ngayKham;
        }
        if ($maPK !== '') {
            $sql .= " AND lk.MaPK = :maPK";
            $params[':maPK'] = $maPK;
        }
        if ($trangThai !== '') {
            $sql .= " AND lk.TrangThai = :trangThai";
            $params[':trangThai'] = $trangThai;
        }
        if ($keyword !== '') {
            $sql .= " AND (lk.MaLK LIKE :kw OR bn.MaBN LIKE :kw OR bn.HoTenBN LIKE :kw OR bn.SoDienThoai LIKE :kw)";
            $params[':kw'] = "%$keyword%";
        }

        $sql .= " ORDER BY lk.NgayKham DESC, lk.MaPK ASC, lk.SoThuTu ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Lấy chi tiết 1 lượt khám
    public function getById($maLK) {
        $sql = "SELECT lk.*,
                       bn.HoTenBN AS TenBenhNhan,
                       bn.GioiTinh,
                       bn.NgaySinh,
                       bn.SoDienThoai AS SdtBenhNhan,
                       bn.DiaChi,
                       bn.TienSuBenh,
                       pk.TenPK,
                       nd.HoTen AS TenBacSi,
                       dv.TenDV AS TenDichVuKham
                FROM luotkham lk
                JOIN benhnhan bn ON lk.MaBN = bn.MaBN
                JOIN phongkham pk ON lk.MaPK = pk.MaPK
                JOIN dichvu dv ON lk.MaDV = dv.MaDV
                LEFT JOIN nguoidung nd ON lk.MaBacSi = nd.MaND
                WHERE lk.MaLK = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maLK]);
        return $stmt->fetch();
    }

    // Sinh mã lượt khám tự động (LK001, LK002...)
    public function generateNewId() {
        $stmt = $this->conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaLK, 3) AS UNSIGNED)), 0) + 1 FROM luotkham");
        $next = $stmt->fetchColumn();
        return 'LK' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    // Cấp số thứ tự tiếp theo theo từng Phòng khám và Ngày khám
    public function getNextQueueNumber($maPK, $ngayKham) {
        $stmt = $this->conn->prepare("SELECT COALESCE(MAX(SoThuTu), 0) + 1 FROM luotkham WHERE MaPK = ? AND DATE(NgayKham) = ?");
        $stmt->execute([$maPK, $ngayKham]);
        return (int)$stmt->fetchColumn();
    }

    // Lễ tân tiếp nhận lượt khám mới
    public function create($data) {
        $stmtDv = $this->conn->prepare("SELECT DonGia FROM dichvu WHERE MaDV = ?");
        $stmtDv->execute([$data['MaDV']]);
        $giaKham = (float)$stmtDv->fetchColumn();

        $maLK    = $this->generateNewId();
        $ngayKham = $data['NgayKham'] ?: date('Y-m-d');
        $soThuTu = $this->getNextQueueNumber($data['MaPK'], $ngayKham);

        $sql = "INSERT INTO luotkham
                    (MaLK, MaBN, MaPK, MaBacSi, MaDV, MaLKTruoc, NgayKham, SoThuTu, TrieuChung, GiaKham, TrangThai)
                VALUES
                    (:MaLK, :MaBN, :MaPK, :MaBacSi, :MaDV, :MaLKTruoc, :NgayKham, :SoThuTu, :TrieuChung, :GiaKham, 'ChoKham')";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':MaLK'       => $maLK,
            ':MaBN'       => $data['MaBN'],
            ':MaPK'       => $data['MaPK'],
            ':MaBacSi'    => !empty($data['MaBacSi']) ? $data['MaBacSi'] : null,
            ':MaDV'       => $data['MaDV'],
            ':MaLKTruoc'  => !empty($data['MaLKTruoc']) ? $data['MaLKTruoc'] : null,
            ':NgayKham'   => $ngayKham,
            ':SoThuTu'    => $soThuTu,
            ':TrieuChung' => trim($data['TrieuChung'] ?? ''),
            ':GiaKham'    => $giaKham
        ]);

        return ['MaLK' => $maLK, 'SoThuTu' => $soThuTu];
    }

    // Bác sĩ lưu thông tin khám lâm sàng & kết luận
    public function updateKhamBenh($maLK, $maBacSi, $trieuChung, $chanDoan, $loiDan, $trangThai) {
        $sql = "UPDATE luotkham
                SET MaBacSi    = COALESCE(NULLIF(:MaBacSi, ''), MaBacSi),
                    TrieuChung = :TrieuChung,
                    ChanDoan   = :ChanDoan,
                    LoiDan     = :LoiDan,
                    TrangThai  = :TrangThai
                WHERE MaLK = :MaLK";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':MaBacSi'    => $maBacSi,
            ':TrieuChung' => trim($trieuChung),
            ':ChanDoan'   => trim($chanDoan),
            ':LoiDan'     => trim($loiDan),
            ':TrangThai'  => $trangThai,
            ':MaLK'       => $maLK
        ]);
    }

    // Cập nhật nhanh trạng thái (VD: Lễ tân hủy lượt chờ khám)
    public function updateStatus($maLK, $trangThai) {
        $stmt = $this->conn->prepare("UPDATE luotkham SET TrangThai = ? WHERE MaLK = ?");
        return $stmt->execute([$trangThai, $maLK]);
    }

    // Lấy lịch sử lượt khám trước của một bệnh nhân (dùng cho tái khám MaLKTruoc)
    public function getPreviousVisits($maBN) {
        $sql = "SELECT MaLK, NgayKham, ChanDoan
                FROM luotkham
                WHERE MaBN = ? AND TrangThai IN ('HoanThanh', 'DaThanhToan')
                ORDER BY NgayKham DESC, MaLK DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maBN]);
        return $stmt->fetchAll();
    }

    // --- DỮ LIỆU DANH MỤC PHỤC VỤ FORM ---
    public function getDanhSachBenhNhan() {
        return $this->conn->query("SELECT MaBN, HoTenBN AS HoTen, SoDienThoai FROM benhnhan ORDER BY CAST(SUBSTRING(MaBN, 3) AS UNSIGNED) DESC")->fetchAll();
    }

    public function getDanhSachPhongKham() {
        return $this->conn->query("SELECT * FROM phongkham ORDER BY MaPK ASC")->fetchAll();
    }

    public function getDanhSachBacSi() {
        return $this->conn->query("SELECT MaND, HoTen FROM nguoidung WHERE VaiTro = 'BacSi' AND TrangThai = 1 ORDER BY HoTen ASC")->fetchAll();
    }

    public function getDichVuKhamLamSang() {
        return $this->conn->query("SELECT * FROM dichvu WHERE LoaiDV = 'KhamBenh' AND TrangThai = 1 ORDER BY TenDV ASC")->fetchAll();
    }

    public function getDichVuCanLamSang() {
        return $this->conn->query("SELECT * FROM dichvu WHERE LoaiDV <> 'KhamBenh' AND TrangThai = 1 ORDER BY LoaiDV ASC, TenDV ASC")->fetchAll();
    }

    // Lấy thuốc còn tồn và còn hạn dùng theo nguyên tắc FEFO (hết hạn trước xếp trên)
    public function getThuocKhaDungFEFO() {
        $sql = "SELECT * FROM thuoc
                WHERE SoLuongTon > 0 AND HanSuDung >= CURDATE()
                ORDER BY TenThuoc ASC, HanSuDung ASC";
        return $this->conn->query($sql)->fetchAll();
    }

    // --- QUẢN LÝ CHỈ ĐỊNH DỊCH VỤ CẬN LÂM SÀNG (chitiet_dichvu) ---
    public function getChiTietDichVu($maLK) {
        $sql = "SELECT ct.*, dv.TenDV, dv.LoaiDV
                FROM chitiet_dichvu ct
                JOIN dichvu dv ON ct.MaDV = dv.MaDV
                WHERE ct.MaLK = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maLK]);
        return $stmt->fetchAll();
    }

    public function addChiTietDichVu($maLK, $maDV, $soLuong = 1) {
        $stmtDv = $this->conn->prepare("SELECT DonGia FROM dichvu WHERE MaDV = ?");
        $stmtDv->execute([$maDV]);
        $donGia = (float)$stmtDv->fetchColumn();

        $stmtCheck = $this->conn->prepare("SELECT SoLuong FROM chitiet_dichvu WHERE MaLK = ? AND MaDV = ?");
        $stmtCheck->execute([$maLK, $maDV]);
        if ($stmtCheck->fetch()) {
            $stmtUpd = $this->conn->prepare("UPDATE chitiet_dichvu SET SoLuong = SoLuong + ? WHERE MaLK = ? AND MaDV = ?");
            return $stmtUpd->execute([(int)$soLuong, $maLK, $maDV]);
        }

        $stmtIns = $this->conn->prepare("INSERT INTO chitiet_dichvu (MaLK, MaDV, SoLuong, DonGia, KetQua) VALUES (?, ?, ?, ?, NULL)");
        return $stmtIns->execute([$maLK, $maDV, (int)$soLuong, $donGia]);
    }

    public function updateKetQuaDichVu($maLK, $maDV, $ketQua) {
        $stmt = $this->conn->prepare("UPDATE chitiet_dichvu SET KetQua = ? WHERE MaLK = ? AND MaDV = ?");
        return $stmt->execute([trim($ketQua), $maLK, $maDV]);
    }

    public function deleteChiTietDichVu($maLK, $maDV) {
        $stmt = $this->conn->prepare("DELETE FROM chitiet_dichvu WHERE MaLK = ? AND MaDV = ?");
        return $stmt->execute([$maLK, $maDV]);
    }

    // --- QUẢN LÝ ĐƠN THUỐC & TRỪ / HOÀN KHO (donthuoc, chitiet_donthuoc) ---
    public function getDonThuocByMaLK($maLK) {
        $stmt = $this->conn->prepare("SELECT * FROM donthuoc WHERE MaLK = ? LIMIT 1");
        $stmt->execute([$maLK]);
        return $stmt->fetch();
    }

    public function getChiTietDonThuoc($maDT) {
        if (!$maDT) return [];
        $sql = "SELECT ct.*, t.TenThuoc, t.DonViTinh, t.DonGiaThuoc, t.HanSuDung
                FROM chitiet_donthuoc ct
                JOIN thuoc t ON ct.MaThuoc = t.MaThuoc
                WHERE ct.MaDT = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maDT]);
        return $stmt->fetchAll();
    }

    private function generateNewDonThuocId() {
        $stmt = $this->conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaDT, 3) AS UNSIGNED)), 0) + 1 FROM donthuoc");
        $next = $stmt->fetchColumn();
        return 'DT' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    public function addThuocVaoDon($maLK, $maThuoc, $soLuong, $lieuDung) {
        $soLuong = (int)$soLuong;
        if ($soLuong <= 0) {
            throw new Exception("Số lượng thuốc kê phải lớn hơn 0!");
        }

        $this->conn->beginTransaction();
        try {
            // Khóa dòng thuốc để kiểm tra tồn kho và hạn sử dụng
            $stmtThuoc = $this->conn->prepare("SELECT TenThuoc, SoLuongTon, HanSuDung, CachDung FROM thuoc WHERE MaThuoc = ? FOR UPDATE");
            $stmtThuoc->execute([$maThuoc]);
            $thuoc = $stmtThuoc->fetch();

            if (!$thuoc) {
                throw new Exception("Không tìm thấy lô thuốc được chọn!");
            }
            if ($thuoc['HanSuDung'] < date('Y-m-d')) {
                throw new Exception("Lô thuốc {$thuoc['TenThuoc']} đã hết hạn sử dụng!");
            }
            if ((int)$thuoc['SoLuongTon'] < $soLuong) {
                throw new Exception("Tồn kho không đủ (chỉ còn {$thuoc['SoLuongTon']})!");
            }

            // Tạo phiếu đơn thuốc nếu lượt khám chưa có đơn
            $donThuoc = $this->getDonThuocByMaLK($maLK);
            if (!$donThuoc) {
                $maDT = $this->generateNewDonThuocId();
                $stmtDt = $this->conn->prepare("INSERT INTO donthuoc (MaDT, MaLK, NgayKe) VALUES (?, ?, CURDATE())");
                $stmtDt->execute([$maDT, $maLK]);
            } else {
                $maDT = $donThuoc['MaDT'];
            }

            $lieuDungFinal = trim($lieuDung) !== '' ? trim($lieuDung) : ($thuoc['CachDung'] ?? '');

            // Thêm hoặc cộng dồn nếu đã kê cùng lô thuốc
            $stmtCheck = $this->conn->prepare("SELECT SoLuong FROM chitiet_donthuoc WHERE MaDT = ? AND MaThuoc = ?");
            $stmtCheck->execute([$maDT, $maThuoc]);
            if ($stmtCheck->fetch()) {
                $stmtUpdCt = $this->conn->prepare("UPDATE chitiet_donthuoc SET SoLuong = SoLuong + ?, LieuDung = ? WHERE MaDT = ? AND MaThuoc = ?");
                $stmtUpdCt->execute([$soLuong, $lieuDungFinal, $maDT, $maThuoc]);
            } else {
                $stmtInsCt = $this->conn->prepare("INSERT INTO chitiet_donthuoc (MaDT, MaThuoc, SoLuong, LieuDung) VALUES (?, ?, ?, ?)");
                $stmtInsCt->execute([$maDT, $maThuoc, $soLuong, $lieuDungFinal]);
            }

            // Trừ tồn kho
            $stmtTruKho = $this->conn->prepare("UPDATE thuoc SET SoLuongTon = SoLuongTon - ? WHERE MaThuoc = ?");
            $stmtTruKho->execute([$soLuong, $maThuoc]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function removeThuocKhoiDon($maDT, $maThuoc) {
        $this->conn->beginTransaction();
        try {
            $stmtCt = $this->conn->prepare("SELECT SoLuong FROM chitiet_donthuoc WHERE MaDT = ? AND MaThuoc = ?");
            $stmtCt->execute([$maDT, $maThuoc]);
            $row = $stmtCt->fetch();

            if ($row) {
                $soLuongHoan = (int)$row['SoLuong'];
                $stmtDel = $this->conn->prepare("DELETE FROM chitiet_donthuoc WHERE MaDT = ? AND MaThuoc = ?");
                $stmtDel->execute([$maDT, $maThuoc]);

                // Hoàn trả tồn kho
                $stmtHoan = $this->conn->prepare("UPDATE thuoc SET SoLuongTon = SoLuongTon + ? WHERE MaThuoc = ?");
                $stmtHoan->execute([$soLuongHoan, $maThuoc]);
            }

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}