export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    ativo: boolean;
    master: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type CoralResumo = { id: number; nome: string };

export type Auth = {
    user: User;
    /** Chaves de permissão no coral atual (ex.: "coralistas.ver"). */
    permissoes: string[];
    /** Naipe que um perfil "só o próprio naipe" enxerga; null para os outros ou sem liderança. */
    naipeRestrito: number | null;
    restritoAoNaipe: boolean;
    /** Perfil administrador do coral (ou administrador geral): acesso total no coral. */
    administraCoral: boolean;
    /** Administrador geral da plataforma: cria corais e entra em qualquer um. */
    administradorGeral: boolean;
    /** Nome do perfil no coral atual. */
    perfil: string | null;
    coral: CoralResumo | null;
    /** Corais em que a pessoa pode entrar. */
    corais: CoralResumo[];
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
