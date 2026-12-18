# Pertemuan 5 — Pembayaran dan Sesi Kas

## Fitur

- Tabel `cash_sessions`, `payment_sequences`, dan `payments` menyimpan sesi kasir, nomor berurutan per cabang dan tanggal, serta transaksi pembayaran.
- `PaymentService` mengunci order sebelum menghitung sisa tagihan, menolak pembayaran berlebih, dan memperbarui status pembayaran dari total pembayaran sukses.
- Kunci idempotency unik mencegah POST ulang membuat pembayaran ganda. Key yang sama hanya dapat dipakai kembali untuk order yang sama.
- Pembayaran tunai membutuhkan sesi kas terbuka milik kasir di cabang order. Transfer, QRIS, dan e-wallet tidak membutuhkan sesi kas.
- `CashSessionService` membatasi satu sesi terbuka per kasir dan cabang. Penutupan menghitung saldo sistem, saldo fisik, dan selisih.
- Detail order menampilkan ringkasan dan riwayat pembayaran. Serah terima produksi mensyaratkan semua item siap dan order lunas.

## Catatan integritas

- Pembuatan pembayaran, nomor pembayaran, dan status order berjalan di transaksi database.
- Pembayaran dan penutupan sesi mengunci baris sesi agar transaksi tunai tidak masuk setelah saldo akhir dihitung.
- Handover mengunci order dan membaca pembayaran sukses terkini sebelum menandai order selesai.
- Sesi kas dan transaksi pembayaran tidak dimasukkan ke seeder data demo karena keduanya merupakan catatan operasional.

## Verifikasi

- `PaymentFlowTest` mencakup DP, pelunasan, idempotency, overpayment, sesi kas, otorisasi cabang, riwayat pembayaran, dan gate handover.
- Jalankan `php artisan migrate` untuk membuat tabel Modul 5.
- Jalankan `php artisan test --compact tests/Feature/PaymentFlowTest.php` untuk menguji alur pembayaran.

## Di luar cakupan

- Refund, piutang korporat, dan void pembayaran.
- Modul 6: laporan penjualan dan dashboard owner/cabang.
