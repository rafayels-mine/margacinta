# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# Sistem Keuangan Perhitungan Biaya Produksi dan Transaksi UMKM

**Lokasi:** Desa Wisata Margacinta, Pangandaran\
**Status:** Draft revisi\
**Bahasa:** Indonesia

## 1. Ringkasan Eksekutif

Sistem Keuangan Perhitungan Biaya Produksi dan Transaksi UMKM dirancang
untuk membantu pelaku UMKM mencatat transaksi penjualan dan biaya
produksi serta menghitung Harga Pokok Produksi (HPP) secara lebih
teratur. Sistem menyediakan pengelolaan bahan baku, tenaga kerja, biaya
overhead, produk dan Bill of Materials (BOM). Sistem juga menyediakan
kasir visual, pencatatan biaya melalui ikon atau suara, kalkulator HPP,
simulasi margin, dan fitur AI untuk memberikan rekomendasi harga serta
membantu pembagian biaya produksi.

Sistem ditujukan untuk pemilik UMKM yang menggunakan HP Android dan
membutuhkan aplikasi dengan tampilan sederhana.

  -----------------------------------------------------------------------
  Masalah                 Solusi Sistem           Modul
  ----------------------- ----------------------- -----------------------
  Data bahan baku belum   Pengelolaan master      Master Data
  tersusun                bahan baku              

  Biaya tenaga kerja      Pengelolaan biaya       Master Data
  belum tercatat          tenaga kerja            

  Biaya overhead belum    Pengelolaan biaya       Master Data
  dihitung                overhead                

  Pemakaian bahan belum   Produk dan BOM          Master Data
  terukur                                         

  HPP belum dihitung      Kalkulator HPP dan      Operasional
  secara teratur          simulasi margin         

  Penjualan masih         Kasir visual berbasis   Operasional
  dihitung manual         gambar                  

  Pengeluaran sering lupa Input biaya melalui     Operasional
  dicatat                 ikon atau suara         

  Harga jual sulit        Smart pricing guardrail Operasional dan AI
  ditentukan              dan rekomendasi AI      
  -----------------------------------------------------------------------

## 2. Latar Belakang dan Hasil Riset

### 2.1 Kondisi saat ini

Berdasarkan dokumen riset, terdapat beberapa permasalahan dalam kegiatan
UMKM:

1.  Pencatatan bahan baku masih mengandalkan ingatan atau nota belanja.
2.  Pemakaian bahan baku belum dihitung berdasarkan resep atau takaran
    yang jelas.
3.  Biaya tenaga kerja keluarga sering dianggap tidak memiliki biaya.
4.  Biaya gas, listrik, air, dan kebutuhan produksi lainnya belum
    dicatat secara teratur.
5.  Pemilik UMKM belum memiliki perhitungan HPP yang jelas.
6.  Penentuan harga jual masih mengikuti harga pesaing atau perkiraan
    keuntungan.
7.  Pencatatan transaksi masih menggunakan buku tulis dan sering
    terlewat.
8.  Pengguna merasa terbantu dengan tampilan produk bergambar dan
    pencatatan melalui ikon atau suara.

### 2.2 Kebutuhan pengguna

Sistem perlu memenuhi kebutuhan berikut:

-   Mengelola data bahan baku dan biaya produksi.
-   Menghitung HPP berdasarkan komponen biaya.
-   Menentukan harga jual berdasarkan HPP dan target margin.
-   Mencatat transaksi dengan cara yang mudah.
-   Memberikan rekomendasi harga yang dapat diperiksa dan diubah oleh
    pemilik UMKM.

### 2.3 Batasan informasi

  -----------------------------------------------------------------------
  Kategori                            Keterangan
  ----------------------------------- -----------------------------------
  Fakta dari riset                    Pencatatan biaya belum teratur dan
                                      HPP belum dihitung secara jelas.

  Fakta dari riset                    Pengguna membutuhkan kasir
                                      bergambar dan input pengeluaran
                                      melalui ikon atau suara.

  Asumsi                              Sistem digunakan melalui HP
                                      Android.

  Asumsi                              Pemilik UMKM menjadi pengguna utama
                                      yang mengelola data biaya dan
                                      produk.

  Perlu dikonfirmasi                  Metode pembagian biaya tenaga kerja
                                      dan overhead yang paling sesuai.

  Perlu dikonfirmasi                  Target margin dan batas harga yang
                                      digunakan dalam peringatan harga.
  -----------------------------------------------------------------------

## 3. Tujuan dan Batasan Sistem

### 3.1 Tujuan

1.  Membantu pengguna mengelola data bahan baku, tenaga kerja, overhead,
    dan produk.
2.  Menghitung HPP berdasarkan data biaya produksi.
3.  Membantu pengguna menentukan harga jual dan memperkirakan margin.
4.  Mempermudah pencatatan transaksi penjualan.
5.  Mempermudah pencatatan pengeluaran melalui ikon atau suara.
6.  Memberikan rekomendasi harga berdasarkan hasil perhitungan biaya.
7.  Membantu pengguna memahami pembagian biaya produksi melalui AI.

### 3.2 Batasan sistem

