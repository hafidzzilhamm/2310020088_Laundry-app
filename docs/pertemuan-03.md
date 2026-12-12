# Pertemuan 3 — Order/POS

## Yang sudah dikerjakan

- Tabel `order_sequences`, `orders`, dan `order_items` beserta foreign key dan index.
- Model `Order`, `OrderItem`, dan `OrderSequence`, relasi ke cabang, pelanggan, kasir, layanan, dan item.
- Factory untuk ketiga model dan `OrderSeeder` yang dapat dijalankan setelah data master di-seed.
- `OrderNumberGenerator` menghasilkan nomor `LDR-{KODE}-{YYYYMMDD}-{NNNNNN}` dengan row lock.
- Form order multi-item menampilkan harga cabang melalui `PricingService`; harga hanya pratinjau dan server menghitung total.
- Pembuatan nota dan item berlangsung dalam satu transaksi; setiap item menyimpan snapshot nama layanan, satuan, dan harga.
- Validasi server untuk pelanggan aktif, layanan aktif, jumlah minimum, dan kelipatan quantity step.
- Daftar order dengan pencarian, filter status/tanggal/cabang, halaman detail, dan cetak nota thermal 58 mm.
- Akses daftar kasir dibatasi ke cabang aktif. Detail dan cetak order memeriksa akses cabang.
- Pembayaran order baru berstatus `unpaid`.

## Aturan penting

- Perkiraan harga pada browser hanya untuk tampilan. Total tersimpan dihitung dari `PricingService` di server.
- Nilai quantity dibandingkan sebagai integer mili untuk menghindari perbandingan step dengan floating point.
- Snapshot item menjaga nota lama tetap sama saat master layanan atau harga berubah.
- Sequence dan pembuatan order berada dalam transaksi yang sama.

## Verifikasi

- `php artisan migrate` berhasil membuat tiga tabel order.
- Lima route order tersedia di `php artisan route:list --path=orders`.
- `OrderCreationTest`: 15 test lulus, mencakup snapshot harga, harga cabang, validasi quantity/pelanggan, nomor nota, scope cabang, daftar, detail, nota cetak, dan seeder contoh.
- Jalankan seeder contoh secara eksplisit setelah data master tersedia: `php artisan db:seed --class=OrderSeeder`.

## Persiapan pertemuan berikutnya

- Status item dan antrean produksi.
- Quality control dan status siap diambil.
- Pembayaran uang muka dan pelunasan.
