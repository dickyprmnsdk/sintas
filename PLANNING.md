# PLANNING — SINTASI

## Sistem Integrasi Tesis, Skripsi, dan Tugas Akhir

Sesuai Pedoman Akademik STIE Latifah Mubarokiyah Pasal 72: D3 menyusun Laporan Tugas Akhir dan S1 menyusun Skripsi. Cakupan sistem dibatasi pada D3 Keuangan dan Perbankan serta S1 Manajemen (S2 di luar cakupan). Di dokumen ini "tugas akhir" dipakai sebagai istilah umum untuk keduanya.

- Versi: 1.0 — 23 November 2026
- Konteks: rancangan sistem tugas akhir STIE berdasarkan kebutuhan pemilik proyek.
- Stack yang dipilih: Laravel 13 + React Starter Kit.
- Status: siap menjadi dasar PRD, desain database, backlog, dan implementasi bertahap; beberapa aturan institusi dan kontrak integrasi masih perlu dikonfirmasi.
- Dokumen ini merupakan rancangan kebutuhan, bukan bukti bahwa koneksi SEVIMA telah tersedia atau diuji.

## 1. Tujuan dan batas sistem

SINTASI mengelola pengajuan judul, penetapan pembimbing, bimbingan daring, seminar proposal, sidang akhir, revisi, dan administrasi yudisium. SEVIMA digunakan kampus sebagai SIAKAD dan direncanakan menjadi sumber data mahasiswa serta data kelayakan akademik dan keuangan.

Mahasiswa yang tidak memenuhi persyaratan tidak dapat memulai alur utama melalui pengajuan judul. Agar alasan penolakan dapat dipahami, rancangan akses tetap menyediakan login, profil, status persyaratan, waktu sinkronisasi terakhir, dan informasi tindak lanjut. Pembatasan diterapkan pada tindakan akademik yang mensyaratkan kelayakan.

Pengelolaan akademik dan informasi kelulusan di SINTASI ditangani Sekretaris Prodi (Sekprodi). Tidak ada role Pengelola Akademik/Fakultas terpisah pada versi awal. Pencatatan hasil yudisium oleh Sekprodi tetap mengikuti SK atau keputusan resmi institusi.

### 1.1 Keputusan yang sudah dikonfirmasi

| ID  | Keputusan                                                                                                                                           |
| --- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| K01 | Administrator wajib tersedia.                                                                                                                       |
| K02 | Kaprodi menyetujui judul dan menetapkan pembimbing.                                                                                                 |
| K03 | Persetujuan kedua pembimbing wajib untuk maju seminar/sidang dan penyelesaian revisi sesuai tahap.                                                  |
| K04 | Seminar proposal hanya berlaku untuk S1; parameter persyaratan dapat dibedakan jika kampus menentukan demikian.                                   |
| K05 | Sekprodi mengelola periode pendaftaran, berkas, penyusunan jadwal seminar/sidang, dan administrasi akademik/yudisium.                               |
| K06 | Kaprodi menetapkan penguji 1 dan penguji 2 untuk seminar proposal (S1) dan, terpisah, untuk sidang akhir, sebelum Sekprodi menyusun jadwal.          |
| K07 | Bimbingan berupa percakapan seperti chat, mendukung draft dan lampiran.                                                                             |
| K08 | SEVIMA disinkronkan dengan SINTASI untuk data mahasiswa dan pemeriksaan persyaratan, termasuk IPK dan pembiayaan jika tersedia dalam akses kampus.  |
| K09 | Mahasiswa tidak memenuhi syarat dari SIAKAD tidak dapat mengajukan judul.                                                                           |
| K10 | D3 melalui bimbingan lalu sidang akhir; S1 melalui seminar proposal dan pengerjaan tugas akhir sebelum sidang akhir.                             |
| K11 | Sidang akhir dinilai pembimbing 1, pembimbing 2, penguji 1, dan penguji 2.                                                                          |
| K12 | Chat bimbingan dipisah per pembimbing: ruang mahasiswa–pembimbing 1 dan ruang mahasiswa–pembimbing 2. Isi chat tidak terlihat oleh pembimbing lain. |
| K13 | Status ACC dan riwayat draft tetap terlihat oleh kedua pembimbing melalui halaman detail tugas akhir.                                               |
| K14 | Kaprodi tidak membaca isi chat; Kaprodi memantau melalui ringkasan aktivitas (pesan terakhir, draft diunggah/belum diperiksa, status ACC).          |
| K15 | Database menggunakan MySQL.                                                                                                                         |
| K16 | Role dan permission memakai Spatie Laravel Permission tanpa fitur teams; lingkup prodi disimpan terpisah dan diperiksa melalui Policy.              |
| K17 | Login memakai akun SINTASI (SSO SEVIMA tidak diasumsikan): satu kolom menerima email, NIM, atau NIP/NIDN. Password terpisah dari SEVIMA.            |
| K18 | Registrasi publik dimatikan; akun dibuat dari sinkronisasi atau oleh admin, dan pengguna wajib mengganti password awal. Login Google ditunda.       |
| K19 | Aturan persyaratan dan data ruangan dikelola Sekprodi.                                                                                              |
| K20 | Permission tiap peran dapat diatur administrator melalui UI (Manajemen Peran/Akses).                                                                |
| K21 | Tidak ada data fakultas. Data dosen dapat diinput manual oleh admin; data mahasiswa berasal dari sinkronisasi SEVIMA.                               |
| K22 | Mahasiswa mengajukan 1–3 usulan judul (judul pertama wajib, lainnya opsional; masing-masing dengan ringkasan) dalam satu pengajuan; Kaprodi memilih satu judul saat menyetujui.        |
| K23 | Permission berpola `{aksi}-{fitur}` (`r-` lihat, `c-` tambah, `u-` ubah, `d-` hapus) per fitur menu, ditambah izin aksi khusus tugas akhir.    |
| K24 | Sidebar dibaca dari tabel `menus` (Manajemen Menu); menu tampil bila pengguna memiliki izin `r-` fitur menu tersebut.                              |
| K25 | Administrator lolos semua izin fitur (termasuk fitur baru), kecuali menu pribadi mahasiswa/dosen dan Policy (chat tetap hanya untuk pesertanya).   |
| K26 | Lima peran bawaan tetap (tidak dapat diganti nama/dihapus); administrator dapat menambah peran lain yang aksesnya murni dari permission.            |
| K27 | Modul tambahan administrator: Manajemen Langkah (alur persetujuan), Nomor Urut, Dokumen (jenis dokumen), dan Notifikasi in-app.                    |
| K28 | Semua halaman memakai lebar penuh; form pendek memakai modal, form panjang (pengguna, peran, alur) memakai halaman tersendiri.                       |
| K29 | Hapus massal tersedia pada tabel master; log audit, riwayat sinkronisasi, data mahasiswa SEVIMA, dan catatan akademik tidak dapat dihapus.         |

