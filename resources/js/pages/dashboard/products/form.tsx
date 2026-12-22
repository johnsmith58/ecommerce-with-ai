import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Link } from '@inertiajs/react';
import ProductGallery from '@/components/product-gallery';
import InputError from '@/components/input-error';
import { Editor, layout, products, Page } from '@/components/management';
import type { Product } from '@/components/management';
import { Input } from '@/components/ui/input';

export default function ProductForm({
    product,
    categories,
    uploadLimit,
    canGenerate,
}: {
    product: Product | null;
    categories: Product['categories'];
    uploadLimit: number;
    canGenerate: boolean;
}) {
    if (!categories.length)
        return (
            <Page title="Add product">
                <Button asChild>
                    <Link href="/dashboard/categories/create">
                        Create a category first
                    </Link>
                </Button>
            </Page>
        );
    return (
        <Editor section={products} record={product} multipart>
            {(errors) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="price">Price</Label>
                        <Input
                            id="price"
                            name="price"
                            type="number"
                            min="0"
                            max="9999999999.99"
                            step="0.01"
                            required
                            placeholder="0.00"
                            defaultValue={product?.price ?? ''}
                        />
                        <InputError message={errors.price} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="stock_quantity">Stock quantity</Label>
                        <Input
                            id="stock_quantity"
                            name="stock_quantity"
                            type="number"
                            min={0}
                            max={4294967295}
                            required
                            defaultValue={product?.stock_quantity}
                        />
                        <InputError message={errors.stock_quantity} />
                    </div>
                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            Categories · Select one or more
                        </legend>
                        <div className="grid max-h-48 gap-2 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
                            {categories.map((c) => (
                                <div
                                    key={c.id}
                                    className="flex items-center gap-2"
                                >
                                    <Checkbox
                                        id={'category-' + c.id}
                                        name="category_ids[]"
                                        value={String(c.id)}
                                        defaultChecked={product?.categories.some(
                                            (item) => item.id === c.id,
                                        )}
                                    />
                                    <Label htmlFor={'category-' + c.id}>
                                        {c.name}
                                    </Label>
                                </div>
                            ))}
                        </div>
                        <InputError
                            message={
                                errors.category_ids ??
                                Object.entries(errors).find(([key]) =>
                                    key.startsWith('category_ids.'),
                                )?.[1]
                            }
                        />
                    </fieldset>
                    <div className="grid gap-2">
                        <Label htmlFor="description">Product description</Label>
                        <Textarea
                            rows={5}
                            id="description"
                            name="description"
                            required
                            maxLength={10000}
                            defaultValue={product?.description}
                        />
                        <InputError message={errors.description} />
                    </div>
                    <ProductGallery
                        canGenerate={canGenerate}
                        images={product?.images ?? []}
                        uploadLimit={uploadLimit}
                        errors={errors}
                    />
                </>
            )}
        </Editor>
    );
}
ProductForm.layout = layout(products);
