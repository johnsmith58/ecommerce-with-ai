import { Label } from '@/components/ui/label';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Select,
    SelectTrigger,
    SelectContent,
    SelectItem,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableHeader,
    TableRow,
    TableHead,
    TableCell,
} from '@/components/ui/table';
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
    price: string | null;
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
                <div className="[&>header]:mb-0">
                    <Heading title={title} />
                </div>
                {action}
            </div>
            {typeof status === 'string' && (
                <Alert role="status">
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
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
                <Select name="sort" defaultValue={sort}>
                    <SelectTrigger aria-label="Sort by" className="w-40">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="name">Name (A–Z)</SelectItem>
                        <SelectItem value="newest">Newest first</SelectItem>
                    </SelectContent>
                </Select>
                <Button variant="outline">Apply</Button>
                <Button asChild variant="ghost">
                    <Link href={section.path}>Reset</Link>
                </Button>
            </Form>
            <Card className="gap-0 overflow-hidden py-0">
                <Table>
                    <TableHeader className="bg-muted/50">
                        <TableRow>
                            {['Name', ...columns, 'Created', 'Actions'].map(
                                (label) => (
                                    <TableHead key={label}>{label}</TableHead>
                                ),
                            )}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {page.data.map((row) => {
                            const url = section.path + '/' + row.id;
                            return (
                                <TableRow key={row.id}>
                                    <TableCell>
                                        <Link
                                            className="font-medium hover:underline"
                                            href={url}
                                        >
                                            {row.name}
                                        </Link>
                                    </TableCell>
                                    {cells(row)}
                                    <TableCell>
                                        {row.created_at?.slice(0, 10) ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={url}>View</Link>
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <Link href={url + '/edit'}>
                                                Edit
                                            </Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            );
                        })}
                    </TableBody>
                </Table>
                {!page.data.length && (
                    <p className="p-8 text-center text-muted-foreground">
                        No results found.
                    </p>
                )}
            </Card>
            <div className="flex items-center gap-3 text-sm">
                <span className="mr-auto">
                    {page.total} results · Page {page.current_page}
                </span>
                {page.prev_page_url && (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={page.prev_page_url}>Previous</Link>
                    </Button>
                )}
                {page.next_page_url && (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={page.next_page_url}>Next</Link>
                    </Button>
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
            <Card className="max-w-2xl">
                <CardContent>
                    <Form
                        action={url}
                        method={record && !multipart ? 'put' : 'post'}
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                {multipart && record && (
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="put"
                                    />
                                )}
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        maxLength={255}
                                        defaultValue={record?.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>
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
                </CardContent>
            </Card>
        </Page>
    );
}
export function Details({
    section,
    record,
    children,
    canDelete = true,
    afterDetails,
}: {
    section: Section;
    record: { id: number; name: string; created_at: string | null };
    children: ReactNode;
    canDelete?: boolean;
    afterDetails?: ReactNode;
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
            <Card>
                <CardContent>
                    <dl className="space-y-2 [&>dd]:mb-5 [&>dd]:break-words [&>dt]:text-sm [&>dt]:text-muted-foreground">
                        {children}
                        <dt>Created</dt>
                        <dd>{record.created_at?.slice(0, 10) ?? '—'}</dd>
                    </dl>
                </CardContent>
            </Card>
            {afterDetails}
            <div className="flex justify-between">
                <Button variant="outline" asChild>
                    <Link href={section.path}>
                        ← All {section.title.toLowerCase()}
                    </Link>
                </Button>
                {canDelete && (
                    <Dialog>
                        <DialogTrigger asChild>
                            <Button variant="destructive">
                                Delete {section.label}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>
                                    Delete {section.label}?
                                </DialogTitle>
                                <DialogDescription>
                                    This permanently deletes {record.name}. This
                                    action cannot be undone.
                                </DialogDescription>
                            </DialogHeader>
                            <Form action={url} method="delete">
                                {({ processing, errors }) => (
                                    <div className="space-y-4">
                                        <InputError message={errors.category} />
                                        <DialogFooter>
                                            <DialogClose asChild>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                >
                                                    Cancel
                                                </Button>
                                            </DialogClose>
                                            <Button
                                                disabled={processing}
                                                variant="destructive"
                                            >
                                                Delete {section.label}
                                            </Button>
                                        </DialogFooter>
                                    </div>
                                )}
                            </Form>
                        </DialogContent>
                    </Dialog>
                )}
            </div>
        </Page>
    );
}