### 1.2 Asumsi rancangan yang belum menjadi aturan kampus

- Ruang chat bersama tiga peserta dapat ditambahkan kemudian tanpa mengubah skema (jenis percakapan dibedakan per kolom tipe).
- Satu mahasiswa hanya memiliki satu tugas akhir aktif dalam konteks program studi/jenjang yang sedang ditempuh.
- Pendaftaran seminar/sidang menggunakan periode atau gelombang yang dibuka Sekprodi.
- Pengajuan judul ditolak dapat diperbaiki/diajukan ulang dengan riwayat tetap tersimpan.
- Data yang belum tersedia atau kedaluwarsa tidak dianggap sebagai bukti mahasiswa tidak memenuhi syarat; statusnya belum dapat diverifikasi.
- Jumlah minimum bimbingan, tenggat revisi, bobot nilai, dan ambang kelulusan belum ditentukan.
- Seminar proposal dihadiri pembimbing 1/2 dan penguji 1/2 seminar yang ditetapkan Kaprodi (sesuai laporan KP); penguji seminar boleh berbeda dari penguji sidang akhir.

## 2. Role dan cakupan akses

| Role          | Kewenangan utama                                                                                                      | Batas akses                                                       |
| ------------- | --------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------- |
| Administrator | Akun, role, data master, konfigurasi teknis, integrasi, pemantauan sinkronisasi, dan audit                            | Tidak otomatis menyetujui judul, bimbingan, nilai, atau kelulusan |
| Mahasiswa     | Melihat kelayakan, mengajukan judul, chat bimbingan, mengunggah draft, mendaftar seminar/sidang, revisi, dan yudisium | Hanya data miliknya                                               |
| Dosen         | Bimbingan, persetujuan tahap, penilaian, catatan sidang/revisi                                                        | Berdasarkan penugasan pada mahasiswa atau kegiatan                |
| Sekprodi      | Periode pendaftaran, verifikasi berkas, jadwal, administrasi yudisium (SK kelulusan diterbitkan Kaprodi)              | Dalam program studi yang ditugaskan                               |
| Kaprodi       | Keputusan judul, penetapan pembimbing/penguji, pemantauan akademik                                                    | Dalam program studi yang dipimpin                                 |

Pembimbing 1/2 dan penguji 1/2 adalah penugasan, bukan role akun tersendiri. Satu akun dapat memiliki beberapa role. Kaprodi atau Sekprodi yang juga dosen memperoleh hak bimbingan/penilaian hanya pada penugasannya.

Hak akses diperiksa di backend untuk setiap objek dan tindakan. Penyembunyian menu React bukan mekanisme otorisasi. Akses administratif ke berkas sensitif dan percakapan dibatasi sesuai kebutuhan kerja serta dicatat; tidak semua pengelola otomatis membaca seluruh chat.

## 3. Pembagian sumber data

| Data                                                      | Sumber utama yang direncanakan                       | Perilaku SINTASI                                                                         |
| --------------------------------------------------------- | ---------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| Identitas mahasiswa, NIM, prodi, jenjang, status akademik | SEVIMA                                               | Menyimpan pemetaan identitas dan salinan sinkronisasi                                    |
| SKS dan IPK                                               | SEVIMA, sesuai data yang dapat diakses               | Menampilkan nilai, periode data, dan waktu pembaruan                                     |
| Status kewajiban keuangan                                 | SEVIMA jika diizinkan dan tersedia                   | Memakai indikator kelayakan yang disepakati; detail transaksi tidak wajib disalin        |
| Data dosen                                                | SEVIMA jika tersedia, selain itu master resmi kampus | Memetakan identitas sebelum penugasan                                                    |
| Aturan syarat tiap tahap                                  | Ketentuan kampus                                     | Konfigurasi berversi di SINTASI; dapat memakai hasil kelayakan dari SEVIMA bila tersedia |
| Judul, chat, draft, ACC, jadwal, penilaian, revisi        | SINTASI                                              | Data operasional utama                                                                   |
| KTP/KK, foto, berkas pendukung yang belum ada di SIAKAD   | Unggahan mahasiswa                                   | Diverifikasi Sekprodi                                                                    |
| Hasil yudisium dan dokumen SK                             | Keputusan resmi institusi                            | Diterbitkan dan dipublikasikan Kaprodi (Pasal 79); Sekprodi dapat melihat               |

Integrasi awal dirancang membaca data dari SEVIMA. Pengiriman balik nilai, hasil sidang, atau kelulusan ke SEVIMA berada di luar cakupan awal sampai endpoint, hak akses, dan kebutuhan institusi dikonfirmasi.

## 4. Integrasi SEVIMA dan pemeriksaan kelayakan

### 4.1 Kontrak integrasi yang harus diperoleh

Sebelum implementasi koneksi produksi, minta dari pengelola SEVIMA kampus:

1. Produk/modul yang dipakai dan dokumentasi integrasi resmi.
2. Base URL dan metode autentikasi resmi; simpan rahasia di server.
3. Akses data mahasiswa, dosen, SKS, IPK, status akademik, dan status kewajiban keuangan.
4. Definisi setiap field, kode status, periode data, identifier stabil, pagination, dan batas permintaan.
5. Dukungan perubahan bertahap, webhook, dan lingkungan uji apabila tersedia.
6. Kebijakan pemanfaatan data, retensi, serta penanggung jawab koreksi data sumber.

Jangan mengarang endpoint, nama field, metode autentikasi, atau dukungan webhook/SSO. Ketersediaan data dan layanan bergantung pada akses resmi kampus. Gunakan adapter dan data uji sintetis sampai kontrak tersedia; demo harus jelas diberi label dan tidak boleh menjadi kelayakan produksi.

### 4.2 Mekanisme sinkronisasi yang direncanakan

