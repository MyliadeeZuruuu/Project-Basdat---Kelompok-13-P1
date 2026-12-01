<?php
const SEWA_DURASI = [1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan'];

function fz_sewa(PDO $pdo, string $idPenghuni, string $idKamar, string $mulai, int $bulan): string {
    if (!isset(SEWA_DURASI[$bulan])) throw new Exception('Durasi sewa tidak valid.');
    $d = DateTime::createFromFormat('Y-m-d', $mulai);
    if (!$d || $d->format('Y-m-d') !== $mulai) throw new Exception('Tanggal mulai tidak valid.');
    if ($mulai < date('Y-m-d')) throw new Exception('Tanggal mulai tidak boleh sebelum hari ini.');
    $selesai = (clone $d)->modify("+$bulan months")->format('Y-m-d');

    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT harga, kapasitas, status FROM kamar WHERE id_kamar = ? FOR UPDATE');
        $st->execute([$idKamar]);
        $k = $st->fetch();
        if (!$k) throw new Exception('Kamar tidak ditemukan.');
        if (strtolower(trim($k['status'])) !== 'kosong') throw new Exception('Maaf, kamar ini sudah tidak tersedia.');

        $c = $pdo->prepare("SELECT COUNT(*) FROM kontraksewa WHERE id_penghuni = ? AND status = 'Aktif'");
        $c->execute([$idPenghuni]);
        if ((int)$c->fetchColumn() > 0) throw new Exception('Anda sudah memiliki kontrak Aktif. Satu penghuni hanya boleh satu kontrak Aktif.');

        $c = $pdo->prepare("SELECT COUNT(*) FROM kontraksewa WHERE id_kamar = ? AND status = 'Aktif'");
        $c->execute([$idKamar]);
        if ((int)$c->fetchColumn() >= (int)$k['kapasitas']) throw new Exception('Kapasitas kamar ini sudah penuh.');

        $max = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_kontrak FROM 3) AS INTEGER)), 0) FROM kontraksewa")->fetchColumn();
        $id = 'KS' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
        $deposit = (float)$k['harga'] * 0.5;

        // Status kamar otomatis menjadi 'Terisi' oleh trigger PostgreSQL trg_status_kamar_dari_kontrak
        $pdo->prepare('INSERT INTO kontraksewa (id_kontrak, id_penghuni, id_kamar, tgl_mulai, tgl_selesai, harga_sewa, deposit, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id, $idPenghuni, $idKamar, $mulai, $selesai, $k['harga'], $deposit, 'Aktif']);

        if ($own) $pdo->commit();
        return $id;
    } catch (Throwable $t) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}

function fz_next(?string $n): string {
    $n = trim((string)$n);
    return ($n !== '' && preg_match('#^[A-Za-z0-9_./-]+(\?[A-Za-z0-9_=&.-]*)?$#', $n) && strpos($n, '..') === false && $n[0] !== '/') ? $n : '';
}
function fz_csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function fz_csrf_ok(): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}
