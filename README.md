# Manajemen Event & Pendaftaran UKM

- **Nama:** Nesa Dwi Cahyani
- **NIM:** H1H024024
- **Paket:** 4 – Event dan Pendaftaran UKM

## Cara instalasi
```bash
git clone https://github.com/USERNAME/pweb2-cpmk2-H1H024024-paket4.git
cd pweb2-cpmk2-H1H024024-paket4
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
composer run dev
```

## Fitur
- CRUD event (modal, search, pagination, konfirmasi hapus, flash message)
- CRUD peserta dengan validasi NIM unik dan email valid
- Relasi many-to-many event–peserta (pivot `hadir` + timestamps)
- Detail event: pendaftaran via pencarian, pembatalan, kuota + progress bar, presensi

## Status tantangan
- T1: ✅ selesai
- T2: ✅ selesai
- T3: ✅ selesai

## Screenshot

### Daftar event
![Daftar event](screenshots/01-daftar-event.png)

### Validasi form
![Validasi form](screenshots/02-form-validasi.png)

### Detail event dan kuota
![Detail event dan kuota](screenshots/03-detail-kuota.png)

### Presensi
![Presensi peserta](screenshots/04-presensi.png)