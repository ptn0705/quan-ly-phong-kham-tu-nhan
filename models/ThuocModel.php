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

    // Tìm thuốc trùng Tên + Đơn vị tính (không phân biệt hoa thường, khoảng trắng thừa)
    public function findByNameAndUnit($tenThuoc, $donViTinh) {
        $sql = "SELECT * FROM thuoc
                WHERE LOWER(TRIM(TenThuoc)) = LOWER(TRIM(:TenThuoc))
                  AND LOWER(TRIM(DonViTinh)) = LOWER(TRIM(:DonViTinh))
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':TenThuoc'  => $tenThuoc,
            ':DonViTinh' => $donViTinh
        ]);
        return $stmt->fetch();
    }

    // Thêm thuốc mới hoặc tự động cộng dồn tồn kho nếu đã có sẵn
    public function create($data) {
        $tenThuoc    = trim($data[':TenThuoc'] ?? $data['TenThuoc'] ?? '');
        $donViTinh   = trim($data[':DonViTinh'] ?? $data['DonViTinh'] ?? '');
        $donGiaThuoc = $data[':DonGiaThuoc'] ?? $data['DonGiaThuoc'] ?? 0;
        $soLuongTon  = (int)($data[':SoLuongTon'] ?? $data['SoLuongTon'] ?? 0);
        $hanSuDung   = $data[':HanSuDung'] ?? $data['HanSuDung'] ?? null;
        $cachDung    = trim($data[':CachDung'] ?? $data['CachDung'] ?? '');

        $existing = $this->findByNameAndUnit($tenThuoc, $donViTinh);

        if ($existing) {
            $sqlUpd = "UPDATE thuoc
                       SET SoLuongTon  = SoLuongTon + :SoLuongThem,
                           DonGiaThuoc = :DonGiaThuoc,
                           HanSuDung   = :HanSuDung,
                           CachDung    = COALESCE(NULLIF(:CachDung, ''), CachDung)
                       WHERE MaThuoc   = :MaThuoc";
            $stmtUpd = $this->conn->prepare($sqlUpd);
            $stmtUpd->execute([
                ':SoLuongThem' => $soLuongTon,
                ':DonGiaThuoc' => $donGiaThuoc,
                ':HanSuDung'   => $hanSuDung,
                ':CachDung'    => $cachDung,
                ':MaThuoc'     => $existing['MaThuoc']
            ]);

            return [
                'status'  => 'restocked',
                'MaThuoc' => $existing['MaThuoc'],
                'added'   => $soLuongTon
            ];
        }

        $maThuoc = trim($data[':MaThuoc'] ?? $data['MaThuoc'] ?? '');
        if ($maThuoc === '') {
            $maThuoc = $this->generateNewId();
        }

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