import type eligibility from '@/lang/en/eligibility';

const id: typeof eligibility = {
    title: 'Kelayakan SIAKAD',
    description:
        'Persyaratan untuk mengajukan judul :work, dicek terhadap data SIAKAD Cloud terbaru Anda.',
    student: ':nim · :program',
    status: {
        eligible: 'Memenuhi',
        not_eligible: 'Tidak memenuhi',
        unverified: 'Belum terverifikasi',
        needs_refresh: 'Perlu pembaruan data',
    },
    statusDescription: {
        eligible: 'Anda memenuhi semua persyaratan dan dapat mengajukan judul.',
        not_eligible:
            'Ada persyaratan yang belum terpenuhi. Pengajuan judul terkunci sampai semuanya terpenuhi.',
        unverified:
            'Kelayakan Anda belum dapat dipastikan. Ini bukan berarti Anda ditolak.',
        needs_refresh:
            'Data akademik Anda melewati batas umur yang diizinkan. Tunggu sinkronisasi SIAKAD Cloud berikutnya.',
    },
    reasons: {
        no_student:
            'Akun Anda belum tertaut ke data mahasiswa. Silakan hubungi administrator.',
        no_rule:
            'Prodi Anda belum menetapkan persyaratan. Silakan hubungi Sekprodi.',
        no_data:
            'Belum ada data akademik Anda yang diterima dari SIAKAD Cloud.',
        stale_data: 'Data terakhir per :date; usia data maksimal :days hari.',
        missing_values:
            'Sebagian nilai tidak tersedia di SIAKAD Cloud sehingga belum bisa dicek.',
        requirements_not_met:
            'Lihat butir yang ditandai belum terpenuhi di bawah.',
    },
    requirements: {
        gpa: 'IPK',
        credits: 'SKS lulus',
        financial: 'Kewajiban keuangan',
        d_grades: 'Jumlah nilai D',
        e_grades: 'Jumlah nilai E',
        academic_status: 'Status akademik',
    },
    itemStatus: {
        passed: 'Terpenuhi',
        failed: 'Belum terpenuhi',
        unknown: 'Belum ada data',
    },
    actualRequired: 'Milik Anda: :actual · Syarat: :required',
    maximum: 'maksimal :value',
    minimum: 'minimal :value',
    values: {
        cleared: 'lunas',
        outstanding: 'belum lunas',
        aktif: 'aktif',
        cuti: 'cuti',
        none: '–',
    },
    meta: 'Data per :date · Periode :period · Aturan versi :version',
    titleSubmission: {
        title: 'Pengajuan Judul',
        lockedTitle: 'Pengajuan judul terkunci',
        lockedDescription:
            'Anda dapat mengajukan judul setelah kelayakan SIAKAD berstatus "Memenuhi".',
        viewEligibility: 'Lihat detail kelayakan',
        openTitle: 'Anda dapat mengajukan judul',
        openDescription:
            'Formulir pengajuan judul akan tersedia pada fase pengembangan berikutnya.',
    },
};

export default id;
