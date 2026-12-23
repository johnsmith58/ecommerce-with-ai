import { Form, Link } from '@inertiajs/react';
import type { PageData } from '@/components/management';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableHead,
    TableHeader,
    TableRow,
    TableCell,
} from '@/components/ui/table';
import InputError from '@/components/input-error';

type Invoice = {
    id: number;
    number: string;
    customer_name: string;
    customer_email: string;
    user_id: number | null;
    purchased_at: string;
    subtotal: string;
    discount: string;
    discount_type: 'percentage' | 'fixed';
    discount_value: string;
    total: string;
    items: {
        id: number;
        product_name: string;
        product: { images: string[] } | null;
        unit_price: string;
        quantity: number;
        line_total: string;
    }[];
};
export type HistoryProps = {
    invoices: PageData<Invoice>;
    summary: {
        count: number;
        customers: number;
        quantity: number;
        spent: string;
    };
    filters: {
        q?: string;
        customer?: string;
        from?: string;
        to?: string;
        sort: 'oldest' | 'newest';
    };
    customers?: { id: number; name: string; email: string }[];
};

function Discount({ invoice }: { invoice: Invoice }) {
    return (
        <span className="tabular-nums">
            {invoice.discount_type === 'percentage' && (
                <Badge variant="secondary" className="mr-2">
                    {Number(invoice.discount_value)}%
                </Badge>
            )}
            {invoice.discount}
        </span>
    );
}

function InvoiceDetails({ invoice }: { invoice: Invoice }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="link" className="px-0">
                    {invoice.number}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Invoice {invoice.number}</DialogTitle>
                    <DialogDescription>
                        {invoice.customer_name} · {invoice.customer_email} ·{' '}
                        {invoice.purchased_at}
                    </DialogDescription>
                </DialogHeader>
                <Table>
                    <TableHeader>
                        <TableRow>
                            {['Product', 'Qty', 'Unit price', 'Line total'].map(
                                (title) => (
                                    <TableHead key={title}>{title}</TableHead>
                                ),
                            )}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {invoice.items.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell>
                                    <div className="flex items-center gap-3">
                                        {item.product?.images[0] && (
                                            <img
                                                className="size-10 rounded-md object-cover"
                                                src={
                                                    '/storage/' +
                                                    item.product.images[0]
                                                }
                                                alt=""
                                            />
                                        )}
                                        {item.product_name}
                                    </div>
                                </TableCell>
                                <TableCell>{item.quantity}</TableCell>
                                <TableCell>{item.unit_price}</TableCell>
                                <TableCell>{item.line_total}</TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                <dl className="ml-auto grid w-full max-w-xs grid-cols-2 gap-y-3 text-sm tabular-nums [&>dd]:text-right">
                    <dt>Subtotal</dt>
                    <dd>{invoice.subtotal}</dd>
                    <dt>Discount</dt>
                    <dd>
                        − <Discount invoice={invoice} />
                    </dd>
                    <dt className="border-t pt-3 font-semibold">
                        Invoice total
                    </dt>
                    <dd className="border-t pt-3 font-semibold">
                        {invoice.total}
                    </dd>
                </dl>
            </DialogContent>
        </Dialog>
    );
}

