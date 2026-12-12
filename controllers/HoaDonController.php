<?php
require_once __DIR__ . '/../models/HoaDonModel.php';
require_once __DIR__ . '/../models/LuotKhamModel.php';

class HoaDonController {
    private $model;
    private $luotKhamModel;

    public function __construct($db) {
        $this->model         = new HoaDonModel($db);
        $this->luotKhamModel = new LuotKhamModel($db);
    }

    // Màn hình chính Thu ngân: Lượt chờ thanh toán & Danh sách hóa đơn
    public function index() {
        try {
            $trangThai = $_GET['trangthai'] ?? '';
            $keyword   = trim($_GET['keyword'] ?? '');

            $dsChoThanhToan = $this->model->getLuotKhamChoThanhToan();
            $dsHoaDon       = $this->model->getAll($trangThai, $keyword);
        } catch (PDOException $e) {
            $_SESSION['err_msg'] = "Lỗi truy vấn dữ liệu hóa đơn: " . $e->getMessage();
            $dsChoThanhToan = $dsHoaDon = [];
        }

        require_once __DIR__ . '/../views/user/hoadon/index.php';
    }

    // Lập hóa đơn (hoặc thu tiền ngay) từ lượt khám ChoThanhToan
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maLK       = trim($_POST['MaLK'] ?? '');
            $phuongThuc = $_POST['PhuongThucTT'] ?? 'TienMat';
            $payNow     = (($_POST['pay_now'] ?? '0') === '1');
            $maThuNgan  = $_SESSION['user']['MaND'] ?? '';

            if ($maLK === '') {
                $_SESSION['err_msg'] = "Thiếu mã lượt khám cần lập hóa đơn!";
                header("Location: index.php?page=hoadon");
                exit;
            }

            try {
                $maHD = $this->model->createFromVisit($maLK, $maThuNgan, $phuongThuc, $payNow);
                $_SESSION['success_msg'] = $payNow
                    ? "Đã lập hóa đơn ({$maHD}) và xác nhận thu tiền thành công!"
                    : "Đã lập hóa đơn ({$maHD}) — Vui lòng xác nhận thanh toán sau khi nhận tiền!";
                header("Location: index.php?page=hoadon&action=detail&id=" . urlencode($maHD));
                exit;
            } catch (Exception $e) {
                $_SESSION['err_msg'] = "Lỗi lập hóa đơn: " . $e->getMessage();
            }
        }
        header("Location: index.php?page=hoadon");
        exit;
    }

    // Xem chi tiết & In hóa đơn
    public function detail() {
        $maHD = trim($_GET['id'] ?? '');
        $hd   = $this->model->getById($maHD);

        if (!$hd) {
            $_SESSION['err_msg'] = "Không tìm thấy thông tin hóa đơn!";
            header("Location: index.php?page=hoadon");
            exit;
        }

        $chiTietDichVu = $this->luotKhamModel->getChiTietDichVu($hd['MaLK']);
        $chiTietThuoc  = $this->luotKhamModel->getChiTietDonThuoc($hd['MaLK']);

        require_once __DIR__ . '/../views/user/hoadon/chitiet.php';
    }

    // Xác nhận thanh toán cho hóa đơn chưa thu tiền
    public function pay() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maHD       = trim($_POST['MaHD'] ?? '');
            $phuongThuc = $_POST['PhuongThucTT'] ?? 'TienMat';
            $maThuNgan  = $_SESSION['user']['MaND'] ?? '';

            if ($maHD !== '') {
                try {
                    $this->model->confirmPayment($maHD, $maThuNgan, $phuongThuc);
                    $_SESSION['success_msg'] = "Xác nhận thanh toán thành công cho hóa đơn {$maHD}!";
                } catch (Exception $e) {
                    $_SESSION['err_msg'] = "Lỗi xác nhận thanh toán: " . $e->getMessage();
                }
                header("Location: index.php?page=hoadon&action=detail&id=" . urlencode($maHD));
                exit;
            }
        }
        header("Location: index.php?page=hoadon");
        exit;
    }
}