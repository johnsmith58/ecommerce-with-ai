import { Badge } from '@/components/ui/badge';
import { TableCell } from '@/components/ui/table';
import { layout, Listing, products } from '@/components/management';
import type { Filters, PageData, Product } from '@/components/management';
export default function Products({
    products: page,
    search,
    sort,
}: Filters & { products: PageData<Product> }) {
    return (
        <Listing
            section={products}
            page={page}
            search={search}
            sort={sort}
            placeholder="Search products by name"
            columns={['Cover', 'Categories', 'Price', 'Stock']}
            cells={(product) => (
                <>
                    <TableCell>
                        <img
                            className="size-12 rounded-md object-cover"
                            src={'/storage/' + product.images[0]}
                            alt=""
                        />
                    </TableCell>
                    <TableCell className="max-w-xs whitespace-normal">
                        {product.categories.map((c) => c.name).join(', ')}
                    </TableCell>
                    <TableCell className="tabular-nums">
                        {product.price ?? 'Not set'}
                    </TableCell>
                    <TableCell>
                        {product.stock_quantity || (
                            <Badge variant="secondary">Out of stock</Badge>
                        )}
                    </TableCell>
                </>
            )}
        />
    );
}
Products.layout = layout(products);
