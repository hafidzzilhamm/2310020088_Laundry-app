# Pertemuan 2 -- Master Data Laundry

## Yang sudah selesai

- Tabel `service_categories`, `services`, `branch_service_prices`, `payment_methods`, dan `customers`.
- Model, casts, relasi, factory, dan seeder untuk data master.
- Empat kategori layanan, sembilan layanan contoh, dua harga khusus cabang Samarinda, lima metode pembayaran, dan lima pelanggan contoh.
- CRUD kategori layanan, layanan, harga cabang, metode pembayaran, dan pelanggan.
- Harga cabang aktif menimpa harga dasar layanan; harga dasar digunakan bila tidak ada override aktif.
- Rentang harga cabang yang bertumpang tindih ditolak.
- Master data hanya dapat diakses owner dan admin cabang. Kasir tetap dapat mengelola pelanggan.
- Menu master data dan pelanggan tersedia di sidebar.
- PHPUnit feature test untuk prioritas harga, rentang harga, batas akses cabang, dan role kasir.

## Catatan teknis

- Nilai uang disimpan sebagai integer rupiah (`BIGINT UNSIGNED`).
- Harga cabang berlaku di antara `effective_from` dan `effective_until`; nilai akhir kosong berarti tanpa batas waktu.
- Untuk menjalankan seeder di database lokal, gunakan `php artisan migrate --seed` setelah memastikan koneksi `.env` menunjuk ke database pengembangan.
- PHP CLI Laragon yang digunakan saat pengerjaan belum mengaktifkan `pdo_sqlite`; test berhasil dijalankan dengan memuat extension SQLite untuk proses PHPUnit.

## Verifikasi

- Test khusus modul: 9 lulus.
- Seluruh suite: 33 dari 34 lulus. `Tests\Feature\ExampleTest` mengharapkan `GET /` mengembalikan 200, sementara route root saat ini mengarahkan pengunjung ke login (302).
