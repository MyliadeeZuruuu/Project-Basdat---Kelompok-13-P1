-- 1. BERSIHKAN TABEL LAMA (JIKA ADA)
DROP SCHEMA public CASCADE;
CREATE SCHEMA public;
CREATE EXTENSION IF NOT EXISTS btree_gist;

-- 2. PEMBUATAN TABEL + CHECK CONSTRAINTS (FASE 3)
CREATE TABLE pengguna (
    id_pengguna   VARCHAR(10)  PRIMARY KEY,
    nama          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    no_hp         VARCHAR(20)  NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    peran         VARCHAR(20)  NOT NULL CHECK (peran IN ('Penghuni', 'Pemilik', 'Admin'))
);

CREATE TABLE penghuni (
    id_pengguna        VARCHAR(10) PRIMARY KEY,
    kontak_darurat     VARCHAR(20),
    status_pekerjaan   VARCHAR(50),
    CONSTRAINT fk_penghuni_pengguna FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE pemilik (
    id_pengguna   VARCHAR(10) PRIMARY KEY,
    no_rekening   VARCHAR(30),
    npwp          VARCHAR(20),
    CONSTRAINT fk_pemilik_pengguna FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE admin (
    id_pengguna   VARCHAR(10) PRIMARY KEY,
    shift         VARCHAR(20),
    CONSTRAINT fk_admin_pengguna FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE kos (
    id_kos       VARCHAR(10)  PRIMARY KEY,
    nama_kos     VARCHAR(100) NOT NULL,
    alamat       VARCHAR(255) NOT NULL,
    kota         VARCHAR(50)  NOT NULL,
    deskripsi    TEXT,
    id_pemilik   VARCHAR(10)  NOT NULL,
    CONSTRAINT fk_kos_pemilik FOREIGN KEY (id_pemilik) REFERENCES pemilik(id_pengguna)
);

CREATE TABLE kamar (
    id_kamar      VARCHAR(10)   PRIMARY KEY,
    nomor_kamar   VARCHAR(10)   NOT NULL,
    tipe          VARCHAR(50)   NOT NULL,
    luas_m2       NUMERIC(5,2)  NOT NULL CHECK (luas_m2 > 0),
    kapasitas     INTEGER       NOT NULL CHECK (kapasitas > 0),
    harga         NUMERIC(12,2) NOT NULL CHECK (harga >= 0),
    status        VARCHAR(20)   NOT NULL CHECK (status IN ('Kosong', 'Terisi', 'Perbaikan')),
    id_kos        VARCHAR(10)   NOT NULL,
    CONSTRAINT uq_kamar_nomor UNIQUE (id_kos, nomor_kamar),
    CONSTRAINT fk_kamar_kos FOREIGN KEY (id_kos) REFERENCES kos(id_kos)
);

CREATE TABLE kontraksewa (
    id_kontrak    VARCHAR(10)   PRIMARY KEY,
    tgl_mulai     DATE          NOT NULL,
    tgl_selesai   DATE          NOT NULL,
    harga_sewa    NUMERIC(12,2) NOT NULL CHECK (harga_sewa >= 0),
    deposit       NUMERIC(12,2) NOT NULL CHECK (deposit >= 0),
    status        VARCHAR(20)   NOT NULL CHECK (status IN ('Aktif', 'Selesai', 'Dibatalkan')),
    id_penghuni   VARCHAR(10)   NOT NULL,
    id_kamar      VARCHAR(10)   NOT NULL,
    CONSTRAINT ck_kontrak_tgl CHECK (tgl_selesai > tgl_mulai),
    CONSTRAINT fk_kontrak_penghuni FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_pengguna),
    CONSTRAINT fk_kontrak_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar)
);

-- Aturan: 1 Penghuni hanya boleh punya 1 Kontrak Aktif
CREATE UNIQUE INDEX uq_penghuni_kontrak_aktif ON kontraksewa(id_penghuni) WHERE status = 'Aktif';

CREATE TABLE tagihan (
    id_tagihan      VARCHAR(10)   PRIMARY KEY,
    periode_bulan   VARCHAR(7)    NOT NULL,
    tgl_tagihan     DATE          NOT NULL,
    jatuh_tempo     DATE          NOT NULL,
    total_tagihan   NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (total_tagihan >= 0),
    status          VARCHAR(20)   NOT NULL DEFAULT 'Belum Bayar' CHECK (status IN ('Belum Bayar', 'Sebagian', 'Lunas')),
    id_kontrak      VARCHAR(10)   NOT NULL,
    CONSTRAINT uq_tagihan_periode UNIQUE (id_kontrak, periode_bulan),
    CONSTRAINT fk_tagihan_kontrak FOREIGN KEY (id_kontrak) REFERENCES kontraksewa(id_kontrak)
);

CREATE TABLE detailtagihan (
    id_tagihan   VARCHAR(10)   NOT NULL,
    no_item      INTEGER       NOT NULL,
    komponen     VARCHAR(50)   NOT NULL,
    jumlah       NUMERIC(12,2) NOT NULL CHECK (jumlah >= 0),
    PRIMARY KEY (id_tagihan, no_item),
    CONSTRAINT fk_detail_tagihan FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE
);

CREATE TABLE metodepembayaran (
    id_metode     VARCHAR(10)  PRIMARY KEY,
    nama_metode   VARCHAR(50)  NOT NULL,
    provider      VARCHAR(50),
    no_rekening   VARCHAR(30),
    atas_nama     VARCHAR(100)
);

CREATE TABLE pembayaran (
    id_pembayaran   VARCHAR(10)   PRIMARY KEY,
    waktu_bayar     TIMESTAMP     NOT NULL,
    jumlah_bayar    NUMERIC(12,2) NOT NULL CHECK (jumlah_bayar > 0),
    bukti_bayar     VARCHAR(255),
    status          VARCHAR(20)   NOT NULL CHECK (status IN ('Valid', 'Menunggu', 'Ditolak')),
    id_tagihan      VARCHAR(10)   NOT NULL,
    id_metode       VARCHAR(10)   NOT NULL,
    verified_by     VARCHAR(10),
    verified_at     TIMESTAMP,
    CONSTRAINT fk_bayar_tagihan FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan),
    CONSTRAINT fk_bayar_metode FOREIGN KEY (id_metode) REFERENCES metodepembayaran(id_metode),
    CONSTRAINT fk_bayar_admin FOREIGN KEY (verified_by) REFERENCES admin(id_pengguna)
);