- Sinkronisasi awal untuk membangun pemetaan mahasiswa, program studi, dan data akademik.
- Sinkronisasi berkala melalui pekerjaan antrean; interval ditentukan setelah batas API diketahui.
- Pembaruan saat pemeriksaan tindakan penting bila koneksi mendukung.
- Webhook opsional hanya jika terdokumentasi, dengan verifikasi keaslian dan pencegahan duplikasi.
- Upsert berdasarkan identifier eksternal yang stabil; NIM ditampilkan tetapi tidak diasumsikan unik lintas semua konteks.
- Simpan waktu data sumber, waktu sinkronisasi, hasil sinkronisasi, dan ringkasan kegagalan.
- Retry terbatas dengan jeda bertambah, pencatatan kegagalan, dan mekanisme proses ulang oleh admin.
- Sinkronisasi berulang tidak membuat mahasiswa atau catatan akademik ganda.
- Perubahan data SIAKAD tidak boleh menimpa judul, chat, nilai, dan riwayat tugas akhir SINTASI.

### 4.3 Status kelayakan

| Status              | Makna                                                       | Dampak pengajuan judul                 |
| ------------------- | ----------------------------------------------------------- | -------------------------------------- |
| Memenuhi            | Data cukup, masih valid, semua aturan wajib terpenuhi       | Dapat diajukan                         |
| Tidak memenuhi      | Ada persyaratan yang terbukti belum terpenuhi               | Ditolak dengan alasan spesifik         |
| Belum terverifikasi | Data kurang, pemetaan gagal, atau belum pernah disinkronkan | Ditahan sampai data dapat diverifikasi |
| Perlu pembaruan     | Data melampaui batas kesegaran yang ditentukan              | Ditahan sampai pembaruan berhasil      |

Contoh tampilan: IPK memenuhi; SKS memenuhi; kewajiban keuangan belum memenuhi; pengajuan judul belum tersedia. Angka minimum IPK/SKS tidak ditetapkan dalam dokumen ini.

Kelayakan diperiksa di server ketika pengajuan dikirim, bukan hanya saat halaman dibuka. Simpan snapshot hasil pemeriksaan, versi aturan, periode akademik, dan sumber datanya bersama pengajuan.

Jika SEVIMA sedang tidak dapat diakses, jangan mengubah status menjadi “tidak memenuhi” secara otomatis. Gunakan data valid yang masih memenuhi kebijakan kesegaran; jika tidak ada, tahan tindakan baru dan tampilkan alasan gangguan.

Data yang berubah setelah judul disetujui tidak otomatis membatalkan sejarah persetujuan. Kebijakan pemeriksaan ulang untuk seminar, sidang, dan yudisium harus ditetapkan kampus. Selama belum diputuskan, jangan mengunci seluruh riwayat dan chat mahasiswa karena perubahan persyaratan awal.

Tidak ada tombol admin untuk melewati syarat secara bebas pada versi awal. Pengecualian institusional hanya boleh dirancang setelah pihak pemberi kewenangan dan bukti persetujuannya ditentukan.

## 5. Alur bisnis utama

### 5.1 Akses awal dan judul

1. Mahasiswa masuk dan akunnya dipetakan ke data resmi.
2. Sistem menampilkan identitas serta checklist kelayakan dari hasil sinkronisasi.
3. Jika syarat gagal atau belum terverifikasi, pengajuan judul terkunci dengan alasan.
4. Jika memenuhi, mahasiswa mengisi 1–3 usulan judul berurutan sesuai minat (judul pertama wajib), masing-masing dengan ringkasan (jumlah maksimum diatur di `config/sintesa.php`).
5. Kaprodi memeriksa dan memberi keputusan: perlu perbaikan, ditolak, atau disetujui. Saat menyetujui, Kaprodi wajib memilih satu dari usulan judul; judul terpilih menjadi judul tugas akhir. Perbaikan dan penolakan berlaku untuk seluruh usulan.
6. Kaprodi menetapkan dua pembimbing.
7. Bimbingan diaktifkan ketika judul disetujui dan kedua penugasan pembimbing lengkap.

Pergantian pembimbing atau judul setelah persetujuan harus menyimpan alasan, pelaku, dan tanggal. Dokumen serta persetujuan lama tetap tercatat; dampaknya pada persetujuan aktif perlu aturan kampus.

### 5.2 Bimbingan berbentuk chat

Pengalaman pengguna menyerupai percakapan WhatsApp untuk pesan dan file, dengan pencatatan akademik tambahan:

- Daftar percakapan dan indikator pesan belum dibaca.
- Pesan teks, balasan pada pesan tertentu, waktu kirim, dan status pengiriman.
- Lampiran PDF/DOC/DOCX serta gambar sesuai kebijakan file yang ditentukan.
- Unggah draft dengan label tahap, bab atau topik, dan versi.
- Dosen memberikan tanggapan teks atau mengirim file beranotasi.
- Riwayat file dapat ditelusuri tanpa mencari satu per satu di chat.
- Tampilan detail tugas akhir memperlihatkan progres pembimbing 1 dan 2.
- Chat tersimpan lebih dahulu di server sebelum dianggap terkirim; koneksi realtime hanya memperbarui tampilan.
- Notifikasi dalam aplikasi untuk pesan, catatan, dan keputusan baru.
- Pengeditan atau penghapusan pesan yang sudah menjadi bukti akademik tidak boleh menghilangkan jejak audit.

Tombol formal terpisah dari pesan biasa:

- Minta perbaikan draft.
- Setujui draft tertentu.
- Setujui mengikuti seminar proposal.
- Setujui mengikuti sidang akhir.
- Setujui penyelesaian revisi pascasidang.

Pesan “ACC” dalam chat tidak otomatis membuka tahap berikutnya. Persetujuan formal mencatat dosen, tahap, versi dokumen, waktu, dan catatan.

Mahasiswa harus memperoleh persetujuan kedua pembimbing untuk tahap yang memerlukannya. Persetujuan tidak boleh dihitung dua kali dari dosen yang sama. Persetujuan tahap dikaitkan dengan dokumen rujukan yang jelas; dokumen yang berbeda tidak boleh tanpa sengaja digabung menjadi ACC lengkap. Aturan penggantian dokumen setelah ACC perlu dikonfirmasi.

Jumlah pesan tidak sama dengan jumlah bimbingan. Jika kampus menetapkan minimum pertemuan, sediakan catatan sesi bimbingan yang disahkan dosen dengan tanggal, topik, dan hasil.

