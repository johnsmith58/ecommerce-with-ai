import { Details, layout, categories } from '@/components/management';
import type { Category } from '@/components/management';
export default function CategoryDetails({ category }: { category: Category }) {
    return (
        <Details section={categories} record={category}>
            <dt>Description</dt>
            <dd className="whitespace-pre-wrap">
                {category.description ?? 'No description'}
            </dd>
        </Details>
    );
}
CategoryDetails.layout = layout(categories);
