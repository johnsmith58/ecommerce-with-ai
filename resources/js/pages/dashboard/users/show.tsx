import PurchaseHistory from '@/components/purchases/purchase-history';
import type { HistoryProps } from '@/components/purchases/purchase-history';
import { Badge } from '@/components/ui/badge';
import { Details, layout, users } from '@/components/management';
import type { Member } from '@/components/management';
export default function UserDetails({
    user,
    ...history
}: { user: Member } & HistoryProps) {
    return (
        <Details
            afterDetails={<PurchaseHistory {...history} userId={user.id} />}
            section={users}
            record={user}
            canDelete={!user.is_admin}
        >
            <dt>Email</dt>
            <dd>{user.email}</dd>
            <dt>Verification</dt>
            <dd>
                <Badge
                    variant={user.email_verified_at ? 'secondary' : 'outline'}
                >
                    {user.email_verified_at ? 'Verified' : 'Pending'}
                </Badge>
            </dd>
            <dt>Access</dt>
            <dd>{user.is_admin ? 'Admin' : 'Member'}</dd>
        </Details>
    );
}
UserDetails.layout = layout(users);
