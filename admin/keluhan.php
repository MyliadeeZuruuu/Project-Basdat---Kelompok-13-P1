<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan' && $id !== '') {
            $status = trim($_POST['status'] ?? 'Baru');
            $pdo->prepare("UPDATE keluhan SET status = ? WHERE id_keluhan = ?")
                ->execute([$status, $id]);
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM keluhan WHERE id_keluhan = ?")->execute([$id]);
        }
        header('Location: keluhan.php');
        exit;
    } catch (PDOException $e) {
        $errMsg = $e->getMessage();
    }
}

page_start('Keluhan','admin','keluhan');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_keluhan'=>'ID','tanggal_lapor'=>'Tanggal','id_penghuni'=>'Penghuni','id_kamar'=>'Kamar','deskripsi_masalah'=>'Masalah','status'=>'Status'], $D['keluhan'], ['title'=>'Keluhan','fields'=>[
 'status'=>['Status penanganan','select',['Baru','Diproses','Selesai']]]]);
page_end();