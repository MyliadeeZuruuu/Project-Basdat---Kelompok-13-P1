<?php
$pdo = db();

$D = [
    'pengguna' => $pdo->query("SELECT id_pengguna, nama, email, no_hp, INITCAP(peran) AS peran FROM pengguna ORDER BY id_pengguna")->fetchAll(),
    'kos' => $pdo->query("SELECT id_kos, nama_kos, alamat, kota, id_pemilik, deskripsi FROM kos ORDER BY id_kos")->fetchAll(),
    'kamar' => $pdo->query("SELECT id_kamar, nomor_kamar, tipe, luas_m2, kapasitas, harga, status, id_kos FROM kamar ORDER BY id_kamar")->fetchAll(),
    'riwayatharga' => $pdo->query("SELECT id_riwayat_harga, id_kamar, harga, valid_from, COALESCE(valid_to::TEXT, 'Berlaku') AS valid_to FROM riwayathargasewa ORDER BY id_kamar, valid_from DESC")->fetchAll(),
    'fasilitas' => $pdo->query("SELECT id_fasilitas, nama_fasilitas, kategori, COALESCE(id_fasilitas_induk, '-') AS id_fasilitas_induk FROM fasilitas ORDER BY id_fasilitas")->fetchAll(),
    'detailfasilitas' => $pdo->query("SELECT id_kamar, id_fasilitas, jumlah, kondisi FROM detailfasilitaskamar ORDER BY id_kamar, id_fasilitas")->fetchAll(),
    'foto' => $pdo->query("SELECT id_foto, id_kamar, url_foto, caption FROM fotokamar ORDER BY id_foto")->fetchAll(),
    'kontrak' => $pdo->query("SELECT k.id_kontrak, CONCAT(u.nama, ' (', k.id_penghuni, ')') AS penghuni, u.nama AS nama_penghuni, k.id_penghuni, k.id_kamar, k.tgl_mulai, k.tgl_selesai, k.harga_sewa, k.deposit, k.status FROM kontraksewa k JOIN pengguna u ON u.id_pengguna = k.id_penghuni ORDER BY k.id_kontrak")->fetchAll(),
    'tagihan' => $pdo->query("SELECT id_tagihan, periode_bulan, id_kontrak, tgl_tagihan, jatuh_tempo, total_tagihan, status FROM tagihan ORDER BY id_tagihan")->fetchAll(),
    'detailtagihan' => $pdo->query("SELECT id_tagihan, no_item, komponen, jumlah FROM detailtagihan ORDER BY id_tagihan, no_item")->fetchAll(),
    'pembayaran' => $pdo->query("SELECT p.id_pembayaran, p.id_tagihan, TO_CHAR(p.waktu_bayar, 'YYYY-MM-DD HH24:MI') AS waktu_bayar, p.jumlah_bayar, CONCAT(m.nama_metode, COALESCE(' (' || m.provider || ')', '')) AS metode, p.bukti_bayar, CASE WHEN p.status = 'Pending' THEN 'Menunggu' ELSE p.status END AS status FROM pembayaran p JOIN metodepembayaran m ON m.id_metode = p.id_metode ORDER BY p.id_pembayaran")->fetchAll(),
    'refund' => $pdo->query("SELECT id_refund, id_pembayaran, tanggal_refund, jumlah_refund, alasan FROM refund ORDER BY id_refund")->fetchAll(),
    'keluhan' => $pdo->query("SELECT id_keluhan, tanggal_lapor, id_penghuni, id_kamar, deskripsi_masalah, status FROM keluhan ORDER BY id_keluhan")->fetchAll(),
];
