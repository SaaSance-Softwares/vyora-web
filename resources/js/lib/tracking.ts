// Declare global window properties for TS
import { getStoreCurrency } from './utils';

declare global {
    interface Window {
        dataLayer: any[];
        gtag: (...args: any[]) => void;
        fbq: (...args: any[]) => void;
        snaptr: (...args: any[]) => void;
        __pendingFbqEvents?: Array<[string, string, any, { eventID: string }]>;
        __pendingSnapEvents?: Array<[string, string, any]>;
    }
}

// Cookie consent checkers (DPDP compliance)
export const hasMetaConsent = (): boolean => {
    if (typeof window === 'undefined') return false;
    const consentRaw = localStorage.getItem('cookie_consent');
    if (!consentRaw || consentRaw === 'essential') return false;
    try {
        const consent = JSON.parse(consentRaw);
        return !!consent.meta_pixel;
    } catch (e) {
        return consentRaw === 'all';
    }
};

export const hasSnapchatConsent = (): boolean => {
    if (typeof window === 'undefined') return false;
    const consentRaw = localStorage.getItem('cookie_consent');
    if (!consentRaw || consentRaw === 'essential') return false;
    try {
        const consent = JSON.parse(consentRaw);
        return !!consent.snapchat_pixel;
    } catch (e) {
        return consentRaw === 'all';
    }
};

export const hasGoogleConsent = (): boolean => {
    if (typeof window === 'undefined') return false;
    const consentRaw = localStorage.getItem('cookie_consent');
    if (!consentRaw || consentRaw === 'essential') return false;
    try {
        const consent = JSON.parse(consentRaw);
        return !!consent.google_analytics;
    } catch (e) {
        return consentRaw === 'all';
    }
};

// Helper to extract first-party cookies (_fbp, _fbc, _scid)
export const getCookie = (name: string): string | null => {
    if (typeof document === 'undefined') return null;
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) {
        return parts.pop()?.split(';').shift() || null;
    }
    return null;
};

// Call gtag if defined (Google Consent Mode v2 handles cookieless modeling when denied)
export const gtag = (...args: any[]) => {
    if (typeof window !== 'undefined' && typeof window.gtag === 'function') {
        window.gtag(...args);
    } else if (typeof window !== 'undefined' && window.dataLayer) {
        window.dataLayer.push(args);
    }
};

// Helper to generate a unique event ID for deduplication
const generateEventId = () => {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return 'evt_' + Date.now() + '_' + Math.floor(Math.random() * 1000000);
};

// Safely call fbq if defined and trigger CAPI (Consent-checked)
export const fbq = (action: string, eventName: string, eventData: any = {}, userData?: any, customEventId?: string) => {
    if (!hasMetaConsent()) {
        return; // DPDP: Block both browser pixel and server CAPI if consent not granted
    }

    const eventId = customEventId || generateEventId();

    if (typeof window !== 'undefined') {
        if (typeof window.fbq === 'function') {
            window.fbq(action, eventName, eventData, { eventID: eventId });
        } else {
            window.__pendingFbqEvents = window.__pendingFbqEvents || [];
            window.__pendingFbqEvents.push([action, eventName, eventData, { eventID: eventId }]);
        }
    }

    // Trigger Server-side CAPI for Standard Events
    if (typeof window !== 'undefined' && action === 'track') {
        const fbp = getCookie('_fbp');
        const fbc = getCookie('_fbc');

        const fullUserData = {
            ...(userData || {}),
            ...(fbp ? { fbp } : {}),
            ...(fbc ? { fbc } : {}),
        };

        fetch('/api/tracking/meta-event', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                event_name: eventName,
                event_id: eventId,
                event_source_url: window.location.href,
                custom_data: eventData,
                user_data: fullUserData
            })
        }).catch(err => console.error('CAPI Event Error:', err));
    }
};

export const snaptr = (action: string, eventName: string, eventData: any = {}) => {
    if (!hasSnapchatConsent()) {
        return;
    }

    const eventId = generateEventId();

    if (typeof window !== 'undefined') {
        const payload = { ...eventData, client_dedup_id: eventId };
        if (typeof window.snaptr === 'function') {
            window.snaptr(action, eventName, payload);
        } else {
            window.__pendingSnapEvents = window.__pendingSnapEvents || [];
            window.__pendingSnapEvents.push([action, eventName, payload]);
        }
    }

    // Trigger Server-side CAPI for Standard Events
    if (typeof window !== 'undefined' && action === 'track') {
        const scid = getCookie('_scid');
        
        fetch('/api/tracking/snapchat-event', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                event_name: eventName,
                event_id: eventId,
                event_source_url: window.location.href,
                custom_data: eventData,
                sc_cookie1: scid
            })
        }).catch(err => console.error('Snapchat CAPI Event Error:', err));
    }
};

export const trackPageView = (url: string) => {
    gtag('event', 'page_view', { page_path: url });
    fbq('track', 'PageView');
    snaptr('track', 'PAGE_VIEW');
};

export const trackViewContent = (product: any, variantSkuCode?: string) => {
    const value = parseFloat(product.price) || 0;
    const skuCode = variantSkuCode || product.sku_code || product.code || product.sku || (product.variants && product.variants[0]?.code);
    const productId = String(skuCode || product.id);
    const title = product.name || product.title || '';
    
    // GA4
    gtag('event', 'view_item', {
        currency: getStoreCurrency(),
        value: value,
        items: [
            {
                item_id: productId,
                item_name: title,
                price: value,
                quantity: 1
            }
        ]
    });

    // Meta (Catalog matched by variant SKU code, content_type: product)
    fbq('track', 'ViewContent', {
        content_ids: [productId],
        content_name: title,
        content_type: 'product',
        value: value,
        currency: getStoreCurrency()
    });

    // Snapchat
    snaptr('track', 'VIEW_CONTENT', {
        item_ids: [productId],
        item_category: 'product',
        price: value,
        currency: getStoreCurrency()
    });
};

