<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');
    $adminId = $_SESSION['user']['id_pengguna'] ?? null;

    try {
        if (in_array($aksi, ['Valid', 'Ditolak'], true) && $id !== '') {
            $pdo->beginTransaction();

            // 1. Update status pembayaran
            $pdo->prepare("UPDATE pembayaran SET status = ?, verified_by = ?, verified_at = NOW() WHERE id_pembayaran = ?")
                ->execute([$aksi, $adminId, $id]);

            // 2. Jika Valid, perbarui status tagihan (Lunas / Sebagian)
            if ($aksi === 'Valid') {
                $stmtTag = $pdo->prepare("SELECT id_tagihan FROM pembayaran WHERE id_pembayaran = ?");
                $stmtTag->execute([$id]);
                $idTagihan = $stmtTag->fetchColumn();

                if ($idTagihan) {
                    $totalTagihan = (float)$pdo->query("SELECT total_tagihan FROM tagihan WHERE id_tagihan = " . $pdo->quote($idTagihan))->fetchColumn();
                    $totalValid   = (float)$pdo->query("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE id_tagihan = " . $pdo->quote($idTagihan) . " AND status = 'Valid'")->fetchColumn();

                    $statusBaru = ($totalValid >= $totalTagihan) ? 'Lunas' : (($totalValid > 0) ? 'Sebagian' : 'Belum Bayar');
                    $pdo->prepare("UPDATE tagihan SET status = ? WHERE id_tagihan = ?")->execute([$statusBaru, $idTagihan]);
                }
            }

            $pdo->commit();
        }
        header('Location: pembayaran.php');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errMsg = $e->getMessage();
    }
}

page_start('Verifikasi Pembayaran','admin','pembayaran');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_pembayaran'=>'ID','id_tagihan'=>'Tagihan','waktu_bayar'=>'Waktu bayar','jumlah_bayar'=>'Jumlah','metode'=>'Metode','bukti_bayar'=>'Bukti','status'=>'Status'], $D['pembayaran'], ['title'=>'Pembayaran','edit'=>false,'delete'=>false,
 'extra'=>fn($r)=>$r['status']==='Menunggu'
   ? '<form method="post" class="d-inline"><input type="hidden" name="id" value="'.e($r['id_pembayaran']).'"><button name="aksi" value="Valid" class="btn btn-sm btn-success">Valid</button> <button name="aksi" value="Ditolak" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Tolak pembayaran ini?\')">Tolak</button></form>'
   : '']);
page_end();