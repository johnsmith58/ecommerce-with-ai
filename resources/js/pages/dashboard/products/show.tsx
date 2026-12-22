import { Badge } from '@/components/ui/badge';
import { Link } from '@inertiajs/react';
import { Details, layout, products, categories } from '@/components/management';
import type { Product } from '@/components/management';
export default function ProductDetails({ product }: { product: Product }) {
    return (
        <Details record={product} section={products}>
            <dt>Images</dt>
            <dd className="flex flex-wrap gap-3">
                {product.images.map((image, i) => (
                    <figure key={image}>
                        <img
                            className="size-44 rounded-lg border object-contain"
                            src={'/storage/' + image}
                            alt={product.name + ' ' + (i + 1)}
                        />
                        {i === 0 && (
                            <figcaption className="mt-1 text-center text-sm font-medium">
                                <Badge>Cover</Badge>
                            </figcaption>
                        )}
                    </figure>
                ))}
            </dd>
            <dt>Price</dt>
            <dd>{product.price ?? 'Not set'}</dd>
            <dt>Stock quantity</dt>
            <dd>{product.stock_quantity}</dd>
            <dt>Categories</dt>
            <dd className="flex flex-wrap gap-2">
                {product.categories.map((c) => (
                    <Badge key={c.id} variant="secondary" asChild>
                        <Link href={categories.path + '/' + c.id}>
                            {c.name}
                        </Link>
                    </Badge>
                ))}
            </dd>
            <dt>Description</dt>
            <dd className="whitespace-pre-wrap">{product.description}</dd>
        </Details>
    );
}
ProductDetails.layout = layout(products);
