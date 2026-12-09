<?php
class LuotKhamModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Lấy danh sách lượt khám theo ngày, phòng khám, trạng thái và từ khóa
    public function getAll($ngayKham = '', $maPK = '', $trangThaiLK = '', $keyword = '') {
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
            $sql .= " AND lk.NgayKham = :ngayKham";
            $params[':ngayKham'] = $ngayKham;
        }
        if ($maPK !== '') {
            $sql .= " AND lk.MaPK = :maPK";
            $params[':maPK'] = $maPK;
        }
        if ($trangThaiLK !== '') {
            $sql .= " AND lk.TrangThaiLK = :trangThaiLK";
            $params[':trangThaiLK'] = $trangThaiLK;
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
        $stmt = $this->conn->prepare("SELECT COALESCE(MAX(SoThuTu), 0) + 1 FROM luotkham WHERE MaPK = ? AND NgayKham = ?");
        $stmt->execute([$maPK, $ngayKham]);
        return (int)$stmt->fetchColumn();
    }

    // Lễ tân tiếp nhận lượt khám mới
    public function create($data) {
        $stmtDv = $this->conn->prepare("SELECT * FROM dichvu WHERE MaDV = ?");
        $stmtDv->execute([$data['MaDV']]);
        $dv = $stmtDv->fetch();
        $giaKham = (float)($dv['DonGiaDV'] ?? $dv['GiaDV'] ?? $dv['DonGia'] ?? 0);

        $maLK     = $this->generateNewId();
        $ngayKham = $data['NgayKham'] ?: date('Y-m-d');
        $soThuTu  = $this->getNextQueueNumber($data['MaPK'], $ngayKham);

        $sql = "INSERT INTO luotkham
                    (MaLK, NgayKham, SoThuTu, TrieuChung, ChanDoan, GiaKham, TrangThaiLK, MaBN, MaPK, MaDV, MaBacSi, MaLKTruoc)
                VALUES
                    (:MaLK, :NgayKham, :SoThuTu, :TrieuChung, NULL, :GiaKham, 'ChoKham', :MaBN, :MaPK, :MaDV, :MaBacSi, :MaLKTruoc)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':MaLK'       => $maLK,
            ':NgayKham'   => $ngayKham,
            ':SoThuTu'    => $soThuTu,
            ':TrieuChung' => trim($data['TrieuChung'] ?? '') !== '' ? trim($data['TrieuChung']) : null,
            ':GiaKham'    => $giaKham,
            ':MaBN'       => $data['MaBN'],
            ':MaPK'       => $data['MaPK'],
            ':MaDV'       => $data['MaDV'],
            ':MaBacSi'    => !empty($data['MaBacSi']) ? $data['MaBacSi'] : null,
            ':MaLKTruoc'  => !empty($data['MaLKTruoc']) ? $data['MaLKTruoc'] : null
        ]);

        return ['MaLK' => $maLK, 'SoThuTu' => $soThuTu];
    }

    // Gán bác sĩ phụ trách khi bác sĩ mở phiếu khám lần đầu
    public function assignDoctorIfEmpty($maLK, $maBacSi) {
        if ($maBacSi === '') return;
        $stmt = $this->conn->prepare("UPDATE luotkham SET MaBacSi = ? WHERE MaLK = ? AND MaBacSi IS NULL");
        $stmt->execute([$maBacSi, $maLK]);
    }

    // Bác sĩ lưu thông tin khám lâm sàng & kết luận
    public function updateKhamBenh($maLK, $maBacSi, $trieuChung, $chanDoan, $trangThaiLK) {
        $sql = "UPDATE luotkham
                SET MaBacSi     = COALESCE(NULLIF(:MaBacSi, ''), MaBacSi),
                    TrieuChung  = :TrieuChung,
                    ChanDoan    = :ChanDoan,
                    TrangThaiLK = :TrangThaiLK
                WHERE MaLK = :MaLK";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':MaBacSi'     => $maBacSi,
            ':TrieuChung'  => trim($trieuChung) !== '' ? trim($trieuChung) : null,
            ':ChanDoan'    => trim($chanDoan) !== '' ? trim($chanDoan) : null,
            ':TrangThaiLK' => $trangThaiLK,
            ':MaLK'        => $maLK
        ]);
    }

    // Hủy mềm lượt khám đang ở trạng thái ChoKham và hoàn trả tồn kho nếu đã kê thuốc
    public function cancelVisit($maLK) {
        $this->conn->beginTransaction();
        try {
            $stmtUpd = $this->conn->prepare("UPDATE luotkham SET TrangThaiLK = 'DaHuy' WHERE MaLK = ? AND TrangThaiLK = 'ChoKham'");
            $stmtUpd->execute([$maLK]);

            if ($stmtUpd->rowCount() === 0) {
                $this->conn->rollBack();
                return false;
            }

            $dsThuocDaKe = $this->getChiTietDonThuoc($maLK);
            if (!empty($dsThuocDaKe)) {
                $stmtHoanKho = $this->conn->prepare("UPDATE thuoc SET SoLuongTon = SoLuongTon + ? WHERE MaThuoc = ?");
                foreach ($dsThuocDaKe as $ct) {
                    $soLuongHoan = (int)($ct['SoLuongKe'] ?? 0);
                    if ($soLuongHoan > 0 && !empty($ct['MaThuoc'])) {
                        $stmtHoanKho->execute([$soLuongHoan, $ct['MaThuoc']]);
                    }
                }
            }

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    // Lấy lịch sử lượt khám trước của một bệnh nhân (dùng cho tái khám MaLKTruoc)
    public function getPreviousVisits($maBN) {
        $sql = "SELECT MaLK, NgayKham, ChanDoan
                FROM luotkham
                WHERE MaBN = ? AND TrangThaiLK IN ('ChoThanhToan', 'HoanTat')
                ORDER BY NgayKham DESC, MaLK DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maBN]);
        return $stmt->fetchAll();
    }

    // --- DỮ LIỆU DANH MỤC PHỤC VỤ FORM ---
    public function getDanhSachBenhNhan() {
        return $this->conn->query("SELECT MaBN, HoTenBN AS HoTen, SoDienThoai FROM benhnhan ORDER BY CAST(SUBSTRING(MaBN, 3) AS UNSIGNED) ASC")->fetchAll();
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

    // Thêm chỉ định dịch vụ cận lâm sàng (bảng chitiet_dichvu lưu vào cột DonGia)
    public function addChiTietDichVu($maLK, $maDV, $soLuong = 1) {
        $stmtDv = $this->conn->prepare("SELECT * FROM dichvu WHERE MaDV = ? AND TrangThai = 1");
        $stmtDv->execute([$maDV]);
        $dv = $stmtDv->fetch();

        if (!$dv) {
            throw new Exception("Dịch vụ được chọn không tồn tại hoặc đã ngừng hoạt động!");
        }
        if (($dv['LoaiDV'] ?? '') === 'KhamBenh') {
            throw new Exception("Không thể chỉ định dịch vụ khám lâm sàng ({$dv['TenDV']}) vào mục cận lâm sàng!");
        }

        $donGia = (float)($dv['DonGiaDV'] ?? $dv['GiaDV'] ?? $dv['DonGia'] ?? 0);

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
        return $stmt->execute([trim($ketQua) !== '' ? trim($ketQua) : null, $maLK, $maDV]);
    }

    public function deleteChiTietDichVu($maLK, $maDV) {
        $stmt = $this->conn->prepare("DELETE FROM chitiet_dichvu WHERE MaLK = ? AND MaDV = ?");
        return $stmt->execute([$maLK, $maDV]);
    }

    // --- QUẢN LÝ ĐƠN THUỐC TRỰC TIẾP TRÊN chitiet_donthuoc ---
    public function getChiTietDonThuoc($maLK) {
        $sql = "SELECT ct.*, t.TenThuoc, t.DonViTinh, t.HanSuDung
                FROM chitiet_donthuoc ct
                JOIN thuoc t ON ct.MaThuoc = t.MaThuoc
                WHERE ct.MaLK = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$maLK]);
        return $stmt->fetchAll();
    }

    public function addThuocVaoDon($maLK, $maThuoc, $soLuongKe, $lieuDung) {
        $soLuongKe = (int)$soLuongKe;
        if ($soLuongKe <= 0) {
            throw new Exception("Số lượng thuốc kê phải lớn hơn 0!");
        }

        $this->conn->beginTransaction();
        try {
            $stmtThuoc = $this->conn->prepare("SELECT TenThuoc, DonGiaThuoc, SoLuongTon, HanSuDung, CachDung FROM thuoc WHERE MaThuoc = ? FOR UPDATE");
            $stmtThuoc->execute([$maThuoc]);
            $thuoc = $stmtThuoc->fetch();

            if (!$thuoc) {
                throw new Exception("Không tìm thấy lô thuốc được chọn!");
            }
            if ($thuoc['HanSuDung'] < date('Y-m-d')) {
                throw new Exception("Lô thuốc {$thuoc['TenThuoc']} đã hết hạn sử dụng!");
            }
            if ((int)$thuoc['SoLuongTon'] < $soLuongKe) {
                throw new Exception("Tồn kho không đủ (chỉ còn {$thuoc['SoLuongTon']})!");
            }

            $donGiaBan = (float)$thuoc['DonGiaThuoc'];
            $lieuDungFinal = trim($lieuDung) !== '' ? trim($lieuDung) : ($thuoc['CachDung'] ?: 'Theo chỉ định của bác sĩ');

            $stmtCheck = $this->conn->prepare("SELECT SoLuongKe FROM chitiet_donthuoc WHERE MaLK = ? AND MaThuoc = ?");
            $stmtCheck->execute([$maLK, $maThuoc]);
            if ($stmtCheck->fetch()) {
                $stmtUpd = $this->conn->prepare("UPDATE chitiet_donthuoc SET SoLuongKe = SoLuongKe + ?, LieuDung = ?, DonGiaBan = ? WHERE MaLK = ? AND MaThuoc = ?");
                $stmtUpd->execute([$soLuongKe, $lieuDungFinal, $donGiaBan, $maLK, $maThuoc]);
            } else {
                $stmtIns = $this->conn->prepare("INSERT INTO chitiet_donthuoc (MaLK, MaThuoc, SoLuongKe, LieuDung, DonGiaBan) VALUES (?, ?, ?, ?, ?)");
                $stmtIns->execute([$maLK, $maThuoc, $soLuongKe, $lieuDungFinal, $donGiaBan]);
            }

            // Trừ tồn kho
            $stmtTruKho = $this->conn->prepare("UPDATE thuoc SET SoLuongTon = SoLuongTon - ? WHERE MaThuoc = ?");
            $stmtTruKho->execute([$soLuongKe, $maThuoc]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function removeThuocKhoiDon($maLK, $maThuoc) {
        $this->conn->beginTransaction();
        try {
            $stmtCt = $this->conn->prepare("SELECT SoLuongKe FROM chitiet_donthuoc WHERE MaLK = ? AND MaThuoc = ?");
            $stmtCt->execute([$maLK, $maThuoc]);
            $row = $stmtCt->fetch();

            if ($row) {
                $soLuongHoan = (int)$row['SoLuongKe'];
                $stmtDel = $this->conn->prepare("DELETE FROM chitiet_donthuoc WHERE MaLK = ? AND MaThuoc = ?");
                $stmtDel->execute([$maLK, $maThuoc]);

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