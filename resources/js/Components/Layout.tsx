import React, { useEffect, lazy, Suspense } from 'react';
import { usePage } from '@inertiajs/react';
import Navbar from './Navbar';
import { useAuthStore } from '@/store/auth';
import { setStoreCurrency } from '@/lib/utils';

const safeLazy = <T extends React.ComponentType<any>>(
    loader: () => Promise<{ default: T }>
) => lazy(() => loader().catch(() => ({ default: (() => null) as unknown as T })));

const Footer = safeLazy(() => import('./Footer'));
const CookieConsent = safeLazy(() => import('./CookieConsent'));
const AuthModal = safeLazy(() => import('./auth/AuthModal'));
const QuickViewModal = safeLazy(() => import('./product/QuickViewModal'));
const CartDrawer = safeLazy(() => import('./cart/CartDrawer').then(m => ({ default: m.CartDrawer })));

// A mock context provider for Settings, since some components might still use it
export const SettingsContext = React.createContext({});
export const useSettings = () => React.useContext(SettingsContext);

export default function Layout({ children }: { children: React.ReactNode }) {
    const { settings } = usePage().props as any;

    setStoreCurrency(
        settings?.general?.default_currency || settings?.default_currency,
        settings?.general?.currency_symbol || settings?.currency_symbol
    );

    useEffect(() => {
        useAuthStore.getState().checkAuth();
        
        const handleVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                useAuthStore.getState().checkAuth();
            }
        };
        document.addEventListener('visibilitychange', handleVisibilityChange);
        return () => document.removeEventListener('visibilitychange', handleVisibilityChange);
    }, []);

    const primary = settings?.primary_color || '#000000';
    const secondary = settings?.secondary_color || '#ffffff';
    const accent = settings?.accent_color || '#3b82f6';
    const headingFont = settings?.heading_font || 'Inter';
    const bodyFont = settings?.body_font || 'Inter';

    return (
        <SettingsContext.Provider value={settings}>
            <div
                className="min-h-screen antialiased flex flex-col"
                style={{
                    '--primary': primary,
                    '--secondary': secondary,
                    '--accent': accent,
                    '--font-heading': `"${headingFont}", sans-serif`,
                    '--font-body': `"${bodyFont}", sans-serif`,
                    background: secondary,
                    color: primary,
                } as React.CSSProperties}
            >
                <Navbar settings={settings} />
                <Suspense fallback={null}>
                    <CookieConsent />
                </Suspense>
                <main className={`flex-grow ${(settings?.mobile_nav_position || 'bottom') !== 'top' ? 'pb-[calc(3.5rem+env(safe-area-inset-bottom))] md:pb-0' : ''}`}>
                    {children}
                </main>
                <Suspense fallback={null}>
                    <Footer />
                    <AuthModal />
                    <QuickViewModal />
                    <CartDrawer />
                </Suspense>
            </div>
        </SettingsContext.Provider>
    );
}
