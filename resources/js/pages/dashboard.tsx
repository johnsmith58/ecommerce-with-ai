import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Package, Receipt, Tags, Users } from 'lucide-react';
import { Page, products, categories, users } from '@/components/management';
import {
    Card,
    CardHeader,
    CardTitle,
    CardDescription,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

const modules = [
    {
        title: 'Purchases',
        path: '/dashboard/purchases',
        icon: Receipt,
        description: 'Review invoices, discounts and customer spending.',
    },
    {
        ...products,
        icon: Package,
        description: 'Manage inventory, prices and product images.',
    },
    {
        ...categories,
        icon: Tags,
        description: 'Organize products into categories.',
    },
    {
        ...users,
        icon: Users,
        description: 'Manage accounts and check email verification.',
    },
];

export default function Dashboard() {
    const { auth } = usePage().props;
    return (
        <Page title="Dashboard">
            {auth.user.is_admin === true ? (
                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {modules.map(({ path, title, icon: Icon, description }) => (
                        <Link
                            key={path}
                            href={path}
                            className="group rounded-xl focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <Card className="h-full transition-colors hover:bg-accent">
                                <CardHeader className="gap-3">
                                    <div className="flex items-center justify-between">
                                        <Icon className="size-5" />
                                        <ArrowUpRight className="size-4 text-muted-foreground" />
                                    </div>
                                    <CardTitle>{title}</CardTitle>
                                    <CardDescription>
                                        {description}
                                    </CardDescription>
                                </CardHeader>
                            </Card>
                        </Link>
                    ))}
                </section>
            ) : (
                <Card>
                    <CardHeader>
                        <CardTitle>Welcome, {auth.user.name}</CardTitle>
                    </CardHeader>
                </Card>
            )}
        </Page>
    );
}
Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] };
