<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            $id_pembayaran  = trim($_POST['id_pembayaran'] ?? '');
            $tanggal_refund = $_POST['tanggal_refund'] ?? date('Y-m-d');
            $jumlah_refund  = (float)($_POST['jumlah_refund'] ?? 0);
            $alasan         = trim($_POST['alasan'] ?? '');

            if ($jumlah_refund <= 0) {
                throw new Exception('Jumlah refund harus lebih dari 0.');
            }

            // Validasi: Refund hanya atas pembayaran Valid & tidak melebihi jumlah pembayaran
            $stmtBayar = $pdo->prepare("SELECT jumlah_bayar, status FROM pembayaran WHERE id_pembayaran = ?");
            $stmtBayar->execute([$id_pembayaran]);
            $bayar = $stmtBayar->fetch();

            if (!$bayar || $bayar['status'] !== 'Valid') {
                throw new Exception('Refund hanya dapat dibuat atas pembayaran yang berstatus Valid.');
            }

            $stmtSudahRefund = $pdo->prepare("SELECT COALESCE(SUM(jumlah_refund), 0) FROM refund WHERE id_pembayaran = ? AND id_refund <> ?");
            $stmtSudahRefund->execute([$id_pembayaran, $id]);
            $sisaBisaRefund = (float)$bayar['jumlah_bayar'] - (float)$stmtSudahRefund->fetchColumn();

            if ($jumlah_refund > $sisaBisaRefund) {
                throw new Exception('Jumlah refund melebihi sisa pembayaran yang tersedia (' . rupiah($sisaBisaRefund) . ').');
            }

            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_refund FROM 2) AS INTEGER)), 0) FROM refund")->fetchColumn();
                $newId  = 'R' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

                $pdo->prepare("INSERT INTO refund (id_refund, id_pembayaran, tanggal_refund, jumlah_refund, alasan) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$newId, $id_pembayaran, $tanggal_refund, $jumlah_refund, $alasan]);
            } else {
                $pdo->prepare("UPDATE refund SET id_pembayaran = ?, tanggal_refund = ?, jumlah_refund = ?, alasan = ? WHERE id_refund = ?")
                    ->execute([$id_pembayaran, $tanggal_refund, $jumlah_refund, $alasan, $id]);
            }
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM refund WHERE id_refund = ?")->execute([$id]);
        }
        header('Location: refund.php');
        exit;
    } catch (Throwable $e) {
        $errMsg = $e->getMessage();
    }
}

$opsiPembayaran = array_column(
    array_filter($D['pembayaran'], fn($p) => $p['status'] === 'Valid'),
    'id_pembayaran'
);

page_start('Refund','admin','refund');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_refund'=>'ID','id_pembayaran'=>'Pembayaran','tanggal_refund'=>'Tanggal','jumlah_refund'=>'Jumlah','alasan'=>'Alasan'], $D['refund'], ['title'=>'Refund','add'=>'Catat refund','fields'=>[
 'id_pembayaran'=>['Pembayaran','select',$opsiPembayaran],'tanggal_refund'=>['Tanggal','date'],'jumlah_refund'=>['Jumlah','number'],'alasan'=>['Alasan','text']]]);
page_end();