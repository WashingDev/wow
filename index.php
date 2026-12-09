<?php
include 'productController.php';

$controller = new ProductController();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$controller->index($search, $sort, $category);
?>