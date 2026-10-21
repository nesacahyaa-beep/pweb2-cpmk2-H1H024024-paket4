# Jawaban Pertanyaan Konsep – Paket 4

**Nama:** Nesa Dwi Cahyani
**NIM:** H1H024024
**Video penjelasan:** [(https://youtu.be/1iwKvYJB7VQ?si=1K-_-Gy6Qz-73RlW)]

---

## 1. Mengapa relasi many-to-many membutuhkan tabel pivot? Jelaskan fungsi `withPivot()` dan `withTimestamps()`

Dalam aplikasi ini satu event bisa diikuti banyak peserta, dan satu peserta bisa mengikuti banyak event.
Kalau memakai foreign key biasa, kolom `participant_id` di tabel `events` hanya bisa menyimpan satu
peserta, dan sebaliknya. Karena itu dibutuhkan tabel penghubung (pivot) bernama `event_participant`.
Setiap baris di tabel ini mewakili satu pendaftaran, yaitu pasangan `event_id` dan `participant_id`.
Tabel ini juga menyimpan data yang melekat pada hubungan itu sendiri, bukan pada event atau peserta,
yaitu kolom `hadir`. Kombinasi keduanya dijaga dengan `unique(event_id, participant_id)` supaya
peserta tidak bisa terdaftar dua kali di event yang sama.
(Migration pivot: `database/migrations/2026_10_19_164835_create_event_participant_table.php`
baris 11-19, unique constraint di baris 18)

- **`withPivot('hadir')`**: secara bawaan Eloquent hanya mengambil kolom kunci pivot
  (`event_id` dan `participant_id`). Dengan `withPivot('hadir')`, kolom `hadir` ikut diambil
  sehingga bisa dibaca lewat `$peserta->pivot->hadir`.
  (Didefinisikan di `app/Models/Event.php` baris 23-28, `withPivot` di baris 26; dipakai di checkbox
  presensi pada `resources/views/pages/events/⚡show.blade.php` baris 239)
- **`withTimestamps()`**: mengisi `created_at` dan `updated_at` di tabel pivot secara otomatis saat
  `attach`, `sync`, atau `updateExistingPivot` dijalankan. Hasilnya tercatat kapan peserta
  mendaftar dan kapan status kehadirannya terakhir berubah.
  (`app/Models/Event.php` baris 27)

---

## 2. Perbedaan `attach`, `detach`, `sync`, `syncWithoutDetaching`, dan `toggle`

| Method | Fungsi |
|---|---|
| `attach` | Menambah satu atau beberapa baris ke pivot. Tidak mengecek duplikat, jadi kalau datanya sudah ada dan ada unique constraint, hasilnya error. |
| `detach` | Menghapus baris dari pivot. Kalau dipanggil tanpa argumen, semua relasi milik model itu dihapus. |
| `sync` | Menyamakan isi pivot dengan array yang diberikan. Id yang belum ada ditambahkan, id yang tidak ada di array dihapus. |
| `syncWithoutDetaching` | Seperti `sync`, tetapi tidak menghapus apa pun. Hanya menambah id yang belum ada. Atribut pivot pada id yang sudah ada ikut diperbarui. |
| `toggle` | Untuk setiap id: kalau sudah terhubung maka dilepas, kalau belum maka dihubungkan. Mengembalikan array `attached` dan `detached`. |

Pemakaian di proyek ini:

- `attach` dipakai di method `daftar()` untuk mendaftarkan peserta. Sebelum `attach`, kode mengecek
  `exists()` (baris 80) dan kuota, karena `attach` sendiri tidak mencegah duplikat.
  (`⚡show.blade.php` method `daftar()` mulai baris 74, `attach` di baris 88)
- `detach` dipakai di method `batalkan()` untuk membatalkan pendaftaran satu peserta.
  (`⚡show.blade.php` baris 104-106)
- `sync`, `syncWithoutDetaching`, dan `toggle` tidak dipakai di proyek ini. Sengaja tidak memakai
  `syncWithoutDetaching` untuk pendaftaran karena method itu akan mengubah kolom `hadir` pada peserta
  yang sudah terdaftar, padahal status kehadiran tidak boleh ikut ter-reset.

---

## 3. Apa itu `#[Computed]` di Livewire? Mengapa nilainya di-cache selama satu request, dan kapan perlu `unset($this->namaProperti)`?

`#[Computed]` adalah atribut untuk menandai sebuah method sebagai properti turunan. Nilainya dihitung
dari data lain (misalnya dari database) dan diakses seperti properti: `$this->sisaKuota`. Berbeda
dengan public property, computed property bukan bagian dari state komponen, jadi tidak ikut dikirim
ke browser dan tidak bisa diubah dari sisi klien.

Hasilnya di-cache selama satu request. Alasannya, satu computed property sering dipakai berkali-kali
dalam satu render. Contohnya `$this->terdaftar` (baris 22) dipakai oleh `jumlahTerdaftar` (baris 28),
`sisaKuota` (baris 40), dan tabel peserta. Dengan cache, query ke database hanya berjalan sekali,
bukan setiap kali properti itu dipanggil. Pada request berikutnya cache dibuang dan nilainya
dihitung ulang.
(`⚡show.blade.php` baris 22-40)

`unset($this->namaProperti)` dibutuhkan ketika data berubah di dalam request yang sama setelah
computed property tersebut sempat diakses. Cache lama masih tersimpan, jadi render berikutnya akan
menampilkan data lama (misalnya sisa kuota atau daftar peserta tidak berubah setelah `attach` atau
`detach`). Dengan `unset`, cache dihapus sehingga nilainya dihitung ulang dari database. Di proyek ini
pemanggilan `unset` dikumpulkan di method `segarkan()` yang dipanggil setelah `daftar()`,
`batalkan()`, `setHadir()`, dan `tandaiSemuaHadir()`.
(`⚡show.blade.php` method `segarkan()` baris 132-142, `unset(` di baris 134)