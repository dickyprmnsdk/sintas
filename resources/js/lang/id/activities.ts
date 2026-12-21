import type activities from '@/lang/en/activities';

const id: typeof activities = {
    types: {
        proposal_seminar: 'Seminar proposal',
        final_defense: 'Sidang akhir',
        yudisium: 'Yudisium',
    },
    statuses: {
        submitted: 'Menunggu verifikasi',
        revision_requested: 'Perlu perbaikan',
        verified: 'Terverifikasi',
        rejected: 'Ditolak',
    },
    yudisium: {
        title: 'Pengelolaan Yudisium',
        description:
            'Mahasiswa yang mendaftar yudisium di prodi Anda. Buka periode di Periode Seminar/Sidang, dan verifikasi di Verifikasi Pendaftaran. SK diterbitkan Kaprodi di SK Kelulusan.',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Belum ada pendaftar yudisium.',
        columns: {
            student: 'Mahasiswa',
            period: 'Periode',
            status: 'Status',
            decree: 'SK',
        },
        graduated: 'Lulus',
        decreeDraft: 'Belum dipublikasikan',
        defenseTitle: 'Sidang akhir',
        defenseComplete:
            'Sidang akhir Anda sudah selesai. Anda dapat mendaftar saat periode yudisium dibuka.',
        defenseIncomplete:
            'Yudisium terbuka setelah sidang akhir lulus dan revisi (jika ada) di-ACC kedua pembimbing.',
        graduatedPredicate: 'Predikat kelulusan: :predicate (IPK :gpa)',
        graduatedTitle: 'Lulus resmi',
        graduatedDecree: 'SK :number tanggal :date',
    },
    graduations: {
        title: 'SK Kelulusan',
        description:
            'Kaprodi menerbitkan SK bernomor untuk pendaftar yudisium yang sudah diverifikasi Sekprodi, lalu mempublikasikannya (Pedoman Akademik Pasal 79). Mahasiswa baru dinyatakan lulus setelah SK dipublikasikan.',
        searchPlaceholder: 'Cari nomor SK',
        empty: 'Belum ada SK.',
        columns: {
            decree: 'SK',
            period: 'Periode',
            students: 'Mahasiswa',
            status: 'Status',
        },
        published: 'Dipublikasikan',
        draft: 'Belum dipublikasikan',
        publish: 'Publikasikan',
        createTitle: 'Terbitkan SK kelulusan',
        createDescription:
            'Nomor SK diambil dari Manajemen Nomor Urut dan mencakup semua pendaftar terverifikasi pada periode itu yang belum masuk SK.',
        sequenceMissing:
            'Buat nomor urut “sk_yudisium” di Manajemen Nomor Urut terlebih dahulu.',
        noCandidates:
            'Belum ada periode yudisium dengan pendaftar terverifikasi yang menunggu SK.',
        fields: {
            period: 'Periode yudisium',
            periodOption: ':name (:count mahasiswa)',
            decidedOn: 'Tanggal SK',
            notes: 'Catatan',
        },
        deleteDetails: 'Mahasiswanya kembali menjadi calon peserta SK.',
        predicates: {
            satisfactory: 'Memuaskan',
            very_satisfactory: 'Sangat Memuaskan',
            cum_laude: 'Dengan Pujian',
        },
        gpaPredicate: 'IPK :gpa · :predicate',
        noPredicate: 'IPK :gpa · tanpa predikat',
    },
    revision: {
        title: 'Revisi',
        description:
            'Revisi dari sidang akhir harus di-ACC kedua pembimbing sebelum yudisium dibuka.',
        noResult: 'Sidang akhir Anda belum memiliki hasil.',
        notNeeded:
            'Sidang akhir Anda lulus tanpa revisi. Tidak ada yang perlu dilakukan di sini.',
        failed: 'Sidang akhir Anda belum lulus. Hubungi pembimbing dan Sekprodi untuk langkah berikutnya.',
        notesTitle: 'Revisi yang diminta',
        approvalTitle: 'ACC revisi oleh pembimbing',
        howTo: 'Kirim draft revisi di chat bimbingan (tahap “Revisi”); lalu setiap pembimbing memberi ACC “Revisi”.',
        complete:
            'Kedua pembimbing sudah meng-ACC revisi Anda. Anda sekarang dapat mendaftar yudisium.',
        openChat: 'Buka chat bimbingan',
    },
    outcomes: {
        passed: 'Lulus',
        passed_with_revision: 'Lulus dengan revisi',
        failed: 'Tidak lulus',
    },
    rubrics: {
        title: 'Rubrik Penilaian',
        description:
            'Komponen, bobot, dan nilai minimal lulus per kegiatan. Menyimpan akan membuat versi baru; hasil yang sudah ada tetap memakai versi saat dinilai.',
        searchPlaceholder: 'Ketik untuk mencari lalu enter',
        empty: 'Belum ada rubrik.',
        columns: {
            rubric: 'Rubrik',
            scope: 'Berlaku untuk',
            components: 'Komponen',
            passing: 'Nilai minimal',
        },
        allPrograms: 'Semua program studi',
        version: 'Versi :version',
        used: 'Sudah dipakai',
        createTitle: 'Versi rubrik baru',
        createDescription:
            'Total bobot harus 100. Mulai dari versi yang ada dengan tombol “Jadikan dasar”.',
        useAsBase: 'Jadikan dasar',
        fields: {
            type: 'Kegiatan',
            program: 'Program studi',
            allPrograms: 'Semua program studi (administrator)',
            passingScore: 'Nilai minimal lulus (0–100)',
            notes: 'Catatan',
            components: 'Komponen',
            componentName: 'Komponen',
            componentNamePlaceholder: 'Contoh: Presentasi',
            weight: 'Bobot (%)',
            addComponent: 'Tambah komponen',
            totalWeight: 'Total bobot: :total%',
        },
    },
    assessments: {
        title: 'Penilaian',
        description:
            'Beri nilai seminar dan sidang yang Anda nilai. Setiap komponen bernilai 0–100; total mengikuti bobot rubrik. Nilai bisa diubah sampai Sekprodi memfinalisasi hasil.',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Belum ada yang perlu dinilai.',
        columns: {
            student: 'Mahasiswa',
            activity: 'Kegiatan',
            time: 'Waktu',
            role: 'Peran Anda',
            score: 'Nilai Anda',
        },
        notSubmitted: 'Belum dinilai',
        notStarted: 'Belum dimulai',
        finalized: 'Sudah final',
        noRubric: 'Belum ada rubrik',
        assess: 'Nilai',
        edit: 'Ubah',
        dialogTitle: 'Nilai :name',
        rubricInfo: 'Rubrik v:version · nilai minimal :passing',
        total: 'Total: :total',
        notes: 'Catatan (opsional)',
    },
    results: {
        title: 'Hasil Seminar/Sidang',
        description:
            'Penguji dan pembimbing mengisi nilai di menu Penilaian. Setelah semua dosen penguji menilai, rekap nilai masuk ke sini dan Sekprodi menyatakan hasilnya: Lulus, Lulus dengan revisi, atau Tidak lulus. Hasil ini membuka tahap berikutnya (revisi, sidang akhir, atau yudisium).',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Tidak ada jadwal di daftar ini.',
        states: {
            pending: 'Belum final',
            finalized: 'Sudah final',
        },
        columns: {
            student: 'Mahasiswa',
            assessors: 'Dewan penguji',
            score: 'Nilai akhir',
            outcome: 'Hasil',
        },
        report: 'Laporan nilai',
        notScored: 'belum menilai',
        scoredCount: ':count/:total nilai masuk',
        average: 'Rata-rata (nilai akhir): :score',
        passingScore: 'batas lulus :score',
        recommendation: 'Rekomendasi sesuai rubrik: :outcome',
        waitingScores:
            'Menunggu semua dosen penguji mengisi nilai. Hasil baru bisa dinyatakan setelah nilainya lengkap.',
        waiting: 'Belum dicatat',
        notStarted: 'Belum dimulai',
        finalScore: 'Nilai akhir',
        finalScoreHint: 'Otomatis dari rata-rata nilai dosen penguji.',
        optional: 'Opsional',
        minutes: 'Scan berita acara',
        minutesHint: 'Opsional. PDF atau foto, sebagai arsip.',
        downloadMinutes: 'Unduh berita acara',
        finalize: 'Catat hasil',
        view: 'Lihat',
        dialogTitle: 'Catat hasil: :name',
        outcome: 'Hasil',
        notes: 'Catatan untuk mahasiswa',
        notesPlaceholder: 'Wajib diisi kecuali hasilnya “Lulus”',
        finalizedBy: 'Dicatat oleh :name pada :date',
    },
    examiners: {
        title: 'Penetapan Penguji',
        description:
            'Tetapkan penguji untuk mahasiswa yang pendaftaran seminar proposal (S1) atau sidang akhirnya sudah diverifikasi, sebelum Sekprodi menyusun jadwal. Seminar proposal cukup penguji 1 (bersama pembimbing 1); sidang akhir butuh penguji 1 dan 2 (bersama kedua pembimbing). Penguji tidak boleh pembimbing mahasiswa tersebut.',
        searchPlaceholder: 'Cari judul, NIM, atau nama',
        empty: 'Belum ada pendaftaran seminar proposal atau sidang akhir yang terverifikasi.',
        columns: {
            student: 'Mahasiswa',
            supervisors: 'Pembimbing',
            examiner1: 'Penguji 1',
            examiner2: 'Penguji 2',
        },
        notNeeded: 'Tidak ada di seminar proposal',
        notOnPanel: 'Tidak ikut menguji seminar proposal',
        panel: {
            proposal_seminar:
                'Seminar proposal diuji oleh pembimbing 1 dan penguji 1.',
            final_defense:
                'Sidang akhir diuji oleh keempatnya: pembimbing 1, pembimbing 2, penguji 1, dan penguji 2.',
        },
        notAssigned: 'Belum ditetapkan',
        assign: 'Tetapkan',
        change: 'Ubah',
        dialogTitle: 'Penguji :activity untuk :name',
        examiner: 'Penguji :position',
        selectLecturer: 'Pilih dosen',
        activeCount: ':count ujian',
        semesterCount: ':count/:max semester ini',
        full: 'batas acuan tercapai',
        quotaHint:
            'Batas acuan: :max ujian per dosen per semester (:semester). Dosen yang melewatinya tetap bisa dipilih dengan konfirmasi.',
        noSemester:
            'Belum ada periode akademik aktif atau batas acuan dimatikan, jadi jumlah ujian hanya ditampilkan sebagai info.',
        supervisorHint: 'Pembimbing: :names',
        reason: 'Alasan penggantian',
        reasonPlaceholder: 'Wajib diisi saat mengganti penguji yang ada',
        history: 'Penguji sebelumnya',
        historyItem: 'Penguji :position: :name — :reason',
    },
    schedules: {
        title: 'Jadwal',
        description:
            'Jadwalkan pendaftaran yang sudah terverifikasi. Waktu yang bentrok dengan ruangan, dosen, atau mahasiswa akan ditolak. Publikasikan agar mahasiswa dan dosen mendapat notifikasi.',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Tidak ada pendaftaran di daftar ini.',
        states: {
            unscheduled: 'Belum dijadwalkan',
            draft: 'Terjadwal (belum dipublikasikan)',
            published: 'Sudah dipublikasikan',
        },
        columns: {
            student: 'Mahasiswa',
            participants: 'Dosen',
            schedule: 'Jadwal',
            place: 'Tempat',
        },
        roles: {
            supervisor: 'Pembimbing :position',
            examiner: 'Penguji :position',
            chair: 'Ketua Penguji (Pembimbing 1)',
            secretary: 'Sekretaris Penguji (Pembimbing 2)',
        },
        noticeHint:
            'Jadwal diumumkan paling lambat :days hari sebelum pelaksanaan (SOP), jadi waktu mulai minimal :days hari dari sekarang.',
        add: 'Tambah jadwal',
        pickTitle: 'Pilih pendaftaran yang dijadwalkan',
        pickDescription:
            'Hanya pendaftaran seminar/sidang yang sudah diverifikasi dan belum punya jadwal.',
        pickEmpty:
            'Belum ada pendaftaran terverifikasi yang menunggu jadwal. Verifikasi pendaftaran dulu di Verifikasi Pendaftaran.',
        needsExaminers: 'Panel penguji belum lengkap',
        notScheduled: 'Belum dijadwalkan',
        online: 'Daring',
        schedule: 'Jadwalkan',
        reschedule: 'Ubah',
        publish: 'Publikasikan',
        published: 'Dipublikasikan',
        dialogTitle: 'Jadwal untuk :name',
        fields: {
            startsAt: 'Mulai',
            endsAt: 'Selesai',
            room: 'Ruangan',
            noRoom: 'Tanpa ruangan (daring saja)',
            meetingUrl: 'Tautan rapat daring (opsional)',
            notes: 'Catatan',
        },
        publishedHint:
            'Jadwal ini sudah dipublikasikan; menyimpan perubahan akan memberi tahu semua pihak lagi.',
    },
    mySchedules: {
        title: 'Jadwal Saya',
        description:
            'Seminar dan sidang yang sudah dipublikasikan tempat Anda menjadi pembimbing atau penguji. Yang akan datang tampil lebih dulu.',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Anda belum memiliki jadwal seminar atau sidang.',
        columns: {
            student: 'Mahasiswa',
            activity: 'Kegiatan',
            time: 'Waktu',
            place: 'Tempat',
            role: 'Peran Anda',
        },
        done: 'Selesai',
        join: 'Buka tautan rapat',
    },
    rooms: {
        title: 'Ruangan',
        description:
            'Ruangan dan tautan rapat daring untuk seminar dan sidang.',
        searchPlaceholder: 'Cari nama atau lokasi',
        empty: 'Belum ada ruangan.',
        itemLabel: 'ruangan',
        columns: {
            name: 'Nama',
            location: 'Lokasi',
            capacity: 'Kapasitas',
            meeting: 'Tautan rapat',
            status: 'Status',
        },
        createTitle: 'Tambah ruangan',
        editTitle: 'Ubah ruangan',
        formDescription: 'Ruangan nonaktif tidak bisa dijadwalkan.',
        fields: {
            name: 'Nama',
            namePlaceholder: 'Contoh: Ruang Seminar 2',
            location: 'Lokasi',
            locationPlaceholder: 'Contoh: Gedung A lantai 2',
            capacity: 'Kapasitas',
            meetingUrl: 'Tautan rapat daring (opsional)',
            status: 'Status',
        },
        people: ':count orang',
    },
    periods: {
        title: 'Periode Seminar/Sidang',
        description:
            'Gelombang pendaftaran per program studi. Mahasiswa hanya bisa mendaftar saat periode dibuka dan kedua pembimbing sudah ACC tahap tersebut.',
        searchPlaceholder: 'Cari nama periode',
        empty: 'Belum ada periode.',
        columns: {
            name: 'Periode',
            program: 'Program studi',
            schedule: 'Pendaftaran',
            registrations: 'Pendaftar',
            status: 'Status',
        },
        open: 'Dibuka',
        closed: 'Ditutup',
        quota: 'kuota :quota',
        createTitle: 'Buka periode',
        editTitle: 'Ubah periode',
        formDescription:
            'Pilih berkas yang wajib diunggah mahasiswa. Setelah ada pendaftar, program studi, kegiatan, dan berkas dikunci.',
        fields: {
            program: 'Program studi',
            programPlaceholder: 'Pilih program studi',
            type: 'Kegiatan',
            name: 'Nama',
            namePlaceholder: 'Contoh: Seminar Proposal Gelombang 1 2026/2027',
            opensAt: 'Dibuka',
            closesAt: 'Ditutup',
            quota: 'Kuota (opsional)',
            notes: 'Catatan untuk mahasiswa',
            documents: 'Berkas wajib',
            noDocuments:
                'Belum ada jenis dokumen aktif. Tambahkan di Manajemen Dokumen.',
        },
        deleteDetails: 'Hanya periode tanpa pendaftar yang bisa dihapus.',
    },
    registration: {
        panelTitle: 'Dosen penguji',
        panelPending: 'Belum ditetapkan Kaprodi',
        presentation: {
            download: 'Unduh slide',
            title: 'Slide presentasi (PPT)',
            description:
                'Kirim slide presentasi untuk dosen penguji. Seminar proposal diuji pembimbing 1 dan penguji 1; sidang akhir diuji kedua pembimbing dan kedua penguji.',
            empty: 'Belum ada slide yang dikirim.',
            file: 'File slide',
            hint: 'Format :extensions, maksimal :max MB. Mengirim lagi akan mengganti file sebelumnya.',
            send: 'Kirim slide',
            replace: 'Ganti slide',
        },
        noThesis:
            'Anda dapat mendaftar setelah judul disetujui dan pembimbing ditetapkan.',
        notAvailable: 'Jenjang program studi Anda tidak memiliki tahap ini.',
        approvalTitle: 'ACC pembimbing',
        approvalComplete:
            'Kedua pembimbing sudah ACC. Anda dapat mendaftar saat periode dibuka.',
        approvalIncomplete:
            'Kedua pembimbing harus meng-ACC versi draft yang sama di bimbingan sebelum Anda dapat mendaftar.',
        supervisorApproved: 'Pembimbing :position: sudah ACC',
        supervisorPending: 'Pembimbing :position: belum',
        requirementsTitle: {
            final_defense: 'Syarat sidang akhir',
            yudisium: 'Syarat kelulusan',
        },
        requirementsMet: {
            final_defense:
                'Syarat akademik terpenuhi: seluruh SKS selesai dan IPK memenuhi batas minimal (Pedoman Akademik Pasal 73).',
            yudisium:
                'Syarat kelulusan terpenuhi: IPK minimal, tanpa nilai E, dan nilai D dalam batas (Pedoman Akademik Pasal 80).',
        },
        requirementsUnset: {
            final_defense:
                'Prodi belum menetapkan syarat akademik sidang; pendaftaran hanya mengecek seminar dan ACC pembimbing.',
            yudisium:
                'Prodi belum menetapkan syarat kelulusan; pendaftaran hanya mengecek sidang akhir yang sudah selesai.',
        },
        requirementsNotMet: {
            final_defense:
                'Pendaftaran sidang terkunci sampai seluruh SKS selesai dan IPK memenuhi batas minimal (Pedoman Akademik Pasal 73).',
            yudisium:
                'Pendaftaran yudisium terkunci sampai syarat kelulusan terpenuhi: IPK minimal, tanpa nilai E, dan nilai D dalam batas (Pedoman Akademik Pasal 80).',
        },
        requirementsBlocked: {
            eligible: '',
            not_eligible: '',
            unverified:
                'Data akademik Anda belum lengkap dari SIAKAD Cloud, sehingga syarat ini belum bisa dipastikan.',
            needs_refresh:
                'Data akademik Anda sudah terlalu lama. Tunggu sinkronisasi SIAKAD Cloud berikutnya.',
        },
        seminarPassed: 'Seminar proposal sudah lulus',
        seminarPending: 'Seminar proposal belum lulus',
        periodsTitle: 'Periode yang dibuka',
        noPeriods: 'Belum ada periode yang dibuka untuk program studi Anda.',
        closesAt: 'Ditutup :date',
        full: 'Kuota penuh',
        uploadHint: 'Format: :extensions, maksimal :size MB per berkas.',
        submit: 'Daftar',
        resubmit: 'Kirim perbaikan',
        currentTitle: 'Pendaftaran Anda',
        scheduleTitle: 'Jadwal',
        resultTitle: 'Hasil',
        finalScore: 'Nilai akhir: :score',
        submittedOn: 'Diajukan :date',
        notes: 'Catatan Sekprodi',
        replaceHint: 'Unggah hanya berkas yang perlu diganti.',
        currentFile: 'Berkas saat ini: :name',
    },
    verification: {
        title: 'Verifikasi Pendaftaran',
        description:
            'Periksa pendaftaran dari program studi Anda. Catatan wajib diisi saat meminta perbaikan atau menolak.',
        searchPlaceholder: 'Cari mahasiswa atau NIM',
        empty: 'Tidak ada pendaftaran dengan status ini.',
        columns: {
            student: 'Mahasiswa',
            period: 'Periode',
            submittedAt: 'Diajukan',
            status: 'Status',
        },
        review: 'Periksa',
        view: 'Lihat',
        dialogTitle: 'Verifikasi pendaftaran',
        documents: 'Berkas',
        decision: 'Keputusan',
        decisions: {
            verified: 'Verifikasi',
            revision_requested: 'Minta perbaikan',
            rejected: 'Tolak',
        },
        notes: 'Catatan untuk mahasiswa',
        notesPlaceholder: 'Wajib diisi saat meminta perbaikan atau menolak',
        submitDecision: 'Simpan keputusan',
        decidedBy: 'Diputuskan oleh :name pada :date',
    },
};

export default id;