Fitur opsional setelah inti stabil: indikator mengetik, tanda dibaca, pencarian isi chat, dan ruang bimbingan bersama.

### 5.3 Periode seminar proposal dan sidang akhir

Sekprodi mengelola periode/gelombang:

- Jenis kegiatan: seminar proposal atau sidang akhir.
- Prodi, jenjang, dan periode akademik.
- Tanggal buka/tutup pendaftaran dan rencana rentang pelaksanaan.
- Persyaratan berkas, kuota opsional, serta pengumuman.
- Status: draf, dibuka, ditutup, selesai, atau dibatalkan.

Saat pendaftaran ditutup, pengajuan baru tidak diterima. Berkas yang sudah masuk tetap dapat diverifikasi. Perpanjangan jadwal pendaftaran harus tercatat dan diberitahukan.

Mahasiswa mendaftar jika periode terbuka, tahap sebelumnya selesai, ACC kedua pembimbing lengkap, serta persyaratan kegiatan terpenuhi. Cegah pendaftaran ganda dalam kegiatan yang sama.

### 5.4 Seminar proposal S1

1. Mahasiswa menyelesaikan bimbingan proposal dan memperoleh ACC kedua pembimbing.
2. Mahasiswa mendaftar pada periode seminar yang dibuka Sekprodi.
3. Sekprodi memeriksa berkas; berkas kurang dikembalikan untuk diperbaiki.
4. Kaprodi menetapkan penguji 1 dan 2 seminar (menu Penetapan Penguji).
5. Sekprodi menyusun dan mempublikasikan jadwal; jadwal tidak bisa dibuat sebelum kedua penguji ditetapkan.
6. Seminar berlangsung; hasil dan catatan dicatat oleh pihak yang berwenang.
7. Jika ada revisi, mahasiswa memperbaiki dan mendapatkan persetujuan sesuai aturan seminar.
8. Mahasiswa melanjutkan pengerjaan dan bimbingan tugas akhir.

Detail rubrik, hasil, dan penandatangan revisi seminar masih menunggu aturan kampus. D3 melewati tahap seminar proposal sesuai kebutuhan yang telah disampaikan.

### 5.5 Sidang akhir

1. Mahasiswa menyelesaikan bimbingan dan memperoleh ACC kedua pembimbing.
2. S1 juga harus menyelesaikan tahapan seminar proposal yang diwajibkan.
3. Mahasiswa mendaftar pada periode sidang.
4. Sekprodi memverifikasi berkas.
5. Kaprodi menetapkan penguji 1 dan 2.
6. Sekprodi mengatur tanggal, waktu mulai/selesai, ruangan atau tautan pertemuan.
7. Sistem memeriksa bentrok semua dosen yang terlibat, mahasiswa, dan ruangan.
8. Sekprodi mempublikasikan jadwal; mahasiswa melihat kedua pembimbing dan kedua penguji.
9. Sidang dilaksanakan dan empat penilai mengisi komponen nilai serta catatan.
10. Hasil diselesaikan dan dipublikasikan oleh pihak yang kewenangannya dikonfirmasi.

Bobot nilai tidak diasumsikan sama rata. Rumus, skala, pembulatan, ambang hasil, dan otoritas finalisasi ditetapkan kampus. Versi rubrik dan bobot disimpan untuk setiap kegiatan.

Nilai berstatus draf, dikirim, dan difinalisasi. Hasil akhir tidak difinalisasi jika nilai wajib belum lengkap. Perubahan nilai setelah finalisasi memerlukan pembukaan kembali yang berwenang dan audit.

Dukung penjadwalan ulang dan pembatalan dengan alasan serta notifikasi. Sidang ulang dicatat sebagai percobaan baru, tanpa menimpa sidang sebelumnya; syaratnya perlu ketentuan kampus.

### 5.6 Revisi pascasidang

1. Mahasiswa melihat catatan pembimbing/penguji dan mengunggah dokumen revisi.
2. Mahasiswa dapat menyertakan daftar tanggapan atas setiap catatan.
3. Kedua pembimbing memeriksa revisi.
4. Jika masih kurang, mahasiswa memperbaiki dan mengirim versi baru.
5. Setelah kedua pembimbing menyetujui revisi yang berlaku, tahap revisi selesai.
6. Mahasiswa dapat melanjutkan pendaftaran yudisium jika syarat lainnya terpenuhi.

Penguji memberi catatan sidang. ACC penguji untuk penyelesaian revisi tidak diwajibkan tanpa aturan tambahan dari kampus.

### 5.7 Yudisium dan informasi kelulusan

1. Sekprodi menetapkan periode dan persyaratan yudisium.
2. Mahasiswa memastikan data diri untuk ijazah dan melengkapi berkas.
3. Sistem memakai data SEVIMA yang tersedia untuk data akademik/keuangan.
4. Sekprodi memverifikasi setiap dokumen, SKS, IPK, dan data pendukung.
5. Berkas yang kurang dikembalikan secara spesifik; berkas valid tidak perlu diunggah ulang.
6. Data yang lengkap masuk daftar siap penetapan yudisium.
7. Setelah keputusan resmi institusi tersedia, Sekprodi mencatat hasil, tanggal, nomor SK, dan dokumen pendukung.
8. Sekprodi mempublikasikan hasil; mahasiswa melihat status kelulusan.

Verifikasi lengkap tidak otomatis sama dengan lulus resmi. Predikat mengikuti rumus institusi; jangan mengasumsikan hanya berdasarkan IPK. Pendaftaran wisuda belum termasuk cakupan awal.

## 6. Persyaratan yudisium yang dapat dikonfigurasi

Daftar berikut adalah kandidat dari pengguna, bukan seluruhnya wajib untuk semua mahasiswa.

| Kelompok         | Kandidat dokumen/data                                                       | Cara pemenuhan                                           |
| ---------------- | --------------------------------------------------------------------------- | -------------------------------------------------------- |
| Identitas ijazah | KTP, KK, akta kelahiran atau ijazah SMA; nama, tempat/tanggal lahir         | Data sumber dan unggahan untuk pemeriksaan silang        |
| Bebas tanggungan | Bebas pustaka, laboratorium, dan keuangan                                   | Sinkronisasi bila tersedia atau bukti yang diverifikasi  |
| Tugas akhir      | Dokumen final bertanda tangan, bukti penyerahan hardcover, bukti repositori | Dokumen final, bukti serah, atau tautan terverifikasi    |
| Publikasi        | Bukti publikasi jurnal jika diwajibkan                                      | Unggahan atau tautan                                     |
| Akademik         | SKS, IPK, transkrip sementara                                               | SEVIMA sebagai sumber data utama; berkas bila diperlukan |
| Pendukung        | Sertifikat bahasa/TOEFL dan dokumen SKPI jika diwajibkan                    | Unggahan dengan verifikasi                               |
| Foto             | Pas foto sesuai ketentuan kampus                                            | Unggahan dan pemeriksaan                                 |

