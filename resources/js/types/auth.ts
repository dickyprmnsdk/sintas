export type User = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    must_change_password: boolean;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Role = 'admin' | 'mahasiswa' | 'dosen' | 'sekprodi' | 'kaprodi';

export type Auth = {
    user: User;
    /** Built-in roles plus any role an administrator added. */
    roles: string[];
    permissions: string[];
};
