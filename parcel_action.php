<?php
session_start();
require_once 'config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $land_id = (int)$_POST['land_id'];

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $area_sqm = (float)($_POST['area_sqm'] ?? 0);
        $price_sqm = $_POST['price_sqm'] !== '' ? (float)$_POST['price_sqm'] : null;
        $price_total = $_POST['price_total'] !== '' ? (float)$_POST['price_total'] : null;
        $permit_price = (float)($_POST['permit_price'] ?? 0);
        $status = $_POST['status'] ?? 'available';

        if ($name && $area_sqm) {
            $stmt = $pdo->prepare("INSERT INTO parcels (land_id, name, area_sqm, price_sqm, price_total, permit_price, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$land_id, $name, $area_sqm, $price_sqm, $price_total, $permit_price, $status]);
        }
    } elseif ($action === 'delete') {
        $parcel_id = (int)$_POST['parcel_id'];
        $stmt = $pdo->prepare("DELETE FROM parcels WHERE id = ? AND land_id = ?");
        $stmt->execute([$parcel_id, $land_id]);
    }
    
    redirect("land_edit.php?id=$land_id");
}
?>
