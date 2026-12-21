import { useTranslation } from '@/hooks/use-translation';
import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';

/**
 * Auth pages pass translation keys as title/description through Page.layout.
 */
export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    const { translateKey } = useTranslation();

    return (
        <AuthLayoutTemplate
            title={translateKey(title)}
            description={translateKey(description)}
        >
            {children}
        </AuthLayoutTemplate>
    );
}
