import type dashboard from '@/lang/en/dashboard';

const id: typeof dashboard = {
    greeting: {
        morning: 'Selamat pagi, :name',
        afternoon: 'Selamat siang, :name',
        evening: 'Selamat sore, :name',
        night: 'Selamat malam, :name',
    },
    description:
        'Aksi cepat untuk semua yang bisa Anda kerjakan, dan hal yang perlu perhatian sekarang.',
    quickActions: 'Aksi cepat',
    noActions: 'Belum ada menu yang tersedia untuk akun Anda.',
    eligibilityTitle: 'Kelayakan pengajuan judul',
    eligibilityDetails: 'Lihat rincian',
    eligibilityHide: 'Sembunyikan rincian',
    cards: {
        titlesPending: 'Judul menunggu keputusan',
        withoutSupervisors: 'Judul disetujui tanpa pembimbing',
        withoutExaminers: 'Seminar/sidang tanpa penguji',
        overdueSupervision: 'Masa bimbingan lewat batas',
        decreesUnpublished: 'SK kelulusan belum dipublikasikan',
        registrationsPending: 'Pendaftaran perlu diverifikasi',
        unscheduled: 'Terverifikasi, belum dijadwalkan',
        schedulesUnpublished: 'Jadwal belum dipublikasikan',
        resultsPending: 'Hasil perlu dicatat',
        awaitingDecree: 'Yudisium menunggu SK',
        supervisedStudents: 'Mahasiswa bimbingan',
        draftsToReview: 'Draft perlu diperiksa',
        unreadMessages: 'Pesan belum dibaca',
        upcomingSchedules: 'Seminar/sidang 7 hari ke depan',
        stage: 'Tahap sekarang',
        supervisionDeadline: 'Masa bimbingan sampai',
    },
    stages: {
        no_title: 'Ajukan judul',
        title_pending: 'Judul sedang diperiksa',
        supervision: 'Bimbingan',
        final_defense: 'Menuju sidang akhir',
        revision: 'Revisi pascasidang',
        yudisium: 'Yudisium',
        graduated: 'Lulus',
    },
};

export default id;
