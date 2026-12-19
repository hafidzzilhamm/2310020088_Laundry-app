# Pertemuan 6 — Dashboard dan Laporan

## Fitur

- Dashboard owner menampilkan ringkasan konsolidasi lintas cabang, tren omzet harian, status order, serta penerimaan per metode bayar. Rentang tanggal dapat dipilih dan dibalik otomatis jika tanggal awal melewati tanggal akhir.
- Dashboard pengguna cabang dibatasi ke cabang aktif dan menampilkan order serta omzet hari ini, antrean produksi, order terbaru, sesi kas, dan jumlah order belum lunas.
- Laporan tersedia untuk penjualan per periode, penjualan per layanan, penerimaan per metode, piutang, dan penjualan per cabang (owner saja).
- Owner dapat memilih cabang di laporan yang mendukung pilihan cabang. Pengguna lain selalu memakai cabang aktif, tanpa dipengaruhi parameter `branch_id`.
- `ReportService` dan `DashboardService` menjadi sumber query angka laporan dan dashboard.

## Definisi angka

- Omzet memakai basis akrual: total order menurut `received_at`, tidak termasuk order batal.
- Kas masuk berasal dari pembayaran sukses menurut `paid_at`; pembayaran batal tidak dihitung.
- Piutang adalah sisa total tagihan order aktif setelah pembayaran sukses dikurangkan.
- Rata-rata order dihitung dari omzet akrual dibagi jumlah order.
- Nama layanan pada laporan mengikuti nama di master layanan saat ini.

## Database dan verifikasi

- Migration menambahkan indeks komposit `idx_orders_report` (`branch_id`, `received_at`, `status`) dan `idx_payments_report` (`branch_id`, `paid_at`, `status`).
- Feature test `ReportScopeTest` memeriksa pemisahan dashboard, batas akses laporan konsolidasi, scope cabang, dan rentang tanggal.
- Jalankan `php artisan migrate` untuk menerapkan indeks dan `php artisan test --compact tests/Feature/ReportScopeTest.php` untuk menjalankan test Modul 6.
