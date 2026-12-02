import { Link } from '@inertiajs/react';
import {
    ArrowLeftRight,
    ChartNoAxesCombined,
    FileText,
    ShieldCheck,
    UserRoundCog,
} from 'lucide-react';
import './AdminPages.css';

type AdminArea = 'giving' | 'ledger' | 'reconciliation' | 'users' | 'member-accounts';

const items = [
    {
        key: 'giving' as const,
        label: 'Giving overview',
        detail: 'Stewardship analytics',
        href: '/admin/giving',
        icon: ChartNoAxesCombined,
    },
    {
        key: 'ledger' as const,
        label: 'Contribution ledger',
        detail: 'Entries, pledges & inquiries',
        href: '/admin/giving/contributions',
        icon: FileText,
    },
    {
        key: 'reconciliation' as const,
        label: 'Reconciliation',
        detail: 'Verification & disputes',
        href: '/admin/giving/reconciliation',
        icon: ArrowLeftRight,
    },
    {
        key: 'users' as const,
        label: 'Application users',
        detail: 'Roles & permissions',
        href: '/admin/users',
        icon: ShieldCheck,
    },
    {
        key: 'member-accounts' as const,
        label: 'Member accounts',
        detail: 'Invitations & access',
        href: '/admin/member-accounts',
        icon: UserRoundCog,
    },
];

export default function AdminModuleNav({ current }: { current: AdminArea }) {
    return (
        <nav className="admin-module-nav" aria-label="Administration sections">
            {items.map(({ key, label, detail, href, icon: Icon }) => (
                <Link
                    key={key}
                    href={href}
                    className={`admin-module-link ${current === key ? 'active' : ''}`}
                    aria-current={current === key ? 'page' : undefined}
                >
                    <span className="admin-module-icon" aria-hidden="true">
                        <Icon />
                    </span>
                    <span className="admin-module-copy">
                        <strong>{label}</strong>
                        <small>{detail}</small>
                    </span>
                </Link>
            ))}
        </nav>
    );
}
