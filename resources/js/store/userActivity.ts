import { create } from 'zustand';
import { persist, createJSONStorage } from 'zustand/middleware';
import api from '@/lib/api';

function setBrowserCookie(name: string, value: string, days = 30) {
    if (typeof document === 'undefined') return;
    const expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
}

function getOrInitVisitorToken(): string {
    if (typeof window === 'undefined') return '';
    try {
        const existing = localStorage.getItem('vyora_visitor_token');
        if (existing) {
            setBrowserCookie('vyora_visitor_token', existing, 365);
            return existing;
        }
        const token = typeof crypto !== 'undefined' && crypto.randomUUID
            ? crypto.randomUUID()
            : 'v_' + Math.random().toString(36).substring(2) + Date.now().toString(36);
        localStorage.setItem('vyora_visitor_token', token);
        setBrowserCookie('vyora_visitor_token', token, 365);
        return token;
    } catch {
        return '';
    }
}

interface UserActivityState {
    visitorToken: string;
    viewedProductIds: number[];
    cartProductIds: number[];
    trackView: (productId: number, skuId?: number, metadata?: Record<string, any>) => void;
    trackAddToCart: (productId: number, skuId?: number, metadata?: Record<string, any>) => void;
    trackRemoveFromCart: (productId: number) => void;
    trackPurchase: (productIds: number[]) => void;
    syncWithServer: () => Promise<void>;
}

export const useUserActivityStore = create<UserActivityState>()(
    persist(
        (set, get) => ({
            visitorToken: getOrInitVisitorToken(),
            viewedProductIds: [],
            cartProductIds: [],

            trackView: (productId, skuId, metadata) => {
                if (!productId) return;
                const token = get().visitorToken || getOrInitVisitorToken();
                const updatedViews = [
                    productId,
                    ...get().viewedProductIds.filter((id) => id !== productId),
                ].slice(0, 30);

                set({ visitorToken: token, viewedProductIds: updatedViews });
                setBrowserCookie('vyora_recent_views', JSON.stringify(updatedViews.slice(0, 15)), 30);

                api.post('/api/user-activity/track', {
                    visitor_token: token,
                    product_id: productId,
                    sku_id: skuId,
                    action: 'view',
                    metadata,
                }).catch(() => {});
            },

            trackAddToCart: (productId, skuId, metadata) => {
                if (!productId) return;
                const token = get().visitorToken || getOrInitVisitorToken();
                const updatedCartIds = [
                    productId,
                    ...get().cartProductIds.filter((id) => id !== productId),
                ].slice(0, 30);
                const updatedViews = [
                    productId,
                    ...get().viewedProductIds.filter((id) => id !== productId),
                ].slice(0, 30);

                set({
                    visitorToken: token,
                    cartProductIds: updatedCartIds,
                    viewedProductIds: updatedViews,
                });
                setBrowserCookie('vyora_recent_views', JSON.stringify(updatedViews.slice(0, 15)), 30);

                api.post('/api/user-activity/track', {
                    visitor_token: token,
                    product_id: productId,
                    sku_id: skuId,
                    action: 'add_to_cart',
                    metadata,
                }).catch(() => {});
            },

            trackRemoveFromCart: (productId) => {
                if (!productId) return;
                const token = get().visitorToken || getOrInitVisitorToken();
                const updatedCartIds = get().cartProductIds.filter((id) => id !== productId);
                set({ cartProductIds: updatedCartIds });

                api.post('/api/user-activity/track', {
                    visitor_token: token,
                    product_id: productId,
                    action: 'remove_from_cart',
                }).catch(() => {});
            },

            trackPurchase: (productIds) => {
                const token = get().visitorToken || getOrInitVisitorToken();
                const remainingCart = get().cartProductIds.filter((id) => !productIds.includes(id));
                set({ cartProductIds: remainingCart });

                productIds.forEach((pid) => {
                    api.post('/api/user-activity/track', {
                        visitor_token: token,
                        product_id: pid,
                        action: 'purchase',
                    }).catch(() => {});
                });
            },

            syncWithServer: async () => {
                try {
                    const state = get();
                    const token = state.visitorToken || getOrInitVisitorToken();
                    const res = await api.post('/api/user-activity/sync', {
                        visitor_token: token,
                        viewed_ids: state.viewedProductIds,
                        cart_ids: state.cartProductIds,
                    });

                    if (res.data?.viewed_ids) {
                        const mergedViews = Array.from(
                            new Set([...res.data.viewed_ids, ...state.viewedProductIds])
                        ).slice(0, 30);
                        const mergedCart = Array.from(
                            new Set([...(res.data.cart_ids || []), ...state.cartProductIds])
                        ).slice(0, 30);
                        set({
                            visitorToken: token,
                            viewedProductIds: mergedViews,
                            cartProductIds: mergedCart,
                        });
                        setBrowserCookie('vyora_recent_views', JSON.stringify(mergedViews.slice(0, 15)), 30);
                    }
                } catch {
                    // Ignore network errors silently
                }
            },
        }),
        {
            name: 'vyora-user-activity',
            storage: createJSONStorage(() => localStorage),
        }
    )
);
