export type User = {
    id: number;
    member_id?: string | null;
    name: string;
    email: string;
    role: string;
    canonical_role?: string;
    permissions?: string[];
    giving_permissions?: string[];
};

export type PageProps<T extends Record<string, unknown> = {}> = T & {
    app?: {
        name: string;
        organization: string;
        support_email: string;
    };
    features?: {
        outreach?: boolean;
        prayer?: boolean;
        testimonies?: boolean;
        giving: boolean;
        donations: boolean;
        finance_portal?: boolean;
    };
    auth: {
        user: User | null;
    };
    flash: {
        success?: string;
        error?: string;
        status?: string;
    };
    errors: Record<string, string>;
};

export type LinkItem = { url: string | null; label: string; active: boolean };

export type Paginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: LinkItem[];
};

export type Paginated<T> = Paginator<T>;

export type Member = {
    id: string;
    first_name: string;
    last_name: string;
    full_name: string;
    initials: string;
    donor_alias?: string;
    email?: string;
    phone?: string;
    status: string;
    gender?: string;
    age?: number;
    date_of_birth?: string;
    join_date?: string;
    address?: string;
    city?: string;
    state?: string;
    postal_code?: string;
    role: string;
    photo_url?: string | null;
    passport_photo?: string | null;
    emergency_contact_name?: string;
    emergency_contact_phone?: string;
    notes?: string;
    household?: { id: string; name: string };
    ministry_groups?: { id: string; name: string }[];
    attendance_records?: any[];
    donations?: any[];
    communications?: any[];
    pastoral_notes?: any[];
};
