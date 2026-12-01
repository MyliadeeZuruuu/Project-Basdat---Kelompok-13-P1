<?php
require __DIR__ . "/../includes/bootstrap.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo  = db();
    $aksi = $_POST['aksi'] ?? '';
    $id   = trim($_POST['id'] ?? '');

    try {
        if ($aksi === 'simpan') {
            // 1. Form Master Fasilitas
            if (isset($_POST['nama_fasilitas'])) {
                $nama  = trim($_POST['nama_fasilitas'] ?? '');
                $kat   = trim($_POST['kategori'] ?? '');
                $induk = trim($_POST['id_fasilitas_induk'] ?? '-');
                $induk = ($induk === '-' || $induk === '') ? null : $induk;

                if ($id === '') {
                    $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_fasilitas FROM 2) AS INTEGER)), 0) FROM fasilitas")->fetchColumn();
                    $newId  = 'F' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);
                    $pdo->prepare("INSERT INTO fasilitas (id_fasilitas, nama_fasilitas, kategori, id_fasilitas_induk) VALUES (?, ?, ?, ?)")
                        ->execute([$newId, $nama, $kat, $induk]);
                } else {
                    $pdo->prepare("UPDATE fasilitas SET nama_fasilitas = ?, kategori = ?, id_fasilitas_induk = ? WHERE id_fasilitas = ?")
                        ->execute([$nama, $kat, $induk, $id]);
                }
            }
            // 2. Form Fasilitas per Kamar (detailfasilitaskamar)
            elseif (isset($_POST['jumlah'])) {
                $id_kamar     = trim($_POST['id_kamar'] ?? '');
                $id_fasilitas = trim($_POST['id_fasilitas'] ?? '');
                $jumlah       = (int)($_POST['jumlah'] ?? 1);
                $kondisi      = trim($_POST['kondisi'] ?? 'Baik');

                if ($id === '') {
                    $pdo->prepare("INSERT INTO detailfasilitaskamar (id_kamar, id_fasilitas, jumlah, kondisi) VALUES (?, ?, ?, ?)
                                   ON CONFLICT (id_kamar, id_fasilitas) DO UPDATE SET jumlah = EXCLUDED.jumlah, kondisi = EXCLUDED.kondisi")
                        ->execute([$id_kamar, $id_fasilitas, $jumlah, $kondisi]);
                } else {
                    $pdo->prepare("UPDATE detailfasilitaskamar SET jumlah = ?, kondisi = ? WHERE id_kamar = ? AND id_fasilitas = ?")
                        ->execute([$jumlah, $kondisi, $id_kamar, $id_fasilitas]);
                }
            }
            // 3. Form Foto Kamar (fotokamar)
            elseif (isset($_POST['caption'])) {
                $id_kamar = trim($_POST['id_kamar'] ?? '');
                $caption  = trim($_POST['caption'] ?? '');
                $url_foto = '';

                if (!empty($_FILES['url_foto']['name'])) {
                    $dir = __DIR__ . '/../uploads/kamar';
                    if (!is_dir($dir)) mkdir($dir, 0777, true);
                    $ext  = pathinfo($_FILES['url_foto']['name'], PATHINFO_EXTENSION);
                    $file = strtolower($id_kamar) . '-' . time() . '.' . ($ext ?: 'jpg');
                    move_uploaded_file($_FILES['url_foto']['tmp_name'], $dir . '/' . $file);
                    $url_foto = 'uploads/kamar/' . $file;
                }

                if ($id === '') {
                    $maxNum = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_foto FROM 3) AS INTEGER)), 0) FROM fotokamar")->fetchColumn();
                    $newId  = 'FT' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);
                    $pdo->prepare("INSERT INTO fotokamar (id_foto, id_kamar, url_foto, caption) VALUES (?, ?, ?, ?)")
                        ->execute([$newId, $id_kamar, $url_foto ?: 'uploads/kamar/default.jpg', $caption]);
                } else {
                    if ($url_foto !== '') {
                        $pdo->prepare("UPDATE fotokamar SET id_kamar = ?, url_foto = ?, caption = ? WHERE id_foto = ?")
                            ->execute([$id_kamar, $url_foto, $caption, $id]);
                    } else {
                        $pdo->prepare("UPDATE fotokamar SET id_kamar = ?, caption = ? WHERE id_foto = ?")
                            ->execute([$id_kamar, $caption, $id]);
                    }
                }
            }
        } elseif ($aksi === 'hapus' && $id !== '') {
            if (str_starts_with($id, 'FT')) {
                $pdo->prepare("DELETE FROM fotokamar WHERE id_foto = ?")->execute([$id]);
            } elseif (str_starts_with($id, 'F')) {
                $pdo->prepare("DELETE FROM fasilitas WHERE id_fasilitas = ?")->execute([$id]);
            } elseif (str_starts_with($id, 'KM')) {
              $id_fas = trim($_POST['id_fasilitas'] ?? '');
              if ($id_fas !== '') {
                  $pdo->prepare("DELETE FROM detailfasilitaskamar WHERE id_kamar = ? AND id_fasilitas = ?")->execute([$id, $id_fas]);
              } else {
                  $pdo->prepare("DELETE FROM detailfasilitaskamar WHERE id_kamar = ?")->execute([$id]);
              }
        }
        }
        header('Location: fasilitas.php');
        exit;
    } catch (PDOException $e) {
        $errMsg = $e->getMessage();
    }
}

$opsiInduk     = array_merge(['-'], array_column($D['fasilitas'], 'id_fasilitas'));
$opsiFasilitas = array_column($D['fasilitas'], 'id_fasilitas');
$opsiKamar     = array_column($D['kamar'], 'id_kamar');

page_start('Fasilitas & Foto Kamar','admin','fasilitas');
if (!empty($errMsg)) echo '<div class="alert alert-danger">' . e($errMsg) . '</div>';
crud_list(['id_fasilitas'=>'ID','nama_fasilitas'=>'Fasilitas','kategori'=>'Kategori','id_fasilitas_induk'=>'Induk'], $D['fasilitas'], ['title'=>'Fasilitas','add'=>'Tambah fasilitas','fields'=>[
 'nama_fasilitas'=>['Nama fasilitas','text'],'kategori'=>['Kategori','text'],'id_fasilitas_induk'=>['Fasilitas induk (opsional)','select',$opsiInduk]]]);
crud_list(['id_kamar'=>'Kamar','id_fasilitas'=>'Fasilitas','jumlah'=>'Jumlah','kondisi'=>'Kondisi'], $D['detailfasilitas'], ['title'=>'Fasilitas per kamar','add'=>'Tambah ke kamar','fields'=>[
 'id_kamar'=>['Kamar','select',$opsiKamar],'id_fasilitas'=>['Fasilitas','select',$opsiFasilitas],'jumlah'=>['Jumlah','number'],'kondisi'=>['Kondisi','select',['Baik','Rusak Ringan','Rusak Berat']]]]);
crud_list(['id_foto'=>'ID','id_kamar'=>'Kamar','url_foto'=>'Lokasi foto','caption'=>'Caption'], $D['foto'], ['title'=>'Foto kamar','add'=>'Tambah foto','fields'=>[
 'id_kamar'=>['Kamar','select',$opsiKamar],'url_foto'=>['Foto','file'],'caption'=>['Caption','text']]]);
page_end();