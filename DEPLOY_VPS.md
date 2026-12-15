# Memperbarui TIKETIN di VPS (rilis kode referral)

Untuk server yang menjalankan `compose.prod.yaml`. Ganti `user@IP_VPS` dan `~/tiketin` sesuai server.
Rilis ini menambah satu migration dan tidak menambah library, jadi `composer install` tidak diperlukan.

## 1. Backup (di VPS)

```bash
cd ~/tiketin
docker compose -f compose.prod.yaml exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --no-tablespaces tiketin' > ~/tiketin-db-$(date +%F-%H%M).sql
tar czf ~/tiketin-code-$(date +%F-%H%M).tgz --exclude=src/vendor src
ls -lh ~/tiketin-*        # pastikan file .sql tidak kosong
```

## 2. Kirim kode (di laptop)

```bash
cd /path/ke/tiketin       # folder proyek di laptop
# -n = simulasi; periksa daftarnya, lalu ulangi tanpa -n
rsync -avzn --exclude=.env --exclude=vendor/ --exclude=writable/ --exclude=public/uploads/ --exclude=build/ src/ user@IP_VPS:~/tiketin/src/
```

Jika server diperbarui lewat Git, ganti langkah ini dengan commit, push, lalu `git pull` di VPS.

## 3. Migrasi (di VPS, segera setelah langkah 2)

```bash
cd ~/tiketin
docker compose -f compose.prod.yaml exec app php spark migrate
docker compose -f compose.prod.yaml restart app scheduler
docker compose -f compose.prod.yaml exec app php spark migrate:status
```

## 4. Cek
1. Login sebagai customer, buka Profile: kode referral tampil.
2. Login sebagai customer lain, pesan tiket dengan kode itu: baris Discount berisi potongan.

Besar potongan bisa diubah di `src/.env` server: `tiketin.referralPercent = 10` dan `tiketin.referralMaxDiscount = 50000`
(`referralPercent = 0` mematikan fitur).

## Jika gagal
Ekstrak arsip kode dari langkah 1 di `~/tiketin`, lalu restart `app`. Kolom baru boleh tetap ada.
Jangan pakai `migrate:rollback` tanpa mengecek `migrate:status`: jika kedua migration ada di batch yang sama, semua tabel terhapus.
Jangan jalankan `db:seed DatabaseSeeder` di server.
