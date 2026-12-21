import type roles from '@/lang/en/roles';

const id: typeof roles = {
    names: {
        admin: 'Administrator',
        mahasiswa: 'Mahasiswa',
        dosen: 'Dosen',
        sekprodi: 'Sekretaris Prodi',
        kaprodi: 'Ketua Prodi',
    },
    short: {
        admin: 'Administrator',
        mahasiswa: 'Mahasiswa',
        dosen: 'Dosen',
        sekprodi: 'Sekprodi',
        kaprodi: 'Kaprodi',
    },
    descriptions: {
        admin: 'Akun, master data, integrasi, dan audit.',
        mahasiswa: 'Mengajukan judul, bimbingan, dan mendaftar sidang.',
        dosen: 'Membimbing, memberi ACC, dan menilai sesuai penugasan.',
        sekprodi: 'Periode, berkas, jadwal, dan yudisium prodi.',
        kaprodi: 'Menyetujui judul dan menetapkan pembimbing/penguji.',
    },
};

export default id;