Sistem berfokus pada pengelolaan biaya produksi, perhitungan HPP,
transaksi penjualan, dan penentuan harga.

Sistem tidak menangani: - Retur penjualan. - Retur pembelian. -
Pengembalian barang. - Pengembalian dana. - Proses atau modul lain yang
berkaitan dengan retur.

## 4. Pengguna dan Hak Akses

  -----------------------------------------------------------------------
  Pengguna                            Hak akses
  ----------------------------------- -----------------------------------
  Pemilik UMKM                        Mengelola master data, biaya,
                                      produk, BOM, HPP, harga jual,
                                      transaksi, dan rekomendasi AI.

  Kasir                               Mengakses kasir visual dan mencatat
                                      transaksi penjualan.

  Karyawan produksi                   Melihat informasi produk dan data
                                      produksi sesuai izin pemilik.
  -----------------------------------------------------------------------

Hak akses akhir perlu dikonfirmasi bersama pemilik produk. Pembatasan
akses kasir mengikuti hasil wawancara, yaitu hanya untuk kegiatan
penjualan.

## 5. Ruang Lingkup Fitur

### 5.1 Manajemen Master Data

  -----------------------------------------------------------------------
  ID                      Fitur                   Deskripsi
  ----------------------- ----------------------- -----------------------
  MD-01                   Master Data Bahan Baku  Mengelola nama bahan,
                                                  satuan, dan informasi
                                                  harga beli.

  MD-02                   Master Data Biaya       Mengelola jenis tenaga
                          Tenaga Kerja            kerja dan biaya yang
                                                  dikeluarkan.

  MD-03                   Master Data Biaya       Mengelola biaya
                          Overhead                produksi tidak langsung
                                                  seperti gas, listrik,
                                                  air, dan kayu bakar.

  MD-04                   Master Data Produk dan  Mengelola informasi
                          BOM                     produk serta komposisi
                                                  bahan yang digunakan
                                                  untuk memproduksinya.
  -----------------------------------------------------------------------

### 5.2 Fitur Operasional

  -----------------------------------------------------------------------
  ID                      Fitur                   Deskripsi
  ----------------------- ----------------------- -----------------------
  OP-01                   Kalkulator HPP dan      Menghitung HPP dan
                          Auto-Margin Simulator   memperkirakan
                                                  keuntungan berdasarkan
                                                  target margin.

  OP-02                   Kasir Visual            Menampilkan produk
                          (Image-Based POS)       dalam bentuk gambar
                                                  agar pengguna dapat
                                                  memilih produk dengan
                                                  mudah.

  OP-03                   Pencatatan Biaya        Mencatat biaya melalui
                          Fleksibel               pilihan ikon atau
                                                  perintah suara.

  OP-04                   Smart Pricing Guardrail Memberikan peringatan
                                                  apabila harga jual
                                                  terlalu rendah atau
                                                  terlalu tinggi
                                                  berdasarkan aturan yang
                                                  ditentukan.
  -----------------------------------------------------------------------

### 5.3 Fitur AI

  -----------------------------------------------------------------------
  ID                      Fitur                   Deskripsi
  ----------------------- ----------------------- -----------------------
  AI-01                   AI Smart Pricing        Memberikan rekomendasi
                          Recommender             harga jual berdasarkan
                                                  HPP dan target
                                                  keuntungan.

  AI-02                   AI Automatic Overhead   Memberikan usulan
                          and Labor Allocator     pembagian biaya
                                                  overhead dan tenaga
                                                  kerja ke produk.
  -----------------------------------------------------------------------

Semua rekomendasi AI harus dapat diperiksa, diubah, atau ditolak oleh
pengguna. AI tidak boleh menetapkan harga atau mengubah alokasi biaya
secara otomatis tanpa persetujuan pengguna.

## 6. Alur Proses Sistem

### 6.1 Pengelolaan Master Data

1.  Pengguna membuka menu master data.
2.  Pengguna memilih jenis data yang ingin dikelola.
3.  Pengguna memasukkan informasi bahan baku, tenaga kerja, overhead,
    atau produk.
4.  Jika pengguna membuat produk, pengguna dapat memasukkan komposisi
    bahan melalui BOM.
5.  Sistem memvalidasi data.
6.  Sistem menyimpan data ke database.

**Output:** Data master tersimpan dan dapat digunakan dalam perhitungan
HPP serta transaksi.

### 6.2 Perhitungan HPP dan Penentuan Harga

1.  Pengguna memilih produk.
2.  Sistem mengambil komposisi bahan dari BOM.
3.  Sistem mengambil harga bahan baku yang digunakan.
4.  Pengguna memasukkan biaya tenaga kerja dan overhead yang berkaitan.
5.  AI memberikan usulan pembagian biaya tenaga kerja dan overhead.
6.  Pengguna memeriksa dan mengoreksi hasil alokasi.
7.  Sistem menghitung HPP.
8.  Pengguna memasukkan target margin.
9.  Sistem menghitung simulasi harga jual.
10. AI memberikan rekomendasi harga.
11. Smart pricing guardrail memeriksa harga yang diusulkan.
12. Pengguna meninjau peringatan dan menentukan harga akhir.
13. Sistem menyimpan HPP dan harga jual.

