import { TableCell } from '@/components/ui/table';
import { Listing, layout, users } from '@/components/management';
import type { Filters, Member, PageData } from '@/components/management';
import { Badge } from '@/components/ui/badge';
export default function Users({
    users: page,
    search,
    sort,
}: Filters & { users: PageData<Member> }) {
    return (
        <Listing
            section={users}
            page={page}
            search={search}
            sort={sort}
            placeholder="Search by name or email"
            columns={['Email', 'Access', 'Verification']}
            cells={(user) => (
                <>
                    <TableCell>{user.email}</TableCell>
                    <TableCell>{user.is_admin ? 'Admin' : 'Member'}</TableCell>
                    <TableCell>
                        <Badge
                            variant={
                                user.email_verified_at ? 'secondary' : 'outline'
                            }
                        >
                            {user.email_verified_at ? 'Verified' : 'Pending'}
                        </Badge>
                    </TableCell>
                </>
            )}
        />
    );
}
Users.layout = layout(users);
