import type settings from '@/lang/en/settings';

const id: typeof settings = {
    title: 'Pengaturan',
    description: 'Kelola profil dan pengaturan akun Anda',
    nav: {
        profile: 'Profil',
        security: 'Keamanan',
        appearance: 'Tampilan',
        language: 'Bahasa',
    },
    profile: {
        headTitle: 'Pengaturan profil',
        title: 'Profil',
        description: 'Perbarui nama dan alamat email Anda',
        name: 'Nama',
        namePlaceholder: 'Nama lengkap',
        email: 'Alamat email',
        emailPlaceholder: 'Alamat email',
    },
    photo: {
        clickHint: 'Klik foto untuk menggantinya.',
        title: 'Foto profil',
        upload: 'Unggah foto',
        change: 'Ganti foto',
        remove: 'Hapus foto',
        hint: 'JPG, PNG, atau WEBP, maksimal 2 MB.',
        sourceUpload: 'Foto yang Anda unggah sendiri.',
        sourceSiakad: 'Foto dari SIAKAD Cloud. Unggah foto untuk menggantinya.',
        sourceNone:
            'Belum ada foto; inisial nama ditampilkan. Foto dari SIAKAD Cloud dipakai otomatis bila tersedia.',
    },
    deleteAccount: {
        title: 'Hapus akun',
        description: 'Hapus akun Anda beserta seluruh datanya',
        warning: 'Peringatan',
        warningText:
            'Lanjutkan dengan hati-hati, tindakan ini tidak dapat dibatalkan.',
        button: 'Hapus akun',
        confirmTitle: 'Yakin ingin menghapus akun Anda?',
        confirmDescription:
            'Setelah akun dihapus, seluruh data di dalamnya juga akan terhapus permanen. Masukkan password Anda untuk mengonfirmasi penghapusan akun.',
        password: 'Password',
    },
    security: {
        headTitle: 'Pengaturan keamanan',
        title: 'Ubah password',
        description:
            'Gunakan password yang panjang dan acak agar akun Anda tetap aman',
        mustChange:
            'Anda masih memakai password awal. Silakan buat password baru sebelum melanjutkan.',
        currentPassword: 'Password saat ini',
        newPassword: 'Password baru',
        confirmPassword: 'Konfirmasi password',
    },
    appearance: {
        headTitle: 'Pengaturan tampilan',
        title: 'Pengaturan tampilan',
        description: 'Atur tampilan aplikasi untuk akun Anda',
        light: 'Terang',
        dark: 'Gelap',
        system: 'Sistem',
    },
    language: {
        headTitle: 'Pengaturan bahasa',
        title: 'Pengaturan bahasa',
        description: 'Pilih bahasa yang dipakai di seluruh aplikasi',
        indonesian: 'Indonesia',
        english: 'English',
    },
};

export default id;