### 6.3 Transaksi Penjualan melalui Kasir Visual

1.  Kasir membuka halaman POS.
2.  Sistem menampilkan daftar produk beserta gambar dan harga.
3.  Kasir memilih produk.
4.  Kasir memasukkan jumlah produk.
5.  Sistem menghitung total transaksi.
6.  Kasir memasukkan jumlah pembayaran.
7.  Sistem menghitung kembalian jika pembayaran menggunakan uang tunai.
8.  Kasir menyimpan transaksi.
9.  Sistem menyimpan detail transaksi ke database.

### 6.4 Pencatatan Biaya melalui Ikon atau Suara

1.  Pengguna membuka menu pencatatan biaya.
2.  Pengguna memilih kategori biaya melalui ikon atau menggunakan input
    suara.
3.  Pengguna memasukkan nominal biaya.
4.  Sistem mengenali kategori dan nominal.
5.  Pengguna memeriksa hasil input.
6.  Pengguna mengonfirmasi pencatatan.
7.  Sistem menyimpan biaya ke database.

Contoh input suara: "Beli gas 20 ribu."

## 7. Kebutuhan Fungsional

  -----------------------------------------------------------------------
  ID                      Kebutuhan               Kriteria Penerimaan
  ----------------------- ----------------------- -----------------------
  FR-01                   Sistem dapat menyimpan  Data bahan tersimpan
                          data bahan baku.        dan dapat ditampilkan
                                                  kembali.

  FR-02                   Sistem dapat menyimpan  Pengguna dapat
                          biaya tenaga kerja.     menambahkan dan
                                                  mengubah data biaya
                                                  tenaga kerja.

  FR-03                   Sistem dapat menyimpan  Pengguna dapat
                          biaya overhead.         mengelola jenis dan
                                                  nominal biaya overhead.

  FR-04                   Sistem dapat mengelola  Pengguna dapat
                          produk dan BOM.         menghubungkan produk
                                                  dengan bahan baku yang
                                                  digunakan.

  FR-05                   Sistem dapat menghitung Sistem menghitung biaya
                          HPP.                    berdasarkan komponen
                                                  yang tersedia.

  FR-06                   Sistem dapat melakukan  Pengguna dapat
                          simulasi margin.        memasukkan target
                                                  margin dan melihat
                                                  hasil simulasi harga.

  FR-07                   Sistem menyediakan      Produk tampil dalam
                          kasir visual.           bentuk gambar dan dapat
                                                  dipilih.

  FR-08                   Sistem dapat mencatat   Transaksi tersimpan
                          transaksi penjualan.    beserta detail produk
                                                  dan total pembayaran.

  FR-09                   Sistem dapat mencatat   Pengguna dapat memilih
                          biaya melalui ikon.     kategori biaya dan
                                                  memasukkan nominal.

  FR-10                   Sistem dapat menerima   Sistem menampilkan
                          input suara.            hasil pengenalan suara
                                                  untuk diperiksa
                                                  pengguna.

  FR-11                   Sistem dapat memeriksa  Sistem memberikan
                          harga jual.             peringatan ketika harga
                                                  melewati batas aturan.

  FR-12                   AI dapat memberikan     Sistem menampilkan
                          rekomendasi harga.      usulan harga
                                                  berdasarkan data HPP.

  FR-13                   AI dapat memberikan     Sistem menampilkan
                          usulan alokasi biaya.   pembagian biaya yang
                                                  dapat diperiksa dan
                                                  dikoreksi.

  FR-14                   Sistem menyimpan        Perubahan data penting
                          riwayat perubahan.      memiliki informasi
                                                  pengguna dan waktu
                                                  perubahan.
  -----------------------------------------------------------------------

## 8. Aturan Bisnis

  -----------------------------------------------------------------------
  ID                      Aturan                  Status
  ----------------------- ----------------------- -----------------------
  BR-01                   Setiap bahan baku harus Kebutuhan sistem
                          memiliki identitas dan  
                          satuan.                 

  BR-02                   Setiap produk dapat     Kebutuhan sistem
                          memiliki komposisi      
                          bahan melalui BOM.      

  BR-03                   HPP dihitung            Kebutuhan sistem
                          berdasarkan bahan baku, 
                          tenaga kerja, dan       
                          overhead yang           
                          dialokasikan.           

  BR-04                   Biaya tenaga kerja dan  Perlu dikonfirmasi
                          overhead harus memiliki 
                          dasar pembagian.        

  BR-05                   Perubahan harga bahan   Kebutuhan sistem
                          baku dapat memengaruhi  
                          perhitungan HPP         
                          berikutnya.             

  BR-06                   Perubahan data HPP      Rekomendasi
                          tidak boleh mengubah    
                          catatan HPP transaksi   
                          lama secara otomatis.   

  BR-07                   AI hanya memberikan     Kebutuhan sistem
                          rekomendasi dan tidak   
                          mengambil keputusan     
                          akhir.                  

  BR-08                   Pengguna harus          Kebutuhan sistem
                          memeriksa hasil input   
                          suara sebelum menyimpan 
                          biaya.                  

  BR-09                   Harga jual yang         Kebutuhan sistem
                          melewati batas          
                          guardrail harus         
                          menampilkan peringatan. 

  BR-10                   Sistem tidak            Batasan sistem
                          menyediakan proses      
                          retur dalam bentuk apa  
                          pun.                    
  -----------------------------------------------------------------------

