import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type Category = {
    id: number;
    name: string;
    description: string | null;
    created_at: string | null;
};
export type Member = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    is_admin: boolean;
    created_at: string | null;
};
export type PageData<T> = {
    data: T[];
    current_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
export type Filters = { search: string; sort: string };
export const users = {
    title: 'Users',
    label: 'user',
    path: '/dashboard/users',
};
export const categories = {
    title: 'Categories',
    label: 'category',
    path: '/dashboard/categories',
};
export const products = {
    title: 'Products',
    label: 'product',
    path: '/dashboard/products',
};
export type Product = {
    id: number;
    name: string;
    description: string;
    stock_quantity: number;
    categories: Pick<Category, 'id' | 'name'>[];
    images: string[];
    created_at: string;
};
type Section = typeof users;
export function layout(section: Section) {
    return {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: section.title, href: section.path },
        ],
    };
}
export function Page({
    title,
    action,
    children,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    const { status } = usePage().props;
    return (
        <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
            <Head title={title} />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                {action}
            </div>
            {typeof status === 'string' && (
                <p role="status" className="rounded-lg bg-muted p-3 text-sm">
                    {status}
                </p>
            )}
            {children}
        </div>
    );
}
export function Listing<
    T extends { id: number; name: string; created_at: string | null },
>({
    section,
    page,
    search,
    sort,
    columns,
    cells,
    placeholder,
}: Filters & {
    section: Section;
    page: PageData<T>;
    columns: string[];
    cells: (row: T) => ReactNode;
    placeholder: string;
}) {
    return (
        <Page
            title={section.title}
            action={
                <Button asChild>
                    <Link href={section.path + '/create'}>
                        <Plus />
                        Add {section.label}
                    </Link>
                </Button>
            }
        >
            <Form
                key={JSON.stringify([search, sort])}
                action={section.path}
                method="get"
                className="flex flex-wrap gap-2"
            >
                <Input
                    type="search"
                    name="q"
                    aria-label={placeholder}
                    placeholder={placeholder}
                    defaultValue={search}
                    className="min-w-44 flex-1"
                />
                <select
                    aria-label="Sort by"
                    name="sort"
                    defaultValue={sort}
                    className="rounded-md border bg-background px-3 text-sm"
                >
                    <option value="name">Name (A–Z)</option>
                    <option value="newest">Newest first</option>
                </select>
                <Button variant="outline">Apply</Button>
                <Button asChild variant="ghost">
                    <Link href={section.path}>Reset</Link>
                </Button>
            </Form>
            <div className="overflow-x-auto rounded-xl border">
                <table className="w-full text-left text-sm whitespace-nowrap">
                    <thead className="bg-muted text-muted-foreground">
                        <tr>
                            {['Name', ...columns, 'Created', 'Actions'].map(
                                (label) => (
                                    <th
                                        key={label}
                                        className="px-4 py-3 font-medium"
                                    >
                                        {label}
                                    </th>
                                ),
                            )}
                        </tr>
                    </thead>
                    <tbody>
                        {page.data.map((row) => {
                            const url = section.path + '/' + row.id;
                            return (
                                <tr
                                    key={row.id}
                                    className="border-t hover:bg-muted/40 [&>td]:px-4 [&>td]:py-4"
                                >
                                    <td>
                                        <Link
                                            className="font-medium hover:underline"
                                            href={url}
                                        >
                                            {row.name}
                                        </Link>
                                    </td>
                                    {cells(row)}
                                    <td>
                                        {row.created_at?.slice(0, 10) ?? '—'}
                                    </td>
                                    <td className="space-x-4">
                                        <Link
                                            href={url}
                                            className="hover:underline"
                                        >
                                            View
                                        </Link>
                                        <Link
                                            href={url + '/edit'}
                                            className="hover:underline"
                                        >
                                            Edit
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
                {!page.data.length && (
                    <p className="p-8 text-center text-muted-foreground">
                        No results found.
                    </p>
                )}
            </div>
            <div className="flex items-center gap-3 text-sm">
                <span className="mr-auto">
                    {page.total} results · Page {page.current_page}
                </span>
                {page.prev_page_url && (
                    <Link href={page.prev_page_url}>Previous</Link>
                )}
                {page.next_page_url && (
                    <Link href={page.next_page_url}>Next</Link>
                )}
            </div>
        </Page>
    );
}
export function Editor({
    section,
    record,
    children,
    multipart = false,
}: {
    multipart?: boolean;
    section: Section;
    record: { id: number; name: string } | null;
    children: (errors: Record<string, string>) => ReactNode;
}) {
    const url = record ? section.path + '/' + record.id : section.path;
    return (
        <Page title={(record ? 'Edit ' : 'Add ') + section.label}>
            <Form
                action={url}
                method={record && !multipart ? 'put' : 'post'}
                className="max-w-xl space-y-5 rounded-xl border p-6 [&_label]:grid [&_label]:gap-2 [&_label]:text-sm [&_label]:font-medium"
            >
                {({ errors, processing }) => (
                    <>
                        {multipart && record && (
                            <input type="hidden" name="_method" value="put" />
                        )}
                        <label>
                            Name
                            <Input
                                name="name"
                                required
                                maxLength={255}
                                defaultValue={record?.name}
                            />
                            <InputError message={errors.name} />
                        </label>
                        {children(errors)}
                        <div className="flex gap-2">
                            <Button disabled={processing}>
                                {record
                                    ? 'Save changes'
                                    : 'Create ' + section.label}
                            </Button>
                            <Button asChild variant="outline">
                                <Link href={section.path}>Cancel</Link>
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </Page>
    );
}
export function Details({
    section,
    record,
    children,
    canDelete = true,
}: {
    section: Section;
    record: { id: number; name: string; created_at: string | null };
    children: ReactNode;
    canDelete?: boolean;
}) {
    const url = section.path + '/' + record.id;
    return (
        <Page
            title={record.name}
            action={
                <Button asChild>
                    <Link href={url + '/edit'}>Edit {section.label}</Link>
                </Button>
            }
        >
            <dl className="space-y-2 rounded-xl border p-6 [&>dd]:mb-5 [&>dd]:break-words [&>dt]:text-sm [&>dt]:text-muted-foreground">
                {children}
                <dt>Created</dt>
                <dd>{record.created_at?.slice(0, 10) ?? '—'}</dd>
            </dl>
            <div className="flex justify-between">
                <Link href={section.path}>
                    ← All {section.title.toLowerCase()}
                </Link>
                {canDelete && (
                    <Form
                        action={url}
                        method="delete"
                        onBefore={() =>
                            window.confirm(
                                'Permanently delete ' +
                                    record.name +
                                    '? This cannot be undone. ',
                            )
                        }
                    >
                        {({ processing, errors }) => (
                            <>
                                <InputError message={errors.category} />
                                <Button
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    Delete {section.label}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </Page>
    );
}
