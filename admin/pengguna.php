<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            $nama     = trim($_POST['nama'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $no_hp    = trim($_POST['no_hp'] ?? '');
            $peran    = trim($_POST['peran'] ?? 'Penghuni');
            $password = $_POST['password'] ?? '';

            $pdo->beginTransaction();
            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_pengguna FROM 2) AS INTEGER)), 0) FROM pengguna")->fetchColumn();
                $id     = 'U' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);
                $hash   = password_hash($password ?: '123456', PASSWORD_DEFAULT);

                $pdo->prepare("INSERT INTO pengguna (id_pengguna, nama, email, no_hp, password, peran) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$id, $nama, $email, $no_hp, $hash, $peran]);
            } else {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, no_hp = ?, password = ?, peran = ? WHERE id_pengguna = ?")
                        ->execute([$nama, $email, $no_hp, $hash, $peran, $id]);
                } else {
                    $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, no_hp = ?, peran = ? WHERE id_pengguna = ?")
                        ->execute([$nama, $email, $no_hp, $peran, $id]);
                }
            }

            // Sinkronkan ke tabel subclass sesuai peran (ISA disjoint, total)
            $tabelSub = match ($peran) {
                'Penghuni' => 'penghuni',
                'Pemilik'  => 'pemilik',
                'Admin'    => 'admin',
                default    => null,
            };
            if ($tabelSub) {
                $pdo->prepare("INSERT INTO {$tabelSub} (id_pengguna) VALUES (?) ON CONFLICT (id_pengguna) DO NOTHING")
                    ->execute([$id]);
            }
            $pdo->commit();
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ?")->execute([$id]);
        }
        header('Location: pengguna.php');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errMsg = $e->getMessage();
    }
}

page_start('Pengguna','admin','pengguna');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_pengguna'=>'ID','nama'=>'Nama','email'=>'Email','no_hp'=>'No. HP','peran'=>'Peran'], $D['pengguna'], ['title'=>'Pengguna','add'=>'Tambah pengguna','fields'=>[
 'nama'=>['Nama','text'],'email'=>['Email','email'],'no_hp'=>['No. HP','text'],'password'=>['Password (kosongkan jika tidak diubah)','password'],
 'peran'=>['Peran','select',['Penghuni','Pemilik','Admin']]]]);
page_end();