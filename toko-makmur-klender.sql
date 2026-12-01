-- =========================================================
-- DROP SEMUA (urutan dari tabel anak ke tabel induk)
-- =========================================================
DROP TABLE IF EXISTS DETAIL_PENJUALAN    CASCADE;
DROP TABLE IF EXISTS DETAIL_PEMBELIAN    CASCADE;
DROP TABLE IF EXISTS TRANSAKSI_PENJUALAN CASCADE;
DROP TABLE IF EXISTS TRANSAKSI_PEMBELIAN CASCADE;
DROP TABLE IF EXISTS PLASTIK_KEMASAN     CASCADE;
DROP TABLE IF EXISTS BAHAN_KUE           CASCADE;
DROP TABLE IF EXISTS BARANG              CASCADE;
DROP TABLE IF EXISTS PEMBELI             CASCADE;
DROP TABLE IF EXISTS KARYAWAN            CASCADE;
DROP TABLE IF EXISTS PEMASOK             CASCADE;
DROP FUNCTION IF EXISTS fn_cek_kedaluwarsa() CASCADE;


-- =========================================================
-- CREATE TABLE
-- =========================================================

-- 1. PEMASOK
CREATE TABLE PEMASOK (
    ID_Pemasok    SERIAL PRIMARY KEY,
    Nama_Pemasok  VARCHAR(100) NOT NULL UNIQUE,
    No_Telepon    VARCHAR(15)  NOT NULL,
    Alamat        VARCHAR(255) NOT NULL,
    CONSTRAINT cek_pemasok_telp CHECK (No_Telepon ~ '^[0-9]{10,13}$')
);

-- 2. KARYAWAN
CREATE TABLE KARYAWAN (
    ID_Karyawan    SERIAL PRIMARY KEY,
    Nama_Karyawan  VARCHAR(100) NOT NULL,
    No_Telepon     VARCHAR(15)  NOT NULL,
    Peran          VARCHAR(10)  NOT NULL,
    CONSTRAINT cek_karyawan_telp CHECK (No_Telepon ~ '^[0-9]{10,15}$'),
    CONSTRAINT cek_karyawan_peran CHECK (Peran IN ('Pemilik', 'Kasir', 'Admin'))
);

-- 3. PEMBELI
CREATE TABLE PEMBELI (
    ID_Pembeli    SERIAL PRIMARY KEY,
    Nama_Pembeli  VARCHAR(100) NOT NULL,
    No_Telepon    VARCHAR(15)  NULL,
    Alamat        VARCHAR(255) NULL,
    CONSTRAINT cek_pembeli_telp CHECK (No_Telepon IS NULL OR No_Telepon ~ '^[0-9]{10,15}$')
);

-- 4. BARANG (superclass)
CREATE TABLE BARANG (
    ID_Barang      SERIAL PRIMARY KEY,
    Nama_Barang    VARCHAR(100)  NOT NULL UNIQUE,
    Harga_Jual     DECIMAL(12,2) NOT NULL,
    Stok_Tersedia  INT           NOT NULL DEFAULT 0,
    CONSTRAINT cek_barang_harga CHECK (Harga_Jual >= 0),
    CONSTRAINT cek_barang_stok  CHECK (Stok_Tersedia >= 0)
);

