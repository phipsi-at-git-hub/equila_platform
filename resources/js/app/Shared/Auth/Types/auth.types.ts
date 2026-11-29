export interface AuthUser {
    id: string;
    username: string;
}

export interface AuthProps {
    user: AuthUser | null;
}
