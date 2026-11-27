<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = 'Admin';
}
if (isset($_GET['set_role'])) {
    $_SESSION['role'] = htmlspecialchars($_GET['set_role']);
}
$current_role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KSP Digital - Sistem Informasi Koperasi</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Font: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
        }
        .wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }
        /* Sidebar */
        .sidebar {
            width: 260px;
            min-width: 260px;
            background: #0f172a;
            color: #f8fafc;
            display: flex;
            flex-direction: column;
            padding: 20px 14px;
        }
        .sidebar-brand {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            padding: 0 10px 16px;
            border-bottom: 1px solid #1e293b;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-heading {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin: 16px 0 6px 12px;
        }
        .sidebar a {
            color: #cbd5e1;
            text-decoration: none;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 2px;
            transition: all 0.15s ease;
        }
        .sidebar a:hover {
            background-color: #1e293b;
            color: #38bdf8;
        }
        .sidebar a.active {
            background-color: #0284c7;
            color: #ffffff;
            font-weight: 600;
        }
        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .content-body {
            padding: 28px;
        }
        .stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }
        .table-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }
    </style>
</head>
<body>
<div class="wrapper">