import type auth from '@/lang/en/auth';

const id: typeof auth = {
    login: {
        headTitle: 'Masuk',
        title: 'Masuk ke akun Anda',
        description: 'Gunakan email, NIM, atau NIP beserta password Anda',
        identifier: 'Email / NIM / NIP',
        identifierPlaceholder: 'Masukkan email, NIM, atau NIP',
        password: 'Password',
        remember: 'Ingat saya',
        submit: 'Masuk',
    },
    logoutConfirm: {
        title: 'Keluar dari SINTASI?',
        description: 'Anda perlu masuk lagi untuk melanjutkan pekerjaan.',
    },
    userMenu: {
        settings: 'Pengaturan',
        logout: 'Keluar',
    },
};

export default id;
