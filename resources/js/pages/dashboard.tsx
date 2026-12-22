import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard } from '@/routes';

export default function Dashboard() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                {auth.user.is_admin === true && (
                    <section className="grid gap-4 sm:grid-cols-3">
                        <Link
                            href="/dashboard/products"
                            className="rounded-xl border p-6 hover:bg-muted"
                        >
                            <h2 className="text-lg font-semibold">Products</h2>
                            <p className="text-sm text-muted-foreground">
                                Manage inventory, categories and product images.
                            </p>
                        </Link>
                        <Link
                            href="/dashboard/users"
                            className="rounded-xl border p-6 hover:bg-muted"
                        >
                            <h2 className="text-lg font-semibold">Users</h2>
                            <p className="text-sm text-muted-foreground">
                                Manage accounts and check email verification.
                            </p>
                        </Link>
                        <Link
                            href="/dashboard/categories"
                            className="rounded-xl border p-6 hover:bg-muted"
                        >
                            <h2 className="text-lg font-semibold">
                                Categories
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Add, edit and organize product categories.
                            </p>
                        </Link>
                    </section>
                )}
                {!auth.user.is_admin && (
                    <h1 className="text-xl font-semibold">
                        Welcome, {auth.user.name}
                    </h1>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
