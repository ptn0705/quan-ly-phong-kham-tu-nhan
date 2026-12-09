<?php
require_once __DIR__ . '/../models/LuotKhamModel.php';

class LuotKhamController {
    private $model;

    public function __construct($db) {
        $this->model = new LuotKhamModel($db);
    }

    // Danh sách lượt khám & Form tiếp nhận (Lễ tân)
    public function index() {
        try {
            $role         = $_SESSION['user']['VaiTro'] ?? '';
            $ngayKham     = ($role === 'LeTan') ? '' : ($_GET['ngay'] ?? date('Y-m-d'));
            $maPK         = $_GET['mapk'] ?? '';
            $trangThai    = $_GET['trangthai'] ?? '';
            $keyword      = trim($_GET['keyword'] ?? '');
            $selectedMaBN = trim($_GET['mabn'] ?? '');

            $dsLuotKham   = $this->model->getAll($ngayKham, $maPK, $trangThai, $keyword);
            $dsBenhNhan   = $this->model->getDanhSachBenhNhan();
            $dsPhongKham  = $this->model->getDanhSachPhongKham();
            $dsBacSi      = $this->model->getDanhSachBacSi();
            $dsDichVuKham = $this->model->getDichVuKhamLamSang();
            $dsLuotTruoc  = ($selectedMaBN !== '') ? $this->model->getPreviousVisits($selectedMaBN) : [];
        } catch (PDOException $e) {
            $_SESSION['err_msg'] = "Lỗi truy vấn CSDL: " . $e->getMessage();
            $dsLuotKham = $dsBenhNhan = $dsPhongKham = $dsBacSi = $dsDichVuKham = $dsLuotTruoc = [];
        }

        require_once __DIR__ . '/../views/user/luotkham/index.php';
    }

