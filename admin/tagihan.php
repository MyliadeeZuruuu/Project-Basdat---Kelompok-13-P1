<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {$pdo  = db();
    $aksi =$_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            $id_kontrak    = trim($_POST['id_kontrak'] ?? '');
            $periode_bulan = trim($_POST['periode_bulan'] ?? '');
            $tgl_tagihan   =$_POST['tgl_tagihan'] ?? '';
            $jatuh_tempo   =$_POST['jatuh_tempo'] ?? '';
            $komponen      = trim($_POST['komponen'] ?? 'Sewa');
            $jumlah        = (float)($_POST['jumlah'] ?? 0);

            $pdo->beginTransaction();
            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_tagihan FROM 2) AS INTEGER)), 0) FROM tagihan")->fetchColumn();
                $newId  = 'T' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

                $pdo->prepare("INSERT INTO tagihan (id_tagihan, periode_bulan, id_kontrak, tgl_tagihan, jatuh_tempo, total_tagihan, status) VALUES (?, ?, ?, ?, ?, ?, 'Belum Bayar')")
                    ->execute([$newId,$periode_bulan, $id_kontrak,$tgl_tagihan, $jatuh_tempo,$jumlah]);

                $pdo->prepare("INSERT INTO detailtagihan (id_tagihan, no_item, komponen, jumlah) VALUES (?, 1, ?, ?)")
                    ->execute([$newId, $komponen,$jumlah]);
            } else {
                 $pdo->prepare("UPDATE tagihan SET id_kontrak = ?, periode_bulan = ?, tgl_tagihan = ?, jatuh_tempo = ? WHERE id_tagihan = ?")
                  ->execute([$id_kontrak, $periode_bulan, $tgl_tagihan, $jatuh_tempo, $id]);

                if ($jumlah > 0) {
                    $pdo->prepare("UPDATE detailtagihan SET komponen = ?, jumlah = ? WHERE id_tagihan = ? AND no_item = 1")
                        ->execute([$komponen, $jumlah, $id]);
                }
            }
            $pdo->commit();
        } elseif ($aksi === 'hapus' &&$id !== '') {
            $pdo->prepare("DELETE FROM tagihan WHERE id_tagihan = ?")->execute([$id]);
        }
        header('Location: tagihan.php');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction())$pdo->rollBack();
        $errMsg =$e->getMessage();
    }
}

$opsiKontrak = array_column($D['kontrak'], 'id_kontrak');

page_start('Tagihan','admin','tagihan');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_tagihan'=>'ID','periode_bulan'=>'Periode','id_kontrak'=>'Kontrak','tgl_tagihan'=>'Tgl tagihan','jatuh_tempo'=>'Jatuh tempo','total_tagihan'=>'Total','status'=>'Status'], $D['tagihan'], ['title'=>'Tagihan','add'=>'Buat tagihan','fields'=>[
 'id_kontrak'=>['Kontrak','select',$opsiKontrak],'periode_bulan'=>['Periode (YYYY-MM)','text'],'tgl_tagihan'=>['Tanggal tagihan','date'],'jatuh_tempo'=>['Jatuh tempo','date'],
 'komponen'=>['Komponen','select',['Sewa','Listrik','Air','Wifi']],'jumlah'=>['Jumlah komponen','number']]]);
?>
<section class="fz-card"><div class="fz-bar"><h2>Rincian Detail Tagihan</h2></div><?php table_html(['id_tagihan'=>'Tagihan','no_item'=>'No','komponen'=>'Komponen','jumlah'=>'Jumlah'], $D['detailtagihan']); ?></section>
<?php page_end();