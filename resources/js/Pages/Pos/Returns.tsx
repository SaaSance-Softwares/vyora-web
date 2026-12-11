import React, { useState, useEffect, useMemo } from 'react';
import { usePage } from '@inertiajs/react';
import PosLayout from './Layout';
import CameraScanner from '@/Components/Pos/CameraScanner';

export default function Returns() {
    const { user, isAdmin: isAdminProp } = usePage().props as any;
    const isAdmin = Boolean(isAdminProp || user?.role === 'administrator' || user?.role === 'admin');
    const posBaseUrl = '/' + window.location.pathname.split('/')[1];

    // Core States
    const [searchQuery, setSearchQuery] = useState('');
    const [orders, setOrders] = useState<any[]>([]);
    const [selectedOrder, setSelectedOrder] = useState<any | null>(null);
    const [returnQtys, setReturnQtys] = useState<Record<number, number>>({});

    // Admin-only Price Override & Margin States
    const [returnPriceOverrides, setReturnPriceOverrides] = useState<Record<number, number>>({});
    const [editingReturnItemId, setEditingReturnItemId] = useState<number | null>(null);
    const [editingReturnPriceVal, setEditingReturnPriceVal] = useState<string>('');
    const [editingExchangeSkuId, setEditingExchangeSkuId] = useState<number | null>(null);
    const [editingExchangePriceVal, setEditingExchangePriceVal] = useState<string>('');
    const [marginViewMode, setMarginViewMode] = useState<'none' | 'badge' | 'details'>('badge');

    // UI States
    const [isSearching, setIsSearching] = useState(false);
    const [isProcessing, setIsProcessing] = useState(false);
    const [showCamera, setShowCamera] = useState(false);
    const [imageModal, setImageModal] = useState<{ isOpen: boolean; title: string; images: string[] }>({ isOpen: false, title: '', images: [] });
    const [showMobileDetails, setShowMobileDetails] = useState(false);

    // Exchange Mode States
    const [exchangeMode, setExchangeMode] = useState(true);
    const [activeMobileTab, setActiveMobileTab] = useState<'returns' | 'new'>('returns');
    const [catalog, setCatalog] = useState<any[]>([]);
    const [exchangeCart, setExchangeCart] = useState<any[]>([]);
    const [scanInput, setScanInput] = useState('');
    const [locationId, setLocationId] = useState<string>('');
    const [locations, setLocations] = useState<any[]>([]);
    const [variantProduct, setVariantProduct] = useState<any>(null);
    const [selectedColor, setSelectedColor] = useState<string>('');
    const [showPaymentModal, setShowPaymentModal] = useState(false);
    const [paymentMethod, setPaymentMethod] = useState<'cash' | 'upi' | 'split'>('cash');
    const [cashAmount, setCashAmount] = useState<number | ''>('');
    const [upiAmount, setUpiAmount] = useState<number | ''>('');
    const [uiPopup, setUiPopup] = useState<{
        type: 'success' | 'error' | 'info';
        title: string;
        message: string;
        refundedAmount?: number | string;
        newOrderId?: number | string | null;
        collectedAmount?: number;
    } | null>(null);

    // Load Local Data & Live Catalog for Exchanges
    useEffect(() => {
        const savedCatalog = localStorage.getItem('pos_catalog');
        const savedLocation = localStorage.getItem('pos_location_id') || localStorage.getItem('pos_location');
        if (savedCatalog) {
            try {
                setCatalog(JSON.parse(savedCatalog));
            } catch {
                // ignore malformed cache
            }
        }
        fetch(`${posBaseUrl}/api/locations`)
            .then(res => res.json())
            .then(data => setLocations(data))
            .catch(console.error);

        if (savedLocation) {
            setLocationId(savedLocation);
            // Refresh catalog from server so admin receives purchase_price and latest stock
            fetch(`${posBaseUrl}/api/catalog?location_id=${encodeURIComponent(savedLocation)}`)
                .then(res => res.json())
                .then(data => {
                    if (data?.catalog) {
                        setCatalog(data.catalog);
                        localStorage.setItem('pos_catalog', JSON.stringify(data.catalog));
                    }
                })
                .catch(console.error);
        }
    }, []);

    // -------------------------------------------------------------
    // Admin Margin Helper (Red / Yellow / Green)
    // -------------------------------------------------------------
    const getPurchasePriceForSku = (skuId: number, fallbackPrice?: number) => {
        if (!isAdmin) return 0;
        if (typeof fallbackPrice === 'number' && fallbackPrice > 0) return fallbackPrice;
        for (const p of catalog) {
            const matchedSku = p.skus?.find((s: any) => s.id === skuId);
            if (matchedSku && typeof matchedSku.purchase_price === 'number') {
                return matchedSku.purchase_price;
            }
        }
        return 0;
    };

    const getMarginInfo = (sellingAmount: number, purchaseAmount: number) => {
        if (!purchaseAmount || purchaseAmount <= 0) {
            return {
                status: 'unknown' as const,
                dotClass: 'bg-gray-300',
                badgeBg: 'bg-gray-100 text-gray-600',
                profit: 0,
                pct: 0,
            };
        }
        const profit = sellingAmount - purchaseAmount;
        const pct = (profit / purchaseAmount) * 100;
        if (profit < 0) {
            return {
                status: 'red' as const,
                dotClass: 'bg-red-500',
                badgeBg: 'bg-rose-50 text-rose-700',
                profit,
                pct,
            };
        }
        if (pct <= 10) {
            return {
                status: 'yellow' as const,
                dotClass: 'bg-amber-400',
                badgeBg: 'bg-amber-50 text-amber-700',
                profit,
                pct,
            };
        }
        return {
            status: 'green' as const,
            dotClass: 'bg-emerald-500',
            badgeBg: 'bg-emerald-50 text-emerald-700',
            profit,
            pct,
        };
    };

    // -------------------------------------------------------------
    // Order Search & Selection
    // -------------------------------------------------------------
    const handleSearch = async (e?: React.FormEvent) => {
        if (e) e.preventDefault();
        if (!searchQuery.trim()) return;

        setIsSearching(true);
        try {
            const res = await fetch(`${posBaseUrl}/api/orders/search?query=${encodeURIComponent(searchQuery.trim())}`);
            const data = await res.json();
            setOrders(data);
            setSelectedOrder(null);
            setShowMobileDetails(false);
            setReturnQtys({});
            setReturnPriceOverrides({});
            setEditingReturnItemId(null);
            setExchangeMode(true);
            setExchangeCart([]);
        } catch (error) {
            console.error(error);
            setUiPopup({ type: 'error', title: 'Search Failed', message: 'Error searching for orders.' });
        } finally {
            setIsSearching(false);
        }
    };

    const selectOrder = (order: any) => {
        setSelectedOrder(order);
        setShowMobileDetails(true);
        setExchangeMode(true);
        setActiveMobileTab('returns');
        setExchangeCart([]);
        setReturnPriceOverrides({});
        setEditingReturnItemId(null);
        setEditingExchangeSkuId(null);
        const initialQtys: Record<number, number> = {};
        order.items.forEach((item: any) => {
            initialQtys[item.id] = 0;
        });
        setReturnQtys(initialQtys);
    };

    const updateReturnQty = (itemId: number, delta: number, maxReturnable: number) => {
        setReturnQtys(prev => {
            const current = prev[itemId] || 0;
            const next = current + delta;
            if (next < 0 || next > maxReturnable) return prev;
            return { ...prev, [itemId]: next };
        });
    };

    const updateReturnItemPrice = (itemId: number, rawVal: string) => {
        if (!isAdmin) return;
        const trimmed = rawVal.trim();
        const parsed = trimmed === '' ? null : Number(trimmed);
        setReturnPriceOverrides(prev => {
            const next = { ...prev };
            if (parsed === null || isNaN(parsed) || parsed < 0) {
                delete next[itemId];
            } else {
                next[itemId] = parsed;
            }
            return next;
        });
        setEditingReturnItemId(null);
    };

    // -------------------------------------------------------------
    // Exchange Cart & Catalog Logic
    // -------------------------------------------------------------
    const filteredCatalog = useMemo(() => {
        const q = scanInput.trim().toLowerCase();
        if (!q) return catalog;
        return catalog.filter((product: any) =>
            product.name?.toLowerCase().includes(q) ||
            product.skus?.some((s: any) =>
                s.barcode?.toLowerCase().includes(q) ||
                s.short_code?.toLowerCase().includes(q)
            )
        );
    }, [catalog, scanInput]);

    const processScanCode = (code: string) => {
        let found = false;
        for (const product of catalog) {
            const sku = product.skus?.find((s: any) => s.barcode === code.trim() || s.short_code === code.trim());
            if (sku) {
                addToExchangeCart(product, sku);
                found = true;
                break;
            }
        }
        if (!found) {
            setUiPopup({ type: 'info', title: 'Barcode Not Found', message: "Barcode not found in this location's catalog!" });
        }
    };

    const handleScan = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' && scanInput.trim() !== '') {
            processScanCode(scanInput);
            setScanInput('');
        }
    };

    const addToExchangeCart = (product: any, sku: any) => {
        setExchangeCart(prev => {
            const existing = prev.find(item => item.sku_id === sku.id);
            if (existing) {
                return prev.map(item => item.sku_id === sku.id ? { ...item, qty: item.qty + 1 } : item);
            }
            return [...prev, {
                sku_id: sku.id,
                product_id: product.id,
                name: product.name,
                original_price: Number(sku.selling_price),
                price: Number(sku.selling_price),
                purchase_price: isAdmin ? Number(sku.purchase_price ?? 0) : undefined,
                qty: 1,
                image: sku.image,
                color_name: sku.color_name,
                size_name: sku.size_name,
                gallery: sku.gallery || (sku.image ? [sku.image] : [])
            }];
        });
    };

    const updateExchangeQty = (sku_id: number, newQty: number) => {
        if (newQty <= 0) {
            setExchangeCart(prev => prev.filter(i => i.sku_id !== sku_id));
        } else {
            setExchangeCart(prev => prev.map(i => i.sku_id === sku_id ? { ...i, qty: newQty } : i));
        }
    };

    const updateExchangeItemPrice = (sku_id: number, rawVal: string) => {
        if (!isAdmin) return;
        const trimmed = rawVal.trim();
        const parsed = trimmed === '' ? null : Number(trimmed);
        setExchangeCart(prev => prev.map(i => {
            if (i.sku_id !== sku_id) return i;
            if (parsed === null || isNaN(parsed) || parsed < 0) {
                return { ...i, price: i.original_price ?? i.price };
            }
            return { ...i, price: parsed };
        }));
        setEditingExchangeSkuId(null);
    };

    // -------------------------------------------------------------
    // Financial Calculations
    // -------------------------------------------------------------
    const totalRefund = useMemo(() => {
        if (!selectedOrder) return 0;
        return selectedOrder.items.reduce((sum: number, item: any) => {
            const qty = returnQtys[item.id] || 0;
            const unitPrice = (isAdmin && returnPriceOverrides[item.id] !== undefined)
                ? returnPriceOverrides[item.id]
                : Number(item.price);
            return sum + (unitPrice * qty);
        }, 0);
    }, [selectedOrder, returnQtys, returnPriceOverrides, isAdmin]);

    const exchangeTotal = useMemo(() => {
        return exchangeCart.reduce((sum, item) => sum + (Number(item.price) * item.qty), 0);
    }, [exchangeCart]);

    const exchangePurchaseCost = useMemo(() => {
        if (!isAdmin) return 0;
        return exchangeCart.reduce((sum, item) => {
            const unitBuy = getPurchasePriceForSku(item.sku_id, item.purchase_price);
            return sum + (unitBuy * item.qty);
        }, 0);
    }, [exchangeCart, isAdmin, catalog]);

    const exchangeMarginInfo = useMemo(() => {
        if (!isAdmin || exchangeCart.length === 0) return null;
        return getMarginInfo(exchangeTotal, exchangePurchaseCost);
    }, [isAdmin, exchangeCart.length, exchangeTotal, exchangePurchaseCost]);

    const selectedReturnCount = useMemo(
        () => Object.values(returnQtys).reduce((sum, qty) => sum + (qty || 0), 0),
        [returnQtys]
    );

    const effectiveExchangeTotal = exchangeMode ? exchangeTotal : 0;
    const balanceDue = effectiveExchangeTotal - totalRefund;

    const totalTendered = paymentMethod === 'split'
        ? ((typeof cashAmount === 'number' ? cashAmount : 0) + (typeof upiAmount === 'number' ? upiAmount : 0))
        : (paymentMethod === 'cash' ? (typeof cashAmount === 'number' ? cashAmount : 0) : balanceDue);
    const changeDue = totalTendered >= balanceDue ? totalTendered - balanceDue : 0;
    const canConfirmPayment = paymentMethod === 'upi' || totalTendered >= balanceDue;

    const isOrderOld = useMemo(() => {
        if (!selectedOrder) return false;
        const orderDate = new Date(selectedOrder.created_at);
        const daysOld = (new Date().getTime() - orderDate.getTime()) / (1000 * 3600 * 24);
        return daysOld > 30;
    }, [selectedOrder]);

    // -------------------------------------------------------------
    // Process Transaction
    // -------------------------------------------------------------
    const submitRefundOrExchange = async (paymentPayload?: { payment_method: string; amount_cash: number; amount_upi: number }) => {
        if (!locationId) {
            setUiPopup({ type: 'info', title: 'Location Required', message: 'No active POS location found. Please start a shift on the Dashboard first.' });
            return;
        }

        const itemsToReturn = Object.entries(returnQtys)
            .filter(([_, qty]) => qty > 0)
            .map(([id, qty]) => {
                const numericId = parseInt(id);
                const payloadItem: { id: number; return_qty: number; custom_price?: number } = {
                    id: numericId,
                    return_qty: qty,
                };
                if (isAdmin && returnPriceOverrides[numericId] !== undefined) {
                    payloadItem.custom_price = returnPriceOverrides[numericId];
                }
                return payloadItem;
            });

        if (itemsToReturn.length === 0) {
            setUiPopup({ type: 'info', title: 'Select Items', message: 'Please select at least one item to return or exchange.' });
            return;
        }

        if (exchangeMode && exchangeCart.length === 0) {
            setUiPopup({ type: 'info', title: 'Add Exchange Items', message: 'Please add at least one new item for exchange, or switch to Return Only.' });
            return;
        }

        const payload: any = {
            location_id: parseInt(locationId),
            items: itemsToReturn,
            exchange_items: exchangeMode ? exchangeCart : [],
            ...(paymentPayload || {}),
        };

        setIsProcessing(true);
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch(`${posBaseUrl}/api/orders/${selectedOrder.id}/refund`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            if (response.ok) {
                const collected = paymentPayload ? (paymentPayload.amount_cash + paymentPayload.amount_upi) : 0;
                setShowPaymentModal(false);
                setCashAmount('');
                setUpiAmount('');
                setPaymentMethod('cash');
                setUiPopup({
                    type: 'success',
                    title: exchangeMode ? 'Exchange Complete' : 'Refund Complete',
                    message: 'The transaction has been recorded successfully.',
                    refundedAmount: result.refunded_amount,
                    newOrderId: result.new_order_id || null,
                    collectedAmount: collected > 0 ? collected : undefined,
                });
                handleSearch();
            } else {
                setUiPopup({ type: 'error', title: 'Transaction Error', message: result.error || 'Failed to process transaction.' });
            }
        } catch (error) {
            console.error(error);
            setUiPopup({ type: 'error', title: 'Network Error', message: 'Network error processing transaction.' });
        } finally {
            setIsProcessing(false);
        }
    };

    const handlePrimaryAction = () => {
        if (selectedReturnCount === 0) {
            setUiPopup({ type: 'info', title: 'Select Items', message: 'Please select at least one item to return.' });
            return;
        }
        if (exchangeMode && exchangeCart.length === 0) {
            setUiPopup({ type: 'info', title: 'Add Exchange Items', message: 'Please add at least one new item for exchange, or switch to Return Only.' });
            return;
        }
        if (exchangeMode && balanceDue > 0) {
            setPaymentMethod('cash');
            setCashAmount('');
            setUpiAmount('');
            setShowPaymentModal(true);
            return;
        }
        submitRefundOrExchange();
    };

    return (
        <PosLayout title="POS Returns & Exchanges">
            {showCamera && (
                <CameraScanner
                    onClose={() => setShowCamera(false)}
                    onScan={(code) => {
                        setShowCamera(false);
                        processScanCode(code);
                    }}
                />
            )}

            <div className="flex flex-col lg:flex-row h-full min-h-0 w-full bg-gray-50 overflow-hidden">
                {/* Left Side: Order Search & List */}
                <div className={`w-full lg:w-1/3 bg-white border-r border-gray-100 flex-col z-10 min-h-0 ${selectedOrder && showMobileDetails ? 'hidden lg:flex' : 'flex'} h-full`}>
                    <div className="p-5 border-b border-gray-100 bg-white">
                        <h1 className="text-xl font-black tracking-tight text-gray-900">Order Lookup</h1>
                        <p className="text-xs text-gray-500 mt-0.5 mb-4">Search by order number or customer phone.</p>
                        <form onSubmit={handleSearch} className="relative flex gap-2">
                            <div className="relative flex-1">
                                <svg className="w-4 h-4 absolute left-3.5 top-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                                </svg>
                                <input
                                    type="text"
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    placeholder="Order # or Phone Number"
                                    className="w-full pl-10 pr-4 py-2.5 bg-gray-50/70 focus:bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                    autoFocus
                                />
                            </div>
                            <button
                                type="submit"
                                className="px-4 py-2.5 bg-gray-900 hover:bg-black text-white rounded-xl text-xs font-bold transition-colors shadow-sm"
                            >
                                Search
                            </button>
                        </form>
                    </div>

                    <div className="flex-1 min-h-0 overflow-y-auto p-4 space-y-2.5 pb-28 lg:pb-4 bg-gray-50/70">
                        {isSearching ? (
                            <div className="text-center py-12 text-gray-400 font-semibold text-xs uppercase tracking-wider">Searching orders...</div>
                        ) : orders.length === 0 ? (
                            <div className="text-center py-16 text-gray-400 space-y-2">
                                <svg className="w-10 h-10 mx-auto opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p className="text-sm font-semibold text-gray-500">No orders found</p>
                            </div>
                        ) : (
                            orders.map(order => {
                                const isSelected = selectedOrder?.id === order.id;
                                return (
                                    <div
                                        key={order.id}
                                        onClick={() => selectOrder(order)}
                                        className={`p-4 rounded-2xl cursor-pointer border transition-all ${isSelected ? 'border-gray-900 shadow-sm bg-gray-900 text-white' : 'border-gray-100 bg-white shadow-sm hover:border-gray-300'}`}
                                    >
                                        <div className="flex justify-between items-start mb-1.5">
                                            <span className="font-bold font-mono text-sm tracking-tight">{order.order_number}</span>
                                            <span className={`font-black text-sm tabular-nums ${isSelected ? 'text-white' : 'text-gray-900'}`}>₹{order.total_amount}</span>
                                        </div>
                                        <div className={`text-xs font-medium ${isSelected ? 'text-gray-300' : 'text-gray-600'}`}>
                                            {order.customer_name || 'Walk-in'} • {order.customer_phone || 'No Phone'}
                                        </div>
                                        <div className={`text-[11px] mt-2 font-medium flex justify-between ${isSelected ? 'text-gray-400' : 'text-gray-400'}`}>
                                            <span>{new Date(order.created_at).toLocaleDateString()}</span>
                                            <span>{order.location_name || 'Online Store'}</span>
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                </div>

                {/* Right Side: Exchange / Return Workspace */}
                <div className={`w-full lg:w-2/3 flex-col bg-gray-50 relative overflow-hidden h-full min-h-0 ${selectedOrder && showMobileDetails ? 'flex' : 'hidden lg:flex'}`}>
                    {!selectedOrder ? (
                        <div className="flex-1 flex flex-col items-center justify-center text-gray-400 space-y-2">
                            <svg className="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <p className="text-sm font-semibold text-gray-500">Select an order to begin a return or exchange</p>
                        </div>
                    ) : (
                        <>
                            {/* Header */}
                            <div className="shrink-0 px-4 py-3.5 lg:px-6 lg:py-4 bg-white border-b border-gray-100 flex flex-col z-10">
                                <div className="flex justify-between items-center w-full gap-3">
                                    <div className="flex-1 min-w-0">
                                        <div className="flex items-center gap-2 lg:gap-3">
                                            <button onClick={() => setShowMobileDetails(false)} className="lg:hidden p-1.5 -ml-1.5 rounded-lg text-gray-500 hover:text-gray-900 hover:bg-gray-100">
                                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" /></svg>
                                            </button>
                                            <h3 className="text-lg lg:text-xl font-black font-mono tracking-tight text-gray-900 truncate">{selectedOrder.order_number}</h3>
                                            {isOrderOld && (
                                                <span className="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-100 text-rose-800">
                                                    Past 30 Days
                                                </span>
                                            )}
                                        </div>
                                        <p className="text-gray-500 font-medium text-xs mt-0.5 pl-8 lg:pl-0 tabular-nums">
                                            Paid: ₹{selectedOrder.total_amount}
                                            {selectedOrder.discount_amount > 0 && ` (Discount: -₹${selectedOrder.discount_amount})`}
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-2 shrink-0">
                                        {isAdmin && (
                                            <div className="flex items-center gap-1.5 mr-1">
                                                <button
                                                    type="button"
                                                    onClick={() => setMarginViewMode(prev => prev === 'badge' ? 'none' : 'badge')}
                                                    title="Show Margin Color Badges"
                                                    aria-label="Show Margin Color Badges"
                                                    className={`w-6 h-6 rounded-full bg-emerald-500 border-2 transition cursor-pointer ${marginViewMode === 'badge' ? 'border-emerald-900 ring-2 ring-emerald-200 scale-110' : 'border-emerald-200 opacity-70 hover:opacity-100'}`}
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => setMarginViewMode(prev => prev === 'details' ? 'none' : 'details')}
                                                    title="Show Purchase Value, % & Profit/Loss"
                                                    aria-label="Show Purchase Value, % & Profit/Loss"
                                                    className={`w-6 h-6 rounded-full bg-blue-600 border-2 transition cursor-pointer ${marginViewMode === 'details' ? 'border-blue-950 ring-2 ring-blue-200 scale-110' : 'border-blue-200 opacity-70 hover:opacity-100'}`}
                                                />
                                            </div>
                                        )}

                                        <button
                                            onClick={() => setExchangeMode(true)}
                                            className={`px-3.5 py-2 rounded-xl text-xs font-bold transition-colors border ${exchangeMode ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}`}
                                        >
                                            Exchange
                                        </button>
                                        <button
                                            onClick={() => {
                                                setExchangeMode(false);
                                                setActiveMobileTab('returns');
                                            }}
                                            className={`px-3.5 py-2 rounded-xl text-xs font-bold transition-colors border ${!exchangeMode ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}`}
                                        >
                                            Return Only
                                        </button>
                                    </div>
                                </div>

                                {/* Mobile Tabs */}
                                {exchangeMode && (
                                    <div className="flex lg:hidden mt-3 bg-gray-100 p-1 rounded-xl gap-1">
                                        <button
                                            onClick={() => setActiveMobileTab('returns')}
                                            className={`flex-1 py-2 rounded-lg font-bold text-xs transition ${activeMobileTab === 'returns' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-900'}`}
                                        >
                                            Returning Items (Credit)
                                        </button>
                                        <button
                                            onClick={() => {
                                                if (totalRefund <= 0) {
                                                    setUiPopup({ type: 'info', title: 'Select Returning Item', message: 'Please select at least one item to return before adding new items.' });
                                                    return;
                                                }
                                                setActiveMobileTab('new');
                                            }}
                                            className={`flex-1 py-2 rounded-lg font-bold text-xs transition ${activeMobileTab === 'new' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-900'}`}
                                        >
                                            New Items (Debit)
                                        </button>
                                    </div>
                                )}
                            </div>

                            {/* Main Content Area */}
                            <div className="flex-1 min-h-0 flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">
                                {/* Left Pane: Returning Items (Credit) */}
                                <div className={`${activeMobileTab === 'returns' || !exchangeMode ? 'flex' : 'hidden'} lg:flex flex-none lg:flex-1 flex-col min-h-0 lg:overflow-y-auto ${exchangeMode ? 'border-b lg:border-b-0 lg:border-r border-gray-100' : ''}`}>
                                    <div className="px-4 py-3 bg-gray-50/90 border-b border-gray-100 sticky top-0 z-10 flex items-center justify-between">
                                        <h4 className="font-bold text-gray-500 uppercase tracking-wider text-[11px]">Returning Items (Credit)</h4>
                                        {isAdmin && (
                                            <span className="text-[10px] font-semibold text-gray-400">Tap price to adjust</span>
                                        )}
                                    </div>
                                    <div className="p-4 space-y-2.5">
                                        {selectedOrder.items.map((item: any) => {
                                            const maxReturnable = item.quantity - (item.returned_quantity || 0);
                                            const currentReturnQty = returnQtys[item.id] || 0;
                                            const isFullyReturned = maxReturnable === 0;
                                            const effectivePrice = (isAdmin && returnPriceOverrides[item.id] !== undefined)
                                                ? returnPriceOverrides[item.id]
                                                : Number(item.price);
                                            const isPriceOverridden = isAdmin && returnPriceOverrides[item.id] !== undefined;
                                            const isEditingThis = isAdmin && editingReturnItemId === item.id;
                                            const unitPurchasePrice = isAdmin ? getPurchasePriceForSku(item.sku_id, item.purchase_price) : 0;
                                            const itemMargin = isAdmin ? getMarginInfo(effectivePrice, unitPurchasePrice) : null;

                                            return (
                                                <div key={item.id} className={`bg-white p-3.5 rounded-2xl shadow-sm border ${isFullyReturned ? 'border-gray-100 opacity-50' : 'border-gray-100'}`}>
                                                    <div className="flex gap-3 mb-2.5">
                                                        {item.image_url ? (
                                                            <img
                                                                src={item.image_url}
                                                                onClick={() => setImageModal({ isOpen: true, title: item.product_name, images: item.gallery || [item.image_url] })}
                                                                className="w-14 h-14 object-cover rounded-xl border border-gray-100 cursor-pointer hover:opacity-80 transition shrink-0"
                                                            />
                                                        ) : (
                                                            <div className="w-14 h-14 bg-gray-50 rounded-xl flex-shrink-0 border border-gray-100" />
                                                        )}
                                                        <div className="flex-1 min-w-0">
                                                            <div className="flex justify-between items-start gap-2">
                                                                <div className="min-w-0">
                                                                    <h5 className="text-sm font-bold text-gray-900 truncate">{item.product_name}</h5>
                                                                    <div className="flex flex-wrap gap-1.5 mt-1">
                                                                        {item.color_name && item.color_name !== 'Default' && (
                                                                            <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                                                {item.color_name}
                                                                            </span>
                                                                        )}
                                                                        {item.size_name && item.size_name !== 'Default' && (
                                                                            <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                                                Size: {item.size_name}
                                                                            </span>
                                                                        )}
                                                                        {!item.color_name && !item.size_name && item.variant_name && (
                                                                            <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold">
                                                                                {item.variant_name}
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                </div>
                                                                <div className="flex items-center gap-1.5 shrink-0">
                                                                    {isAdmin && marginViewMode !== 'none' && itemMargin && unitPurchasePrice > 0 && (
                                                                        <span
                                                                            className={`w-2.5 h-2.5 rounded-full shrink-0 ${itemMargin.dotClass}`}
                                                                            title={`Margin: ${itemMargin.pct.toFixed(1)}%`}
                                                                        />
                                                                    )}
                                                                    {isEditingThis ? (
                                                                        <form
                                                                            onSubmit={(e) => {
                                                                                e.preventDefault();
                                                                                updateReturnItemPrice(item.id, editingReturnPriceVal);
                                                                            }}
                                                                            className="flex items-center gap-1"
                                                                        >
                                                                            <span className="text-xs font-bold text-gray-700">₹</span>
                                                                            <input
                                                                                type="number"
                                                                                step="any"
                                                                                min="0"
                                                                                autoFocus
                                                                                value={editingReturnPriceVal}
                                                                                onFocus={(e) => e.currentTarget.select()}
                                                                                onChange={(e) => setEditingReturnPriceVal(e.target.value)}
                                                                                onBlur={() => updateReturnItemPrice(item.id, editingReturnPriceVal)}
                                                                                onKeyDown={(e) => {
                                                                                    if (e.key === 'Escape') setEditingReturnItemId(null);
                                                                                }}
                                                                                className="w-20 px-2 py-0.5 text-sm font-bold border border-gray-900 rounded-lg text-right focus:outline-none tabular-nums"
                                                                            />
                                                                        </form>
                                                                    ) : isAdmin && !isFullyReturned ? (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                setEditingReturnItemId(item.id);
                                                                                setEditingReturnPriceVal(String(effectivePrice));
                                                                            }}
                                                                            title="Click to edit return credit price"
                                                                            className="font-black text-sm text-gray-900 hover:underline decoration-dashed underline-offset-4 cursor-pointer tabular-nums"
                                                                        >
                                                                            ₹{effectivePrice}
                                                                        </button>
                                                                    ) : (
                                                                        <span className="font-black text-sm text-gray-900 tabular-nums">₹{effectivePrice}</span>
                                                                    )}
                                                                </div>
                                                            </div>
                                                            {isPriceOverridden && (
                                                                <p className="text-[11px] text-gray-400 text-right line-through tabular-nums">₹{item.price}</p>
                                                            )}
                                                        </div>
                                                    </div>

                                                    {isAdmin && marginViewMode === 'details' && itemMargin && unitPurchasePrice > 0 && (
                                                        <div className={`text-[11px] font-semibold flex flex-wrap items-center justify-between gap-2 px-2.5 py-1 rounded-lg mb-2.5 ${itemMargin.badgeBg}`}>
                                                            <span>Buy: ₹{unitPurchasePrice.toFixed(2)}</span>
                                                            <span>
                                                                {itemMargin.profit >= 0 ? 'Profit' : 'Loss'}: {itemMargin.profit >= 0 ? '+' : '-'}₹{Math.abs(itemMargin.profit).toFixed(2)} ({itemMargin.pct >= 0 ? '+' : ''}{itemMargin.pct.toFixed(1)}%)
                                                            </span>
                                                        </div>
                                                    )}

                                                    <div className="text-xs text-gray-500 mb-2.5 flex justify-between">
                                                        <span>Bought: {item.quantity} · Returned: {item.returned_quantity || 0}</span>
                                                    </div>

                                                    {isFullyReturned ? (
                                                        <div className="text-center text-[11px] font-bold uppercase tracking-wider text-gray-400 bg-gray-50 py-2 rounded-xl">
                                                            Fully {selectedOrder.status === 'exchanged' || selectedOrder.status === 'partially returned' ? 'Exchanged' : 'Returned'}
                                                        </div>
                                                    ) : (
                                                        <div className="flex items-center justify-between pt-2 border-t border-gray-100">
                                                            <span className="text-xs font-semibold text-gray-500">Return Qty</span>
                                                            <div className="flex items-center gap-2 bg-gray-50 rounded-xl p-0.5 border border-gray-200">
                                                                <button onClick={() => updateReturnQty(item.id, -1, maxReturnable)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 active:scale-95 transition text-sm">-</button>
                                                                <span className="font-bold text-gray-900 w-5 text-center text-xs tabular-nums">{currentReturnQty}</span>
                                                                <button onClick={() => updateReturnQty(item.id, 1, maxReturnable)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 active:scale-95 transition text-sm">+</button>
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>

                                {/* Right Pane: New Items (Debit) */}
                                {exchangeMode && (
                                    <div className={`${activeMobileTab === 'new' ? 'flex' : 'hidden'} lg:flex flex-none lg:flex-1 flex-col min-h-0 bg-white lg:overflow-hidden`}>
                                        <div className="px-4 py-3 bg-blue-50/80 border-b border-blue-100 sticky top-0 z-10 flex items-center justify-between gap-2">
                                            <h4 className="font-bold text-blue-800 uppercase tracking-wider text-[11px]">New Items (Debit)</h4>
                                            <span className="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800">
                                                {locations?.find((l: any) => l.id == locationId)?.name || locationId || 'No Store'}
                                            </span>
                                        </div>

                                        <div className="p-3.5 border-b border-gray-100 flex gap-2 bg-white">
                                            <div className="relative flex-1">
                                                <svg className="w-4 h-4 absolute left-3 top-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                                                </svg>
                                                <input
                                                    type="text"
                                                    placeholder="Scan barcode or search items..."
                                                    value={scanInput}
                                                    onChange={(e) => setScanInput(e.target.value)}
                                                    onKeyDown={handleScan}
                                                    className="w-full pl-9 pr-3 py-2 bg-gray-50/70 focus:bg-white border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                                                    autoFocus
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => setShowCamera(true)}
                                                className="px-3.5 py-2 bg-gray-900 hover:bg-black text-white font-bold rounded-xl transition-colors text-xs shadow-sm flex items-center gap-1.5 shrink-0"
                                                title="Scan with camera"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span className="hidden sm:inline">Scan</span>
                                            </button>
                                        </div>

                                        <div className="flex-1 min-h-0 overflow-y-auto p-4 space-y-4 bg-gray-50/70">
                                            {/* Selected New Items in Exchange Cart */}
                                            {exchangeCart.length > 0 && (
                                                <div className="space-y-2.5">
                                                    <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500">Selected Exchange Items ({exchangeCart.reduce((s, i) => s + i.qty, 0)})</p>
                                                    {exchangeCart.map(item => {
                                                        const unitPurchase = isAdmin ? getPurchasePriceForSku(item.sku_id, item.purchase_price) : 0;
                                                        const itemLinePurchase = unitPurchase * item.qty;
                                                        const itemLineProfit = (Number(item.price) * item.qty) - itemLinePurchase;
                                                        const itemMargin = isAdmin ? getMarginInfo(Number(item.price), unitPurchase) : null;
                                                        const isEditingThis = isAdmin && editingExchangeSkuId === item.sku_id;

                                                        return (
                                                            <div key={item.sku_id} className="bg-white p-3.5 rounded-2xl shadow-sm border border-blue-100 space-y-2">
                                                                <div className="flex gap-3">
                                                                    {item.image ? (
                                                                        <img
                                                                            src={item.image}
                                                                            onClick={() => setImageModal({ isOpen: true, title: item.name, images: item.gallery || [item.image] })}
                                                                            className="w-12 h-12 object-cover rounded-xl border border-gray-100 cursor-pointer hover:opacity-80 transition shrink-0"
                                                                        />
                                                                    ) : (
                                                                        <div className="w-12 h-12 bg-gray-50 rounded-xl flex-shrink-0 border border-gray-100" />
                                                                    )}
                                                                    <div className="flex-1 min-w-0">
                                                                        <div className="flex justify-between items-start gap-2">
                                                                            <div className="min-w-0">
                                                                                <h5 className="text-sm font-bold text-gray-900 truncate">{item.name}</h5>
                                                                                <div className="flex flex-wrap gap-1.5 mt-1">
                                                                                    {item.color_name && item.color_name !== 'Default' && (
                                                                                        <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                                                            {item.color_name}
                                                                                        </span>
                                                                                    )}
                                                                                    {item.size_name && item.size_name !== 'Default' && (
                                                                                        <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                                                            Size: {item.size_name}
                                                                                        </span>
                                                                                    )}
                                                                                </div>
                                                                            </div>
                                                                            <div className="flex items-center gap-1.5 shrink-0">
                                                                                {isAdmin && marginViewMode !== 'none' && itemMargin && (
                                                                                    <span
                                                                                        className={`w-2.5 h-2.5 rounded-full shrink-0 ${itemMargin.dotClass}`}
                                                                                        title={itemMargin.status === 'unknown' ? 'Purchase price not set' : `Margin: ${itemMargin.pct.toFixed(1)}%`}
                                                                                    />
                                                                                )}
                                                                                {isEditingThis ? (
                                                                                    <form
                                                                                        onSubmit={(e) => {
                                                                                            e.preventDefault();
                                                                                            updateExchangeItemPrice(item.sku_id, editingExchangePriceVal);
                                                                                        }}
                                                                                        className="flex items-center gap-1"
                                                                                    >
                                                                                        <span className="text-xs font-bold text-gray-700">₹</span>
                                                                                        <input
                                                                                            type="number"
                                                                                            step="any"
                                                                                            min="0"
                                                                                            autoFocus
                                                                                            value={editingExchangePriceVal}
                                                                                            onFocus={(e) => e.currentTarget.select()}
                                                                                            onChange={(e) => setEditingExchangePriceVal(e.target.value)}
                                                                                            onBlur={() => updateExchangeItemPrice(item.sku_id, editingExchangePriceVal)}
                                                                                            onKeyDown={(e) => {
                                                                                                if (e.key === 'Escape') setEditingExchangeSkuId(null);
                                                                                            }}
                                                                                            className="w-20 px-2 py-0.5 text-sm font-bold border border-gray-900 rounded-lg text-right focus:outline-none tabular-nums"
                                                                                        />
                                                                                    </form>
                                                                                ) : isAdmin ? (
                                                                                    <button
                                                                                        type="button"
                                                                                        onClick={() => {
                                                                                            setEditingExchangeSkuId(item.sku_id);
                                                                                            setEditingExchangePriceVal(String(item.price));
                                                                                        }}
                                                                                        title="Click to set custom price"
                                                                                        className="font-black text-sm text-gray-900 hover:underline decoration-dashed underline-offset-4 cursor-pointer tabular-nums"
                                                                                    >
                                                                                        ₹{item.price}
                                                                                    </button>
                                                                                ) : (
                                                                                    <span className="font-black text-sm text-gray-900 tabular-nums">₹{item.price}</span>
                                                                                )}
                                                                            </div>
                                                                        </div>
                                                                        {item.original_price && Number(item.price) < Number(item.original_price) && (
                                                                            <p className="text-[11px] text-gray-400 text-right line-through tabular-nums">₹{item.original_price}</p>
                                                                        )}
                                                                    </div>
                                                                </div>

                                                                {isAdmin && marginViewMode === 'details' && itemMargin && (
                                                                    <div className={`text-[11px] font-semibold flex flex-wrap items-center justify-between gap-2 px-2.5 py-1 rounded-lg ${itemMargin.badgeBg}`}>
                                                                        {itemMargin.status === 'unknown' ? (
                                                                            <span>Purchase price not set</span>
                                                                        ) : (
                                                                            <>
                                                                                <span>Buy: ₹{itemLinePurchase.toFixed(2)}</span>
                                                                                <span>
                                                                                    {itemLineProfit >= 0 ? 'Profit' : 'Loss'}: {itemLineProfit >= 0 ? '+' : '-'}₹{Math.abs(itemLineProfit).toFixed(2)} ({itemMargin.pct >= 0 ? '+' : ''}{itemMargin.pct.toFixed(1)}%)
                                                                                </span>
                                                                            </>
                                                                        )}
                                                                    </div>
                                                                )}

                                                                <div className="flex items-center justify-between pt-2 border-t border-gray-100">
                                                                    <div className="flex items-center gap-2.5">
                                                                        <button onClick={() => updateExchangeQty(item.sku_id, 0)} className="text-rose-600 text-xs font-bold hover:underline">Remove</button>
                                                                        {isAdmin && unitPurchase > 0 && Number(item.price) !== unitPurchase && (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => updateExchangeItemPrice(item.sku_id, String(unitPurchase))}
                                                                                className="px-2 py-0.5 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10px] font-bold transition-colors"
                                                                                title="Match selling price to purchase cost"
                                                                            >
                                                                                Match Cost (₹{unitPurchase})
                                                                            </button>
                                                                        )}
                                                                    </div>
                                                                    <div className="flex items-center gap-2 bg-gray-50 rounded-xl p-0.5 border border-gray-200">
                                                                        <button onClick={() => updateExchangeQty(item.sku_id, item.qty - 1)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 active:scale-95 transition text-sm">-</button>
                                                                        <span className="font-bold text-gray-900 w-5 text-center text-xs tabular-nums">{item.qty}</span>
                                                                        <button onClick={() => updateExchangeQty(item.sku_id, item.qty + 1)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 active:scale-95 transition text-sm">+</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            )}

                                            {/* Store Catalog Items to Add */}
                                            <div className="space-y-2.5">
                                                <div className="flex items-center justify-between">
                                                    <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                                                        Store Items ({filteredCatalog.length})
                                                    </p>
                                                    {scanInput && (
                                                        <button
                                                            type="button"
                                                            onClick={() => setScanInput('')}
                                                            className="text-[11px] font-bold text-gray-900 underline"
                                                        >
                                                            Clear
                                                        </button>
                                                    )}
                                                </div>
                                                {filteredCatalog.length === 0 ? (
                                                    <div className="bg-white border border-gray-100 rounded-2xl p-6 text-center text-xs font-semibold text-gray-400">
                                                        {catalog.length === 0 ? 'No store catalog loaded. Start shift on POS first.' : 'No matching items found'}
                                                    </div>
                                                ) : (
                                                    <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                                        {filteredCatalog.map((product: any) => {
                                                            const primarySku = product.skus && product.skus.length > 0 ? product.skus[0] : null;
                                                            return (
                                                                <button
                                                                    key={product.id}
                                                                    type="button"
                                                                    onClick={() => {
                                                                        setVariantProduct(product);
                                                                        setSelectedColor('');
                                                                    }}
                                                                    className="bg-white border border-gray-100 rounded-2xl p-2.5 text-left shadow-sm hover:shadow-md hover:border-gray-300 transition-all active:scale-[0.98]"
                                                                >
                                                                    <div className="aspect-square bg-gray-50 rounded-xl mb-2 overflow-hidden border border-gray-100 relative flex items-center justify-center">
                                                                        {product.image ? (
                                                                            <img src={product.image} alt={product.name} className="w-full h-full object-cover" />
                                                                        ) : (
                                                                            <span className="text-base opacity-40">📷</span>
                                                                        )}
                                                                        {product.skus && product.skus.length > 1 && (
                                                                            <span className="absolute bottom-1 right-1 bg-gray-900/90 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                                                                                {product.skus.length}
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                    <p className="text-xs font-semibold text-gray-800 line-clamp-2 leading-snug">{product.name}</p>
                                                                    <p className="text-sm font-black text-gray-900 mt-1 tabular-nums">
                                                                        ₹{primarySku ? primarySku.selling_price : '0'}
                                                                    </p>
                                                                </button>
                                                            );
                                                        })}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* Bottom Financial Action Bar */}
                            <div className="shrink-0 px-5 py-4 bg-white border-t border-gray-100 shadow-[0_-4px_12px_-4px_rgba(0,0,0,0.04)] z-20 space-y-3">
                                <div className="flex justify-between items-center gap-4">
                                    <div className="flex gap-6 sm:gap-8">
                                        <div>
                                            <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">Return Credit</p>
                                            <p className="text-lg font-black text-emerald-600 tabular-nums">+₹{totalRefund.toFixed(2)}</p>
                                        </div>
                                        {exchangeMode && (
                                            <div>
                                                <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-0.5 flex items-center gap-1.5">
                                                    {isAdmin && marginViewMode !== 'none' && exchangeMarginInfo && (
                                                        <span
                                                            className={`w-2.5 h-2.5 rounded-full shrink-0 ${exchangeMarginInfo.dotClass}`}
                                                            title={exchangeMarginInfo.status === 'unknown' ? 'Purchase price not set' : `New Items Margin: ${exchangeMarginInfo.pct.toFixed(1)}%`}
                                                        />
                                                    )}
                                                    <span>New Items</span>
                                                </p>
                                                <p className="text-lg font-black text-rose-600 tabular-nums">-₹{exchangeTotal.toFixed(2)}</p>
                                            </div>
                                        )}
                                    </div>
                                    <div className="text-right">
                                        <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-0.5">
                                            {balanceDue > 0 ? 'Balance Due (Collect)' : 'Refund Due (Pay)'}
                                        </p>
                                        <p className="text-2xl sm:text-3xl font-black text-gray-900 tabular-nums">
                                            ₹{Math.abs(balanceDue).toFixed(2)}
                                        </p>
                                    </div>
                                </div>

                                {isAdmin && exchangeMode && exchangeCart.length > 0 && marginViewMode === 'details' && exchangeMarginInfo && (
                                    <div className={`text-[11px] font-semibold flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 rounded-xl ${exchangeMarginInfo.badgeBg}`}>
                                        {exchangeMarginInfo.status === 'unknown' ? (
                                            <span>New items purchase price not set</span>
                                        ) : (
                                            <>
                                                <span>New Items Buy: ₹{exchangePurchaseCost.toFixed(2)}</span>
                                                <span>
                                                    {exchangeMarginInfo.profit >= 0 ? 'Profit' : 'Loss'}: {exchangeMarginInfo.profit >= 0 ? '+' : '-'}₹{Math.abs(exchangeMarginInfo.profit).toFixed(2)} ({exchangeMarginInfo.pct >= 0 ? '+' : ''}{exchangeMarginInfo.pct.toFixed(1)}%)
                                                </span>
                                            </>
                                        )}
                                    </div>
                                )}

                                <button
                                    disabled={selectedReturnCount === 0 || (exchangeMode && exchangeCart.length === 0) || isProcessing}
                                    onClick={handlePrimaryAction}
                                    className={`w-full py-3.5 px-4 rounded-xl font-bold text-sm transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed ${exchangeMode && balanceDue > 0 ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-900 text-white hover:bg-black'}`}
                                >
                                    {isProcessing
                                        ? 'Processing...'
                                        : !exchangeMode
                                            ? `Process Refund (₹${totalRefund.toFixed(2)})`
                                            : balanceDue > 0
                                                ? `Record Payment (₹${balanceDue.toFixed(2)})`
                                                : balanceDue < 0
                                                    ? `Exchange & Refund (₹${Math.abs(balanceDue).toFixed(2)})`
                                                    : 'Complete Exchange (₹0.00 Due)'}
                                </button>
                            </div>
                        </>
                    )}
                </div>
            </div>

            {/* Variant Picker Modal for Adding New Items */}
            {variantProduct && (() => {
                const uniqueColors = Array.from(
                    new Map(variantProduct.skus.map((s: any) => [s.color_name, s])).values()
                ) as any[];
                const activeColor = selectedColor || uniqueColors[0]?.color_name;
                const sizesForColor = variantProduct.skus.filter((s: any) => s.color_name === activeColor);

                return (
                    <div
                        className="fixed inset-0 z-[200] bg-black/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
                        onClick={() => { setVariantProduct(null); setSelectedColor(''); }}
                    >
                        <div
                            className="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-2xl overflow-hidden border border-gray-100"
                            onClick={e => e.stopPropagation()}
                        >
                            <div className="flex items-center justify-between px-5 pt-5 pb-4 border-b border-gray-100">
                                <div className="flex items-center gap-3">
                                    {variantProduct.image && (
                                        <img src={variantProduct.image} className="w-12 h-12 object-cover rounded-xl border border-gray-100" />
                                    )}
                                    <div>
                                        <h3 className="font-bold text-gray-900 text-sm leading-tight">{variantProduct.name}</h3>
                                        <p className="text-xs text-gray-500 mt-0.5">Select a variant for exchange</p>
                                    </div>
                                </div>
                                <button
                                    onClick={() => { setVariantProduct(null); setSelectedColor(''); }}
                                    className="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold transition"
                                >✕</button>
                            </div>

                            <div className="p-5 space-y-5">
                                {uniqueColors.length > 0 && (
                                    <div>
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2.5">Color Variant</p>
                                        <div className="flex gap-2.5 flex-wrap">
                                            {uniqueColors.map((sku: any) => (
                                                <button
                                                    key={sku.color_name}
                                                    onClick={() => setSelectedColor(sku.color_name)}
                                                    className="flex flex-col items-center gap-1"
                                                >
                                                    <div className={`w-14 h-14 rounded-xl overflow-hidden border-2 transition-all ${activeColor === sku.color_name ? 'border-gray-900 scale-105 shadow-sm' : 'border-transparent bg-gray-100'}`}>
                                                        {sku.image ? (
                                                            <img src={sku.image} className="w-full h-full object-cover" />
                                                        ) : (
                                                            <div className="w-full h-full bg-gray-100 flex items-center justify-center text-gray-400 text-lg">👕</div>
                                                        )}
                                                    </div>
                                                    <span className={`text-[11px] font-semibold ${activeColor === sku.color_name ? 'text-gray-900' : 'text-gray-400'}`}>
                                                        {sku.color_name}
                                                    </span>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                <div>
                                    <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2.5">Select Size</p>
                                    <div className="flex gap-2 flex-wrap">
                                        {sizesForColor.map((sku: any) => (
                                            <button
                                                key={sku.id}
                                                onClick={() => {
                                                    addToExchangeCart(variantProduct, sku);
                                                    setVariantProduct(null);
                                                    setSelectedColor('');
                                                }}
                                                disabled={sku.stock === 0}
                                                className={`relative px-4 py-2.5 rounded-xl border font-bold text-xs transition-all
                                                    ${sku.stock === 0
                                                        ? 'border-gray-100 text-gray-300 cursor-not-allowed bg-gray-50'
                                                        : 'border-gray-200 text-gray-900 hover:border-gray-900 hover:bg-gray-900 hover:text-white active:scale-95 bg-white shadow-sm'
                                                    }`}
                                            >
                                                {sku.size_name}
                                                {sku.stock === 0 && (
                                                    <span className="absolute inset-0 flex items-center justify-center">
                                                        <span className="w-full border-t border-gray-300 absolute rotate-[-10deg]"></span>
                                                    </span>
                                                )}
                                            </button>
                                        ))}
                                    </div>
                                    <div className="mt-4 flex items-center justify-between text-xs text-gray-500 border-t border-gray-100 pt-3">
                                        <span className="font-semibold">Selling Price</span>
                                        <span className="font-black text-gray-900 text-base tabular-nums">
                                            ₹{sizesForColor[0]?.selling_price ?? '—'}
                                            {sizesForColor.some((s: any) => s.selling_price !== sizesForColor[0]?.selling_price) ? '+' : ''}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                );
            })()}

            {/* Record Exchange Payment Modal */}
            {showPaymentModal && (
                <div className="fixed inset-0 z-[200] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" onClick={() => setShowPaymentModal(false)}>
                    <div className="bg-white rounded-2xl shadow-2xl max-w-md w-full border border-gray-100 overflow-hidden" onClick={e => e.stopPropagation()}>
                        <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h3 className="text-base font-bold text-gray-900">Record Exchange Payment</h3>
                                <p className="text-xs text-gray-500 mt-0.5">Collect balance difference for higher-value exchange</p>
                            </div>
                            <button onClick={() => setShowPaymentModal(false)} className="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold transition">✕</button>
                        </div>

                        <div className="p-6 space-y-5">
                            <div className="bg-gray-50/90 border border-gray-100 rounded-2xl p-4 text-center">
                                <p className="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1">Balance Due</p>
                                <p className="text-3xl font-black text-gray-900 tabular-nums">₹{balanceDue.toFixed(2)}</p>
                            </div>

                            <div>
                                <label className="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">Payment Method</label>
                                <div className="grid grid-cols-3 gap-2">
                                    {(['cash', 'upi', 'split'] as const).map(method => (
                                        <button
                                            key={method}
                                            type="button"
                                            onClick={() => setPaymentMethod(method)}
                                            className={`py-2.5 rounded-xl text-xs font-bold uppercase transition-colors border ${paymentMethod === method ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}`}
                                        >
                                            {method}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {paymentMethod === 'cash' && (
                                <div className="bg-amber-50/70 p-4 rounded-2xl border border-amber-100">
                                    <label className="block text-[11px] font-bold text-amber-800 uppercase tracking-wider mb-2">Cash Tendered</label>
                                    <input
                                        type="number"
                                        step="any"
                                        placeholder="Enter amount received"
                                        value={cashAmount}
                                        onChange={e => setCashAmount(e.target.value ? Number(e.target.value) : '')}
                                        className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-base font-black text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-gray-900"
                                        autoFocus
                                    />
                                </div>
                            )}

                            {paymentMethod === 'upi' && (
                                <div className="bg-blue-50/70 p-4 rounded-2xl border border-blue-100 text-center">
                                    <p className="text-xs font-bold uppercase tracking-wider text-blue-700 mb-1">Collect via UPI</p>
                                    <p className="text-2xl font-black text-gray-900 tabular-nums">₹{balanceDue.toFixed(2)}</p>
                                </div>
                            )}

                            {paymentMethod === 'split' && (
                                <div className="bg-purple-50/70 p-4 rounded-2xl border border-purple-100 space-y-3">
                                    <div>
                                        <label className="block text-[11px] font-bold text-purple-800 uppercase tracking-wider mb-1">UPI Amount</label>
                                        <input
                                            type="number"
                                            step="any"
                                            placeholder="e.g. 200"
                                            value={upiAmount}
                                            onChange={e => setUpiAmount(e.target.value ? Number(e.target.value) : '')}
                                            className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-base font-black text-purple-700 bg-white focus:outline-none focus:ring-2 focus:ring-gray-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-[11px] font-bold text-purple-800 uppercase tracking-wider mb-1">Cash Tendered</label>
                                        <input
                                            type="number"
                                            step="any"
                                            placeholder="Enter cash received"
                                            value={cashAmount}
                                            onChange={e => setCashAmount(e.target.value ? Number(e.target.value) : '')}
                                            className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-base font-black text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-gray-900"
                                        />
                                    </div>
                                </div>
                            )}

                            {(paymentMethod === 'cash' || paymentMethod === 'split') && typeof cashAmount === 'number' && totalTendered >= balanceDue && (
                                <div className="bg-emerald-100 text-emerald-800 px-4 py-2.5 rounded-xl font-bold text-center text-sm border border-emerald-200">
                                    Change to give: <span className="font-black tabular-nums">₹{changeDue.toFixed(2)}</span>
                                </div>
                            )}
                            {(paymentMethod === 'cash' || paymentMethod === 'split') && totalTendered > 0 && totalTendered < balanceDue && (
                                <div className="bg-rose-50 text-rose-700 px-4 py-2.5 rounded-xl font-bold text-center text-xs border border-rose-200">
                                    Amount is short by ₹{(balanceDue - totalTendered).toFixed(2)}
                                </div>
                            )}
                        </div>

                        <div className="px-6 pb-6 flex gap-3">
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(false)}
                                className="flex-1 py-3 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl font-bold text-xs transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                disabled={!canConfirmPayment || isProcessing}
                                onClick={() => submitRefundOrExchange({
                                    payment_method: paymentMethod,
                                    amount_cash: paymentMethod === 'cash' ? balanceDue : (paymentMethod === 'split' ? Math.max(0, balanceDue - (typeof upiAmount === 'number' ? upiAmount : 0)) : 0),
                                    amount_upi: paymentMethod === 'upi' ? balanceDue : (paymentMethod === 'split' ? (typeof upiAmount === 'number' ? upiAmount : 0) : 0),
                                })}
                                className="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold text-xs shadow-sm transition-colors disabled:opacity-50"
                            >
                                {isProcessing ? 'Processing...' : 'Confirm & Exchange'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* UI Notification / Transaction Complete Modal */}
            {uiPopup && (
                <div className="fixed inset-0 z-[250] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" onClick={() => setUiPopup(null)}>
                    <div className="bg-white rounded-2xl shadow-2xl max-w-sm w-full border border-gray-100 overflow-hidden animate-fade-in-up" onClick={e => e.stopPropagation()}>
                        <div className="p-6 text-center space-y-4">
                            <div className={`w-12 h-12 rounded-2xl mx-auto flex items-center justify-center ${
                                uiPopup.type === 'success'
                                    ? 'bg-emerald-50 text-emerald-600'
                                    : uiPopup.type === 'error'
                                        ? 'bg-rose-50 text-rose-600'
                                        : 'bg-amber-50 text-amber-600'
                            }`}>
                                {uiPopup.type === 'success' ? (
                                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                ) : uiPopup.type === 'error' ? (
                                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                ) : (
                                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" />
                                    </svg>
                                )}
                            </div>

                            <div>
                                <h3 className="text-base font-bold text-gray-900">{uiPopup.title}</h3>
                                <p className="text-xs text-gray-500 mt-1">{uiPopup.message}</p>
                            </div>

                            {uiPopup.type === 'success' && (
                                <div className="bg-gray-50/90 border border-gray-100 rounded-xl p-3.5 space-y-2 text-xs">
                                    {uiPopup.refundedAmount !== undefined && (
                                        <div className="flex justify-between items-center">
                                            <span className="text-gray-500 font-semibold">Refunded / Credited</span>
                                            <span className="font-black text-emerald-600 tabular-nums">₹{Number(uiPopup.refundedAmount).toFixed(2)}</span>
                                        </div>
                                    )}
                                    {uiPopup.collectedAmount !== undefined && uiPopup.collectedAmount > 0 && (
                                        <div className="flex justify-between items-center">
                                            <span className="text-gray-500 font-semibold">Payment Collected</span>
                                            <span className="font-black text-blue-600 tabular-nums">₹{uiPopup.collectedAmount.toFixed(2)}</span>
                                        </div>
                                    )}
                                    {uiPopup.newOrderId && (
                                        <div className="flex justify-between items-center pt-1.5 border-t border-gray-200/70">
                                            <span className="text-gray-500 font-semibold">New Order #</span>
                                            <span className="font-bold font-mono text-gray-900">EXC-{uiPopup.newOrderId}</span>
                                        </div>
                                    )}
                                </div>
                            )}

                            <button
                                type="button"
                                onClick={() => setUiPopup(null)}
                                className="w-full py-2.5 px-4 bg-gray-900 hover:bg-black text-white rounded-xl font-bold text-xs shadow-sm transition-colors"
                            >
                                {uiPopup.type === 'success' ? 'Done' : 'OK'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Image Gallery Modal */}
            {imageModal.isOpen && (
                <div className="fixed inset-0 z-[150] bg-black/80 backdrop-blur-sm flex items-center justify-center p-4" onClick={() => setImageModal({ isOpen: false, title: '', images: [] })}>
                    <div className="bg-white rounded-2xl max-w-4xl w-full flex flex-col max-h-[90vh] overflow-hidden shadow-2xl border border-gray-100 animate-fade-in-up" onClick={e => e.stopPropagation()}>
                        <div className="p-4 border-b border-gray-100 flex justify-between items-center bg-white">
                            <h3 className="text-base font-bold text-gray-900 truncate pr-4">{imageModal.title}</h3>
                            <button onClick={() => setImageModal({ isOpen: false, title: '', images: [] })} className="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold transition">
                                ✕
                            </button>
                        </div>
                        <div className="p-6 overflow-y-auto flex-1 bg-gray-50/70">
                            {imageModal.images.length === 0 ? (
                                <div className="text-center text-gray-400 font-semibold py-10 text-sm">No images available</div>
                            ) : (
                                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    {imageModal.images.map((img, idx) => (
                                        <div key={idx} className="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100">
                                            <img src={img} className="w-full h-auto object-contain bg-gray-50 aspect-[3/4]" />
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </PosLayout>
    );
}

Returns.layout = (page: React.ReactNode) => page;
