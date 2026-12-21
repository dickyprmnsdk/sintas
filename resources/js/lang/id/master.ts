import type master from '@/lang/en/master';

const id: typeof master = {
    status: {
        active: 'Aktif',
        inactive: 'Nonaktif',
    },
    documents: {
        title: 'Manajemen Dokumen',
        description:
            'Jenis dokumen yang diserahkan mahasiswa, misalnya transkrip nilai atau bebas pustaka.',
        searchPlaceholder: 'Ketik untuk mencari lalu enter',
        empty: 'Belum ada jenis dokumen.',
        itemLabel: 'jenis dokumen',
        columns: {
            name: 'Nama',
            description: 'Deskripsi',
            status: 'Status',
        },
        createTitle: 'Tambah jenis dokumen',
        editTitle: 'Ubah jenis dokumen',
        formDescription:
            'Jenis dokumen nonaktif tidak muncul di formulir baru.',
        fields: {
            name: 'Nama',
            namePlaceholder: 'Contoh: Transkrip Nilai',
            description: 'Deskripsi',
            status: 'Status',
        },
        deleteTitle: 'Hapus jenis dokumen :name?',
        deleteDescription: 'Tindakan ini tidak bisa dibatalkan.',
    },
    workflows: {
        title: 'Manajemen Langkah',
        description:
            'Alur persetujuan berjenjang. Setiap langkah butuh salah satu penyetuju ("any") atau semua penyetuju ("all") sebelum lanjut.',
        searchPlaceholder: 'Ketik untuk mencari lalu enter',
        empty: 'Belum ada alur.',
        itemLabel: 'alur',
        columns: {
            name: 'Nama',
            subject: 'Berlaku Untuk',
            steps: 'Langkah',
            status: 'Status',
        },
        stepsCount: ':count langkah',
        subjects: {
            'title-submission': 'Pengajuan judul',
        },
        approvalTypes: {
            any: 'Salah satu penyetuju',
            all: 'Semua penyetuju',
        },
        createTitle: 'Tambah alur',
        editTitle: 'Ubah alur: :name',
        breadcrumbCreate: 'Tambah Baru',
        breadcrumbEdit: 'Ubah',
        inUse: 'Alur ini sudah dipakai: hanya nama dan statusnya yang bisa diubah.',
        fields: {
            name: 'Nama',
            namePlaceholder: 'Contoh: Verifikasi pendaftaran seminar',
            subject: 'Berlaku untuk',
            status: 'Status',
            steps: 'Langkah',
            stepName: 'Nama langkah',
            approvalType: 'Persetujuan',
            approvers: 'Penyetuju',
            searchApprovers: 'Cari nama atau email',
            noApprovers: 'Tidak ada pengguna yang cocok.',
        },
        addStep: 'Tambah langkah',
        removeStep: 'Hapus langkah',
        step: 'Langkah :order',
        deleteTitle: 'Hapus alur :name?',
        deleteDescription: 'Langkah-langkahnya ikut terhapus.',
    },
    sequences: {
        title: 'Manajemen Nomor Urut',
        description:
            'Penomoran dokumen otomatis. Format dapat memakai {prefix}, {year}, {month}, {roman_month}, dan {seq}.',
        searchPlaceholder: 'Ketik untuk mencari lalu enter',
        empty: 'Belum ada nomor urut.',
        itemLabel: 'nomor urut',
        columns: {
            module: 'Modul',
            format: 'Format',
            next: 'Nomor Berikutnya',
            reset: 'Reset',
        },
        resetTypes: {
            none: 'Tidak pernah',
            yearly: 'Setiap tahun',
            monthly: 'Setiap bulan',
        },
        createTitle: 'Tambah nomor urut',
        editTitle: 'Ubah nomor urut',
        formDescription:
            'Contoh: format {prefix}/{year}/{roman_month}/{seq} dengan prefix SK menghasilkan SK/2026/XI/001.',
        fields: {
            module: 'Modul',
            modulePlaceholder: 'Contoh: sk_pembimbing',
            prefix: 'Prefix',
            format: 'Format',
            nextNumber: 'Nomor berikutnya',
            increment: 'Kenaikan',
            padding: 'Jumlah digit',
            reset: 'Reset penghitung',
        },
        deleteTitle: 'Hapus nomor urut :name?',
        deleteDescription:
            'Nomor yang sudah terbit tetap ada, tetapi modul ini tidak bisa mengambil nomor baru.',
    },
};

export default id;