Setiap persyaratan memiliki lingkup prodi/jenjang/periode, wajib/opsional, sumber pemenuhan, format, ukuran maksimum, serta petunjuk. Hindari meminta ulang bukti yang sudah tersedia dan sah dari integrasi, kecuali memang diwajibkan kampus.

Perbedaan identitas untuk ijazah ditandai sebagai perlu klarifikasi. Mahasiswa tidak bebas mengganti identitas resmi hasil sinkronisasi; koreksi mengikuti pengelola sumber data.

## 7. Status dan aturan transisi

Jangan menggunakan satu kolom status mahasiswa untuk seluruh proses.

| Objek                   | Contoh status                                                              |
| ----------------------- | -------------------------------------------------------------------------- |
| Kelayakan               | memenuhi, tidak_memenuhi, belum_terverifikasi, perlu_pembaruan             |
| Pengajuan judul         | draf, diajukan, perlu_perbaikan, ditolak, disetujui                        |
| Pemeriksaan draft       | terkirim, diperiksa, perlu_perbaikan, disetujui                            |
| ACC per dosen dan tahap | menunggu, disetujui, dicabut                                               |
| Periode kegiatan        | draf, dibuka, ditutup, selesai, dibatalkan                                 |
| Pendaftaran             | draf, diajukan, perlu_perbaikan, terverifikasi, ditolak, dibatalkan        |
| Jadwal                  | draf, dipublikasikan, dijadwal_ulang, selesai, dibatalkan                  |
| Penilaian               | draf, dikirim, difinalisasi                                                |
| Revisi akhir            | belum_diajukan, diajukan, perlu_perbaikan, selesai                         |
| Berkas yudisium         | belum_ada, menunggu_verifikasi, valid, perlu_perbaikan                     |
| Pengajuan yudisium      | draf, diajukan, perlu_perbaikan, terverifikasi, siap_penetapan, ditetapkan |

Hasil akademik seperti lulus, lulus dengan revisi, atau perlu mengulang merupakan keputusan dengan ketentuan sendiri, bukan otomatis diturunkan dari status “sidang selesai”.

Setiap transisi penting memeriksa actor, kepemilikan/penugasan, status sebelumnya, persyaratan, dan dokumen rujukan. Gunakan transaksi untuk mencegah persetujuan/pendaftaran ganda ketika permintaan bersamaan.

## 8. Rancangan menu

| Pengguna      | Menu utama                                                                                                                                  |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Mahasiswa     | Dashboard progres; kelayakan SIAKAD; pengajuan judul; bimbingan; dokumen saya; seminar proposal; sidang akhir; revisi; yudisium; notifikasi |
| Dosen         | Dashboard tugas; mahasiswa bimbingan; percakapan; permintaan ACC; jadwal; penugasan penguji; nilai dan catatan                              |
| Sekprodi      | Dashboard prodi; periode kegiatan; pendaftaran; verifikasi berkas; kalender/jadwal; yudisium; hasil dan SK; laporan                         |
| Kaprodi       | Dashboard prodi; pengajuan judul; penetapan pembimbing; penetapan penguji; monitoring progres dan beban dosen                               |
| Administrator | Data Master: pengguna, peran, akses, menu, langkah, nomor urut, dokumen, program studi, periode akademik, mahasiswa, dosen; Sistem: sinkronisasi SEVIMA, log aktivitas; notifikasi |

Isi sidebar disimpan di tabel `menus` dan dapat diubah lewat Manajemen Menu (judul Indonesia/Inggris, route, ikon, izin, induk, urutan, status) tanpa deploy.

Halaman dashboard mahasiswa menunjukkan tahap saat ini, pekerjaan berikutnya, alasan terkunci, tenggat, dan status kedua pembimbing. Desain chat responsif untuk penggunaan melalui ponsel.

## 9. Rancangan arsitektur

- Backend: Laravel 13 sesuai stack pengguna; menangani otorisasi, aturan tahap, file, persetujuan, penilaian, dan integrasi.
- Frontend: React Starter Kit sesuai proyek yang dipasang. Periksa struktur aktual sebelum memilih pola routing/API atau menambah dependensi.
- Database relasional: MySQL.
- Role dan permission: Spatie Laravel Permission (tanpa teams). Lima role bawaan ditambah peran buatan administrator. Permission berpola `{aksi}-{fitur}` (`r-users`, `c-roles`, `u-menus`, `d-documents`) ditambah izin aksi TA (`decide-title-approvals`, `assign-supervisor-assignments`, `verify-registrations`); katalognya di `App\Enums\Feature`, kolom `permissions.feature`/`title` mengelompokkan izin per menu. Route memeriksa `can:` per aksi; Administrator lolos lewat `Gate::before` kecuali fitur pribadi. Pembimbing/penguji diperiksa melalui Policy berdasarkan data penugasan, bukan role Spatie.
- UI: komponen shadcn/ui dari React Starter Kit.
- Private file storage untuk dokumen akademik, identitas, dan lampiran chat.
- Queue dan scheduler untuk sinkronisasi, notifikasi, serta pekerjaan file.
- Realtime untuk pembaruan chat; pilihan layanan/package dan kompatibilitas harus diperiksa saat implementasi.
- Adapter SEVIMA terpisah dari layanan aturan bisnis agar kontrak API dapat berubah tanpa mengubah seluruh modul.
- Database adalah sumber pesan yang tersimpan; event realtime tidak menggantikan penyimpanan pesan.
- Semua credential integrasi berada di server, tidak dikirim ke React.

Pembagian domain yang disarankan:
Identity & Access; Academic Master; SEVIMA Integration; Eligibility; Thesis & Title; Supervision; Seminar & Defense; Assessment; Revision; Yudisium; Notifications & Audit.

## 10. Entitas awal untuk desain database

Nama tabel berikut usulan, belum merupakan skema final.

