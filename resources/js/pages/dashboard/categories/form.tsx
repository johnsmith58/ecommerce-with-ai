import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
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
                <div className="grid gap-2">
                    <Label htmlFor="description">Description (optional)</Label>
                    <Textarea
                        id="description"
                        name="description"
                        rows={5}
                        maxLength={2000}
                        defaultValue={category?.description ?? ''}
                    />
                    <InputError message={errors.description} />
                </div>
            )}
        </Editor>
    );
}
CategoryForm.layout = layout(categories);
