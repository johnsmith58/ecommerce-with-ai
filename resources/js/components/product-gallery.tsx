import GenerateProductImage from '@/components/generate-product-image';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Check, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';

function Preview({ image, index }: { image: string | File; index: number }) {
    const ref = useRef<HTMLImageElement>(null);
    useEffect(() => {
        if (typeof image === 'string' || !ref.current) return;
        const url = URL.createObjectURL(image);
        ref.current.src = url;
        return () => URL.revokeObjectURL(url);
    }, [image]);
    return (
        <img
            ref={ref}
            src={typeof image === 'string' ? '/storage/' + image : undefined}
            alt={
                typeof image === 'string'
                    ? 'Product image ' + (index + 1)
                    : image.name
            }
            className="aspect-square w-full rounded-md bg-muted object-contain"
        />
    );
}

export default function ProductGallery({
    canGenerate,
    images,
    uploadLimit,
    errors,
}: {
    canGenerate: boolean;
    images: string[];
    uploadLimit: number;
    errors: Record<string, string>;
}) {
    const [gallery, setGallery] = useState<(string | File)[]>(images);
    const [cover, setCover] = useState(0);
    const [warning, setWarning] = useState('');
    const upload = useRef<HTMLInputElement>(null);

    function update(next: (string | File)[]) {
        const files = next.filter(
            (item): item is File => typeof item !== 'string',
        );
        if (next.length > 8)
            return setWarning('Choose up to 8 images in total.');
        if (
            files.some(
                (file) =>
                    !['image/jpeg', 'image/png', 'image/webp'].includes(
                        file.type,
                    ) || file.size > 2097152,
            )
        )
            return setWarning(
                'Choose JPG, PNG or WebP images up to 2 MB each.',
            );
        if (files.reduce((total, file) => total + file.size, 0) > uploadLimit)
            return setWarning(
                'These files exceed the total upload limit. Choose smaller images.',
            );
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        if (upload.current) upload.current.files = transfer.files;
        setGallery(next);
        setWarning('');
        return true;
    }
    const hasUploads = gallery.some((item) => typeof item !== 'string');
    return (
        <fieldset className="space-y-3">
            <legend className="text-sm font-medium">
                Product images ({gallery.length}/8)
            </legend>
            <input type="hidden" name="cover_index" value={cover} />
            {images
                .filter((path) => !gallery.includes(path))
                .map((path) => (
                    <input
                        key={path}
                        type="hidden"
                        name="remove_images[]"
                        value={path}
                    />
                ))}
            <input
                ref={upload}
                type="file"
                hidden
                multiple
                name={hasUploads ? 'images[]' : undefined}
            />
            <div className="flex flex-wrap gap-2">
                <Input
                    className="min-w-44 flex-1"
                    type="file"
                    multiple
                    aria-label="Add product images"
                    accept="image/jpeg,image/png,image/webp"
                    disabled={gallery.length >= 8}
                    required={!gallery.length}
                    onChange={(event) => {
                        const input = event.currentTarget;
                        update([...gallery, ...Array.from(input.files ?? [])]);
                        input.value = '';
                    }}
                />
                {canGenerate && (
                    <GenerateProductImage
                        disabled={gallery.length >= 8}
                        onAdd={(file) => update([...gallery, file]) === true}
                    />
                )}
            </div>
            <p className="text-xs text-muted-foreground">
                Add one or more JPG, PNG or WebP images. 2 MB each,{' '}
                {Math.floor((uploadLimit / 1048576) * 100) / 100} MB per save.
                Select a cover below.
            </p>
            <InputError
                message={
                    warning ||
                    Object.entries(errors).find(([key]) =>
                        /^(images|remove_images|cover_index)(\.|$)/.test(key),
                    )?.[1]
                }
            />
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                {gallery.map((image, index) => (
                    <Card
                        key={typeof image === 'string' ? image : index}
                        className={
                            'gap-2 p-2 ' +
                            (cover === index ? 'border-primary' : '')
                        }
                    >
                        <Preview image={image} index={index} />
                        <div className="flex flex-wrap items-center justify-between gap-1">
                            <Button
                                type="button"
                                className="flex-1"
                                size="sm"
                                variant={
                                    index === cover ? 'default' : 'outline'
                                }
                                aria-pressed={index === cover}
                                onClick={() => setCover(index)}
                                aria-label={
                                    'Use image ' + (index + 1) + ' as cover'
                                }
                            >
                                {cover === index ? (
                                    <>
                                        <Check />
                                        Cover
                                    </>
                                ) : (
                                    'Set cover'
                                )}
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                type="button"
                                className="text-destructive"
                                aria-label={'Remove image ' + (index + 1)}
                                onClick={() => {
                                    update(
                                        gallery.filter((_, i) => i !== index),
                                    );
                                    setCover(
                                        index === cover
                                            ? 0
                                            : index < cover
                                              ? cover - 1
                                              : cover,
                                    );
                                }}
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </Card>
                ))}
            </div>
        </fieldset>
    );
}
