# PRD — Aplikasi Web Pencatat Keuangan

**Versi:** 1.0 (Draft untuk persetujuan)  
**Tanggal:** 2026-12-25  
**Lokasi berkas:** `D:/PHP/PHPSAYA/PRD-pencatat-keuangan.md`

---

## 1. Latar belakang & tujuan

Aplikasi web pencatat keuangan pribadi (expense tracker) untuk mencatat pemasukan dan pengeluaran harian, mengelola kategori dan dompet/akun, serta melihat saldo dan proporsi keuangan melalui diagram bulat pada dashboard. Target pengguna adalah individu yang ingin mencatat keuangan secara mandiri dengan antarmuka modern dan interaktif.

Tujuan utama:
- Memudahkan pencatatan transaksi keuangan harian.
- Memberi gambaran saldo terkini per dompet dan keseluruhan.
- Menampilkan proporsi pemasukan vs pengeluaran dalam bentuk diagram bulat.
- Menyediakan antarmuka yang "hidup" dan profesional (responsif, interaktif, notifikasi).

---

## 2. Sasaran pengguna

- Pengguna individual (multi-user: setiap orang punya akun sendiri).
- Tidak memerlukan keahlian akuntansi.
- Akses melalui browser desktop dan ponsel.

---

## 3. Cakupan

### Di dalam cakupan (MVP)
1. **Registrasi & login** — multi-user, setiap user melihat data miliknya sendiri.
2. **Dashboard** — 3 kartu ringkasan (total pemasukan, total pengeluaran, saldo), donut chart proporsi pemasukan vs pengeluaran, dan daftar transaksi terbaru.
3. **Tambah transaksi** — tipe (pemasukan/pengeluaran), jumlah, kategori, tanggal, catatan, dompet.
4. **Daftar transaksi** — tabel riwayat dengan filter tanggal, tipe, dan kategori; pencarian cepat.
5. **Ubah & hapus transaksi** — dengan konfirmasi sebelum menghapus.
6. **Kelola kategori** — tambah/edit/hapus kategori (berlabel pemasukan atau pengeluaran).
7. **Kelola dompet/akun** — tambah/edit/hapus dompet (contoh: Tunai, BCA, OVO), masing-masing saldo sendiri.
8. **Profil & logout** — menampilkan nama/email yang login, tombol keluar.

### Di luar cakupan (non-MVP / rencana lanjutan)
- Dark mode.
- Export CSV / PDF.
- Laporan bulanan dan grafik garis (di luar donut chart MVP).
- Budget / target pengeluaran.
- Transaksi berulang otomatis.
- Foto / lampiran bukti transaksi.
- Reset password via email.
- Riwayat aktivitas (log siapa mengubah apa).

---

## 4. Alur pengguna utama

1. **Masuk** — buka halaman login → masukkan email & password → dashboard.
2. **Daftar** — halaman registrasi → buat akun → login otomatis.
3. **Catat transaksi** — klik "Tambah Transaksi" → isi form → simpan → tampil di tabel dan saldo diperbarui.
4. **Lihat ringkasan** — dashboard menampilkan kartu saldo dan donut chart otomatis menyesuaikan data.
5. **Kelola data master** — tambah/edit/hapus kategori dan dompet dari menu pengaturan.
6. **Keluar** — klik logout → kembali ke halaman login.

---

## 5. Entitas data & model

| Entitas | Atribut utama | Keterangan |
|---------|---------------|------------|
| `users` | id, nama, email, password_hash, created_at | Satu akun per orang. |
| `dompet` | id, user_id, nama, saldo, created_at | Tempat menyimpan uang (Tunai, BCA, dll.). |
| `kategori` | id, user_id, nama, tipe (pemasukan/pengeluaran), created_at | Pengelompokan transaksi. |
| `transaksi` | id, user_id, dompet_id, kategori_id, tipe, jumlah, tanggal, catatan, created_at | Rekam satu transaksi keuangan. |

Aturan relasi:
- Setiap transaksi milik satu user, satu dompet, dan satu kategori.
- Saldo dompet diperbarui otomatis saat transaksi ditambah, diubah, atau dihapus.

---

## 6. Aturan bisnis