| Kelompok    | Entitas                                                                                                                            |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| Akses       | users, tabel bawaan Spatie (roles + label/description, permissions + feature/title, model_has_roles, role_has_permissions), user_program_scopes, menus |
| Akademik    | study_programs, academic_periods, students, lecturers                                                                              |
| Integrasi   | external_identity_mappings, sync_runs, academic_snapshots                                                                          |
| Persyaratan | requirement_rule_versions, eligibility_checks, eligibility_check_items                                                             |
| Tugas akhir | theses, title_submissions, title_submission_options, supervisor_assignments                                                        |
| Bimbingan   | conversations, conversation_participants, messages, message_receipts, supervision_sessions                                         |
| Dokumen     | documents, document_versions, message_attachments                                                                                  |
| Persetujuan | stage_approvals                                                                                                                    |
| Kegiatan    | activity_periods, activity_period_document_type, registrations, registration_documents, examiner_assignments, schedules, rooms    |
| Penilaian   | rubric_versions, rubric_components, assessments, assessment_items, examination_decisions                                           |
| Revisi      | revision_requests, revision_items, revision_submissions                                                                            |
| Yudisium    | yudisium_periods, yudisium_applications, requirement_submissions, verifications, graduation_decisions                              |
| Sistem      | notifications, audit_logs, workflows, workflow_steps, workflow_step_approvers, workflow_approvals, workflow_approval_logs, numbering_sequences, document_types |

Relasi penting:

- Tugas akhir memiliki pengajuan judul, penugasan dosen, dokumen berversi, dan riwayat tahap.
- Penugasan menyimpan posisi 1/2, waktu aktif, serta riwayat pergantian.
- Persetujuan menunjuk tugas akhir, tahap, dosen, penugasan, dan versi dokumen.
- Pendaftaran menunjuk mahasiswa/tugas akhir dan satu periode kegiatan.
- Nilai menunjuk satu kegiatan/percobaan, satu penilai yang ditugaskan, dan versi rubrik.
- Verifikasi menunjuk persyaratan serta versi berkas yang diperiksa.
- Keputusan kelulusan menunjuk pengajuan yudisium dan bukti penetapan resmi.
- Foreign key, unique constraint, dan validasi server menjaga konsistensi.

## 11. Keamanan dan keandalan

- Private download dengan otorisasi; URL file tidak terbuka permanen untuk publik.
- Validasi tipe, isi/MIME, ukuran file, dan nama berkas; file tidak dapat dieksekusi.
- Pemindaian malware bila infrastruktur tersedia; kebijakan file produksi harus ditentukan.
- Otorisasi channel realtime dan setiap percakapan mencegah mahasiswa membaca chat orang lain.
- Pisahkan status keuangan yang diperlukan dari detail transaksi yang tidak relevan.
- Rahasia dan isi dokumen sensitif tidak dicetak ke log.
- Audit perubahan nilai, penugasan, ACC, jadwal, verifikasi, dan keputusan kelulusan.
- Backup database dan dokumen beserta uji pemulihan sebelum produksi.
- Kebijakan retensi, arsip, dan akses alumni ditetapkan institusi.
- Pencabutan penugasan memutus akses lanjutan sesuai kebijakan, tanpa menghapus jejak pekerjaan dosen.
- Tanggal disimpan konsisten dan ditampilkan menggunakan zona waktu kampus, default Asia/Jakarta.

## 12. Tahapan implementasi dan hasil yang harus tersedia

### Status implementasi (per 24 November 2026)

| Fase | Status | Yang sudah tersedia |
| ---- | ------ | ------------------- |
| Fase 0 | Sebagian | Keputusan K12–K29 tercatat; kontrak resmi SEVIMA, aturan IPK/SKS kampus, dan rubrik masih menunggu kampus. |
| Fase 1 | Selesai (SEVIMA versi demo) | Login email/NIM/NIP dan wajib ganti password; peran, akses per fitur, menu dinamis; program studi, periode akademik, mahasiswa, dosen; sinkronisasi SEVIMA demo (60 mahasiswa, 15 dosen); aturan persyaratan berversi; pemeriksaan kelayakan dan kunci pengajuan judul; log aktivitas; bahasa Indonesia/Inggris. |
| Fase 2 | Selesai | Pengajuan 3 judul dan keputusan Kaprodi; penetapan pembimbing 1/2 dengan riwayat; chat per pembimbing (polling 5 detik); draft berversi; ACC formal kedua pembimbing per versi; notifikasi in-app; Dokumen Saya (mahasiswa); Permintaan ACC (dosen); Monitoring Progres tanpa isi chat untuk Kaprodi/Sekprodi (K14). |
| Fase 3 | Selesai | 3C: rubrik penilaian berversi (komponen + bobot total 100 + nilai minimal, per jenis dan per prodi/umum), penilaian oleh pembimbing (+ penguji untuk sidang akhir) dengan rubrik dikunci per jadwal, finalisasi hasil oleh Sekprodi (Lulus/Lulus dengan revisi/Tidak lulus) yang ditolak bila ada nilai belum masuk; nilai akhir = rata-rata total penilai (sementara, menunggu rumus kampus). 3B: penetapan penguji 1/2 oleh Kaprodi (bukan pembimbing, riwayat penggantian); jadwal oleh Sekprodi dengan penolakan bentrok ruangan/dosen/mahasiswa, publikasi + notifikasi; Jadwal Saya untuk dosen; jadwal tampil di halaman mahasiswa. 3A: Ruangan; Periode Seminar/Sidang per prodi (buka/tutup, kuota, berkas wajib dari Manajemen Dokumen); pendaftaran mahasiswa yang dijaga periode, ACC kedua pembimbing, kuota, dan satu pendaftaran aktif per jenis; verifikasi Sekprodi (verifikasi/minta perbaikan/tolak) dengan riwayat berkas. |
| Fase 4 | Selesai | Revisi pascasidang: tahap ACC "Revisi" muncul di chat hanya bila sidang akhir "Lulus dengan revisi"; selesai setelah kedua pembimbing ACC versi yang sama (K03), halaman Revisi untuk mahasiswa. Yudisium: periode jenis Yudisium di Periode Seminar/Sidang, pendaftaran terkunci sampai sidang akhir selesai (skenario 14), verifikasi Sekprodi, Pengelolaan Yudisium, SK Kelulusan bernomor otomatis (Nomor Urut modul `sk_yudisium`); mahasiswa lulus resmi hanya setelah SK dipublikasikan (skenario 15). |
| Fase 5 | Berjalan | Data demo lengkap (`DemoScenarioSeeder`): 6 mahasiswa S1 Manajemen di tiap tahap (judul menunggu, bimbingan, daftar seminar, sidang berjalan, revisi, menunggu SK), periode, ruangan, rubrik, nomor urut `sk_yudisium`. Pengujian otomatis (Pest) untuk setiap fitur. Berikutnya: UAT, uji hak akses/beban, dokumentasi penggunaan. |

