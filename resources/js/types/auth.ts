export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    perfil: 'admin' | 'regente' | 'secretaria' | 'chefe_naipe';
    ativo: boolean;
    master: boolean;
    coralista_id: number | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Naipe que o chefe de naipe lidera; null para os outros perfis ou sem liderança. */
    naipeLiderado: number | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