### 8.1 Dasar Perhitungan HPP

Rancangan perhitungan:

**Total Biaya Produksi = Biaya Bahan Baku + Biaya Tenaga Kerja + Biaya
Overhead**

**HPP per Unit = Total Biaya Produksi / Jumlah Produk yang Dihasilkan**

Rumus tersebut menjadi dasar awal. Perlakuan kemasan, susut bahan, biaya
tenaga keluarga, dan metode alokasi overhead perlu dikonfirmasi sebelum
implementasi.

### 8.2 Simulasi Margin

Sistem dapat menggunakan rumus berikut:

**Harga Jual = HPP + Target Keuntungan**

Jika target margin menggunakan persentase dari harga jual, rumusnya:

**Harga Jual = HPP / (1 - Persentase Margin)**

Sistem perlu membedakan kedua metode tersebut agar pengguna tidak salah
memahami margin dan keuntungan.

## 9. Kebutuhan Non-Fungsional

  -----------------------------------------------------------------------
  ID                      Kebutuhan               Kriteria
  ----------------------- ----------------------- -----------------------
  NFR-01                  Kemudahan penggunaan    Tampilan sederhana dan
                                                  mudah dipahami.

  NFR-02                  Kompatibilitas          Dapat digunakan melalui
                                                  HP Android.

  NFR-03                  Performa                Perhitungan transaksi
                                                  dan HPP dapat
                                                  ditampilkan tanpa
                                                  proses yang
                                                  membingungkan pengguna.

  NFR-04                  Keamanan                Pengguna harus memiliki
                                                  akses sesuai perannya.

  NFR-05                  Bahasa                  Menggunakan bahasa
                                                  Indonesia.

  NFR-06                  Antarmuka               Menggunakan tombol
                                                  besar, ikon, dan gambar
                                                  produk.

  NFR-07                  Koneksi                 Sistem perlu
                                                  mempertimbangkan
                                                  jaringan internet yang
                                                  tidak stabil.

  NFR-08                  Keandalan data          Data perlu memiliki
                                                  mekanisme pencadangan.
  -----------------------------------------------------------------------

## 10. Rancangan Database

Database menggunakan relasi Primary Key (PK) dan Foreign Key (FK) untuk
menghubungkan data.

### 10.1 Daftar Tabel

  --------------------------------------------------------------------------------
  Tabel                 Primary Key           Foreign Key        Fungsi
  --------------------- --------------------- ------------------ -----------------
  users                 id_user               \-                 Menyimpan data
                                                                 pengguna.

  bahan_baku            id_bahan              \-                 Menyimpan data
                                                                 bahan baku.

  biaya_tenaga_kerja    id_tenaga_kerja       \-                 Menyimpan jenis
                                                                 dan biaya tenaga
                                                                 kerja.

  biaya_overhead        id_overhead           \-                 Menyimpan biaya
                                                                 overhead.

  produk                id_produk             \-                 Menyimpan data
                                                                 produk.

  bom                   id_bom                id_produk          Menyimpan data
                                                                 resep atau
                                                                 komposisi produk.

  bom_detail            id_bom_detail         id_bom, id_bahan   Menghubungkan BOM
                                                                 dengan bahan
                                                                 baku.

  hpp                   id_hpp                id_produk          Menyimpan hasil
                                                                 perhitungan HPP.

  alokasi_biaya         id_alokasi            id_hpp,            Menyimpan hasil
                                              id_tenaga_kerja,   pembagian biaya.
                                              id_overhead        

  transaksi_penjualan   id_penjualan          id_user            Menyimpan
                                                                 transaksi
                                                                 penjualan.

  detail_penjualan      id_detail_penjualan   id_penjualan,      Menyimpan produk
                                              id_produk          dalam transaksi.

  pembayaran            id_pembayaran         id_penjualan       Menyimpan
                                                                 informasi
                                                                 pembayaran.

  pencatatan_biaya      id_pencatatan_biaya   id_user,           Menyimpan
                                              id_overhead        pencatatan
                                                                 pengeluaran.

  rekomendasi_harga     id_rekomendasi        id_hpp, id_produk  Menyimpan
                                                                 rekomendasi harga
                                                                 dari AI.

  log_aktivitas         id_log                id_user            Menyimpan riwayat
                                                                 aktivitas
                                                                 pengguna.
  --------------------------------------------------------------------------------

### 10.2 Penjelasan Primary Key dan Foreign Key

**Primary Key (PK)** adalah kolom yang menjadi identitas unik setiap
data dalam tabel. Nilainya tidak boleh sama dengan data lain dalam tabel
tersebut.

Contoh: - `id_produk` pada tabel produk. - `id_bahan` pada tabel
bahan_baku. - `id_penjualan` pada tabel transaksi_penjualan.

**Foreign Key (FK)** adalah kolom yang menghubungkan suatu tabel dengan
Primary Key pada tabel lain.

