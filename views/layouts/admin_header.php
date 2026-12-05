<?php
$currentPage = $_GET['page'] ?? 'admin_dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Quản trị Phòng khám' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar { min-width: 280px; max-width: 280px; min-height: 100vh; }
        .sidebar .nav-link {
            color: #adb5bd;
            padding: 10px 14px;
            border-radius: 6px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }
        .sidebar .nav-link i {
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #fff;
            background-color: #0d6efd;
        }
    </style>
</head>
<body class="bg-light">

<div class="d-flex">
    <aside class="sidebar bg-dark text-white p-3 d-flex flex-column">
        <a href="index.php?page=admin_dashboard" class="text-white text-decoration-none fs-5 fw-bold mb-4 text-center border-bottom pb-3">
            <i class="bi bi-shield-plus me-2"></i>ADMIN CLINIC
        </a>
        <ul class="nav flex-column flex-grow-1">
            <li class="nav-item">
                <a href="index.php?page=admin_dashboard" class="nav-link <?= $currentPage === 'admin_dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Tổng quan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="index.php?page=admin_nguoidung" class="nav-link <?= $currentPage === 'admin_nguoidung' ? 'active' : '' ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Tài khoản & Phân quyền</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="index.php?page=admin_dichvu" class="nav-link <?= $currentPage === 'admin_dichvu' ? 'active' : '' ?>">
                    <i class="bi bi-clipboard2-pulse"></i>
                    <span>Quản lý dịch vụ</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="index.php?page=admin_phongkham" class="nav-link <?= $currentPage === 'admin_phongkham' ? 'active' : '' ?>">
                    <i class="bi bi-door-open"></i>
                    <span>Quản lý phòng khám bệnh</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="index.php?page=admin_thuoc" class="nav-link <?= $currentPage === 'admin_thuoc' ? 'active' : '' ?>">
                    <i class="bi bi-capsule"></i>
                    <span>Quản lý thuốc</span>
                </a>
            </li>
        </ul>
        <div class="border-top pt-3">
            <a href="index.php?page=benhnhan" class="btn btn-outline-light btn-sm w-100 mb-2">
                <i class="bi bi-arrow-left-right me-1"></i>Sang giao diện NV
            </a>
            <a href="index.php?page=logout" class="btn btn-danger btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
            </a>
        </div>
    </aside>

    <div class="flex-grow-1 d-flex flex-column">
        <header class="bg-white shadow-sm px-4 py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary fw-bold"><?= $pageTitle ?? 'Quản trị hệ thống' ?></h5>
            <span class="text-muted small">
                <i class="bi bi-person-circle me-1"></i>
                Xin chào, <strong><?= htmlspecialchars($_SESSION['user']['HoTen'] ?? 'Quản trị viên') ?></strong>
            </span>
        </header>

        <main class="p-4 flex-grow-1">