    // Lễ tân tạo lượt khám mới
    public function create() {
        $ngayKham = $_POST['NgayKham'] ?? date('Y-m-d');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $maBN = trim($_POST['MaBN'] ?? '');
                $maPK = trim($_POST['MaPK'] ?? '');
                $maDV = trim($_POST['MaDV'] ?? '');

                if ($maBN === '' || $maPK === '' || $maDV === '') {
                    $_SESSION['err_msg'] = "Vui lòng chọn đầy đủ Bệnh nhân, Phòng khám bệnh và Dịch vụ khám!";
                    header("Location: index.php?page=luotkham");
                    exit;
                }

                $today   = date('Y-m-d');
                $maxDate = date('Y-m-d', strtotime('+30 days'));

                if ($ngayKham < $today) {
                    $_SESSION['err_msg'] = "Ngày khám không được nhỏ hơn ngày hiện tại (" . date('d/m/Y') . ")!";
                    header("Location: index.php?page=luotkham");
                    exit;
                }
                if ($ngayKham > $maxDate) {
                    $_SESSION['err_msg'] = "Hệ thống chỉ hỗ trợ đặt lịch khám trước tối đa 30 ngày!";
                    header("Location: index.php?page=luotkham");
                    exit;
                }

                $res = $this->model->create([
                    'MaBN'       => $maBN,
                    'MaPK'       => $maPK,
                    'MaBacSi'    => $_POST['MaBacSi'] ?? '',
                    'MaDV'       => $maDV,
                    'MaLKTruoc'  => $_POST['MaLKTruoc'] ?? '',
                    'NgayKham'   => $ngayKham,
                    'TrieuChung' => $_POST['TrieuChung'] ?? ''
                ]);

                $_SESSION['success_msg'] = "Tiếp nhận thành công ({$res['MaLK']}) — Số thứ tự khám: #{$res['SoThuTu']}!";
                header("Location: index.php?page=luotkham");
                exit;
            } catch (PDOException $e) {
                $_SESSION['err_msg'] = "Lỗi khi tiếp nhận lượt khám: " . $e->getMessage();
            }
        }
        header("Location: index.php?page=luotkham");
        exit;
    }

    // Hủy mềm lượt khám đang chờ
    public function cancel() {
        $id = trim($_GET['id'] ?? '');
        if ($id !== '') {
            try {
                if ($this->model->cancelVisit($id)) {
                    $_SESSION['success_msg'] = "Đã hủy lượt khám ($id) và hoàn trả tồn kho thuốc (nếu có)!";
                } else {
                    $_SESSION['err_msg'] = "Chỉ có thể hủy lượt khám đang ở trạng thái Chờ khám!";
                }
            } catch (Exception $e) {
                $_SESSION['err_msg'] = "Lỗi khi hủy lượt khám: " . $e->getMessage();
            }
        }
        header("Location: index.php?page=luotkham");
        exit;
    }

    // Màn hình Khám bệnh & Kê đơn cho Bác sĩ
    public function kham() {
        $id = trim($_GET['id'] ?? '');
        $lk = $this->model->getById($id);

        if (!$lk) {
            $_SESSION['err_msg'] = "Không tìm thấy thông tin lượt khám!";
            header("Location: index.php?page=luotkham");
            exit;
        }

        // Gán bác sĩ phụ trách nếu lượt khám chưa chỉ định bác sĩ
        if (($_SESSION['user']['VaiTro'] ?? '') === 'BacSi' && $lk['TrangThaiLK'] === 'ChoKham' && empty($lk['MaBacSi'])) {
            $this->model->assignDoctorIfEmpty($id, $_SESSION['user']['MaND'] ?? '');
            $lk = $this->model->getById($id);
        }

        $dsCanLamSang   = $this->model->getDichVuCanLamSang();
        $chiTietDichVu  = $this->model->getChiTietDichVu($id);
        $chiTietThuoc   = $this->model->getChiTietDonThuoc($id);
        $dsThuocKhaDung = $this->model->getThuocKhaDungFEFO();
        $luotKhamTruoc  = !empty($lk['MaLKTruoc']) ? $this->model->getById($lk['MaLKTruoc']) : [];

        require_once __DIR__ . '/../views/user/luotkham/kham.php';
    }

    // Tự động lưu nháp Triệu chứng & Chẩn đoán khi bác sĩ thao tác chỉ định/kê đơn
    private function autoSaveDraft($maLK) {
        if ($maLK !== '' && (isset($_POST['TrieuChung']) || isset($_POST['ChanDoan']))) {
            $maBacSi    = $_SESSION['user']['MaND'] ?? '';
            $trieuChung = $_POST['TrieuChung'] ?? '';
            $chanDoan   = $_POST['ChanDoan'] ?? '';
            $this->model->updateKhamBenh($maLK, $maBacSi, $trieuChung, $chanDoan, 'ChoKham');
        }
    }

    // Lưu kết quả khám lâm sàng
    public function saveKham() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maLK        = trim($_POST['MaLK'] ?? '');
            $maBacSi     = $_SESSION['user']['MaND'] ?? '';
            $trieuChung  = $_POST['TrieuChung'] ?? '';
            $chanDoan    = $_POST['ChanDoan'] ?? '';
            $trangThaiLK = $_POST['TrangThaiLK'] ?? 'ChoKham';

            if ($trangThaiLK === 'ChoThanhToan' && trim($chanDoan) === '') {
                $_SESSION['err_msg'] = "Vui lòng nhập Chẩn đoán trước khi hoàn thành khám bệnh!";
                header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($maLK));
                exit;
            }

            $this->model->updateKhamBenh($maLK, $maBacSi, $trieuChung, $chanDoan, $trangThaiLK);
            $_SESSION['success_msg'] = ($trangThaiLK === 'ChoThanhToan')
                ? "Đã hoàn thành khám bệnh ($maLK) — Chuyển sang bộ phận Thu ngân thanh toán!"
                : "Đã lưu tạm phiếu khám lâm sàng!";
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($_POST['MaLK'] ?? ''));
        exit;
    }

    // Thêm chỉ định dịch vụ cận lâm sàng
    public function addDichVu() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maLK    = trim($_POST['MaLK'] ?? '');
            $maDV    = trim($_POST['MaDV'] ?? '');
            $soLuong = max(1, (int)($_POST['SoLuong'] ?? 1));

            if ($maLK !== '' && $maDV !== '') {
                try {
                    $this->autoSaveDraft($maLK);
                    $this->model->addChiTietDichVu($maLK, $maDV, $soLuong);
                    $_SESSION['success_msg'] = "Đã thêm chỉ định dịch vụ cận lâm sàng!";
                } catch (Exception $e) {
                    $_SESSION['err_msg'] = $e->getMessage();
                }
            }
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($_POST['MaLK'] ?? ''));
        exit;
    }

    // Cập nhật kết quả cận lâm sàng
    public function saveKetQuaDV() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maLK   = trim($_POST['MaLK'] ?? '');
            $maDV   = trim($_POST['MaDV'] ?? '');
            $ketQua = $_POST['KetQua'] ?? '';

            $this->autoSaveDraft($maLK);
            $this->model->updateKetQuaDichVu($maLK, $maDV, $ketQua);
            $_SESSION['success_msg'] = "Đã cập nhật kết quả cận lâm sàng!";
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($_POST['MaLK'] ?? ''));
        exit;
    }

    // Xóa dịch vụ cận lâm sàng
    public function deleteDichVu() {
        $maLK = trim($_GET['id'] ?? '');
        $maDV = trim($_GET['madv'] ?? '');
        if ($maLK !== '' && $maDV !== '') {
            $this->model->deleteChiTietDichVu($maLK, $maDV);
            $_SESSION['success_msg'] = "Đã xóa dịch vụ cận lâm sàng khỏi phiếu khám!";
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($maLK));
        exit;
    }

    // Kê thêm thuốc vào đơn
    public function addThuoc() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maLK      = trim($_POST['MaLK'] ?? '');
            $maThuoc   = trim($_POST['MaThuoc'] ?? '');
            $soLuongKe = (int)($_POST['SoLuongKe'] ?? 1);
            $lieuDung  = $_POST['LieuDung'] ?? '';

            try {
                $this->autoSaveDraft($maLK);
                $this->model->addThuocVaoDon($maLK, $maThuoc, $soLuongKe, $lieuDung);
                $_SESSION['success_msg'] = "Đã kê thuốc vào đơn và trừ tồn kho!";
            } catch (Exception $e) {
                $_SESSION['err_msg'] = $e->getMessage();
            }
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($_POST['MaLK'] ?? ''));
        exit;
    }

    // Xóa thuốc khỏi đơn (hoàn tồn kho)
    public function deleteThuoc() {
        $maLK    = trim($_GET['id'] ?? '');
        $maThuoc = trim($_GET['mathuoc'] ?? '');

        if ($maLK !== '' && $maThuoc !== '') {
            try {
                $this->model->removeThuocKhoiDon($maLK, $maThuoc);
                $_SESSION['success_msg'] = "Đã xóa thuốc khỏi đơn và hoàn trả tồn kho!";
            } catch (Exception $e) {
                $_SESSION['err_msg'] = "Lỗi khi xóa thuốc khỏi đơn: " . $e->getMessage();
            }
        }
        header("Location: index.php?page=luotkham&action=kham&id=" . urlencode($maLK));
        exit;
    }
}