CREATE TABLE refund (
    id_refund        VARCHAR(10)   PRIMARY KEY,
    tanggal_refund   DATE          NOT NULL,
    jumlah_refund    NUMERIC(12,2) NOT NULL CHECK (jumlah_refund > 0),
    alasan           VARCHAR(255),
    id_pembayaran    VARCHAR(10)   NOT NULL,
    CONSTRAINT fk_refund_pembayaran FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran)
);

CREATE TABLE keluhan (
    id_keluhan           VARCHAR(10) PRIMARY KEY,
    tanggal_lapor        DATE        NOT NULL,
    deskripsi_masalah    TEXT        NOT NULL,
    status               VARCHAR(20) NOT NULL CHECK (status IN ('Baru', 'Diproses', 'Selesai')),
    id_penghuni          VARCHAR(10) NOT NULL,
    id_kamar             VARCHAR(10) NOT NULL,
    CONSTRAINT fk_keluhan_penghuni FOREIGN KEY (id_penghuni) REFERENCES penghuni(id_pengguna),
    CONSTRAINT fk_keluhan_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar)
);

CREATE TABLE riwayathargasewa (
    id_riwayat_harga   VARCHAR(10)   PRIMARY KEY,
    harga              NUMERIC(12,2) NOT NULL,
    valid_from         DATE          NOT NULL,
    valid_to           DATE,
    id_kamar           VARCHAR(10)   NOT NULL,
    CONSTRAINT fk_rh_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar),
    CONSTRAINT ex_rh_overlap EXCLUDE USING gist (id_kamar WITH =, daterange(valid_from, COALESCE(valid_to, '9999-12-31'::date), '[]') WITH &&)
);

CREATE TABLE riwayatstatuskamar (
    id_riwayat_status   VARCHAR(10) PRIMARY KEY,
    status              VARCHAR(20) NOT NULL,
    waktu_status        TIMESTAMP   NOT NULL,
    valid_from          DATE        NOT NULL,
    valid_to            DATE,
    id_kamar            VARCHAR(10) NOT NULL,
    CONSTRAINT fk_rs_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar),
    CONSTRAINT ex_rs_overlap EXCLUDE USING gist (id_kamar WITH =, daterange(valid_from, COALESCE(valid_to, '9999-12-31'::date), '[]') WITH &&)
);

