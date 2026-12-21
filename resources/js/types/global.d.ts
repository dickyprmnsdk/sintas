import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: string;
            auth: Auth;
            sidebarOpen: boolean;
            /** Tugas Akhir (D3) or Skripsi (S1) for a student; null for staff. */
            workTitle: string | null;
            [key: string]: unknown;
        };
    }
}
