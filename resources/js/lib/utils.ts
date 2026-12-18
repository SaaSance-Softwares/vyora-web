import { type ClassValue, clsx } from "clsx";
import { twMerge } from "tailwind-merge";

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

let storeCurrencyCode = 'INR';
let storeCurrencySymbol = '₹';

const CURRENCY_LOCALES: Record<string, string> = {
    USD: 'en-US',
    EUR: 'de-DE',
    GBP: 'en-GB',
    INR: 'en-IN',
    AUD: 'en-AU',
    CAD: 'en-CA',
    SGD: 'en-SG',
    AED: 'en-AE',
    SAR: 'en-SA',
    JPY: 'ja-JP',
    CHF: 'de-CH',
    NZD: 'en-NZ',
    MYR: 'ms-MY',
    ZAR: 'en-ZA',
};

const ZERO_DECIMAL_CURRENCIES = new Set(['JPY', 'KRW', 'VND']);

export function setStoreCurrency(code?: string | null, symbol?: string | null) {
    if (code && typeof code === 'string' && code.trim()) {
        storeCurrencyCode = code.trim().toUpperCase();
    }
    if (symbol && typeof symbol === 'string' && symbol.trim()) {
        storeCurrencySymbol = symbol.trim();
    }
}

export function getStoreCurrency(): string {
    return storeCurrencyCode;
}

export function getCurrencySymbol(): string {
    return storeCurrencySymbol;
}

export function formatPrice(price: number | string | undefined | null, currencyOverride?: string) {
    const code = (currencyOverride || storeCurrencyCode || 'INR').toUpperCase();
    const locale = CURRENCY_LOCALES[code] || 'en-US';
    const isZeroDecimal = ZERO_DECIMAL_CURRENCIES.has(code);

    if (price == null || price === '') {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: code,
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(0);
    }

    const num = typeof price === 'string' ? parseFloat(price) : price;
    if (isNaN(num)) {
        return `${storeCurrencySymbol}0`;
    }

    const hasFraction = !isZeroDecimal && Math.abs(num % 1) > 0.001;

    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency: code,
        minimumFractionDigits: hasFraction ? 2 : 0,
        maximumFractionDigits: isZeroDecimal ? 0 : 2,
    }).format(num);
}
