import { Link } from '@inertiajs/react';
import { LogOut, Settings } from 'lucide-react';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { useTranslation } from '@/hooks/use-translation';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
    /** Asks for confirmation before signing out. */
    onLogout: () => void;
};

export function UserMenuContent({ user, onLogout }: Props) {
    const cleanup = useMobileNavigation();
    const { t } = useTranslation();

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full cursor-pointer"
                        href={edit()}
                        prefetch
                        onClick={cleanup}
                    >
                        <Settings className="mr-2" />
                        {t('auth.userMenu.settings')}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem
                variant="destructive"
                className="cursor-pointer bg-red-50 font-medium text-red-600 focus:bg-red-100 focus:text-red-700 dark:bg-red-950/40 dark:text-red-400 dark:focus:bg-red-950/70 [&_svg]:!text-current"
                onSelect={onLogout}
                data-test="logout-button"
            >
                <LogOut className="mr-2" />
                {t('auth.userMenu.logout')}
            </DropdownMenuItem>
        </>
    );
}