CREATE TABLE fasilitas (
    id_fasilitas         VARCHAR(10)  PRIMARY KEY,
    nama_fasilitas       VARCHAR(100) NOT NULL,
    kategori             VARCHAR(50)  NOT NULL,
    deskripsi            TEXT,
    id_fasilitas_induk   VARCHAR(10),
    CONSTRAINT ck_fasilitas_rekursif CHECK (id_fasilitas_induk IS NULL OR id_fasilitas_induk <> id_fasilitas),
    CONSTRAINT fk_fasilitas_induk FOREIGN KEY (id_fasilitas_induk) REFERENCES fasilitas(id_fasilitas)
);

CREATE TABLE detailfasilitaskamar (
    id_kamar       VARCHAR(10) NOT NULL,
    id_fasilitas   VARCHAR(10) NOT NULL,
    jumlah         INTEGER     NOT NULL CHECK (jumlah > 0),
    kondisi        VARCHAR(50) NOT NULL CHECK (kondisi IN ('Baik', 'Rusak Ringan', 'Rusak Berat')),
    PRIMARY KEY (id_kamar, id_fasilitas),
    CONSTRAINT fk_dfk_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar) ON DELETE CASCADE,
    CONSTRAINT fk_dfk_fasilitas FOREIGN KEY (id_fasilitas) REFERENCES fasilitas(id_fasilitas)
);

CREATE TABLE fotokamar (
    id_foto   VARCHAR(10) PRIMARY KEY,
    id_kamar  VARCHAR(10) NOT NULL,
    url_foto  TEXT        NOT NULL,
    caption   VARCHAR(255),
    CONSTRAINT fk_foto_kamar FOREIGN KEY (id_kamar) REFERENCES kamar(id_kamar) ON DELETE CASCADE
);

-- 3. TRIGGER ATURAN BISNIS (FASE 3)

-- Trigger A: Cek Kapasitas Kamar saat Kontrak Aktif
CREATE OR REPLACE FUNCTION fn_cek_kapasitas_kamar() RETURNS TRIGGER AS $$
DECLARE
    v_kapasitas INT;
    v_aktif INT;
BEGIN
    IF NEW.status = 'Aktif' THEN
        SELECT kapasitas INTO v_kapasitas FROM kamar WHERE id_kamar = NEW.id_kamar;
        SELECT COUNT(*) INTO v_aktif FROM kontraksewa 
        WHERE id_kamar = NEW.id_kamar AND status = 'Aktif' AND id_kontrak <> NEW.id_kontrak;
        IF v_aktif >= v_kapasitas THEN
            RAISE EXCEPTION 'Kapasitas kamar % sudah penuh (maksimal % penghuni).', NEW.id_kamar, v_kapasitas;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_kapasitas_kamar
BEFORE INSERT OR UPDATE ON kontraksewa
FOR EACH ROW EXECUTE FUNCTION fn_cek_kapasitas_kamar();

-- Trigger B: Status Kamar mengikuti Kontrak
CREATE OR REPLACE FUNCTION fn_status_kamar_dari_kontrak() RETURNS TRIGGER AS $$
DECLARE
    v_aktif INT;
    v_id_kamar VARCHAR(10);
BEGIN
    v_id_kamar := COALESCE(NEW.id_kamar, OLD.id_kamar);
    SELECT COUNT(*) INTO v_aktif FROM kontraksewa WHERE id_kamar = v_id_kamar AND status = 'Aktif';
    IF v_aktif > 0 THEN
        UPDATE kamar SET status = 'Terisi' WHERE id_kamar = v_id_kamar AND status <> 'Perbaikan';
    ELSE
        UPDATE kamar SET status = 'Kosong' WHERE id_kamar = v_id_kamar AND status <> 'Perbaikan';
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_status_kamar_dari_kontrak
AFTER INSERT OR UPDATE OR DELETE ON kontraksewa
FOR EACH ROW EXECUTE FUNCTION fn_status_kamar_dari_kontrak();

