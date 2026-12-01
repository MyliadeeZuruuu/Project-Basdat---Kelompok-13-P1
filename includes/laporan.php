<?php
function laporan_set($D) {
    $kosMap     = array_column($D['kos'], null, 'id_kos');
    $kamarMap   = array_column($D['kamar'], null, 'id_kamar');
    $kontrakMap = array_column($D['kontrak'], null, 'id_kontrak');
    $tagihanMap = array_column($D['tagihan'], null, 'id_tagihan');

    $lapA = array_values(array_filter($D['kamar'], fn($km) => $km['status'] === 'Kosong'));

    $lapB = [];
    foreach ($D['kos'] as $kos) {
        $kmKos  = array_filter($D['kamar'], fn($km) => $km['id_kos'] === $kos['id_kos']);
        $total  = count($kmKos);
        $terisi = count(array_filter($kmKos, fn($km) => $km['status'] === 'Terisi'));
        $persen = $total > 0 ? round(($terisi / $total) * 100) . '%' : '0%';
        $lapB[] = ['kos' => $kos['nama_kos'], 'terisi' => $terisi, 'total' => $total, 'persen' => $persen];
    }

    $lapC = [];
    foreach ($D['tagihan'] as $t) {
        if ($t['status'] !== 'Lunas') {
            $ks = $kontrakMap[$t['id_kontrak']] ?? null;
            $lapC[] = [
                'penghuni'      => $ks['nama_penghuni'] ?? ($ks['penghuni'] ?? '-'),
                'id_tagihan'    => $t['id_tagihan'],
                'total_tagihan' => $t['total_tagihan'],
                'status'        => $t['status'],
                'jatuh_tempo'   => $t['jatuh_tempo'],
            ];
        }
    }
    usort($lapC, fn($x, $y) => strcmp($x['jatuh_tempo'], $y['jatuh_tempo']));

    $pendapatanGroup = [];
    foreach ($D['pembayaran'] as $p) {
        if ($p['status'] !== 'Valid') continue;
        $t  = $tagihanMap[$p['id_tagihan']] ?? null;
        $ks = $t ? ($kontrakMap[$t['id_kontrak']] ?? null) : null;
        $km = $ks ? ($kamarMap[$ks['id_kamar']] ?? null) : null;
        $kos = $km ? ($kosMap[$km['id_kos']] ?? null) : null;
        $namaKos = $kos['nama_kos'] ?? 'Tidak diketahui';
        $bulan   = $t['periode_bulan'] ?? substr($p['waktu_bayar'], 0, 7);
        $key     = $namaKos . '|' . $bulan;
        if (!isset($pendapatanGroup[$key])) {
            $pendapatanGroup[$key] = ['kos' => $namaKos, 'bulan' => $bulan, 'total_tagihan' => 0];
        }
        $pendapatanGroup[$key]['total_tagihan'] += (float)$p['jumlah_bayar'];
    }
    $lapD = array_values($pendapatanGroup);

    $batas = date('Y-m-d', strtotime('+30 days'));
    $lapE = [];
    foreach ($D['kontrak'] as $ks) {
        if ($ks['status'] === 'Aktif' && $ks['tgl_selesai'] <= $batas) {
            $lapE[] = ['penghuni' => $ks['nama_penghuni'] ?? $ks['penghuni'], 'id_kontrak' => $ks['id_kontrak'], 'tgl_selesai' => $ks['tgl_selesai']];
        }
    }

    $lapF = [];
    foreach ($D['keluhan'] as $kl) {
        if (in_array($kl['status'], ['Baru', 'Diproses'], true)) {
            $km = $kamarMap[$kl['id_kamar']] ?? null;
            $lapF[] = ['id_kamar' => $km ? $km['nomor_kamar'] . ' (' . $kl['id_kamar'] . ')' : $kl['id_kamar'], 'deskripsi_masalah' => $kl['deskripsi_masalah'], 'status' => $kl['status']];
        }
    }

    $lapG = $D['riwayatharga'] ?? [];
    $lapH = array_values(array_filter($D['detailfasilitas'], fn($df) => in_array($df['kondisi'], ['Rusak Ringan', 'Rusak Berat'], true)));

    return [
        'a' => ['Kamar Kosong per kos', ['id_kos'=>'Kos','nomor_kamar'=>'No. kamar','tipe'=>'Tipe','harga'=>'Harga'], $lapA],
        'b' => ['Okupansi tiap kos', ['kos'=>'Kos','terisi'=>'Kamar terisi','total'=>'Total kamar','persen'=>'Okupansi'], $lapB],
        'c' => ['Tagihan belum lunas', ['penghuni'=>'Penghuni','id_tagihan'=>'Tagihan','total_tagihan'=>'Total','status'=>'Status','jatuh_tempo'=>'Jatuh tempo'], $lapC],
        'd' => ['Pendapatan kos per bulan', ['kos'=>'Kos','bulan'=>'Bulan','total_tagihan'=>'Pendapatan'], $lapD],
        'e' => ['Kontrak berakhir ≤ 30 hari', ['penghuni'=>'Penghuni','id_kontrak'=>'Kontrak','tgl_selesai'=>'Selesai'], $lapE],
        'f' => ['Keluhan Baru/Diproses', ['id_kamar'=>'Kamar','deskripsi_masalah'=>'Masalah','status'=>'Status'], $lapF],
        'g' => ['Riwayat perubahan harga kamar', ['id_kamar'=>'Kamar','harga'=>'Harga','valid_from'=>'Berlaku dari','valid_to'=>'Sampai'], $lapG],
        'h' => ['Fasilitas rusak', ['id_kamar'=>'Kamar','id_fasilitas'=>'Fasilitas','kondisi'=>'Kondisi'], $lapH],
    ];
}