Contoh: - `id_produk` pada tabel BOM menghubungkan BOM dengan tabel
produk. - `id_bahan` pada tabel bom_detail menghubungkan komposisi BOM
dengan tabel bahan_baku. - `id_penjualan` pada tabel detail_penjualan
menghubungkan detail transaksi dengan transaksi_penjualan.

### 10.3 Relasi Antartabel

  -----------------------------------------------------------------------
  Relasi                  Jenis Relasi            Penjelasan
  ----------------------- ----------------------- -----------------------
  produk ke bom           One-to-Many             Satu produk dapat
                                                  memiliki beberapa versi
                                                  BOM.

  bom ke bom_detail       One-to-Many             Satu BOM dapat memiliki
                                                  beberapa komponen
                                                  bahan.

  bahan_baku ke           One-to-Many             Satu bahan dapat
  bom_detail                                      digunakan dalam
                                                  beberapa BOM.

  produk ke hpp           One-to-Many             Satu produk dapat
                                                  memiliki beberapa
                                                  catatan perhitungan
                                                  HPP.

  hpp ke alokasi_biaya    One-to-Many             Satu perhitungan HPP
                                                  dapat memiliki beberapa
                                                  catatan alokasi.

  users ke                One-to-Many             Satu pengguna dapat
  transaksi_penjualan                             mencatat beberapa
                                                  transaksi.

  transaksi_penjualan ke  One-to-Many             Satu transaksi dapat
  detail_penjualan                                memiliki beberapa
                                                  produk.

  produk ke               One-to-Many             Satu produk dapat
  detail_penjualan                                muncul dalam banyak
                                                  transaksi.

  transaksi_penjualan ke  One-to-Many             Satu transaksi dapat
  pembayaran                                      memiliki satu atau
                                                  lebih catatan
                                                  pembayaran sesuai
                                                  metode yang disetujui.

  users ke                One-to-Many             Satu pengguna dapat
  pencatatan_biaya                                mencatat beberapa
                                                  pengeluaran.
  -----------------------------------------------------------------------

### 10.4 Gambaran ERD

``` mermaid
erDiagram
    USERS ||--o{ TRANSAKSI_PENJUALAN : mencatat
    USERS ||--o{ PENCATATAN_BIAYA : mencatat
    USERS ||--o{ LOG_AKTIVITAS : melakukan

    PRODUK ||--o{ BOM : memiliki
    BOM ||--o{ BOM_DETAIL : terdiri_dari
    BAHAN_BAKU ||--o{ BOM_DETAIL : digunakan

    PRODUK ||--o{ HPP : dihitung
    HPP ||--o{ ALOKASI_BIAYA : memiliki
    BIAYA_TENAGA_KERJA ||--o{ ALOKASI_BIAYA : dialokasikan
    BIAYA_OVERHEAD ||--o{ ALOKASI_BIAYA : dialokasikan

    TRANSAKSI_PENJUALAN ||--o{ DETAIL_PENJUALAN : memiliki
    PRODUK ||--o{ DETAIL_PENJUALAN : dijual
    TRANSAKSI_PENJUALAN ||--o{ PEMBAYARAN : dibayar

    HPP ||--o{ REKOMENDASI_HARGA : menjadi_dasar
    PRODUK ||--o{ REKOMENDASI_HARGA : direkomendasikan
```

### 10.5 Ketentuan Integritas Database

1.  Setiap tabel utama memiliki Primary Key.
2.  Foreign Key harus mengacu pada data yang tersedia.
3.  Data produk tidak dapat memiliki BOM yang mengacu pada bahan baku
    yang tidak terdaftar.
4.  Detail penjualan harus mengacu pada transaksi dan produk yang
    tersedia.
5.  Data HPP harus terhubung dengan produk yang dihitung.
6.  Penghapusan data yang masih digunakan oleh transaksi perlu dibatasi
    agar riwayat tetap terjaga.
7.  Riwayat perhitungan HPP perlu disimpan agar hasil perhitungan
    sebelumnya tetap dapat ditelusuri.
8.  Struktur database tidak menyediakan tabel retur, detail retur,
    maupun pengembalian dana.

**Catatan rancangan:** Struktur ini merupakan rancangan awal. Nama
kolom, tipe data, aturan penghapusan, dan metode alokasi perlu
disepakati sebelum pembuatan migration database.

## 11. Rancangan Menu dan Halaman

  -----------------------------------------------------------------------
  Menu                    Isi Halaman             Pengguna
  ----------------------- ----------------------- -----------------------
  Dashboard               Ringkasan transaksi dan Pemilik
                          informasi HPP           

  Master Bahan Baku       Daftar dan formulir     Pemilik
                          bahan baku              

  Master Tenaga Kerja     Daftar dan formulir     Pemilik
                          biaya tenaga kerja      

  Master Overhead         Daftar dan formulir     Pemilik
                          biaya overhead          

  Master Produk dan BOM   Data produk dan         Pemilik
                          komposisi bahan         

  Kalkulator HPP          Perhitungan biaya       Pemilik
                          produksi                

  Simulasi Margin         Simulasi harga dan      Pemilik
                          keuntungan              

  Kasir Visual            Katalog produk          Kasir
                          bergambar dan transaksi 

  Pencatatan Biaya        Input ikon dan suara    Pemilik

  Rekomendasi AI          Rekomendasi harga dan   Pemilik
                          alokasi biaya           

  Riwayat Transaksi       Daftar transaksi yang   Sesuai hak akses
                          tersimpan               
  -----------------------------------------------------------------------

