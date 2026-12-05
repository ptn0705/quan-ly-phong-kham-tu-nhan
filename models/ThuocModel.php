<?php
class ThuocModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($keyword = '') {
        $sql = "SELECT * FROM thuoc WHERE 1=1";
        $params = [];

        if ($keyword !== '') {
            $sql .= " AND (MaThuoc LIKE :kw OR TenThuoc LIKE :kw)";
            $params[':kw'] = "%$keyword%";
        }

        $sql .= " ORDER BY CAST(SUBSTRING(MaThuoc, 3) AS UNSIGNED) ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Lấy danh sách thuốc còn tồn và còn hạn dùng cho Bác sĩ kê đơn (ưu tiên lô hết hạn trước - FEFO)
    public function getAvailableForPrescription() {
        $sql = "SELECT * FROM thuoc
                WHERE SoLuongTon > 0
                  AND HanSuDung >= CURDATE()
                ORDER BY TenThuoc ASC, HanSuDung ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    public function getById($maThuoc) {
        $stmt = $this->conn->prepare("SELECT * FROM thuoc WHERE MaThuoc = ?");
        $stmt->execute([$maThuoc]);
        return $stmt->fetch();
    }

    public function generateNewId() {
        $stmt = $this->conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaThuoc, 3) AS UNSIGNED)), 0) + 1 FROM thuoc");
        $next = $stmt->fetchColumn();
        return 'TH' . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    // Kiểm tra trùng đồng thời 3 điều kiện: Tên thuốc + Đơn vị tính + Hạn sử dụng
    public function findMatchingBatch($tenThuoc, $donViTinh, $hanSuDung) {
        $sql = "SELECT * FROM thuoc
                WHERE LOWER(TRIM(TenThuoc)) = LOWER(TRIM(:TenThuoc))
                  AND LOWER(TRIM(DonViTinh)) = LOWER(TRIM(:DonViTinh))
                  AND HanSuDung = :HanSuDung
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':TenThuoc'  => $tenThuoc,
            ':DonViTinh' => $donViTinh,
            ':HanSuDung' => $hanSuDung
        ]);
        return $stmt->fetch();
    }

    // Cộng dồn nếu cùng tên + cùng ĐVT + cùng HSD; tạo mã mới nếu khác HSD
    public function create($data) {
        $tenThuoc    = trim($data[':TenThuoc'] ?? $data['TenThuoc'] ?? '');
        $donViTinh   = trim($data[':DonViTinh'] ?? $data['DonViTinh'] ?? '');
        $donGiaThuoc = $data[':DonGiaThuoc'] ?? $data['DonGiaThuoc'] ?? 0;
        $soLuongTon  = (int)($data[':SoLuongTon'] ?? $data['SoLuongTon'] ?? 0);
        $hanSuDung   = $data[':HanSuDung'] ?? $data['HanSuDung'] ?? null;
        $cachDung    = trim($data[':CachDung'] ?? $data['CachDung'] ?? '');

        $existing = $this->findMatchingBatch($tenThuoc, $donViTinh, $hanSuDung);

        // Trường hợp 1: Cùng tên, cùng đơn vị tính, cùng hạn dùng -> Cộng dồn vào dòng cũ
        if ($existing) {
            $sqlUpd = "UPDATE thuoc
                       SET SoLuongTon  = SoLuongTon + :SoLuongThem,
                           DonGiaThuoc = :DonGiaThuoc,
                           CachDung    = COALESCE(NULLIF(:CachDung, ''), CachDung)
                       WHERE MaThuoc   = :MaThuoc";
            $stmtUpd = $this->conn->prepare($sqlUpd);
            $stmtUpd->execute([
                ':SoLuongThem' => $soLuongTon,
                ':DonGiaThuoc' => $donGiaThuoc,
                ':CachDung'    => $cachDung,
                ':MaThuoc'     => $existing['MaThuoc']
            ]);

            return [
                'status'  => 'restocked',
                'MaThuoc' => $existing['MaThuoc'],
                'added'   => $soLuongTon
            ];
        }

        // Trường hợp 2: Khác hạn dùng (hoặc thuốc mới) -> Tạo dòng mới với mã mới
        $maThuoc = $this->generateNewId();
        $sqlIns = "INSERT INTO thuoc (MaThuoc, TenThuoc, DonViTinh, DonGiaThuoc, SoLuongTon, HanSuDung, CachDung)
                   VALUES (:MaThuoc, :TenThuoc, :DonViTinh, :DonGiaThuoc, :SoLuongTon, :HanSuDung, :CachDung)";
        $stmtIns = $this->conn->prepare($sqlIns);
        $stmtIns->execute([
            ':MaThuoc'     => $maThuoc,
            ':TenThuoc'    => $tenThuoc,
            ':DonViTinh'   => $donViTinh,
            ':DonGiaThuoc' => $donGiaThuoc,
            ':SoLuongTon'  => $soLuongTon,
            ':HanSuDung'   => $hanSuDung,
            ':CachDung'    => $cachDung
        ]);

        return [
            'status'  => 'created',
            'MaThuoc' => $maThuoc,
            'added'   => $soLuongTon
        ];
    }

    public function update($data) {
        $sql = "UPDATE thuoc
                SET TenThuoc = :TenThuoc, DonViTinh = :DonViTinh, DonGiaThuoc = :DonGiaThuoc,
                    SoLuongTon = :SoLuongTon, HanSuDung = :HanSuDung, CachDung = :CachDung
                WHERE MaThuoc = :MaThuoc";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete($maThuoc) {
        $stmt = $this->conn->prepare("DELETE FROM thuoc WHERE MaThuoc = ?");
        return $stmt->execute([$maThuoc]);
    }
}