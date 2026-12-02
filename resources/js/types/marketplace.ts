// Shapes of the JSON returned by the Laravel API (see app/Http/Resources).

export type ProductCard = {
    id: number;
    name: string;
    slug: string;
    cover_image_url: string | null;
    platform: string;
    region: string;
    genre: string;
    price_cents: number | null;
    original_price_cents: number | null;
    discount_percent: number | null;
    offers_count: number;
};

export type Offer = {
    id: number;
    price_cents: number;
    original_price_cents: number | null;
    discount_percent: number | null;
    in_stock: boolean;
    stock: number;
    seller: { id: number; name: string; rating: number };
};

export type ProductDetail = {
    id: number;
    name: string;
    slug: string;
    description: string;
    cover_image_url: string | null;
    platform: string;
    region: string;
    genre: string;
    release_date: string | null;
    offers: Offer[];
};

export type HomeBlock = {
    slug: string;
    type: 'banner' | 'product_list';
    title: string | null;
    subtitle: string | null;
    payload: {
        badge?: string;
        cta_label?: string;
        cta_url?: string;
        image_url?: string;
    } | null;
    products: ProductCard[];
};

export type FilterOption = { value: string; count: number };

export type FilterOptions = {
    platforms: FilterOption[];
    regions: FilterOption[];
    price: { min_cents: number; max_cents: number };
    sorts: { value: string; label: string }[];
};

export type Paginated<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};

export type CartLineStatus =
    | 'ok'
    | 'sold_out'
    | 'insufficient_stock'
    | 'not_found';

export type CartLine = {
    offer_id: number;
    quantity: number;
    status: CartLineStatus;
    stock?: number;
    unit_price_cents?: number;
    original_price_cents?: number | null;
    line_total_cents?: number;
    product?: {
        name: string;
        slug: string;
        cover_image_url: string | null;
        platform: string;
        region: string;
    };
    seller?: { name: string; rating: number };
};

export type CartPricing = {
    lines: CartLine[];
    total_cents: number;
    can_checkout: boolean;
};

export type OrderItem = {
    id: number;
    price_cents: number;
    product: {
        name: string;
        slug: string;
        cover_image_url: string | null;
        platform: string;
        region: string;
    };
    seller: { name: string };
    /** Only present on the single-order endpoint, for the order's owner. */
    key?: string;
};

export type Order = {
    id: number;
    total_cents: number;
    status: string;
    payment_status: string;
    created_at: string;
    items: OrderItem[];
};