-- Trigger C: Sinkron Total Tagihan & Status Tagihan dari DetailTagihan
CREATE OR REPLACE FUNCTION fn_sinkron_total_tagihan() RETURNS TRIGGER AS $$
DECLARE
v_id_tagihan VARCHAR(10);
v_total NUMERIC(12,2);
v_bayar NUMERIC(12,2);
BEGIN
v_id_tagihan := COALESCE(NEW.id_tagihan, OLD.id_tagihan);
SELECT COALESCE(SUM(jumlah), 0) INTO v_total FROM detailtagihan WHERE id_tagihan = v_id_tagihan;
SELECT COALESCE(SUM(jumlah_bayar), 0) INTO v_bayar FROM pembayaran WHERE id_tagihan = v_id_tagihan AND status = 'Valid';
UPDATE tagihan SET
total_tagihan = v_total,
status = CASE
WHEN v_total > 0 AND v_bayar >= v_total THEN 'Lunas'
WHEN v_bayar > 0 THEN 'Sebagian'
ELSE 'Belum Bayar'
END
WHERE id_tagihan = v_id_tagihan;
RETURN NULL;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_total_tagihan
AFTER INSERT OR UPDATE OR DELETE ON detailtagihan
FOR EACH ROW EXECUTE FUNCTION fn_sinkron_total_tagihan();
-- Trigger D: Validasi Pembayaran tidak melebihi Tagihan & Update Status Tagihan
CREATE OR REPLACE FUNCTION fn_cek_dan_sinkron_pembayaran() RETURNS TRIGGER AS $$
DECLARE
v_total_tagihan NUMERIC(12,2);
v_total_bayar NUMERIC(12,2);
BEGIN
SELECT total_tagihan INTO v_total_tagihan FROM tagihan WHERE id_tagihan = NEW.id_tagihan;
SELECT COALESCE(SUM(jumlah_bayar), 0) INTO v_total_bayar
FROM pembayaran WHERE id_tagihan = NEW.id_tagihan AND status = 'Valid' AND id_pembayaran <> NEW.id_pembayaran;
IF NEW.status = 'Valid' AND (v_total_bayar + NEW.jumlah_bayar) > v_total_tagihan THEN
RAISE EXCEPTION 'Total pembayaran valid melebihi total tagihan.';
END IF;
RETURN NEW;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_pembayaran_validasi
BEFORE INSERT OR UPDATE ON pembayaran
FOR EACH ROW EXECUTE FUNCTION fn_cek_dan_sinkron_pembayaran();
CREATE OR REPLACE FUNCTION fn_update_status_tagihan_after_bayar() RETURNS TRIGGER AS $$
DECLARE
v_total NUMERIC(12,2);
v_bayar NUMERIC(12,2);
BEGIN
SELECT total_tagihan INTO v_total FROM tagihan WHERE id_tagihan = NEW.id_tagihan;
SELECT COALESCE(SUM(jumlah_bayar), 0) INTO v_bayar FROM pembayaran WHERE id_tagihan = NEW.id_tagihan AND status = 'Valid';
UPDATE tagihan SET status = CASE
WHEN v_total > 0 AND v_bayar >= v_total THEN 'Lunas'
WHEN v_bayar > 0 THEN 'Sebagian'
ELSE 'Belum Bayar'
END WHERE id_tagihan = NEW.id_tagihan;
RETURN NULL;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_pembayaran_status
AFTER INSERT OR UPDATE ON pembayaran
FOR EACH ROW EXECUTE FUNCTION fn_update_status_tagihan_after_bayar();
-- Trigger E: Validasi Refund hanya atas Pembayaran Valid & tidak melebihi sisa
CREATE OR REPLACE FUNCTION fn_cek_refund() RETURNS TRIGGER AS $$
DECLARE
v_jumlah_bayar NUMERIC(12,2);
v_status_bayar VARCHAR(20);
v_sudah_refund NUMERIC(12,2);
BEGIN
SELECT jumlah_bayar, status INTO v_jumlah_bayar, v_status_bayar FROM pembayaran WHERE id_pembayaran = NEW.id_pembayaran;
IF v_status_bayar <> 'Valid' THEN
RAISE EXCEPTION 'Refund hanya dapat dicatat untuk pembayaran berstatus Valid.';
END IF;
SELECT COALESCE(SUM(jumlah_refund), 0) INTO v_sudah_refund
FROM refund WHERE id_pembayaran = NEW.id_pembayaran AND id_refund <> NEW.id_refund;
IF (v_sudah_refund + NEW.jumlah_refund) > v_jumlah_bayar THEN
RAISE EXCEPTION 'Jumlah refund melebihi jumlah pembayaran.';
END IF;
RETURN NEW;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_refund
BEFORE INSERT OR UPDATE ON refund
FOR EACH ROW EXECUTE FUNCTION fn_cek_refund();
-- Trigger F: Keluhan hanya dari Penghuni yang memiliki Kontrak Aktif di kamar tsb
CREATE OR REPLACE FUNCTION fn_cek_keluhan() RETURNS TRIGGER AS $$
DECLARE
v_ada INT;
BEGIN
SELECT COUNT(*) INTO v_ada FROM kontraksewa
WHERE id_penghuni = NEW.id_penghuni AND id_kamar = NEW.id_kamar AND status = 'Aktif';
IF v_ada = 0 THEN
RAISE EXCEPTION 'Penghuni tidak memiliki kontrak aktif pada kamar %.', NEW.id_kamar;
END IF;
RETURN NEW;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_keluhan
BEFORE INSERT ON keluhan
FOR EACH ROW EXECUTE FUNCTION fn_cek_keluhan();
-- Trigger G: Catat Otomatis Riwayat Harga & Status Kamar
CREATE OR REPLACE FUNCTION fn_catat_riwayat_kamar() RETURNS TRIGGER AS $$
DECLARE
v_max INT;
v_new_id VARCHAR(10);
BEGIN
IF TG_OP = 'INSERT' OR NEW.harga <> OLD.harga THEN
UPDATE riwayathargasewa SET valid_to = CURRENT_DATE - 1
WHERE id_kamar = NEW.id_kamar AND valid_to IS NULL AND valid_from < CURRENT_DATE;
DELETE FROM riwayathargasewa WHERE id_kamar = NEW.id_kamar AND valid_from = CURRENT_DATE;
SELECT COALESCE(MAX(CAST(SUBSTRING(id_riwayat_harga FROM 3) AS INTEGER)), 0) + 1 INTO v_max FROM riwayathargasewa;
v_new_id := 'RH' || LPAD(v_max::TEXT, 3, '0');
INSERT INTO riwayathargasewa (id_riwayat_harga, harga, valid_from, valid_to, id_kamar)
VALUES (v_new_id, NEW.harga, CURRENT_DATE, NULL, NEW.id_kamar);
END IF;
IF TG_OP = 'INSERT' OR NEW.status <> OLD.status THEN
UPDATE riwayatstatuskamar SET valid_to = CURRENT_DATE - 1
WHERE id_kamar = NEW.id_kamar AND valid_to IS NULL AND valid_from < CURRENT_DATE;
DELETE FROM riwayatstatuskamar WHERE id_kamar = NEW.id_kamar AND valid_from = CURRENT_DATE;
SELECT COALESCE(MAX(CAST(SUBSTRING(id_riwayat_status FROM 3) AS INTEGER)), 0) + 1 INTO v_max FROM riwayatstatuskamar;
v_new_id := 'RS' || LPAD(v_max::TEXT, 3, '0');
INSERT INTO riwayatstatuskamar (id_riwayat_status, status, waktu_status, valid_from, valid_to, id_kamar)
VALUES (v_new_id, NEW.status, NOW(), CURRENT_DATE, NULL, NEW.id_kamar);
END IF;
RETURN NULL;
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_riwayat_kamar
AFTER INSERT OR UPDATE ON kamar
FOR EACH ROW EXECUTE FUNCTION fn_catat_riwayat_kamar();
-- 4. INSERT DATA CONTOH YANG KONSISTEN DENGAN ATURAN BISNIS
INSERT INTO pengguna (id_pengguna, nama, email, no_hp, password, peran) VALUES
('U001','Dina Putri',    'dina@mail.com',    '0811111111','pass001','Penghuni'),
('U002','Ardi Pratama',  'ardi@mail.com',    '0811111112','pass002','Penghuni'),
('U003','Bayu Saputra',  'bayu@mail.com',    '0811111113','pass003','Penghuni'),
('U004','Citra Lestari', 'citra@mail.com',   '0811111114','pass004','Penghuni'),
('U005','Dimas Anggara', 'dimas@mail.com',   '0811111115','pass005','Penghuni'),
('U006','Eko Wijaya',    'eko@mail.com',     '0822222221','pass006','Pemilik'),
('U007','Fina Rahmawati','fina@mail.com',    '0822222222','pass007','Pemilik'),
('U008','Gunawan Hadi',  'gunawan@mail.com', '0822222223','pass008','Pemilik'),
('U009','Hana Permata',  'hana@mail.com',    '0822222224','pass009','Pemilik'),
('U010','Indra Kusuma',  'indra@mail.com',   '0822222225','pass010','Pemilik'),
('U011','Joko Susilo',   'joko@mail.com',    '0833333331','pass011','Admin'),
('U012','Kiki Amelia',   'kiki@mail.com',    '0833333332','pass012','Admin'),
('U013','Lukman Hakim',  'lukman@mail.com',  '0833333333','pass013','Admin'),
('U014','Mira Sari',     'mira@mail.com',    '0833333334','pass014','Admin'),
('U015','Nanda Pratama', 'nanda@mail.com',   '0833333335','pass015','Admin');
INSERT INTO penghuni VALUES
('U001','0819999991','Mahasiswa'),('U002','0819999992','Karyawan'),
('U003','0819999993','Mahasiswa'),('U004','0819999994','Wiraswasta'),('U005','0819999995','Karyawan');
INSERT INTO pemilik VALUES
('U006','1234567890','01.234.567.8-901.000'),('U007','1234567891','01.234.567.8-902.000'),
('U008','1234567892','01.234.567.8-903.000'),('U009','1234567893','01.234.567.8-904.000'),
('U010','1234567894','01.234.567.8-905.000');
INSERT INTO admin VALUES
('U011','Pagi'),('U012','Siang'),('U013','Malam'),('U014','Pagi'),('U015','Siang');
INSERT INTO kos VALUES
('K001','Kos Melati',  'Jl. Merdeka No.1',       'Bandung', 'Kos putri dekat kampus',      'U006'),
('K002','Kos Anggrek', 'Jl. Sudirman No.2',      'Bandung', 'Kos putra fasilitas lengkap', 'U007'),
('K003','Kos Mawar',   'Jl. Diponegoro No.3',    'Jakarta', 'Kos campur dekat stasiun',    'U008'),
('K004','Kos Kenanga', 'Jl. Gatot Subroto No.4', 'Jakarta', 'Kos eksklusif dengan AC',     'U009'),
('K005','Kos Dahlia',  'Jl. Ahmad Yani No.5',    'Surabaya','Kos murah meriah',            'U010');
-- Trigger otomatis mengisi riwayathargasewa & riwayatstatuskamar saat kamar dimasukkan
INSERT INTO kamar VALUES
('KM001','101','Standar',  9.00,1, 800000.00,'Kosong','K001'),
('KM002','102','Deluxe',  12.00,1,1200000.00,'Kosong','K001'),
('KM003','201','Standar',  9.00,2,1000000.00,'Kosong','K002'),
('KM004','202','Premium', 16.00,1,1800000.00,'Kosong','K003'),
('KM005','301','Deluxe',  12.00,1,1500000.00,'Kosong','K004');
-- Trigger otomatis mengubah status KM001, KM002, KM003, KM005 menjadi 'Terisi'
INSERT INTO kontraksewa VALUES
('KS001','2026-01-01','2026-12-25', 800000.00,400000.00,'Aktif',  'U001','KM001'),
('KS002','2026-02-01','2027-01-31',1200000.00,600000.00,'Aktif',  'U002','KM002'),
('KS003','2026-03-01','2027-02-28',1000000.00,500000.00,'Aktif',  'U003','KM003'),
('KS004','2026-04-01','2026-09-30',1800000.00,900000.00,'Selesai','U004','KM004'),
('KS005','2026-05-01','2027-04-30',1500000.00,750000.00,'Aktif',  'U005','KM005');
INSERT INTO tagihan (id_tagihan, periode_bulan, tgl_tagihan, jatuh_tempo, id_kontrak) VALUES
('T001','2026-10','2026-10-01','2026-10-10','KS001'),
('T002','2026-10','2026-10-01','2026-10-10','KS002'),
('T003','2026-10','2026-10-01','2026-10-10','KS003'),
('T004','2026-09','2026-09-01','2026-09-10','KS004'),
('T005','2026-11','2026-11-01','2026-11-10','KS005');
-- Trigger otomatis menghitung total_tagihan pada tabel tagihan
INSERT INTO detailtagihan VALUES
('T001',1,'Sewa',   800000.00),('T001',2,'Listrik', 50000.00),
('T002',1,'Sewa',  1200000.00),('T002',2,'Listrik',100000.00),
('T003',1,'Sewa',  1000000.00),('T003',2,'Air',     50000.00),
('T004',1,'Sewa',  1800000.00),('T004',2,'Listrik',100000.00),
('T005',1,'Sewa',  1500000.00),('T005',2,'Wifi',   100000.00);
INSERT INTO metodepembayaran VALUES
('M001','Transfer Bank','BCA',   '1234567890','PT Kos Melati'),
('M002','Transfer Bank','Mandiri','9876543210','PT Kos Anggrek'),
('M003','E-Wallet',     'OVO',   '0811111111','Dina Putri'),
('M004','E-Wallet',     'GoPay', '0811111112','Ardi Pratama'),
('M005','Virtual Account','BNI', '5555666677','Kos Mawar');
-- Trigger otomatis mengubah status T001 & T002 menjadi 'Lunas', T003 menjadi 'Sebagian', T005 tetap 'Belum Bayar'
INSERT INTO pembayaran (id_pembayaran, waktu_bayar, jumlah_bayar, bukti_bayar, status, id_tagihan, id_metode, verified_by, verified_at) VALUES
('P001','2026-10-05 10:00:00', 850000.00,'bukti_p001.jpg','Valid',   'T001','M001','U011','2026-10-05 12:00:00'),
('P002','2026-10-05 11:00:00',1300000.00,'bukti_p002.jpg','Valid',   'T002','M002','U011','2026-10-05 12:30:00'),
('P003','2026-10-05 12:00:00', 500000.00,'bukti_p003.jpg','Valid',   'T003','M003','U012','2026-10-05 14:00:00'),
('P004','2026-09-05 13:00:00',1900000.00,'bukti_p004.jpg','Valid',   'T004','M004','U012','2026-09-05 15:00:00'),
('P005','2026-11-05 14:00:00',1600000.00,NULL,           'Menunggu','T005','M005',NULL,  NULL);
-- Hanya merujuk pembayaran Valid (P001-P004)
INSERT INTO refund VALUES
('R001','2026-10-06',50000.00,'Kelebihan bayar listrik','P001'),
('R002','2026-10-07',100000.00,'Koreksi tagihan','P002');
-- Hanya dari penghuni berkontrak Aktif di kamar tersebut (U004 tidak dimasukkan karena kontraknya 'Selesai')
INSERT INTO keluhan VALUES
('KL001','2026-10-15','AC tidak dingin',           'Selesai', 'U001','KM001'),
('KL002','2026-10-16','Lampu kamar mati',          'Selesai', 'U002','KM002'),
('KL003','2026-11-15','Kran air bocor',            'Diproses','U003','KM003'),
('KL005','2026-11-20','Pintu kamar sulit ditutup', 'Baru',    'U005','KM005');
INSERT INTO fasilitas VALUES
('F001','AC',                'Elektronik','Pendingin ruangan',        NULL),
('F002','WiFi',              'Utilitas',  'Internet gratis',         NULL),
('F003','Kasur',             'Furnitur',  'Tempat tidur',            NULL),
('F004','Lemari',            'Furnitur',  'Lemari pakaian',          NULL),
('F005','Kamar Mandi Dalam', 'Sanitasi',  'KM pribadi di kamar',     NULL),
('F006','AC 1 PK',           'Elektronik','AC split kapasitas 1 PK', 'F001');
INSERT INTO detailfasilitaskamar VALUES
('KM001','F001',1,'Baik'),
('KM001','F002',1,'Baik'),
('KM002','F001',1,'Baik'),
('KM003','F003',2,'Baik'),
('KM004','F004',1,'Rusak Ringan');
INSERT INTO fotokamar VALUES
('FO001','KM001','storage.kos depan'),
('FO002','KM002','storage.kos depan'),
('FO003','KM003','storage.kos tidur'),
('FO004','KM004','storage.kos mandi'),
('FO005','KM005','storage.kos depan');