<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            $nomor_kamar = trim($_POST['nomor_kamar'] ?? '');
            $tipe        = trim($_POST['tipe'] ?? '');
            $luas_m2     = (float)($_POST['luas_m2'] ?? 0);
            $kapasitas   = (int)($_POST['kapasitas'] ?? 1);
            $harga       = (float)($_POST['harga'] ?? 0);
            $status      = trim($_POST['status'] ?? 'Kosong');
            $id_kos      = trim($_POST['id_kos'] ?? '');

            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_kamar FROM 3) AS INTEGER)), 0) FROM kamar")->fetchColumn();
                $newId  = 'KM' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

                $pdo->prepare("INSERT INTO kamar (id_kamar, nomor_kamar, tipe, luas_m2, kapasitas, harga, status, id_kos) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$newId, $nomor_kamar, $tipe, $luas_m2, $kapasitas, $harga, $status, $id_kos]);
            } else {
                $pdo->prepare("UPDATE kamar SET nomor_kamar = ?, tipe = ?, luas_m2 = ?, kapasitas = ?, harga = ?, status = ?, id_kos = ? WHERE id_kamar = ?")
                    ->execute([$nomor_kamar, $tipe, $luas_m2, $kapasitas, $harga, $status, $id_kos, $id]);
            }
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM kamar WHERE id_kamar = ?")->execute([$id]);
        }
        header('Location: kamar.php');
        exit;
    } catch (PDOException $e) {
        $errMsg = $e->getMessage();
    }
}

$opsiKos = array_column($D['kos'], 'id_kos');

page_start('Kamar','admin','kamar');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_kamar'=>'ID','nomor_kamar'=>'No.','tipe'=>'Tipe','luas_m2'=>'Luas (m²)','kapasitas'=>'Kapasitas','harga'=>'Harga','status'=>'Status','id_kos'=>'Kos'], $D['kamar'], ['title'=>'Kamar','add'=>'Tambah kamar','fields'=>[
 'nomor_kamar'=>['Nomor kamar','text'],'tipe'=>['Tipe','text'],'luas_m2'=>['Luas (m²)','number'],'kapasitas'=>['Kapasitas','number'],'harga'=>['Harga','number'],
 'status'=>['Status','select',['Kosong','Terisi','Perbaikan']],'id_kos'=>['Kos','select',$opsiKos]]]);
page_end();