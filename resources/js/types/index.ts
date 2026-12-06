export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: 'admin' | 'manager' | 'customer' | null;
    role_label: string | null;
    permissions: string[];
}

export interface ExpiryAlertSummary {
    expiring_soon_count: number;
    expired_count: number;
    total_attention_count: number;
    unread_notifications_count: number;
}

export interface SharedPageProps {
    appName: string;
    auth: {
        user: AuthUser | null;
    };
    alerts: ExpiryAlertSummary | null;
    flash: {
        success: string | null;
        error: string | null;
        warning: string | null;
    };
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

export interface Category {
    id: number;
    name: string;
    slug: string;
    default_has_expiry: boolean;
    description: string | null;
    products_count?: number;
}

export interface Brand {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    products_count?: number;
}

export interface Product {
    id: number;
    sku: string;
    barcode: string | null;
    category_id: number;
    brand_id: number;
    name: string;
    product_type: string | null;
    variant: string | null;
    has_expiry: boolean;
    buy_price: number;
    sell_price: number;
    min_stock_threshold: number;
    sellable_stock: number;
    is_low_stock: boolean;
    notes: string | null;
    is_active: boolean;
    category?: Pick<Category, 'id' | 'name' | 'slug' | 'default_has_expiry'>;
    brand?: Pick<Brand, 'id' | 'name' | 'slug'>;
}

export interface PublicProduct {
    id: number;
    sku: string;
    name: string;
    product_type: string | null;
    variant: string | null;
    sell_price: number;
    sellable_stock: number;
    stock_status: 'available' | 'low_stock' | 'out_of_stock';
    notes: string | null;
    category?: Pick<Category, 'id' | 'name' | 'slug'>;
    brand?: Pick<Brand, 'id' | 'name' | 'slug'>;
}

export interface ProductBatchItem {
    id: number;
    batch_code: string;
    expired_date: string | null;
    expired_date_formatted: string | null;
    days_left: number | null;
    qty_initial: number;
    qty_remaining: number;
    unit_cost: number;
    received_at: string | null;
    status: string;
    status_label: string;
    alert_tier: string;
}

export interface Supplier {
    id: number;
    code: string;
    name: string;
    contact_person: string | null;
    phone: string;
    email: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
    purchases_count?: number;
}

export interface Customer {
    id: number;
    user_id: number | null;
    code: string;
    name: string;
    phone: string | null;
    email: string | null;
    address: string | null;
    notes: string | null;
    is_active: boolean;
    sales_count?: number;
    user?: { id: number; email: string } | null;
}