## 12. User Stories dan Acceptance Criteria

  -----------------------------------------------------------------------
  ID                      User Story              Kriteria Penerimaan
  ----------------------- ----------------------- -----------------------
  US-01                   Sebagai pemilik, saya   Data bahan dapat
                          ingin menambahkan bahan disimpan dan
                          baku agar data bahan    ditampilkan.
                          tersimpan.              

  US-02                   Sebagai pemilik, saya   Harga bahan tersimpan.
                          ingin mencatat harga    
                          bahan agar dapat        
                          digunakan dalam         
                          perhitungan HPP.        

  US-03                   Sebagai pemilik, saya   Data biaya tenaga kerja
                          ingin mencatat biaya    tersimpan.
                          tenaga kerja agar biaya 
                          produksi dapat          
                          dihitung.               

  US-04                   Sebagai pemilik, saya   Data overhead
                          ingin mencatat overhead tersimpan.
                          agar biaya tidak        
                          langsung masuk          
                          perhitungan HPP.        

  US-05                   Sebagai pemilik, saya   Produk dapat
                          ingin membuat BOM agar  dihubungkan dengan
                          pemakaian bahan setiap  bahan baku.
                          produk dapat diketahui. 

  US-06                   Sebagai pemilik, saya   Sistem menampilkan
                          ingin menghitung HPP    hasil perhitungan HPP.
                          agar mengetahui biaya   
                          produksi.               

  US-07                   Sebagai pemilik, saya   Sistem menampilkan
                          ingin mencoba beberapa  hasil simulasi.
                          target margin agar      
                          dapat membandingkan     
                          harga jual.             

  US-08                   Sebagai kasir, saya     Gambar produk dapat
                          ingin memilih produk    dipilih.
                          berdasarkan gambar agar 
                          tidak perlu mengetik    
                          nama produk.            

  US-09                   Sebagai kasir, saya     Total berubah sesuai
                          ingin total transaksi   jumlah produk.
                          dihitung otomatis agar  
                          mengurangi kesalahan    
                          hitung.                 

  US-10                   Sebagai pemilik, saya   Kategori biaya dapat
                          ingin mencatat biaya    dipilih melalui ikon.
                          melalui ikon agar lebih 
                          cepat.                  

  US-11                   Sebagai pemilik, saya   Sistem menampilkan
                          ingin mencatat biaya    hasil pengenalan suara
                          melalui suara agar      untuk diperiksa.
                          tidak perlu mengetik    
                          panjang.                

  US-12                   Sebagai pemilik, saya   Peringatan muncul
                          ingin menerima          ketika harga melewati
                          peringatan harga agar   batas.
                          tidak menetapkan harga  
                          yang tidak sesuai       
                          aturan.                 

  US-13                   Sebagai pemilik, saya   Sistem menampilkan
                          ingin mendapatkan       usulan harga dan dasar
                          rekomendasi harga dari  perhitungannya.
                          AI agar terbantu        
                          menentukan harga jual.  

  US-14                   Sebagai pemilik, saya   AI menampilkan usulan
                          ingin mendapatkan       alokasi yang dapat
                          usulan pembagian biaya  dikoreksi.
                          otomatis agar HPP lebih 
                          mudah dihitung.         

  US-15                   Sebagai pemilik, saya   Riwayat HPP dapat
                          ingin melihat riwayat   ditampilkan.
                          perubahan harga dan HPP 
                          agar dapat              
                          membandingkan perubahan 
                          biaya.                  
  -----------------------------------------------------------------------

## 13. Skenario Pengujian End-to-End

  -----------------------------------------------------------------------
  ID                      Skenario                Hasil yang Diharapkan
  ----------------------- ----------------------- -----------------------
  E2E-01                  Pemilik menambahkan     Data tersimpan dan
                          bahan baku.             tampil pada daftar
                                                  bahan.

  E2E-02                  Pemilik menambahkan     Data biaya tenaga kerja
                          biaya tenaga kerja.     tersimpan.

  E2E-03                  Pemilik menambahkan     Data overhead
                          biaya overhead.         tersimpan.

  E2E-04                  Pemilik membuat produk  Komposisi bahan
                          dan BOM.                terhubung dengan
                                                  produk.

  E2E-05                  Pemilik menghitung HPP  Sistem menampilkan
                          produk.                 total biaya dan HPP per
                                                  unit.

  E2E-06                  Pemilik mengubah target Simulasi harga berubah
                          margin.                 sesuai target.

  E2E-07                  Kasir memilih beberapa  Sistem menghitung total
                          produk melalui gambar.  transaksi.

  E2E-08                  Kasir menyimpan         Data transaksi dan
                          transaksi.              detailnya tersimpan.

  E2E-09                  Pemilik mencatat biaya  Biaya tersimpan sesuai
                          melalui ikon.           kategori.

  E2E-10                  Pemilik memasukkan      Sistem mengenali input
                          pengeluaran melalui     dan meminta konfirmasi.
                          suara.                  

  E2E-11                  Pemilik memasukkan      Sistem menampilkan
                          harga di bawah batas.   peringatan harga.

  E2E-12                  AI memberikan           Sistem menampilkan
                          rekomendasi harga.      usulan dan dasar
                                                  perhitungan.

  E2E-13                  AI memberikan alokasi   Pengguna dapat
                          overhead dan tenaga     memeriksa dan mengubah
                          kerja.                  hasil alokasi.

  E2E-14                  Pemilik mengubah harga  Perhitungan HPP
                          bahan baku.             berikutnya menggunakan
                                                  data harga terbaru
                                                  sesuai metode yang
                                                  disepakati.
  -----------------------------------------------------------------------

