import { Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Editor, layout, products, Page } from '@/components/management';
import type { Product } from '@/components/management';
import { Input } from '@/components/ui/input';

export default function ProductForm({
    product,
    categories,
    uploadLimit,
}: {
    product: Product | null;
    categories: Product['categories'];
    uploadLimit: number;
}) {
    const [hasFiles, setHasFiles] = useState(false);
    if (!categories.length)
        return (
            <Page title="Add product">
                <Link href="/dashboard/categories/create" className="underline">
                    Create a category first
                </Link>
            </Page>
        );
    return (
        <Editor section={products} record={product} multipart>
            {(errors) => (
                <>
                    <label>
                        Stock quantity
                        <Input
                            name="stock_quantity"
                            type="number"
                            min={0}
                            max={4294967295}
                            required
                            defaultValue={product?.stock_quantity}
                        />
                        <InputError message={errors.stock_quantity} />
                    </label>
                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            Categories · Select one or more
                        </legend>
                        <div className="grid max-h-48 gap-2 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
                            {categories.map((c) => (
                                <label
                                    key={c.id}
                                    className="grid-cols-[auto_1fr] items-center"
                                >
                                    <input
                                        type="checkbox"
                                        name="category_ids[]"
                                        value={c.id}
                                        defaultChecked={product?.categories.some(
                                            (item) => item.id === c.id,
                                        )}
                                    />
                                    {c.name}
                                </label>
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
                    <label>
                        Product description
                        <textarea
                            className="rounded-md border bg-background p-3"
                            rows={5}
                            name="description"
                            required
                            maxLength={10000}
                            defaultValue={product?.description}
                        />
                        <InputError message={errors.description} />
                    </label>
                    {product && (
                        <div className="flex flex-wrap gap-2">
                            {product.images.map((path) => (
                                <img
                                    key={path}
                                    src={'/storage/' + path}
                                    className="size-20 rounded-md object-cover"
                                    alt={product.name}
                                />
                            ))}
                        </div>
                    )}
                    <label>
                        {product
                            ? 'Replace images (optional)'
                            : 'Product images'}
                        <Input
                            type="file"
                            name={hasFiles ? 'images[]' : undefined}
                            multiple
                            required={!product}
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) => {
                                const input = event.currentTarget;
                                const files = Array.from(input.files ?? []);
                                setHasFiles(files.length > 0);
                                input.setCustomValidity(
                                    files.length > 8
                                        ? 'Choose up to 8 images.'
                                        : files.some((f) => f.size > 2097152)
                                          ? 'Each image must be 2 MB or smaller.'
                                          : files.reduce(
                                                  (sum, file) =>
                                                      sum + file.size,
                                                  0,
                                              ) > uploadLimit
                                            ? 'Combined images exceed the upload limit.'
                                            : '',
                                );
                            }}
                        />
                        <span className="text-xs text-muted-foreground">
                            Up to 8 JPG, PNG or WebP files. 2 MB each,{' '}
                            {Math.floor((uploadLimit / 1048576) * 100) / 100} MB
                            total.{' '}
                            {product &&
                                'Leave empty to keep the current gallery.'}
                        </span>
                        <InputError
                            message={
                                errors.images ??
                                Object.entries(errors).find(([key]) =>
                                    key.startsWith('images.'),
                                )?.[1]
                            }
                        />
                    </label>
                </>
            )}
        </Editor>
    );
}
ProductForm.layout = layout(products);