- Mata uang tunggal: **IDR (Rupiah Indonesia)**. Format tampilan: `Rp 1.000.000`.
- Tipe transaksi hanya dua: **pemasukan** atau **pengeluaran**.
- Saldo = total pemasukan − total pengeluaran.
- Saldo dompet dikurangi saat pengeluaran, ditambah saat pemasukan.
- User hanya dapat melihat dan mengubah data miliknya sendiri.
- Password disimpan sebagai hash (`password_hash`), tidak dalam teks asli.
- Sesi login berlaku hingga user logout atau sesi kadaluarsa.

---

## 7. Teknologi yang digunakan

| Lapisan | Teknologi | Keterangan |
|---------|-----------|------------|
| Backend | PHP 8.1+ (native, tanpa framework) | `password_hash`/`password_verify`, session bawaan. |
| Database | MySQL / MariaDB | Satu database, tabel terpisah per entitas. |
| Web server | Apache / Nginx (XAMPP untuk development) | |
| Frontend UI | HTML5 + CSS3 + **Bootstrap 5** | Tampilan modern, responsif, komponen siap pakai. |
| Styling tambahan | **Tailwind CSS** (via CDN) | Utilitas kelas cepat untuk kustomisasi. |
| Interaktivitas | **Alpine.js** (via CDN) | Reactive tanpa build step (modal, toast, dropdown, filter). |
| Diagram bulat | **Chart.js** (via CDN) | Donut chart proporsi pemasukan vs pengeluaran. |
| Autentikasi | PHP session bawaan | Tidak ada library eksternal. |

Semua library frontend dimuat melalui CDN, tidak diperlukan npm atau build step.

---

## 8. Antarmuka & desain visual

- **Layout:** sidebar navigasi kiri (collapsible di ponsel), konten utama kanan.
- **Warna status:** pemasukan (hijau), pengeluaran (merah), saldo (biru).
- **Komponen:** kartu ringkasan, tabel transaksi, modal form, toast notifikasi, konfirmasi hapus, empty state (kosong).
- **Responsif:** berfungsi pada layar desktop dan ponsel.
- **Diagram:** donut chart pada dasboard yang memperlihatkan proporsi pemasukan vs pengeluaran.

---

## 9. Kebutuhan non-fungsional

- **Keamanan:** login wajib sebelum mengakses halaman manapun, password di-hash, input diverifikasi sebelum disimpan ke database (mencegah SQL injection dengan prepared statement).
- **Responsivitas:** tampilan nyaman di layar ponsel minimal 375px lebar.
- **Performa:** halaman dimuat dalam waktu singkat, data dashboard dihitung dari database pada saat diminta.
- **Penyimpanan data:** database MySQL terpusat di server, data selamat meskipun browser dibersihkan (tidak bergantung localStorage).

---

## 10. Metrik sukses

- Pengguna dapat melakukan registrasi dan login tanpa kesalahan.
- Transaksi baru muncul dalam tabel dan memperbarui saldo dalam waktu < 2 detik setelah disimpan.
- Donut chart menampilkan proporsi yang benar berdasarkan data transaksi yang ada.
- Aplikasi terbuka dan navigasi berfungsi pada layar ponsel.

---

## 11. Batasan & asumsi

- Satu mata uang saja (IDR); tidak ada konversi mata uang asing.
- Data disimpan di server satu tempat; tidak ada sinkronisasi cloud antar perangkat selain login.
- Development awal di lingkungan lokal (XAMPP), siap dipindah ke hosting shared PHP/MySQL.
- Tidak ada fitur pembayaran online atau integrasi bank.

---

## 12. Rencana rilis (fase)

- **Fase 1 (MVP):** fitur di bagian 3.1 diluncurkan untuk pengguna awal.
- **Fase 2+:** fitur non-MVP ditambahkan berdasarkan umpan balik pengguna.

---

## 13. Persetujuan

Dokumen ini adalah rancangan PRD yang siap direview. Setelah disetujui, langkah berikutnya adalah membuat rencana implementasi (tahapan pembangunan) dengan `superpowers:writing-plans`.

**Mohon konfirmasi:** apakah PRD di atas sudah benar dan lengkap menurut Anda, atau ada yang ingin ditambah / diubah sebelum saya lanjut ke rencana implementasi?
