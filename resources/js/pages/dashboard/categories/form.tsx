import InputError from '@/components/input-error';
import { Editor, layout, categories } from '@/components/management';
import type { Category } from '@/components/management';
export default function CategoryForm({
    category,
}: {
    category: Category | null;
}) {
    return (
        <Editor section={categories} record={category}>
            {(errors) => (
                <label>
                    Description (optional)
                    <textarea
                        name="description"
                        rows={5}
                        maxLength={2000}
                        defaultValue={category?.description ?? ''}
                        className="rounded-md border bg-background p-3"
                    />
                    <InputError message={errors.description} />
                </label>
            )}
        </Editor>
    );
}
CategoryForm.layout = layout(categories);
