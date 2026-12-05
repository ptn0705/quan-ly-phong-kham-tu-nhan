<?php
require_once __DIR__ . '/../models/ThuocModel.php';

class ThuocController {
    private $model;

    public function __construct($db) {
        $this->model = new ThuocModel($db);
    }

    public function index() {
        $keyword = trim($_GET['keyword'] ?? '');
        $dsThuoc = $this->model->getAll($keyword);
        $editThuoc = null;

        if (!empty($_GET['edit'])) {
            $editThuoc = $this->model->getById($_GET['edit']);
        }

        require_once __DIR__ . '/../views/admin/thuoc/index.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $isUpdate   = !empty($_POST['is_update']);
                $tenThuoc   = trim($_POST['TenThuoc'] ?? '');
                $donViTinh  = trim($_POST['DonViTinh'] ?? '');
                $donGia     = (float) ($_POST['DonGiaThuoc'] ?? 0);
                $soLuongTon = (int) ($_POST['SoLuongTon'] ?? 0);
                $hanSuDung  = trim($_POST['HanSuDung'] ?? '');

                if ($tenThuoc === '' || $donViTinh === '' || $hanSuDung === '') {
                    $_SESSION['err_msg'] = "Vui lòng nhập đầy đủ Tên thuốc, Đơn vị tính và Hạn sử dụng!";
                    header("Location: index.php?page=admin_thuoc");
                    exit;
                }

                if ($donGia < 0 || $soLuongTon < 0) {
                    $_SESSION['err_msg'] = "Đơn giá và số lượng tồn không được nhỏ hơn 0!";
                    header("Location: index.php?page=admin_thuoc");
                    exit;
                }

                $data = [
                    ':TenThuoc'    => $tenThuoc,
                    ':DonViTinh'   => $donViTinh,
                    ':DonGiaThuoc' => $donGia,
                    ':SoLuongTon'  => $soLuongTon,
                    ':HanSuDung'   => $hanSuDung,
                    ':CachDung'    => trim($_POST['CachDung'] ?? '')
                ];

                if ($isUpdate) {
                    $data[':MaThuoc'] = trim($_POST['MaThuoc']);
                    $this->model->update($data);
                    $_SESSION['success_msg'] = "Cập nhật thông tin lô thuốc thành công!";
                } else {
                    $res = $this->model->create($data);
                    $hsdText = date('d/m/Y', strtotime($hanSuDung));

                    if ($res['status'] === 'restocked') {
                        $_SESSION['success_msg'] = "Lô thuốc đã tồn tại ({$res['MaThuoc']} - HSD: {$hsdText}) — đã cộng thêm {$res['added']} {$donViTinh} vào tồn kho!";
                    } else {
                        $_SESSION['success_msg'] = "Đã tạo lô thuốc mới {$res['MaThuoc']} (HSD: {$hsdText}) vào kho thành công!";
                    }
                }
            } catch (PDOException $e) {
                $_SESSION['err_msg'] = "Lỗi khi lưu thuốc: " . $e->getMessage();
            }
        }
        header("Location: index.php?page=admin_thuoc");
        exit;
    }

    public function delete() {
        $id = $_GET['id'] ?? '';
        if ($id !== '') {
            try {
                $this->model->delete($id);
                $_SESSION['success_msg'] = "Đã xóa lô thuốc khỏi kho!";
            } catch (PDOException $e) {
                $_SESSION['err_msg'] = "Không thể xóa thuốc đã từng được kê trong đơn thuốc!";
            }
        }
        header("Location: index.php?page=admin_thuoc");
        exit;
    }
}