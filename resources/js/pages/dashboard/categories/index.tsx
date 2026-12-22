import { TableCell } from '@/components/ui/table';
import { Listing, layout, categories } from '@/components/management';
import type { Filters, Category, PageData } from '@/components/management';
export default function Categories({
    categories: page,
    search,
    sort,
}: Filters & { categories: PageData<Category> }) {
    return (
        <Listing
            section={categories}
            page={page}
            search={search}
            sort={sort}
            placeholder="Search by name"
            columns={['Description']}
            cells={(category) => (
                <TableCell className="max-w-xs truncate">
                    {category.description ?? '—'}
                </TableCell>
            )}
        />
    );
}
Categories.layout = layout(categories);
