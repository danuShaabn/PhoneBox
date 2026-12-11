export type CategoryColor = 'lavender' | 'peach' | 'sky' | 'mint' | 'rose';

export type Category = {
    id: number;
    name: string;
    slug: string;
    color: CategoryColor;
    products_count?: number;
};

export type Brand = {
    id: number;
    name: string;
    slug: string;
    logo: string | null;
};

export type DeviceModel = {
    id: number;
    brand_id: number;
    name: string;
};

export type Product = {
    id: number;
    category_id: number;
    brand_id: number;
    name: string;
    slug: string;
    description: string;
    price: number;
    old_price: number | null;
    stock: number;
    color: string | null;
    storage_gb: number | null;
    specs: Record<string, string> | null;
    image: string | null;
    image_url: string | null;
    discount_percent: number | null;
    is_featured: boolean;
    created_at: string;
    category?: Category;
    brand?: Brand;
    device_models?: DeviceModel[];
};

/** Răspunsul lui `->paginate()` din Laravel. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};

/** Filtrele din catalog, așa cum stau în URL. */
export type ProductFilters = {
    q?: string;
    category?: string;
    brand?: string[];
    min?: number | string;
    max?: number | string;
    storage?: (number | string)[];
    color?: string[];
    model?: number | string;
    in_stock?: boolean;
    sale?: boolean;
    sort?: string;
};

export type OrderStatus =
    | 'new'
    | 'confirmed'
    | 'shipped'
    | 'delivered'
    | 'cancelled';

export type OrderItem = {
    id: number;
    order_id: number;
    product_id: number | null;
    product_name: string;
    price: number;
    quantity: number;
    product?: Product | null;
};

export type Order = {
    id: number;
    user_id: number;
    customer_name: string;
    phone: string;
    address: string;
    city: string;
    payment_method: 'cash' | 'card';
    payment_label: string;
    comment: string | null;
    subtotal: number;
    shipping: number;
    total: number;
    status: OrderStatus;
    status_label: string;
    created_at: string;
    items?: OrderItem[];
    items_count?: number;
};

/** Un rând din coș, așa cum îl trimite CartService::lines(). */
export type CartLine = {
    product: Product;
    quantity: number;
    line_total: number;
};