Penyesuaian Pedoman Akademik dan SOP (25 November 2026):

- Label per jenjang: Tugas Akhir (D3) dan Skripsi (S1) (Pasal 72).
- Alur tegas: ACC dan pendaftaran sidang akhir terkunci sampai seminar proposal lulus.
- Syarat sidang akhir: seluruh SKS selesai dan IPK minimal 3,00, sebagai aturan persyaratan berversi tahap "Pendaftaran sidang akhir" yang diatur Sekprodi (Pasal 73, Pasal 11).
- Batas acuan beban dosen (bukan kunci): 10 ujian per dosen per semester aktif (`SINTESA_EXAMINER_QUOTA`, SOP-36) dan 10 bimbingan aktif per dosen (`SINTESA_SUPERVISOR_QUOTA`). Melewatinya memunculkan peringatan dan konfirmasi Kaprodi, lalu tercatat di Log Aktivitas; nilai 0 mematikan peringatan. Pembimbing/penguji boleh dari prodi mana pun (termasuk pimpinan STIE), dan posisi 1/2 melekat per mahasiswa; label Ketua Penguji (Pembimbing 1) dan Sekretaris Penguji (Pembimbing 2) pada sidang akhir (SOP-36).
- Jadwal seminar/sidang diumumkan paling lambat 3 hari sebelumnya (`SINTESA_SCHEDULE_NOTICE_DAYS`, SOP-35/37).
- Predikat kelulusan dicatat di SK dari IPK saat SK diterbitkan (Pasal 81).
- Masa bimbingan 2 semester + perpanjangan 2 bulan sejak judul disetujui, tampil di Monitoring; setelah lewat, Kaprodi dapat "Ganti judul" yang menutup tugas akhir lama beserta riwayatnya (Pasal 72).
- Nomor SK penetapan pembimbing dan penguji diambil otomatis dari Manajemen Nomor Urut (modul `sk_pembimbing`, `sk_penguji`); tanpa modul, penetapan tetap berjalan tanpa nomor.
- Data demo: jenis dokumen "Artikel Jurnal" menjadi berkas wajib yudisium (Pasal 72.2.d); prodi lain mengaturnya lewat Manajemen Dokumen dan Periode.
- SK Kelulusan diterbitkan, dipublikasikan, dan ditarik oleh Kaprodi (Pasal 79, sementara mewakili Ketua); Sekprodi tetap dapat melihat daftar SK. Izin peran yang sudah ada dipindahkan lewat migration.
- Syarat kelulusan (Pasal 80): aturan persyaratan tahap "Pendaftaran yudisium" (IPK minimal 2,75, tanpa nilai E, nilai D maksimal 1) mengunci pendaftaran yudisium. Jumlah nilai D/E saat ini hanya dari SEVIMA demo; tanpa data dari SEVIMA asli statusnya "Belum terverifikasi".
- Penilaian tidak diinput dua kali: penguji dan pembimbing menilai di kertas, nilai diinput sekali di SIAKAD Cloud/SEVIMA. Sekprodi hanya mencatat hasil dari berita acara (Lulus/Lulus dengan revisi/Tidak lulus, nilai akhir opsional, scan berita acara opsional) setelah kegiatan dimulai. Menu Penilaian (dosen) dan Rubrik Penilaian dimatikan secara bawaan dan dapat dinyalakan lagi di Manajemen Menu.
- Menunggu konfirmasi kampus: field resmi jumlah nilai D/E di SEVIMA; apakah SK perlu peran Ketua STIE tersendiri.

Modul administrator tambahan yang sudah tersedia: Manajemen Pengguna (termasuk hapus massal), Peran (tambah/ubah/hapus, form izin per fitur), Akses (CRUD izin), Menu, Langkah (alur persetujuan any/all), Nomor Urut (format `{prefix}/{year}/{roman_month}/{seq}` dengan reset tahunan/bulanan), Dokumen (jenis dokumen), dan Notifikasi.

Langkah berikutnya yang disarankan: Fase 5 — UAT bersama pengguna, uji hak akses/integrasi/beban, dokumentasi penggunaan, dan konfirmasi aturan kampus yang masih terbuka (bagian 14). Fase 3 mencakup: penetapan penguji, jadwal dengan pemeriksaan bentrok ruangan/dosen, penilaian.

### Fase 0 — Pemastian kebutuhan dan kontrak integrasi

- Daftar aturan per jenjang/prodi/tahap.
- Dokumentasi dan contoh respons resmi SEVIMA.
- Keputusan autentikasi, sumber dosen, dan pemetaan identitas.
- Rubrik serta otoritas penetapan hasil.
- Hasil: PRD, matriks akses, diagram alur, kontrak adapter, dan daftar aturan yang belum disepakati.

### Fase 1 — Fondasi dan kelayakan

- Akun, lima role, lingkup prodi, master data.
- Adapter SEVIMA, sinkronisasi, snapshot, status kesegaran.
- Dashboard kelayakan dan penjagaan pengajuan judul.
- Hasil: data sumber dapat ditelusuri dan mahasiswa tidak memenuhi syarat tidak dapat mengajukan melalui UI maupun request langsung.

### Fase 2 — Judul dan bimbingan

- Pengajuan/keputusan judul oleh Kaprodi.
- Penetapan dua pembimbing.
- Chat teks/file, versi draft, dan ACC formal kedua pembimbing.
- Hasil: satu proses bimbingan dapat diselesaikan dari pengajuan sampai siap mengikuti kegiatan.

### Fase 3 — Seminar dan sidang

- Periode kegiatan oleh Sekprodi, pendaftaran, verifikasi.
- Penugasan, jadwal, pemeriksaan bentrok, notifikasi.
- Nilai, rubrik, catatan, hasil, dan skenario ulang.
- Hasil: alur D3 dan S1 dapat dijalankan sesuai perbedaannya.

### Fase 4 — Revisi dan yudisium

