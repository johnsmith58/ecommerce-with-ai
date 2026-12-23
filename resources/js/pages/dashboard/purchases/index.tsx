import { Page, layout } from '@/components/management';
import PurchaseHistory from '@/components/purchases/purchase-history';
import type { HistoryProps } from '@/components/purchases/purchase-history';

export default function Purchases(props: HistoryProps) {
    return (
        <Page title="Purchases">
            <PurchaseHistory {...props} />
        </Page>
    );
}
Purchases.layout = layout({
    title: 'Purchases',
    path: '/dashboard/purchases',
    label: 'purchase',
});
