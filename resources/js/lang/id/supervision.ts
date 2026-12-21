import type supervision from '@/lang/en/supervision';

const id: typeof supervision = {
    title: {
        student: 'Bimbingan',
        lecturer: 'Percakapan',
    },
    description: {
        student:
            'Chat terpisah dengan pembimbing 1 dan pembimbing 2, kirim draft, dan pantau ACC.',
        lecturer: 'Chat bimbingan dengan mahasiswa yang sedang Anda bimbing.',
    },
    noThesis:
        'Bimbingan dibuka setelah judul disetujui dan pembimbing ditetapkan.',
    noConversations: 'Belum ada percakapan bimbingan.',
    selectConversation: 'Pilih percakapan.',
    ended: 'Pembimbing sebelumnya · hanya baca',
    readOnly:
        'Pembimbing ini sudah diganti. Riwayat masih bisa dibaca, tetapi pesan baru tidak dapat dikirim.',
    chat: {
        placeholder: 'Tulis pesan…',
        send: 'Kirim',
        attach: 'Lampirkan berkas',
        reply: 'Balas',
        deleteMessage: 'Hapus pesan',
        thisMessage: 'pesan ini',
        deleteWithAttachment: 'File lampirannya ikut terhapus.',
        replyingTo: 'Membalas :name',
        cancelReply: 'Batalkan balasan',
        empty: 'Belum ada pesan. Mulai percakapan.',
        you: 'Anda',
        attachmentHint: ':types, maks :size MB',
        formalNote:
            'Mengetik "ACC" di chat tidak menyetujui apa pun; pembimbing memakai tombol ACC formal.',
    },
    format: {
        bold: 'Tebal',
        italic: 'Miring',
        strike: 'Coret',
        code: 'Kode',
        bullet: 'Daftar poin',
        numbered: 'Daftar bernomor',
        hint: '*tebal* _miring_ ~coret~ `kode`',
    },
    events: {
        draft: 'Mengunggah draft',
        review: {
            approved: 'Draft disetujui',
            revision_requested: 'Diminta perbaikan',
        },
        approval: 'Memberi ACC :stage',
    },
    stages: {
        proposal: 'Proposal',
        thesis: 'Naskah lengkap',
        revision: 'Revisi',
    },
    approvalStages: {
        proposal_seminar: 'Seminar proposal',
        final_defense: 'Sidang akhir',
        revision: 'Revisi',
    },
    draft: {
        presentation: 'Slide presentasi (PPT)',
        delete: 'Hapus draft',
        deleteDetails:
            'Draft ini ditarik dari chat dan Dokumen Saya, filenya ikut terhapus. Nomor versi draft lain tidak berubah.',
        upload: 'Kirim draft',
        dialogTitle: 'Kirim draft',
        dialogDescription:
            'Draft dapat dilihat kedua pembimbing. Mengunggah tahap dan topik yang sama akan membuat versi baru.',
        stage: 'Tahap',
        topic: 'Bab atau topik',
        topicPlaceholder: 'Contoh: Bab 2 – Tinjauan Pustaka',
        file: 'Berkas draft',
        notes: 'Catatan untuk pembimbing',
        submit: 'Kirim draft',
        label: ':stage · :topic · v:version',
        download: 'Unduh',
        notReviewed: 'Belum diperiksa',
        reviewStatus: {
            approved: 'Disetujui',
            revision_requested: 'Perlu perbaikan',
        },
    },
    review: {
        approve: 'Setujui draft',
        requestRevision: 'Minta perbaikan',
        dialogTitle: 'Periksa :draft',
        notes: 'Catatan untuk mahasiswa',
        notesPlaceholder: 'Wajib diisi saat meminta perbaikan',
        submit: 'Simpan pemeriksaan',
    },
    approval: {
        button: 'Beri ACC',
        dialogTitle: 'ACC tahap formal',
        dialogDescription:
            'Tahap lengkap hanya jika kedua pembimbing meng-ACC versi draft yang sama. ACC baru menggantikan ACC Anda sebelumnya untuk tahap yang sama.',
        stage: 'Tahap',
        draft: 'Versi draft yang di-ACC',
        selectDraft: 'Pilih versi draft',
        notes: 'Catatan',
        submit: 'Beri ACC',
        noDrafts: 'Belum ada draft yang bisa di-ACC.',
    },
    panel: {
        show: 'Tampilkan status ACC dan riwayat draft',
        hide: 'Sembunyikan status ACC dan riwayat draft',
        approvalsTitle: 'Status ACC',
        complete: 'Lengkap',
        incomplete: 'Belum lengkap',
        differentVersions: 'Kedua ACC merujuk versi draft yang berbeda.',
        approved: 'ACC',
        pending: 'Belum ACC',
        draftsTitle: 'Riwayat draft',
        noDrafts: 'Belum ada draft yang diunggah.',
        supervisor: 'Pembimbing :position',
        locked: 'Terkunci',
        lockedReason: {
            final_defense:
                'ACC sidang akhir terbuka setelah seminar proposal dinyatakan lulus.',
        },
    },
};

export default id;
