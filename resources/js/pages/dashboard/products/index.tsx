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
            columns={['Image', 'Categories', 'Stock']}
            cells={(product) => (
                <>
                    <td>
                        <img
                            className="size-12 rounded-md object-cover"
                            src={'/storage/' + product.images[0]}
                            alt=""
                        />
                    </td>
                    <td className="max-w-xs whitespace-normal">
                        {product.categories.map((c) => c.name).join(', ')}
                    </td>
                    <td>{product.stock_quantity || 'Out of stock'}</td>
                </>
            )}
        />
    );
}
Products.layout = layout(products);
