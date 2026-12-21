import type progress from '@/lang/en/progress';

const id: typeof progress = {
    supervisorPosition: 'Pembimbing :position',
    approvalRequests: {
        title: 'Permintaan ACC',
        description:
            'Draft terbaru setiap dokumen mahasiswa bimbingan yang belum Anda periksa. Buka chat untuk menyetujui atau meminta revisi.',
        searchPlaceholder: 'Cari mahasiswa, NIM, file, atau topik',
        empty: 'Tidak ada draft yang menunggu pemeriksaan Anda.',
        notLinked:
            'Akun Anda belum terhubung ke data dosen. Hubungi administrator.',
        columns: {
            student: 'Mahasiswa',
            draft: 'Draft',
            uploadedAt: 'Diunggah',
            role: 'Peran Anda',
        },
        review: 'Periksa',
    },
    documents: {
        title: 'Dokumen Saya',
        description:
            'Semua draft yang Anda kirim di bimbingan, terbaru di atas, beserta hasil pemeriksaan tiap pembimbing. Draft disimpan sebagai riwayat.',
        searchPlaceholder: 'Cari file atau topik',
        empty: 'Anda belum mengirim draft.',
        noThesis:
            'Dokumen Anda muncul di sini setelah judul disetujui dan Anda mengirim draft di bimbingan.',
        columns: {
            draft: 'Draft',
            file: 'File',
            uploadedAt: 'Diunggah',
            reviews: 'Pemeriksaan',
        },
        download: 'Unduh',
    },
    monitoring: {
        title: 'Monitoring Progres',
        description:
            'Aktivitas bimbingan tiap mahasiswa di prodi Anda: aktivitas chat terakhir, draft yang menunggu diperiksa, dan ACC formal. Isi chat tidak ditampilkan.',
        searchPlaceholder: 'Cari mahasiswa, NIM, atau judul',
        empty: 'Belum ada mahasiswa bimbingan.',
        columns: {
            student: 'Mahasiswa',
            title: 'Judul',
            supervisors: 'Pembimbing',
            approvals: 'ACC',
            period: 'Masa bimbingan',
        },
        period: {
            on_track: 'Sesuai waktu',
            extension: 'Masa perpanjangan',
            overdue: 'Lewat batas',
            until: 'Sampai :date',
            extensionUntil: 'Perpanjangan sampai :date',
        },
        titleChange: {
            open: 'Ganti judul',
            title: 'Ganti judul: :name',
            description:
                'Masa bimbingan 2 semester dan perpanjangan 2 bulan sudah habis (Pedoman Akademik Pasal 72). Tugas akhir ini ditutup, penugasan pembimbing dan penguji diakhiri, dan riwayatnya tetap tersimpan. Mahasiswa lalu mengajukan judul baru dan pembimbing ditetapkan ulang.',
            reason: 'Alasan',
            reasonPlaceholder:
                'Contoh: masa bimbingan dan perpanjangan habis tanpa sidang.',
            submit: 'Tutup dan minta judul baru',
        },
        lastActivity: 'Chat terakhir: :time',
        noActivity: 'Belum ada chat',
        pendingReviews: ':count draft belum diperiksa',
        noPendingReviews: 'Tidak ada yang perlu diperiksa',
        approvedCount: ':count/2',
        noSupervisors: 'Belum ditetapkan',
    },
};

export default id;
