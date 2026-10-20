import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            branding: {
                site_name: string;
                logo_url: string | null;
                primary_color: string;
                accent_color: string;
                welcome_heading: string;
                welcome_message: string;
                footer_text: string;
                support_email: string;
                landing_hero_position_x: number;
                landing_hero_position_y: number;
                landing_hero_zoom: number;
            };
            auth: Auth;
            registrationEnabled: boolean;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
