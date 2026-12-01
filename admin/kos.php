<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            $nama_kos   = trim($_POST['nama_kos'] ?? '');
            $kota       = trim($_POST['kota'] ?? '');
            $alamat     = trim($_POST['alamat'] ?? '');
            $id_pemilik = trim($_POST['id_pemilik'] ?? '');
            $deskripsi  = trim($_POST['deskripsi'] ?? '');

            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_kos FROM 2) AS INTEGER)), 0) FROM kos")->fetchColumn();
                $newId  = 'K' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

                $pdo->prepare("INSERT INTO kos (id_kos, nama_kos, kota, alamat, id_pemilik, deskripsi) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$newId, $nama_kos, $kota, $alamat, $id_pemilik, $deskripsi]);
            } else {
                $pdo->prepare("UPDATE kos SET nama_kos = ?, kota = ?, alamat = ?, id_pemilik = ?, deskripsi = ? WHERE id_kos = ?")
                    ->execute([$nama_kos, $kota, $alamat, $id_pemilik, $deskripsi, $id]);
            }
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM kos WHERE id_kos = ?")->execute([$id]);
        }
        header('Location: kos.php');
        exit;
    } catch (PDOException $e) {
        $errMsg = $e->getMessage();
    }
}

$opsiPemilik = array_column(array_filter($D['pengguna'], fn($u) => strtolower($u['peran']) === 'pemilik'), 'id_pengguna');

page_start('Kos','admin','kos');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_kos'=>'ID','nama_kos'=>'Nama kos','alamat'=>'Alamat','kota'=>'Kota','id_pemilik'=>'Pemilik'], $D['kos'], ['title'=>'Kos','add'=>'Tambah kos','fields'=>[
 'nama_kos'=>['Nama kos','text'],'kota'=>['Kota','text'],'alamat'=>['Alamat','text'],'id_pemilik'=>['Pemilik','select',$opsiPemilik],'deskripsi'=>['Deskripsi','textarea']]]);
page_end();