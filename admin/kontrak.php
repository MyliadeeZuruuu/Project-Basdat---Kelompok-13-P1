<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');
    
    try {
        if ($aksi === 'simpan') {
            $penghuniStr = trim($_POST['penghuni'] ?? '');
            preg_match('/\((U\d+)\)/', $penghuniStr, $m);
            $id_penghuni = $m[1] ?? $penghuniStr;

            $id_kamar    = trim($_POST['id_kamar'] ?? '');
            $tgl_mulai   = $_POST['tgl_mulai'] ?? '';
            $tgl_selesai = $_POST['tgl_selesai'] ?? '';
            $harga_sewa  = (float)($_POST['harga_sewa'] ?? 0);
            $deposit     = (float)($_POST['deposit'] ?? 0);
            $status      = trim($_POST['status'] ?? 'Aktif');


            if ($tgl_selesai <= $tgl_mulai) {
                throw new Exception('Tanggal selesai harus setelah tanggal mulai.');
            }

           
            if ($status === 'Aktif') {
                $cek = $pdo->prepare("SELECT COUNT(*) FROM kontraksewa WHERE id_penghuni = ? AND status = 'Aktif' AND id_kontrak <> ?");
                $cek->execute([$id_penghuni, $id]);
                if ((int)$cek->fetchColumn() > 0) {
                    throw new Exception('Penghuni ini sudah memiliki kontrak Aktif.');
                }
                $stmtKap = $pdo->prepare("SELECT kapasitas FROM kamar WHERE id_kamar = ?");
                $stmtKap->execute([$id_kamar]);
                $kapasitas = (int)$stmtKap->fetchColumn();

                $stmtAktifKamar = $pdo->prepare("SELECT COUNT(*) FROM kontraksewa WHERE id_kamar = ? AND status = 'Aktif' AND id_kontrak <> ?");
                $stmtAktifKamar->execute([$id_kamar, $id]);
                if ((int)$stmtAktifKamar->fetchColumn() >= $kapasitas) {
                    throw new Exception('Kapasitas kamar ini sudah penuh (' . $kapasitas . ' penghuni).');
                }

            }

            $pdo->beginTransaction();
            if ($id === '') {
                $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_kontrak FROM 3) AS INTEGER)), 0) FROM kontraksewa")->fetchColumn();
                $newId  = 'KS' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);

                $pdo->prepare("INSERT INTO kontraksewa (id_kontrak, id_penghuni, id_kamar, tgl_mulai, tgl_selesai, harga_sewa, deposit, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$newId, $id_penghuni, $id_kamar, $tgl_mulai, $tgl_selesai, $harga_sewa, $deposit, $status]);
            } else {
                $pdo->prepare("UPDATE kontraksewa SET id_penghuni = ?, id_kamar = ?, tgl_mulai = ?, tgl_selesai = ?, harga_sewa = ?, deposit = ?, status = ? WHERE id_kontrak = ?")
                    ->execute([$id_penghuni, $id_kamar, $tgl_mulai, $tgl_selesai, $harga_sewa, $deposit, $status, $id]);
            }

        
          
            $pdo->commit();
        } elseif ($aksi === 'hapus' && $id !== '') {
            $pdo->prepare("DELETE FROM kontraksewa WHERE id_kontrak = ?")->execute([$id]);
        }
        header('Location: kontrak.php');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errMsg = $e->getMessage();
    }
}

$opsiPenghuni = array_map(
    fn($u) => $u['nama'] . ' (' . $u['id_pengguna'] . ')',
    array_filter($D['pengguna'], fn($u) => strtolower($u['peran']) === 'penghuni')
);
$opsiKamar = array_column($D['kamar'], 'id_kamar');

page_start('Kontrak Sewa','admin','kontrak'); ?>
<div class="fz-demo fz-info-box"><i class="bi bi-shield-check"></i> Aturan Fase 1: satu penghuni maksimal satu kontrak Aktif; tanggal selesai harus setelah tanggal mulai. Validasi aktif ke database.</div>
<?php if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>'; ?>
<?php crud_list(['id_kontrak'=>'ID','penghuni'=>'Penghuni','id_kamar'=>'Kamar','tgl_mulai'=>'Mulai','tgl_selesai'=>'Selesai','harga_sewa'=>'Harga sewa','deposit'=>'Deposit','status'=>'Status'], $D['kontrak'], ['title'=>'Kontrak','add'=>'Buat kontrak','fields'=>[
 'penghuni'=>['Penghuni','select',$opsiPenghuni],'id_kamar'=>['Kamar','select',$opsiKamar],'tgl_mulai'=>['Tanggal mulai','date'],'tgl_selesai'=>['Tanggal selesai','date'],
 'harga_sewa'=>['Harga sewa','number'],'deposit'=>['Deposit','number'],'status'=>['Status','select',['Aktif','Selesai','Dibatalkan']]]]);
page_end();