export const trackAddToCart = (product: any, quantity: number = 1, variantSkuCode?: string) => {
    const price = parseFloat(product.price) || 0;
    const value = price * quantity;
    const skuCode = variantSkuCode || product.sku_code || product.code || product.sku || (product.variants && product.variants[0]?.code);
    const productId = String(skuCode || product.id || product.productId);
    const title = product.name || product.title || '';

    // GA4
    gtag('event', 'add_to_cart', {
        currency: getStoreCurrency(),
        value: value,
        items: [
            {
                item_id: productId,
                item_name: title,
                price: price,
                quantity: quantity
            }
        ]
    });

    // Meta (Catalog matched by variant SKU code, content_type: product)
    fbq('track', 'AddToCart', {
        content_ids: [productId],
        content_name: title,
        content_type: 'product',
        value: value,
        currency: getStoreCurrency()
    });

    // Snapchat
    snaptr('track', 'ADD_CART', {
        item_ids: [productId],
        price: value,
        currency: getStoreCurrency()
    });
};

export const trackAddToWishlist = (product: any, variantSkuCode?: string) => {
    const value = parseFloat(product.price) || 0;
    const skuCode = variantSkuCode || product.sku_code || product.code || product.sku || (product.variants && product.variants[0]?.code);
    const productId = String(skuCode || product.id || product.productId);
    const title = product.name || product.title || '';

    // GA4
    gtag('event', 'add_to_wishlist', {
        currency: getStoreCurrency(),
        value: value,
        items: [
            {
                item_id: productId,
                item_name: title,
                price: value,
                quantity: 1
            }
        ]
    });

    // Meta
    fbq('track', 'AddToWishlist', {
        content_ids: [productId],
        content_name: title,
        content_type: 'product',
        value: value,
        currency: getStoreCurrency()
    });

    // Snapchat
    snaptr('track', 'SAVE', {
        item_ids: [productId],
        price: value,
        currency: getStoreCurrency()
    });
};

export const trackInitiateCheckout = (cartTotal: number, items: any[], customerData?: any) => {
    const productIds = items.map(item => String(item.skuCode || item.sku_code || item.code || item.skuId || item.productId || item.product_id || item.id));

    // Format items for GA4
    const gaItems = items.map(item => ({
        item_id: String(item.skuCode || item.sku_code || item.code || item.productId || item.product_id || item.id),
        item_name: item.name || item.title,
        price: parseFloat(item.price) || 0,
        quantity: item.quantity || 1
    }));

    // GA4
    gtag('event', 'begin_checkout', {
        currency: getStoreCurrency(),
        value: cartTotal,
        items: gaItems
    });

    // Meta (Catalog matched by variant SKU codes, content_type: product)
    fbq('track', 'InitiateCheckout', {
        content_ids: productIds,
        content_type: 'product',
        value: cartTotal,
        num_items: items.reduce((sum, item) => sum + (item.quantity || 1), 0),
        currency: getStoreCurrency()
    }, customerData);

    // Snapchat
    snaptr('track', 'START_CHECKOUT', {
        item_ids: productIds,
        price: cartTotal,
        currency: getStoreCurrency(),
        number_items: items.reduce((sum, item) => sum + (item.quantity || 1), 0)
    });
};

export const trackPurchase = (transactionId: string, total: number, items: any[], customerData?: any) => {
    const productIds = items.map(item => String(item.sku?.code || item.skuCode || item.sku_code || item.code || item.skuId || item.productId || item.product_id || item.id));

    const gaItems = items.map(item => ({
        item_id: String(item.sku?.code || item.skuCode || item.sku_code || item.code || item.productId || item.product_id || item.id),
        item_name: item.name || item.title || item.product_name,
        price: parseFloat(item.price) || 0,
        quantity: item.quantity || 1
    }));

    // GA4
    gtag('event', 'purchase', {
        transaction_id: transactionId,
        value: total,
        currency: getStoreCurrency(),
        items: gaItems
    });

    // Meta (Catalog matched by variant SKU codes, content_type: product)
    fbq('track', 'Purchase', {
        content_ids: productIds,
        content_type: 'product',
        value: total,
        currency: getStoreCurrency(),
        num_items: items.reduce((sum, item) => sum + (item.quantity || 1), 0)
    }, customerData, `purchase_${transactionId}`);

    // Snapchat
    snaptr('track', 'PURCHASE', {
        transaction_id: transactionId,
        item_ids: productIds,
        price: total,
        currency: getStoreCurrency(),
        number_items: items.reduce((sum, item) => sum + (item.quantity || 1), 0)
    });
};

export const trackLogin = (method: string = 'Email') => {
    gtag('event', 'login', { method });
    
    snaptr('track', 'LOGIN', {
        sign_up_method: method
    });
};

export const trackSignUp = (method: string = 'Email') => {
    gtag('event', 'sign_up', { method });
    fbq('track', 'CompleteRegistration', { content_name: method });
    
    snaptr('track', 'SIGN_UP', {
        sign_up_method: method
    });
};

export const trackSearch = (searchQuery: string) => {
    gtag('event', 'search', { search_term: searchQuery });
    fbq('track', 'Search', { search_string: searchQuery });
    
    snaptr('track', 'SEARCH', {
        search_string: searchQuery
    });
};
