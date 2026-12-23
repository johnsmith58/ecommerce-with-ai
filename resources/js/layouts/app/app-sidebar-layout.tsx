import { usePage } from '@inertiajs/react';
import FloatingChat from '@/components/floating-chat';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const {
        props: { auth, canUseCodex },
        component,
    } = usePage();
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
                {canUseCodex === true &&
                    (component === 'dashboard' ||
                        component.startsWith('dashboard/')) && (
                        <FloatingChat key={auth.user.id} />
                    )}
            </AppContent>
        </AppShell>
    );
}
