import type thesis from '@/lang/en/thesis';

const id: typeof thesis = {
    status: {
        submitted: 'Menunggu keputusan',
        revision_requested: 'Perlu perbaikan',
        rejected: 'Ditolak',
        approved: 'Disetujui',
    },
    supervisorPosition: 'Pembimbing :position',
    submission: {
        formTitle: 'Ajukan judul :work',
        resubmitTitle: 'Ajukan judul perbaikan',
        formDescription:
            'Ajukan sampai :count judul berbeda, urutkan dari yang paling diminati. Judul pertama wajib, sisanya opsional. Kelayakan Anda dicek ulang saat dikirim, lalu Kaprodi memilih salah satunya.',
        optional: 'opsional',
        option: 'Usulan judul :position',
        title: 'Judul',
        titlePlaceholder: 'Minimal 10 karakter',
        summary: 'Ringkasan',
        summaryPlaceholder:
            'Latar belakang, rumusan masalah, dan rencana metode (minimal 50 karakter)',
        submit: 'Kirim usulan judul',
        pendingTitle: 'Usulan judul Anda sedang diperiksa',
        pendingDescription:
            'Anda dapat mengajukan lagi jika Kaprodi meminta perbaikan atau menolak judul.',
        approvedTitle: 'Judul Anda telah disetujui',
        approvedOn: 'Disetujui pada :date',
        period: {
            on_track:
                'Masa bimbingan sampai :deadline, dengan perpanjangan sampai :extension (Pedoman Akademik Pasal 72).',
            extension:
                'Masa bimbingan sudah lewat; Anda dalam masa perpanjangan sampai :extension. Segera selesaikan sidang akhir.',
            overdue:
                'Masa bimbingan dan perpanjangan sudah habis sejak :extension. Kaprodi dapat meminta Anda mengganti judul.',
        },
        closedTitle: 'Tugas akhir sebelumnya ditutup',
        closedDescription:
            'Judul ":title" ditutup pada :date karena masa bimbingan dan perpanjangannya habis. Silakan ajukan judul baru.',
        closedReason: 'Alasan dari Kaprodi: :reason',
        supervisorsTitle: 'Pembimbing',
        noSupervisors:
            'Pembimbing belum ditetapkan. Kaprodi akan menetapkannya.',
        historyTitle: 'Riwayat pengajuan',
        submittedOn: 'Diajukan :date',
        decisionNotes: 'Catatan Kaprodi',
        chosen: 'Terpilih',
    },
    review: {
        title: 'Persetujuan Judul',
        description:
            'Periksa judul dari mahasiswa di prodi yang Anda pimpin. Catatan wajib diisi saat meminta perbaikan atau menolak.',
        empty: 'Tidak ada pengajuan judul dengan status ini.',
        searchPlaceholder: 'Cari judul, NIM, atau nama',
        columns: {
            student: 'Mahasiswa',
            title: 'Usulan judul',
            submittedAt: 'Diajukan',
            status: 'Status',
        },
        review: 'Periksa',
        view: 'Lihat',
        dialogTitle: 'Periksa pengajuan judul',
        eligibilityAtSubmission: 'Kelayakan saat diajukan',
        previousSubmissions: 'Pengajuan sebelumnya',
        proposedTitles: 'Usulan judul',
        chooseTitle: 'Pilih judul yang disetujui',
        chosenTitle: 'Judul terpilih',
        decision: 'Keputusan',
        decisions: {
            approved: 'Setujui',
            revision_requested: 'Minta perbaikan',
            rejected: 'Tolak',
        },
        notes: 'Catatan untuk mahasiswa',
        notesPlaceholder: 'Wajib diisi saat meminta perbaikan atau menolak',
        submitDecision: 'Simpan keputusan',
        decidedBy: 'Diputuskan oleh :name pada :date',
    },
    supervisors: {
        title: 'Penetapan Pembimbing',
        description:
            'Tetapkan pembimbing 1 dan 2 untuk judul yang disetujui. Penggantian pembimbing tetap menyimpan penugasan sebelumnya.',
        empty: 'Belum ada judul yang disetujui.',
        searchPlaceholder: 'Cari judul, NIM, atau nama',
        columns: {
            student: 'Mahasiswa',
            title: 'Judul',
            supervisor1: 'Pembimbing 1',
            supervisor2: 'Pembimbing 2',
        },
        notAssigned: 'Belum ditetapkan',
        assign: 'Tetapkan',
        change: 'Ganti',
        dialogTitle: 'Pembimbing untuk :name',
        selectLecturer: 'Pilih dosen',
        activeCount: ':count aktif',
        quotaCount: ':count/:max aktif',
        full: 'batas acuan tercapai',
        quotaHint:
            'Batas acuan: :max bimbingan aktif per dosen. Dosen yang melewatinya tetap bisa dipilih dengan konfirmasi.',
        reason: 'Alasan penggantian',
        reasonPlaceholder:
            'Wajib diisi jika mengganti pembimbing yang sudah ada',
        history: 'Pembimbing sebelumnya',
        historyItem: 'Pembimbing :position: :name (sampai :date) — :reason',
    },
    lecturer: {
        title: 'Mahasiswa Bimbingan',
        description:
            'Mahasiswa yang sedang Anda bimbing. Chat bimbingan akan tersedia di sini berikutnya.',
        empty: 'Anda belum membimbing mahasiswa.',
        notLinked:
            'Akun Anda belum tertaut ke data dosen. Silakan hubungi administrator.',
        searchPlaceholder: 'Cari judul, NIM, atau nama',
        columns: {
            student: 'Mahasiswa',
            title: 'Judul',
            role: 'Peran Anda',
            coSupervisor: 'Pembimbing lain',
            assignedAt: 'Ditetapkan',
        },
    },
};

export default id;
