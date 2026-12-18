# Pertemuan 4 — Produksi, Status Item, dan Handover

## Yang sudah dikerjakan

- Tabel `item_status_histories` untuk mencatat tahap, pelaku, waktu, dan catatan perubahan.
- Kolom JSON `service_categories.production_stages` dengan alur berbeda untuk Kiloan, Satuan, Sepatu, dan Karpet.
- `ItemStatusService` sebagai satu-satunya jalur perubahan status item; transisi maju/mundur satu tahap, rollback jika gagal, dan riwayat audit.
- Papan produksi per cabang dengan kartu per item, pencarian, tombol Next, dan Prev dengan catatan wajib.
- Halaman detail produksi dengan progress tahap dan timeline riwayat.
- Panel status produksi pada detail order.
- Status order otomatis menjadi `in_process` saat item bergerak dan `ready` setelah semua item siap.
- Handover hanya berhasil ketika order dan semua item berstatus siap; order menjadi `completed`.
- Factory dan seeder opsional untuk data riwayat awal.

## Aturan penting

- Tahap item mengikuti `production_stages` milik kategori layanannya.
- Item hanya boleh berpindah satu tahap. Mundur tahap harus menyertakan catatan.
- Perubahan status, riwayat, dan rekonsiliasi order berlangsung dalam transaksi dengan kunci order/item.
- Order `completed` dan `cancelled` tetap terminal.
- Akses detail produksi dibatasi ke cabang pengguna aktif. Item pada URL aksi juga harus menjadi bagian dari order tersebut.
- Handover belum memeriksa pembayaran; aturan itu masuk Pertemuan 5.

## Verifikasi

- Migration dijalankan dengan `php artisan migrate`; data order tidak di-reset.
- Tahap kategori diperbarui dengan `php artisan db:seed --class=ServiceCategorySeeder`.
- `ProductionWorkflowTest`: 16 test lulus untuk transisi, histori, QC/ready, handover, role, dan scope cabang.
- Jalankan seeder histori contoh secara eksplisit jika diperlukan: `php artisan db:seed --class=ItemStatusHistorySeeder`.

## Persiapan pertemuan berikutnya

- Pembayaran tunai/transfer/QRIS, DP, dan pelunasan.
- Sesi kas buka/tutup.
