import { Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { NavSection } from '@/components/nav-section';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { menuIcon } from '@/lib/menu-icons';
import { dashboard } from '@/routes';
import type { NavigationItem } from '@/types';

/**
 * The sidebar comes from Manajemen Menu: the server only sends the enabled
 * menus the user holds `r-{permission}` for, already in their language.
 * Hiding a menu is a convenience; every route checks the same permission.
 */
export function AppSidebar() {
    const { t } = useTranslation();
    const { isCurrentUrl } = useCurrentUrl();
    const { navigation } = usePage<{ navigation: NavigationItem[] }>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            className="h-auto justify-center py-2 group-data-[collapsible=icon]:h-12"
                            asChild
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>{t('nav.menu')}</SidebarGroupLabel>
                    <SidebarMenu>
                        {navigation.map((item) => {
                            const Icon = menuIcon(item.icon);

                            if (item.children.length > 0) {
                                return (
                                    <NavSection
                                        key={item.tag}
                                        title={item.title}
                                        icon={Icon}
                                        items={item.children.flatMap((child) =>
                                            child.href
                                                ? [
                                                      {
                                                          title: child.title,
                                                          href: child.href,
                                                      },
                                                  ]
                                                : [],
                                        )}
                                    />
                                );
                            }

                            if (!item.href) {
                                return null;
                            }

                            return (
                                <SidebarMenuItem key={item.tag}>
                                    <SidebarMenuButton
                                        asChild
                                        isActive={isCurrentUrl(item.href)}
                                        tooltip={{ children: item.title }}
                                    >
                                        <Link href={item.href} prefetch>
                                            <Icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            );
                        })}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