-- 5. BAHAN_KUE (subclass BARANG)
CREATE TABLE BAHAN_KUE (
    ID_Barang            INT  PRIMARY KEY,
    Tgl_Kedaluwarsa      DATE NOT NULL,
    Suhu_Simpan_Celcius  INT  NOT NULL,
    CONSTRAINT fk_bahan_barang FOREIGN KEY (ID_Barang)
        REFERENCES BARANG (ID_Barang)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE FUNCTION fn_cek_kedaluwarsa() RETURNS TRIGGER AS $$
BEGIN
    IF NEW.Tgl_Kedaluwarsa <= CURRENT_DATE THEN
        RAISE EXCEPTION 'Tgl_Kedaluwarsa harus lebih besar dari tanggal hari ini';
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_bahan_kue_kedaluwarsa
BEFORE INSERT OR UPDATE ON BAHAN_KUE
FOR EACH ROW
EXECUTE FUNCTION fn_cek_kedaluwarsa();

-- 6. PLASTIK_KEMASAN (subclass BARANG)
CREATE TABLE PLASTIK_KEMASAN (
    ID_Barang       INT         PRIMARY KEY,
    Ukuran_Dimensi  VARCHAR(50) NOT NULL,
    Jenis_Plastik   VARCHAR(10) NOT NULL,
    CONSTRAINT fk_plastik_barang FOREIGN KEY (ID_Barang)
        REFERENCES BARANG (ID_Barang)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT cek_jenis_plastik CHECK (Jenis_Plastik IN ('PP', 'PE', 'HDPE', 'OPP', 'PET'))
);

-- 7. TRANSAKSI_PEMBELIAN
CREATE TABLE TRANSAKSI_PEMBELIAN (
    ID_Pembelian   SERIAL PRIMARY KEY,
    ID_Pemasok     INT           NOT NULL,
    ID_Karyawan    INT           NOT NULL,
    Tgl_Pembelian  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Total_Bayar    DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_tpembelian_pemasok FOREIGN KEY (ID_Pemasok)
        REFERENCES PEMASOK (ID_Pemasok)
        ON DELETE RESTRICT,
    CONSTRAINT fk_tpembelian_karyawan FOREIGN KEY (ID_Karyawan)
        REFERENCES KARYAWAN (ID_Karyawan)
        ON DELETE RESTRICT,
    CONSTRAINT cek_tpembelian_total CHECK (Total_Bayar >= 0)
);

-- 8. DETAIL_PEMBELIAN
CREATE TABLE DETAIL_PEMBELIAN (
    ID_Pembelian       INT           NOT NULL,
    ID_Barang          INT           NOT NULL,
    Jumlah             INT           NOT NULL,
    Harga_Beli_Satuan  DECIMAL(12,2) NOT NULL,
    Subtotal           DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (ID_Pembelian, ID_Barang),
    CONSTRAINT fk_dpembelian_transaksi FOREIGN KEY (ID_Pembelian)
        REFERENCES TRANSAKSI_PEMBELIAN (ID_Pembelian)
        ON DELETE CASCADE,
    CONSTRAINT fk_dpembelian_barang FOREIGN KEY (ID_Barang)
        REFERENCES BARANG (ID_Barang)
        ON DELETE RESTRICT,
    CONSTRAINT cek_dpembelian_jumlah   CHECK (Jumlah > 0),
    CONSTRAINT cek_dpembelian_harga    CHECK (Harga_Beli_Satuan >= 0),
    CONSTRAINT cek_dpembelian_subtotal CHECK (Subtotal = Jumlah * Harga_Beli_Satuan)
);

-- 9. TRANSAKSI_PENJUALAN
CREATE TABLE TRANSAKSI_PENJUALAN (
    ID_Penjualan    SERIAL PRIMARY KEY,
    ID_Pembeli      INT           NULL,
    ID_Karyawan     INT           NOT NULL,
    Tgl_Penjualan   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Total_Bayar     DECIMAL(12,2) NOT NULL,
    Status_Pesanan  VARCHAR(12)   NOT NULL,
    CONSTRAINT fk_tpenjualan_pembeli FOREIGN KEY (ID_Pembeli)
        REFERENCES PEMBELI (ID_Pembeli)
        ON DELETE RESTRICT,
    CONSTRAINT fk_tpenjualan_karyawan FOREIGN KEY (ID_Karyawan)
        REFERENCES KARYAWAN (ID_Karyawan)
        ON DELETE RESTRICT,
    CONSTRAINT cek_tpenjualan_total CHECK (Total_Bayar >= 0),
    CONSTRAINT cek_tpenjualan_status CHECK (Status_Pesanan IN ('Diproses', 'Selesai', 'Dibatalkan'))
);

-- 10. DETAIL_PENJUALAN
CREATE TABLE DETAIL_PENJUALAN (
    ID_Penjualan  INT           NOT NULL,
    ID_Barang     INT           NOT NULL,
    Jumlah        INT           NOT NULL,
    Subtotal      DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (ID_Penjualan, ID_Barang),
    CONSTRAINT fk_dpenjualan_transaksi FOREIGN KEY (ID_Penjualan)
        REFERENCES TRANSAKSI_PENJUALAN (ID_Penjualan)
        ON DELETE CASCADE,
    CONSTRAINT fk_dpenjualan_barang FOREIGN KEY (ID_Barang)
        REFERENCES BARANG (ID_Barang)
        ON DELETE RESTRICT,
    CONSTRAINT cek_dpenjualan_jumlah   CHECK (Jumlah > 0),
    CONSTRAINT cek_dpenjualan_subtotal CHECK (Subtotal >= 0)
);


-- =========================================================
-- INSERT DATA
-- =========================================================

-- 1. PEMASOK
INSERT INTO PEMASOK (Nama_Pemasok, No_Telepon, Alamat) VALUES
('Toko Sumber Rejeki',          '081318204567', 'Jl. Pasar Baru Raya No. 24, Sawah Besar, Jakarta Pusat'),
('Dairy Pak Darmo',             '085214390872', 'Jl. Kramat Raya No. 91, Senen, Jakarta Pusat'),
('Plastik Jaya Abadi',          '087877315204', 'Jl. Raya Cibitung No. 15, Cibitung, Bekasi'),
('Toko Manis Glodok',           '081290456318', 'Jl. Pinangsia Raya No. 8, Taman Sari, Jakarta Barat'),
('CV Kemasan Mitra Sejahtera',  '081511927406', 'Jl. Daan Mogot Km 15 No. 41, Batu Ceper, Tangerang');

-- 2. KARYAWAN
INSERT INTO KARYAWAN (Nama_Karyawan, No_Telepon, Peran) VALUES
('Hendra Wijaya',    '081294470215', 'Pemilik'),
('Rina Wulandari',   '085710936628', 'Kasir'),
('Dimas Prasetyo',   '082113085941', 'Admin'),
('Yuniar Safitri',   '081380227764', 'Kasir');

-- 3. PEMBELI
INSERT INTO PEMBELI (Nama_Pembeli, No_Telepon, Alamat) VALUES
('Jesselyn Carissa Siburian',  '081882807608',           'Botanical Garden Suites (BOGRS)'),
('Bagas Setiawan',             NULL,           NULL),
('Warung Kue Bu Tati',         '085892014471', 'Jl. Kebon Kacang Raya No. 29, Tanah Abang, Jakarta Pusat'),
('Fitri Ramadhani',            '087851336092', NULL),
('Agus Haryanto',              NULL,           'Jl. Matraman Raya No. 102, Matraman, Jakarta Timur'),
('Dapur Ibu Lestari',          '081377451208', 'Jl. Johar Baru Utara No. 12, Johar Baru, Jakarta Pusat'),
('Toko Roti Berkah Manis',     '02135871042',  'Jl. Salemba Tengah No. 7, Senen, Jakarta Pusat'),
('Nadia Permatasari',          '085624918370', NULL),
('Yohanes Kristanto',          '081911630529', 'Jl. Percetakan Negara No. 33, Johar Baru, Jakarta Pusat');

-- 4. BARANG (superclass)
INSERT INTO BARANG (Nama_Barang, Harga_Jual, Stok_Tersedia) VALUES
('Terigu Segitiga Biru 1 kg',            16500.00, 85),   -- 1
('Butter Anchor Unsalted 200 g',         22500.00, 42),   -- 2
('Gula Halus Rose Brand 500 g',          14000.00, 60),   -- 3
('Cokelat Batang Collata 250 g',         32000.00, 28),   -- 4
('Ragi Instan Fermipan 11 g',             6500.00, 120),  -- 5
('Susu Bubuk Dancow Full Cream 400 g',   48000.00, 18),   -- 6
('Whipping Cream Anchor 1 L',            62000.00, 14),   -- 7
('Maizena Maizenaku 150 g',               8500.00, 55),   -- 8
('Plastik PP Bening 20x30 (isi 100)',    18000.00, 35),   -- 9
('Plastik OPP 10x15 (isi 100)',          12000.00, 50),   -- 10
('Mika Kotak Kue 12x12x6 (isi 50)',      45000.00, 22),   -- 11
('Kantong Kresek HDPE 25x35 (isi 100)',   9500.00, 40),   -- 12
('Plastik PE Klip 15x20 (isi 100)',      15000.00, 30);   -- 13

-- 5. BAHAN_KUE
INSERT INTO BAHAN_KUE (ID_Barang, Tgl_Kedaluwarsa, Suhu_Simpan_Celcius) VALUES
(1, '2027-02-26', 25),
(2, '2027-01-18', 4),
(3, '2027-04-12', 25),
(4, '2027-02-05', 20),
(5, '2027-01-30', 25),
(6, '2027-03-10', 25),
(7, '2026-12-22', 4),
(8, '2027-03-28', 25);

-- 6. PLASTIK_KEMASAN
INSERT INTO PLASTIK_KEMASAN (ID_Barang, Ukuran_Dimensi, Jenis_Plastik) VALUES
(9,  '20x30 cm',   'PP'),
(10, '10x15 cm',   'OPP'),
(11, '12x12x6 cm', 'PET'),
(12, '25x35 cm',   'HDPE'),
(13, '15x20 cm',   'PE');

-- 7. TRANSAKSI_PEMBELIAN
INSERT INTO TRANSAKSI_PEMBELIAN (ID_Pemasok, ID_Karyawan, Tgl_Pembelian, Total_Bayar) VALUES
(1, 3, '2026-01-12 09:15:00', 1122000.00),  -- 1
(2, 3, '2026-01-20 10:40:00', 1065000.00),  -- 2
(3, 1, '2026-02-09 14:05:00',  754000.00),  -- 3
(4, 3, '2026-03-03 08:50:00',  780000.00),  -- 4
(1, 3, '2026-03-10 09:30:00', 1750000.00),  -- 5
(2, 3, '2026-03-12 10:10:00', 1963000.00),  -- 6
(5, 1, '2026-05-06 13:20:00', 1090000.00),  -- 7
(1, 3, '2026-06-15 09:00:00',  730000.00),  -- 8
(2, 3, '2026-07-21 10:25:00', 1397000.00),  -- 9
(4, 3, '2026-09-08 08:45:00',  851000.00),  -- 10
(3, 1, '2026-10-14 14:30:00', 1010500.00),  -- 11
(5, 3, '2026-11-10 11:00:00',  807500.00),  -- 12
(1, 3, '2026-11-24 09:10:00',  970000.00);  -- 13

-- 8. DETAIL_PEMBELIAN
INSERT INTO DETAIL_PEMBELIAN (ID_Pembelian, ID_Barang, Jumlah, Harga_Beli_Satuan, Subtotal) VALUES
(1,  1,  40, 12000.00,  480000.00),
(1,  3,  30, 11000.00,  330000.00),
(1,  5,  40,  4800.00,  192000.00),
(2,  2,  30, 17500.00,  525000.00),
(2,  7,  10, 54000.00,  540000.00),
(3,  9,  20, 14000.00,  280000.00),
(3, 12,  30,  7000.00,  210000.00),
(3, 10,  30,  8800.00,  264000.00),
(4,  4,  24, 26500.00,  636000.00),
(4,  5,  30,  4800.00,  144000.00),
(5,  1,  80, 12000.00,  960000.00),
(5,  3,  50, 11000.00,  550000.00),
(5,  8,  40,  6000.00,  240000.00),
(6,  2,  40, 17500.00,  700000.00),
(6,  6,  15, 41000.00,  615000.00),
(6,  7,  12, 54000.00,  648000.00),
(7, 11,  20, 38000.00,  760000.00),
(7, 13,  30, 11000.00,  330000.00),
(8,  1,  40, 12500.00,  500000.00),
(8,  3,  20, 11500.00,  230000.00),
(9,  2,  24, 18000.00,  432000.00),
(9,  7,  10, 55000.00,  550000.00),
(9,  6,  10, 41500.00,  415000.00),
(10, 4,  20, 27000.00,  540000.00),
(10, 8,  30,  6200.00,  186000.00),
(10, 5,  25,  5000.00,  125000.00),
(11, 9,  25, 14500.00,  362500.00),
(11, 10, 40,  9000.00,  360000.00),
(11, 12, 40,  7200.00,  288000.00),
(12, 11, 15, 38500.00,  577500.00),
(12, 13, 20, 11500.00,  230000.00),
(13, 1,  50, 12500.00,  625000.00),
(13, 3,  30, 11500.00,  345000.00);

-- 9. TRANSAKSI_PENJUALAN
INSERT INTO TRANSAKSI_PENJUALAN (ID_Pembeli, ID_Karyawan, Tgl_Penjualan, Total_Bayar, Status_Pesanan) VALUES
(8,    2, '2026-01-08 10:12:00',  147000.00, 'Selesai'),    
(NULL, 4, '2026-01-17 13:40:00',   64500.00, 'Selesai'),    
(3,    2, '2026-01-26 09:20:00',  325000.00, 'Selesai'),    
(6,    2, '2026-02-05 10:05:00',  519500.00, 'Selesai'),    
(NULL, 4, '2026-02-14 15:30:00',  154000.00, 'Selesai'),    
(2,    2, '2026-02-23 11:15:00',   45000.00, 'Selesai'),    
(3,    4, '2026-03-04 09:35:00',  637500.00, 'Selesai'),    
(7,    2, '2026-03-09 10:50:00', 1077500.00, 'Selesai'),    
(6,    4, '2026-03-13 09:10:00', 1122000.00, 'Selesai'),     
(NULL, 2, '2026-03-17 14:25:00',  330000.00, 'Selesai'),     
(3,    1, '2026-03-19 08:55:00',  484500.00, 'Selesai'),     
(1,    2, '2026-04-08 16:10:00',  144500.00, 'Selesai'),     
(4,    4, '2026-04-22 12:00:00',  115500.00, 'Dibatalkan'),  
(9,    2, '2026-05-05 10:30:00',  228000.00, 'Selesai'),     
(NULL, 4, '2026-05-19 13:15:00',  101500.00, 'Selesai'),     
(7,    2, '2026-06-03 09:45:00',  429000.00, 'Selesai'),     
(8,    4, '2026-06-20 15:05:00',  152000.00, 'Selesai'),     
(6,    2, '2026-07-02 10:20:00',  444000.00, 'Selesai'),     
(5,    4, '2026-07-15 11:40:00',   92500.00, 'Selesai'),    
(1,    2, '2026-07-28 14:50:00',  248000.00, 'Selesai'),    
(3,    2, '2026-08-06 09:25:00',  394500.00, 'Selesai'),    
(NULL, 4, '2026-08-17 13:00:00',  185000.00, 'Selesai'),    
(9,    4, '2026-09-04 10:10:00',  182500.00, 'Selesai'),    
(7,    2, '2026-09-19 09:50:00',  510000.00, 'Selesai'),    
(2,    4, '2026-10-01 16:20:00',   76000.00, 'Dibatalkan'), 
(6,    2, '2026-10-10 10:35:00',  494000.00, 'Selesai'),    
(3,    1, '2026-10-24 09:00:00',  498000.00, 'Selesai'),    
(8,    2, '2026-11-05 11:25:00',  224000.00, 'Selesai'),    
(1,    4, '2026-11-14 15:45:00',  139000.00, 'Selesai'),    
(NULL, 2, '2026-11-21 13:30:00',  195000.00, 'Selesai'),    
(7,    4, '2026-11-26 09:40:00',  457000.00, 'Diproses'),   
(4,    2, '2026-11-28 10:55:00',  145000.00, 'Diproses');   

-- 10. DETAIL_PENJUALAN
INSERT INTO DETAIL_PENJUALAN (ID_Penjualan, ID_Barang, Jumlah, Subtotal) VALUES
(1, 1,  5,  82500.00),
(1, 5,  3,  19500.00),
(1, 2,  2,  45000.00),
(2, 9,  2,  36000.00),
(2, 12, 3,  28500.00),
(3, 1, 10, 165000.00),
(3, 3,  5,  70000.00),
(3, 2,  4,  90000.00),
(4, 1, 15, 247500.00),
(4, 6,  3, 144000.00),
(4, 4,  4, 128000.00),
(5, 4,  2,  64000.00),
(5, 11, 2,  90000.00),
(6, 3,  2,  28000.00),
(6, 8,  2,  17000.00),
(7, 1, 20, 330000.00),
(7, 3, 10, 140000.00),
(7, 2,  6, 135000.00),
(7, 5,  5,  32500.00),
(8, 1, 25, 412500.00),
(8, 2, 10, 225000.00),
(8, 7,  4, 248000.00),
(8, 6,  4, 192000.00),
(9, 1, 30, 495000.00),
(9, 3, 15, 210000.00),
(9, 4,  6, 192000.00),
(9, 11, 5, 225000.00),
(10, 11, 4, 180000.00),
(10, 13, 6,  90000.00),
(10, 10, 5,  60000.00),
(11, 1, 15, 247500.00),
(11, 7,  3, 186000.00),
(11, 8,  6,  51000.00),
(12, 2,  3,  67500.00),
(12, 4,  2,  64000.00),
(12, 5,  2,  13000.00),
(13, 3,  3,  42000.00),
(13, 8,  3,  25500.00),
(13, 10, 4,  48000.00),
(14, 1,  8, 132000.00),
(14, 6,  2,  96000.00),
(15, 12, 5,  47500.00),
(15, 9,  3,  54000.00),
(16, 1, 12, 198000.00),
(16, 2,  6, 135000.00),
(16, 4,  3,  96000.00),
(17, 7,  2, 124000.00),
(17, 3,  2,  28000.00),
(18, 1, 10, 165000.00),
(18, 6,  3, 144000.00),
(18, 11, 3, 135000.00),
(19, 5,  4,  26000.00),
(19, 8,  2,  17000.00),
(19, 1,  3,  49500.00),
(20, 4,  3,  96000.00),
(20, 7,  1,  62000.00),
(20, 11, 2,  90000.00),
(21, 1, 12, 198000.00),
(21, 3,  6,  84000.00),
(21, 2,  5, 112500.00),
(22, 9,  4,  72000.00),
(22, 13, 5,  75000.00),
(22, 12, 4,  38000.00),
(23, 1,  6,  99000.00),
(23, 4,  2,  64000.00),
(23, 5,  3,  19500.00),
(24, 2,  8, 180000.00),
(24, 7,  3, 186000.00),
(24, 6,  3, 144000.00),
(25, 8,  4,  34000.00),
(25, 3,  3,  42000.00).
(26, 1, 14, 231000.00),
(26, 4,  4, 128000.00),
(26, 11, 3, 135000.00),
(27, 1, 15, 247500.00),
(27, 3,  8, 112000.00),
(27, 2,  5, 112500.00),
(27, 5,  4,  26000.00),
(28, 7,  2, 124000.00),
(28, 4,  2,  64000.00),
(28, 10, 3,  36000.00),
(29, 1,  4,  66000.00),
(29, 2,  2,  45000.00),
(29, 3,  2,  28000.00),
(30, 11, 3, 135000.00),
(30, 13, 4,  60000.00),
(31, 1, 12, 198000.00),
(31, 2,  6, 135000.00),
(31, 7,  2, 124000.00),
(32, 6,  2,  96000.00),
(32, 4,  1,  32000.00),
(32, 8,  2,  17000.00);