## 14. Laporan dan Informasi Dashboard

Dashboard dirancang untuk menampilkan informasi yang berkaitan langsung
dengan kegiatan penjualan dan biaya produksi.

Informasi yang direncanakan:

1.  Jumlah transaksi penjualan.
2.  Total penjualan.
3.  Total biaya yang dicatat.
4.  HPP setiap produk.
5.  Margin setiap produk.
6.  Rekomendasi harga.
7.  Riwayat perubahan HPP.

Kebutuhan laporan lebih lanjut perlu dikonfirmasi agar tidak memperluas
cakupan sistem di luar fitur yang disepakati.

## 15. Integrasi Sistem

  -----------------------------------------------------------------------
  Integrasi               Fungsi                  Status
  ----------------------- ----------------------- -----------------------
  Database                Menyimpan seluruh data  Utama
                          master, biaya, HPP, dan 
                          transaksi.              

  Input suara             Membantu pencatatan     Direncanakan
                          biaya.                  

  Layanan AI              Membantu rekomendasi    Direncanakan
                          harga dan alokasi       
                          biaya.                  

  Kamera atau galeri      Mengunggah gambar       Pendukung
                          produk.                 

  QRIS                    Mendukung pencatatan    Perlu dikonfirmasi
                          pembayaran QRIS.        
  -----------------------------------------------------------------------

## 16. Usability dan Aksesibilitas

Sistem harus memperhatikan kondisi pengguna UMKM.

Ketentuan tampilan:

-   Menggunakan bahasa Indonesia.
-   Menggunakan tombol berukuran besar.
-   Menampilkan gambar produk.
-   Menyediakan ikon kategori biaya.
-   Mengurangi kebutuhan mengetik.
-   Menyediakan konfirmasi sebelum menyimpan input suara.
-   Menggunakan navigasi sederhana.
-   Mempertimbangkan jaringan internet yang tidak stabil.

## 17. Risiko dan Keputusan yang Perlu Dikonfirmasi

  -----------------------------------------------------------------------
  Risiko atau Pertanyaan  Dampak                  Tindak Lanjut
  ----------------------- ----------------------- -----------------------
  Data bahan baku tidak   HPP dapat salah         Validasi data awal
  akurat                  dihitung.               bersama pemilik UMKM.

  Biaya tenaga keluarga   HPP dapat lebih rendah  Tentukan perlakuan
  tidak dicatat           dari biaya sebenarnya.  biaya tenaga keluarga.

  Listrik digunakan untuk Pembagian overhead      Tentukan metode
  rumah dan usaha         menjadi sulit.          estimasi penggunaan
                                                  listrik.

  Harga bahan sering      HPP dan harga jual      Tentukan metode
  berubah                 dapat berubah.          pembaruan harga bahan.

  AI memberikan           Pengguna dapat          Wajibkan pemeriksaan
  rekomendasi kurang      menetapkan harga yang   dan persetujuan
  tepat                   tidak sesuai.           manusia.

  Pengguna kurang         Penggunaan sistem dapat Sediakan panduan dan
  terbiasa dengan         terhambat.              pelatihan singkat.
  aplikasi                                        

  Jaringan tidak stabil   Data sulit disimpan     Tentukan kebutuhan
                          atau diakses.           penyimpanan offline.
  -----------------------------------------------------------------------

### Keputusan yang perlu disepakati

1.  Metode perhitungan HPP yang digunakan.
2.  Metode alokasi biaya tenaga kerja.
3.  Metode alokasi biaya overhead.
4.  Perlakuan biaya tenaga keluarga.
5.  Metode pembulatan hasil perhitungan.
6.  Dasar penentuan batas harga pada smart pricing guardrail.
7.  Metode AI dalam memberikan rekomendasi harga.
8.  Apakah sistem harus tetap dapat digunakan ketika offline.

## 18. Tahapan Implementasi

  -----------------------------------------------------------------------
  Tahap                   Fokus Pengerjaan        Hasil
  ----------------------- ----------------------- -----------------------
  Tahap 1                 Database dan master     Pengelolaan bahan baku,
                          data                    tenaga kerja, overhead,
                                                  produk, dan BOM.

  Tahap 2                 Fitur operasional       Kalkulator HPP,
                                                  simulasi margin, kasir
                                                  visual, dan pencatatan
                                                  biaya.

  Tahap 3                 Fitur AI                Rekomendasi harga dan
                                                  alokasi biaya otomatis.

  Tahap 4                 Pengujian               Pengujian fungsi,
                                                  database, dan
                                                  penggunaan oleh UMKM.
  -----------------------------------------------------------------------

