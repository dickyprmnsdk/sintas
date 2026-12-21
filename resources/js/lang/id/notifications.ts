import type notifications from '@/lang/en/notifications';

const id: typeof notifications = {
    title: 'Notifikasi',
    description: 'Kabar terbaru tentang judul, pembimbing, dan aktivitas lain.',
    searchPlaceholder: 'Ketik untuk mencari lalu enter',
    empty: 'Belum ada notifikasi.',
    markAllRead: 'Tandai semua terbaca',
    newCount: ':count baru',
    allRead: 'Semua notifikasi sudah dibaca.',
    viewAll: 'Lihat semua notifikasi',
    unread: 'Baru',
    itemLabel: 'notifikasi',
    columns: {
        message: 'Pesan',
        time: 'Waktu',
    },
    messages: {
        titleSubmitted: ':student mengajukan usulan judul untuk diperiksa.',
        titleDecided: {
            approved: 'Judul Anda disetujui: :title',
            revision_requested:
                'Kaprodi meminta Anda memperbaiki usulan judul.',
            rejected: 'Usulan judul Anda ditolak.',
        },
        titleChangeRequired:
            'Masa bimbingan habis. Kaprodi meminta Anda mengajukan judul baru untuk menggantikan ":title".',
        supervisorAssigned:
            ':lecturer sekarang menjadi pembimbing :position Anda.',
        registrationSubmitted: ':student mendaftar :period.',
        registrationDecided: {
            verified: 'Pendaftaran Anda untuk :period sudah diverifikasi.',
            revision_requested:
                'Mohon perbaiki pendaftaran Anda untuk :period.',
            rejected: 'Pendaftaran Anda untuk :period ditolak.',
        },
        examinationFinalized: {
            passed: 'Hasil Anda sudah keluar: lulus.',
            passed_with_revision:
                'Hasil Anda sudah keluar: lulus dengan revisi.',
            failed: 'Hasil Anda sudah keluar: tidak lulus.',
        },
        graduationPublished: 'Selamat! Anda dinyatakan lulus (SK :decree).',
        revisionCompleted:
            'Kedua pembimbing sudah meng-ACC revisi Anda. Pendaftaran yudisium terbuka untuk Anda.',
        examinerAssigned:
            'Anda menjadi penguji :position sidang akhir untuk :student.',
        seminarExaminerAssigned:
            'Anda menjadi penguji :position seminar proposal untuk :student.',
        schedulePublished: 'Jadwal ditetapkan: :student pada :date di :place.',
        assessmentsComplete:
            'Semua dosen penguji sudah mengisi nilai :student. Silakan nyatakan hasilnya.',
        scheduleChanged: 'Jadwal berubah: :student pada :date di :place.',
        supervisionAssigned:
            'Anda sekarang menjadi pembimbing :position untuk :student.',
    },
};

export default id;
