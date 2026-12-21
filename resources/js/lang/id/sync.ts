import type sync from '@/lang/en/sync';

const id: typeof sync = {
    title: 'Sinkronisasi SIAKAD Cloud',
    description:
        'Salin data prodi, dosen, mahasiswa, dan akademik dari SIAKAD Cloud (by SEVIMA). Judul, chat, dan riwayat tugas akhir tidak pernah ditimpa.',
    syncNow: 'Sinkronkan sekarang',
    inProgress:
        'Sinkronisasi sedang berjalan. Halaman ini diperbarui otomatis.',
    empty: 'Belum pernah ada sinkronisasi.',
    system: 'Sistem',
    columns: {
        startedAt: 'Waktu',
        status: 'Status',
        triggeredBy: 'Dijalankan oleh',
        summary: 'Ringkasan',
        failures: 'Gagal',
    },
    status: {
        queued: 'Menunggu',
        running: 'Berjalan',
        succeeded: 'Berhasil',
        partially_failed: 'Sebagian gagal',
        failed: 'Gagal',
    },
    summary: ':students mahasiswa, :lecturers dosen, :accounts akun baru',
    viewDetails: 'Detail',
    detailsTitle: 'Detail sinkronisasi #:id',
    duration: 'Durasi: :seconds detik',
    stats: {
        study_programs: 'Program studi',
        lecturers: 'Dosen',
        students: 'Mahasiswa',
        accounts: 'Akun',
        academic_snapshots: 'Data akademik',
        created: 'baru',
        updated: 'diperbarui',
        linked: 'ditautkan',
        unchanged: 'tidak berubah',
    },
    noFailures: 'Tidak ada data yang gagal.',
    errorMessage: 'Kesalahan',
    failures: {
        unknownStudyProgram: ':record: kode prodi :code tidak ditemukan.',
        unknownStudent:
            'Data akademik :record tidak cocok dengan mahasiswa mana pun.',
        missingEmail: ':record: tidak ada email sehingga akun tidak dibuat.',
        emailTaken: ':record: email :email sudah dipakai akun lain.',
        accountAlreadyLinked:
            ':record: akun dengan username ini sudah tertaut ke orang lain.',
        recordError: ':record: :error',
    },
};

export default id;
