export type User = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_admin: boolean;
};

export type Auth = {
    user: User | null;
};

export type Flash = {
    success: string | null;
    error: string | null;
};