- Revisi dengan ACC kedua pembimbing.
- Persyaratan yudisium dinamis dan pemanfaatan data SEVIMA.
- Verifikasi Sekprodi, SK/keputusan, publikasi hasil.
- Hasil: mahasiswa dapat menuntaskan alur hingga informasi kelulusan resmi.

### Fase 5 — Validasi dan rilis

- UAT bersama mahasiswa, dosen, Sekprodi, Kaprodi, dan administrator.
- Uji hak akses, ketahanan integrasi, upload, penjadwalan, dan nilai.
- Uji backup/pemulihan, dokumentasi penggunaan, dan penyiapan operasional.
- Hasil: berita acara UAT dan daftar perbaikan diselesaikan sebelum digunakan untuk keputusan akademik nyata.

## 13. Skenario penerimaan utama

1. Mahasiswa tidak memenuhi syarat keuangan/IPK dari sumber resmi tidak dapat mengajukan judul, termasuk lewat request langsung.
2. Data sumber belum lengkap atau SEVIMA gagal tidak menghasilkan klaim palsu bahwa mahasiswa tidak memenuhi syarat.
3. Sinkronisasi berulang tidak menduplikasi mahasiswa dan tidak mengubah dokumen bimbingan.
4. Kaprodi hanya memutus judul dan menugaskan dosen dalam lingkup prodi yang berwenang.
5. Satu ACC pembimbing belum cukup untuk membuka pendaftaran yang mensyaratkan dua ACC.
6. Dua ACC pada versi draft berbeda tidak tanpa sengaja dihitung sebagai persetujuan dokumen yang sama.
7. Pesan dan lampiran terkirim, tersimpan, dan dapat dibaca setelah halaman dimuat ulang.
8. Pengguna tanpa penugasan tidak dapat membuka percakapan, file, atau nilai mahasiswa lain.
9. Pendaftaran tertutup tidak menerima pengajuan baru meskipun halaman lama masih terbuka.
10. Dosen/ruangan tidak dapat dijadwalkan pada dua kegiatan yang waktunya tumpang tindih.
11. Sidang akhir dengan satu nilai wajib belum dikirim tidak dapat difinalisasi.
12. Berkas yang diminta diperbaiki dapat diganti tanpa menghilangkan riwayat dan berkas lain yang valid.
13. Mahasiswa D3 dapat mengikuti alur tanpa seminar proposal; S1 harus menuntaskan tahap proposal.
14. Revisi belum disetujui kedua pembimbing tidak dapat membuka yudisium.
15. Berkas yudisium terverifikasi belum menampilkan mahasiswa sebagai lulus resmi sebelum keputusan dicatat dan dipublikasikan.
16. Perubahan jadwal, nilai, penugasan, dan persetujuan mencatat pelaku, waktu, dan alasan.
17. Dua permintaan bersamaan tidak membuat pendaftaran, ACC, atau nilai ganda.
18. Hasil periode lama tetap menggunakan versi aturan/rubrik yang berlaku saat itu.

## 14. Keputusan yang masih perlu dikonfirmasi

| Pertanyaan                                                               | Dampak                                                    |
| ------------------------------------------------------------------------ | --------------------------------------------------------- |
| Apa dokumentasi dan akses integrasi resmi SEVIMA milik kampus?           | Menentukan kontrak API dan data yang benar-benar tersedia |
| Berapa syarat IPK, SKS, status aktif, dan indikator keuangan per tahap?  | Menentukan pemeriksaan kelayakan                          |
| Berapa usia data maksimum yang boleh dipakai dan frekuensi sinkronisasi? | Menentukan perilaku saat koneksi bermasalah               |
| Apakah kelayakan awal diperiksa ulang pada tahap berikutnya?             | Menentukan pembatasan setelah judul disetujui             |
| Adakah minimum sesi bimbingan dan siapa yang mengesahkannya?             | Menentukan pencatatan sesi                                |
| Siapa menetapkan penilai seminar dan bagaimana rubriknya?                | Menentukan alur proposal S1                            |
| Siapa memfinalisasi dan mempublikasikan hasil sidang?                    | Menentukan kewenangan penilaian                           |
| Bagaimana rumus nilai, ambang kelulusan, predikat, dan sidang ulang?     | Menentukan perhitungan dan cabang alur                    |
| Bagaimana kebijakan dokumen baru setelah ACC dan pergantian pembimbing?  | Menentukan validitas persetujuan                          |
| Dokumen yudisium mana yang wajib per jenjang/prodi?                      | Menentukan checklist resmi                                |
| Apa format SK dan data kelulusan yang perlu dipublikasikan?              | Menentukan keluaran administrasi                          |
| Apakah login lokal atau SSO resmi tersedia?                              | Menentukan autentikasi                                    |
| Hosting, ukuran file, retensi, dan jumlah pengguna?                      | Menentukan kapasitas dan operasional                      |
| Apakah chat perlu realtime (package websocket) atau cukup polling?       | Menentukan dependensi baru dan kebutuhan server           |

## 15. Di luar cakupan versi awal

- Implementasi SIAKAD, pembayaran, atau buku besar keuangan baru.
- Penulisan balik ke SEVIMA tanpa kontrak yang disepakati.
- WhatsApp gateway, video call, atau tanda tangan elektronik tersertifikasi.
- Pemeriksaan plagiarisme dan AI penilai/pemberi keputusan akademik.
- Pengelolaan wisuda lengkap.
- Role keuangan, perpustakaan, atau pengelola akademik terpisah.
- Asumsi bahwa seluruh berkas umum otomatis wajib pada kampus ini.

## 16. Panduan untuk pelaksana pengembangan

1. Baca dokumen ini sebagai dasar kebutuhan, bukan izin mengarang aturan yang belum ditentukan.
2. Periksa proyek Laravel/React yang benar-benar tersedia sebelum mengubah struktur atau menambahkan package.
3. Implementasikan satu alur lengkap per fase dan validasi dengan kriteria penerimaan terkait.
4. Jadikan aturan akademik konfigurasi berversi, bukan angka tersebar di kode.
5. Pisahkan adapter SEVIMA dari pemeriksaan kelayakan dan antarmuka pengguna.
6. Jangan memakai data simulasi untuk keputusan produksi.
7. Pertahankan batas lima role, penugasan dosen per mahasiswa, dan kewajiban ACC kedua pembimbing.
8. Jangan membangun modul di luar cakupan sebelum kebutuhan intinya selesai.
