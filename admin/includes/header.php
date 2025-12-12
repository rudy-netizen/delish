<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/csrf.php';

// Simple function to check active page for sidebar nav
function is_active($page) {
    return basename($_SERVER['PHP_SELF']) == $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Panel</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 50px;
        }
        .sidebar {
            position: fixed;
            top: 51px;
            bottom: 0;
            left: 0;
            z-index: 1000;
            display: block;
            padding: 20px;
            overflow-x: hidden;
            overflow-y: auto;
            background-color: #f5f5f5;
            border-right: 1px solid #eee;
        }
        .main-content {
            padding: 20px;
        }
        @media (min-width: 768px) {
            .main-content {
                padding-right: 40px;
                padding-left: 40px;
            }
        }
        .navbar-inverse{
            background-color: #222;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-inverse navbar-fixed-top">
        <div class="container-fluid">
            <div class="navbar-header">
                <a class="navbar-brand" href="index.php">Restaurant Admin</a>
            </div>
            <ul class="nav navbar-nav navbar-right">
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-3 col-md-2 sidebar">
                <ul class="nav nav-sidebar">
                    <li class="<?php echo is_active('index.php'); ?>"><a href="index.php">Dashboard</a></li>
                    <li class="<?php echo is_active('orders_archive.php'); ?>"><a href="orders_archive.php">Order Management</a></li>
                    <li class="<?php echo is_active('menu_items.php'); ?>"><a href="menu_items.php">Menu Items</a></li>
                    <li class="<?php echo is_active('menu_types.php'); ?>"><a href="menu_types.php">Categories</a></li>
                    <li class="<?php echo is_active('variants.php'); ?>"><a href="variants.php">Variants</a></li>
                    <li class="<?php echo is_active('discounts.php'); ?>"><a href="discounts.php">Discounts</a></li>
                    <li class="<?php echo is_active('costs.php'); ?>"><a href="costs.php">Costs</a></li>
                    <li class="<?php echo is_active('banners.php'); ?>"><a href="banners.php">Banners</a></li>
                    <li class="<?php echo is_active('page_management.php'); ?>"><a href="page_management.php">Page Content</a></li>
                    <li class="<?php echo is_active('articles.php'); ?>"><a href="articles.php">Articles/Blog</a></li>
                    <li class="<?php echo is_active('payment_methods.php'); ?>"><a href="payment_methods.php">Payment Methods</a></li>
                    <li class="<?php echo is_active('footer_management.php'); ?>"><a href="footer_management.php">Footer Content</a></li>
                    <li class="<?php echo is_active('system_settings.php'); ?>"><a href="system_settings.php">System Settings</a></li>
                </ul>
            </div>
            <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main-content">