export default function PurchaseHistory({
    invoices,
    summary,
    customers,
    filters,
    userId,
}: HistoryProps & { userId?: number }) {
    const path = userId ? '/dashboard/users/' + userId : '/dashboard/purchases';
    const metrics = [
        ['Invoices', summary.count],
        userId
            ? ['Units purchased', summary.quantity]
            : ['Unique customers', summary.customers],
        [userId ? 'Total spent' : 'Net purchase value', summary.spent],
    ];
    return (
        <section className="space-y-4">
            {userId && (
                <h2 className="text-lg font-semibold">Purchase history</h2>
            )}
            <div className="grid gap-3 sm:grid-cols-3">
                {metrics.map(([label, value]) => (
                    <Card key={label}>
                        <CardHeader>
                            <CardDescription>{label}</CardDescription>
                            <CardTitle className="text-2xl tabular-nums">
                                {value}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                ))}
            </div>
            <Form
                key={JSON.stringify(filters)}
                action={path}
                method="get"
                className="flex flex-wrap items-end gap-3"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid min-w-48 flex-1 gap-2">
                            <Label htmlFor="purchase-search">
                                Search invoices
                            </Label>
                            <Input
                                id="purchase-search"
                                name="q"
                                placeholder="Invoice, product or customer"
                                maxLength={255}
                                defaultValue={filters.q ?? ''}
                            />
                        </div>
                        {customers && (
                            <div className="grid gap-2">
                                <Label htmlFor="purchase-customer">
                                    Customer
                                </Label>
                                <Select
                                    name="customer"
                                    defaultValue={filters.customer || 'all'}
                                >
                                    <SelectTrigger
                                        className="w-52"
                                        id="purchase-customer"
                                    >
                                        <SelectValue placeholder="All customers" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            All customers
                                        </SelectItem>
                                        {customers.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {c.name} · {c.email}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}
                        {(['from', 'to'] as const).map((key) => (
                            <div key={key} className="grid gap-2">
                                <Label htmlFor={'purchase-' + key}>
                                    {key === 'from' ? 'From' : 'To'}
                                </Label>
                                <Input
                                    type="date"
                                    id={'purchase-' + key}
                                    name={key}
                                    defaultValue={filters[key] ?? ''}
                                />
                            </div>
                        ))}
                        <Select
                            name="sort"
                            defaultValue={
                                filters.sort === 'oldest' ? 'oldest' : 'newest'
                            }
                        >
                            <SelectTrigger aria-label="Sort invoices">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="newest">
                                    Newest first
                                </SelectItem>
                                <SelectItem value="oldest">
                                    Oldest first
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button disabled={processing}>Apply</Button>
                        <Button asChild variant="ghost">
                            <Link href={path}>Reset</Link>
                        </Button>
                        <InputError message={Object.values(errors)[0]} />
                    </>
                )}
            </Form>
            <Card className="gap-0 overflow-hidden py-0">
                <Table>
                    <TableHeader className="bg-muted/50">
                        <TableRow>
                            {[
                                'Invoice',
                                ...(userId ? [] : ['Customer']),
                                'Purchased',
                                'Products',
                                'Subtotal',
                                'Discount',
                                'Total',
                            ].map((h) => (
                                <TableHead key={h}>{h}</TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {invoices.data.map((invoice) => (
                            <TableRow key={invoice.id}>
                                <TableCell>
                                    <InvoiceDetails invoice={invoice} />
                                </TableCell>
                                {!userId && (
                                    <TableCell>
                                        {invoice.user_id ? (
                                            <Link
                                                className="hover:underline"
                                                href={
                                                    '/dashboard/users/' +
                                                    invoice.user_id
                                                }
                                            >
                                                {invoice.customer_name}
                                            </Link>
                                        ) : (
                                            invoice.customer_name
                                        )}
                                        <div className="text-xs text-muted-foreground">
                                            {invoice.customer_email}
                                        </div>
                                    </TableCell>
                                )}
                                <TableCell>{invoice.purchased_at}</TableCell>
                                <TableCell>
                                    {invoice.items[0]?.product_name}{' '}
                                    {invoice.items.length > 1 && (
                                        <Badge variant="secondary">
                                            +{invoice.items.length - 1}
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>{invoice.subtotal}</TableCell>
                                <TableCell>
                                    <Discount invoice={invoice} />
                                </TableCell>
                                <TableCell className="font-semibold">
                                    {invoice.total}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                {!invoices.data.length && (
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        No invoices found.
                    </CardContent>
                )}
            </Card>
            <div className="flex items-center gap-3 text-sm">
                <span className="mr-auto">
                    Page {invoices.current_page} · {invoices.total} invoices
                </span>
                {invoices.prev_page_url && (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={invoices.prev_page_url}>Previous</Link>
                    </Button>
                )}
                {invoices.next_page_url && (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={invoices.next_page_url}>Next</Link>
                    </Button>
                )}
            </div>
        </section>
    );
}