Urutan ini merupakan usulan awal. Jadwal dan durasi pengerjaan belum
ditentukan karena belum tersedia data estimasi proyek.

## 19. Indikator Keberhasilan

  -----------------------------------------------------------------------
  Indikator                           Cara Mengukur
  ----------------------------------- -----------------------------------
  Keberhasilan pengelolaan master     Memeriksa apakah data dapat
  data                                ditambah, diubah, dan ditampilkan.

  Ketepatan perhitungan HPP           Membandingkan hasil sistem dengan
                                      perhitungan manual yang telah
                                      divalidasi.

  Keberhasilan transaksi              Memastikan transaksi dan detailnya
                                      tersimpan.

  Kemudahan pencatatan biaya          Menguji proses input melalui ikon
                                      dan suara.

  Ketepatan rekomendasi AI            Membandingkan rekomendasi dengan
                                      perhitungan dan penilaian pemilik.

  Kemudahan penggunaan                Melakukan pengujian langsung
                                      bersama pengguna UMKM.
  -----------------------------------------------------------------------

Target angka ditetapkan setelah pengujian awal dan pengumpulan data
dasar.

## 20. Pemetaan Kebutuhan ke Fitur

  Kebutuhan                                  ID Fitur   Sumber
  ------------------------------------------ ---------- -----------------------------
  Pengelolaan bahan baku                     MD-01      Hasil wawancara
  Pengelolaan tenaga kerja                   MD-02      Hasil wawancara
  Pengelolaan overhead                       MD-03      Hasil wawancara
  Pengelolaan produk dan BOM                 MD-04      Hasil wawancara dan BPMN #2
  Perhitungan HPP                            OP-01      Rich Picture dan BPMN #2
  Kasir visual                               OP-02      Hasil wawancara dan BPMN #2
  Pencatatan biaya melalui ikon atau suara   OP-03      Hasil wawancara
  Peringatan harga                           OP-04      BPMN #2
  Rekomendasi harga AI                       AI-01      Hasil wawancara dan BPMN #2
  Alokasi biaya AI                           AI-02      Hasil wawancara dan BPMN #2

## 21. Pertanyaan Klarifikasi untuk Pemilik Produk

1.  Apakah semua jenis produk UMKM akan dimasukkan ke sistem?
2.  Apakah biaya tenaga kerja keluarga akan dihitung sebagai biaya
    produksi?
3.  Bagaimana cara membagi biaya listrik yang digunakan untuk rumah dan
    usaha?
4.  Apakah biaya overhead dihitung per produk atau per periode produksi?
5.  Metode apa yang akan digunakan untuk menghitung HPP?
6.  Apakah target margin ditentukan sendiri oleh pemilik?
7.  Bagaimana batas harga terlalu rendah dan terlalu tinggi ditentukan?
8.  Apakah rekomendasi AI perlu mempertimbangkan harga pesaing?
9.  Apakah input suara harus dapat digunakan tanpa internet?
10. Apakah pembayaran QRIS perlu diintegrasikan langsung atau cukup
    dicatat manual?
11. Apakah sistem harus menyimpan riwayat perubahan harga dan HPP?
12. Siapa yang memiliki hak untuk menyetujui perubahan harga jual?

------------------------------------------------------------------------

# RINGKASAN EKSEKUTIF SATU HALAMAN

**Masalah**

Pelaku UMKM masih mengalami kesulitan dalam mencatat biaya produksi,
menghitung HPP, dan menentukan harga jual. Pencatatan bahan baku, tenaga
kerja, dan overhead belum teratur.

**Solusi**

Membangun Sistem Keuangan Perhitungan Biaya Produksi dan Transaksi UMKM
yang membantu pengelolaan biaya, perhitungan HPP, transaksi penjualan,
dan penentuan harga jual.

**Lima fitur utama**

1.  Manajemen master data.
2.  Kalkulator HPP dan auto-margin simulator.
3.  Kasir visual berbasis gambar.
4.  Pencatatan biaya melalui ikon atau suara.
5.  AI untuk rekomendasi harga dan alokasi biaya.

**Tiga keputusan mendesak**

1.  Menentukan metode perhitungan HPP.
2.  Menentukan metode pembagian biaya tenaga kerja dan overhead.
3.  Menentukan aturan batas harga pada smart pricing guardrail.

**Tiga risiko utama**

1.  Data biaya produksi tidak akurat.
2.  Pengguna belum terbiasa menggunakan aplikasi.
3.  Rekomendasi AI tidak sesuai dengan kondisi usaha.

**Metrik utama**

Ketepatan hasil perhitungan HPP dibandingkan dengan perhitungan manual
yang telah divalidasi.

**Batasan sistem**

Sistem tidak menangani retur penjualan, retur pembelian, pengembalian
barang, maupun pengembalian dana.
