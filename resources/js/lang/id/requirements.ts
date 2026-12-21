import type requirements from '@/lang/en/requirements';

const id: typeof requirements = {
    title: 'Aturan Persyaratan',
    description:
        'Syarat yang harus dipenuhi mahasiswa sebelum mengajukan judul dan sebelum mendaftar sidang akhir. Setiap perubahan disimpan sebagai versi baru; versi lama tetap tersimpan.',
    empty: 'Anda belum ditugaskan ke program studi mana pun.',
    stages: {
        title_submission: 'Pengajuan judul',
        final_defense: 'Pendaftaran sidang akhir',
        yudisium: 'Pendaftaran yudisium',
    },
    stageHints: {
        title_submission: 'Dicek saat mahasiswa mengajukan judul.',
        final_defense:
            'Pedoman Akademik Pasal 73: seluruh SKS selesai dan IPK minimal.',
        yudisium:
            'Pedoman Akademik Pasal 80: IPK minimal, tanpa nilai E, dan nilai D maksimal.',
    },
    noRule: {
        title_submission:
            'Belum ditetapkan. Mahasiswa prodi ini belum bisa diverifikasi.',
        final_defense:
            'Belum ditetapkan. Pendaftaran sidang hanya mengecek seminar dan ACC pembimbing.',
        yudisium:
            'Belum ditetapkan. Pendaftaran yudisium hanya mengecek sidang akhir yang sudah selesai.',
    },
    version: 'Versi :version',
    updatedBy: 'Ditetapkan oleh :name pada :date',
    updatedOn: 'Ditetapkan pada :date',
    setRule: 'Tetapkan aturan',
    editRule: 'Ubah aturan',
    editTitle: 'Aturan :stage: :program',
    editDescription:
        'Menyimpan akan membuat versi :version. Kosongkan nilai minimal jika tidak disyaratkan.',
    fields: {
        minGpa: 'IPK minimal',
        minCredits: 'SKS lulus minimal',
        minCreditsHint:
            'Beban studi minimal jenjang ini: :value SKS (Pasal 11).',
        financial: 'Kewajiban keuangan harus lunas',
        active: 'Status akademik harus aktif',
        maxDataAge: 'Batas umur data (hari)',
        maxDataAgeHint:
            'Data SIAKAD Cloud yang lebih lama membuat mahasiswa berstatus "perlu pembaruan", bukan ditolak.',
        maxDGrades: 'Jumlah nilai D maksimal',
        maxEGrades: 'Jumlah nilai E maksimal',
    },
    summary: {
        minGpa: 'IPK ≥ :value',
        minCredits: 'SKS ≥ :value',
        financial: 'Keuangan lunas',
        active: 'Status aktif',
        maxDataAge: 'Data ≤ :value hari',
        notRequired: 'tidak disyaratkan',
        maxDGrades: 'Nilai D ≤ :value',
        maxEGrades: 'Nilai E ≤ :value',
    },
};

export default id;
