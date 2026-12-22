import { Link } from '@inertiajs/react';
import { Details, layout, products, categories } from '@/components/management';
import type { Product } from '@/components/management';
export default function ProductDetails({ product }: { product: Product }) {
    return (
        <Details record={product} section={products}>
            <dt>Images</dt>
            <dd className="flex flex-wrap gap-3">
                {product.images.map((image, i) => (
                    <img
                        key={image}
                        className="size-44 rounded-lg border object-contain"
                        src={'/storage/' + image}
                        alt={product.name + ' ' + (i + 1)}
                    />
                ))}
            </dd>
            <dt>Stock quantity</dt>
            <dd>{product.stock_quantity}</dd>
            <dt>Categories</dt>
            <dd className="flex flex-wrap gap-2">
                {product.categories.map((c) => (
                    <Link
                        key={c.id}
                        className="rounded-full bg-muted px-3 py-1 text-sm hover:underline"
                        href={categories.path + '/' + c.id}
                    >
                        {c.name}
                    </Link>
                ))}
            </dd>
            <dt>Description</dt>
            <dd className="whitespace-pre-wrap">{product.description}</dd>
        </Details>
    );
}
ProductDetails.layout = layout(products);
