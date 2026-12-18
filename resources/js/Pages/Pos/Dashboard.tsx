import React, { useState, useEffect, useMemo, useRef } from 'react';
import PosLayout from './Layout';
import { usePage } from '@inertiajs/react';
import { useUIStore } from '@/store/ui';

import CameraScanner from '@/Components/Pos/CameraScanner';
import CountryCodePicker, { COUNTRIES } from '@/Components/auth/CountryCodePicker';


export default function Dashboard() {
    const { appName, user, isAdmin: isAdminProp } = usePage().props as any;
    const isAdmin = Boolean(isAdminProp || user?.role === 'administrator' || user?.role === 'admin');
    const posBaseUrl = '/' + window.location.pathname.split('/')[1];
    
    // Core States
    const [cartVisible, setCartVisible] = useState(false);
    const [shiftStarted, setShiftStarted] = useState(false);
    
    // Offline Data States
    const [locations, setLocations] = useState<any[]>([]);
    const [selectedLocation, setSelectedLocation] = useState<string>('');
    const [catalog, setCatalog] = useState<any[]>([]);
    const [isSyncing, setIsSyncing] = useState(false);
    
    // Offline Queue State
    const [syncQueue, setSyncQueue] = useState<any[]>([]);

    // Cart & Scanner States
    const [cart, setCart] = useState<any[]>([]);
    const [scanInput, setScanInput] = useState('');

    // Checkout Modal States
    const [showCheckoutModal, setShowCheckoutModal] = useState(false);
    const [customerName, setCustomerName] = useState('');
    const [customerPhone, setCustomerPhone] = useState('');
    const [customerCountryCode, setCustomerCountryCode] = useState('+91');
    const [paymentMethod, setPaymentMethod] = useState<'cash'|'upi'|'split'>('cash');
    const [cashAmount, setCashAmount] = useState<number | ''>('');
    const [upiAmount, setUpiAmount] = useState<number | ''>('');

    // Discount & Coupon States
    const [coupons, setCoupons] = useState<any[]>([]);
    const [selectedCouponCode, setSelectedCouponCode] = useState<string>('');

    // Admin-only Bargain / Custom Price & Margin View States
    const [customTotalInput, setCustomTotalInput] = useState<string>('');
    const [editingItemSkuId, setEditingItemSkuId] = useState<number | null>(null);
    const [editingItemPriceVal, setEditingItemPriceVal] = useState<string>('');
    const [editingTotal, setEditingTotal] = useState(false);
    const [totalDraftVal, setTotalDraftVal] = useState<string>('');
    const [marginViewMode, setMarginViewMode] = useState<'none' | 'badge' | 'details'>('badge');
    const [uiPopup, setUiPopup] = useState<{
        type: 'success' | 'error' | 'info';
        title: string;
        message: string;
        orderNumber?: string;
        totalAmount?: number;
        paymentMethod?: string;
        changeDue?: number;
    } | null>(null);

    // Variant Picker Modal
    const [variantProduct, setVariantProduct] = useState<any>(null);
    const [selectedColor, setSelectedColor] = useState<string>('');

    const { openAuthModal } = useUIStore();
    
    // Modal states
    const [showCustomerModal, setShowCustomerModal] = useState(false);
    const [customerNameDraft, setCustomerNameDraft] = useState('');
    const [customerPhoneDraft, setCustomerPhoneDraft] = useState('');
    const [customerCountryCodeDraft, setCustomerCountryCodeDraft] = useState('+91');

    // Camera states
    const [showCamera, setShowCamera] = useState(false);
    const scannerRef = useRef<Html5Qrcode | null>(null);
    // Print Iframe Ref
    const printIframeRef = useRef<HTMLIFrameElement>(null);

    // Boot: Check if a shift is already active in local memory
    useEffect(() => {
        const savedCatalog = localStorage.getItem('pos_catalog');
        const savedLocation = localStorage.getItem('pos_location_id') || localStorage.getItem('pos_location');
        const savedQueue = localStorage.getItem('pos_sync_queue');
        
        if (savedQueue) {
            setSyncQueue(JSON.parse(savedQueue));
        }

        // Always fetch live locations and coupons from server
        fetch(`${posBaseUrl}/api/locations`)
            .then(res => res.json())
            .then(data => setLocations(data))
            .catch(err => console.error("Offline or Error fetching locations:", err));
            
        fetch(`${posBaseUrl}/api/coupons`)
            .then(res => res.json())
            .then(data => {
                setCoupons(data);
                localStorage.setItem('pos_coupons', JSON.stringify(data));
            })
            .catch(err => {
                console.error("Offline or Error fetching coupons:", err);
                const savedCoupons = localStorage.getItem('pos_coupons');
                if (savedCoupons) setCoupons(JSON.parse(savedCoupons));
            });

        if (savedCatalog && savedLocation) {
            setCatalog(JSON.parse(savedCatalog));
            setSelectedLocation(savedLocation);
            setShiftStarted(true);

            // Silently refresh catalog from server when online so prices & purchase_price stay current
            fetch(`${posBaseUrl}/api/catalog?location_id=${encodeURIComponent(savedLocation)}`)
                .then(res => res.json())
                .then(data => {
                    if (data?.catalog) {
                        setCatalog(data.catalog);
                        localStorage.setItem('pos_catalog', JSON.stringify(data.catalog));
                    }
                })
                .catch(err => console.error("Offline or Error refreshing catalog:", err));
            
            if (savedQueue && JSON.parse(savedQueue).length > 0) {
                syncOrders(JSON.parse(savedQueue));
            }
        }
    }, []);

    // -------------------------------------------------------------
    // Shift Actions
    // -------------------------------------------------------------
    const handleStartShift = async () => {
        if (!selectedLocation) {
            setUiPopup({ type: 'info', title: 'Select Location', message: 'Please select a location before starting your shift.' });
            return;
        }
        setIsSyncing(true);
        try {
            const response = await fetch(`${posBaseUrl}/api/catalog?location_id=${selectedLocation}`);
            const data = await response.json();
            
            if (data.catalog && data.catalog.length > 0) {
                setCatalog(data.catalog);
                localStorage.setItem('pos_catalog', JSON.stringify(data.catalog));
                localStorage.setItem('pos_location_id', selectedLocation);
                localStorage.setItem('pos_location', selectedLocation);
                setShiftStarted(true);
            } else {
                setUiPopup({ type: 'info', title: 'Empty Catalog', message: 'No products assigned to this location.' });
            }
        } catch (error) {
            console.error(error);
            setUiPopup({ type: 'error', title: 'Connection Error', message: 'Could not reach server to download catalog. Try again when online.' });
        } finally {
            setIsSyncing(false);
        }
    };

    // -------------------------------------------------------------
    // Cart & Scanner Logic
    // -------------------------------------------------------------
    const addToCart = (product: any, sku: any) => {
        setCart(prev => {
            const existing = prev.find(item => item.sku_id === sku.id);
            if (existing) {
                return prev.map(item => item.sku_id === sku.id ? { ...item, qty: item.qty + 1 } : item);
            }
            return [...prev, {
                sku_id: sku.id,
                product_id: product.id,
                name: product.name,
                barcode: sku.barcode,
                price: sku.selling_price,
                purchase_price: isAdmin ? Number(sku.purchase_price ?? 0) : undefined,
                custom_price: null,
                qty: 1,
                image: sku.image,
                color_name: sku.color_name,
                size_name: sku.size_name
            }];
        });
    };

    const updateQty = (sku_id: number, newQty: number) => {
        if (newQty <= 0) {
            setCart(prev => prev.filter(i => i.sku_id !== sku_id));
        } else {
            setCart(prev => prev.map(i => i.sku_id === sku_id ? { ...i, qty: newQty } : i));
        }
    };

    const handleScan = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' && scanInput.trim() !== '') {
            let found = false;
            for (const product of catalog) {
                const sku = product.skus?.find((s: any) => s.barcode === scanInput.trim() || s.short_code === scanInput.trim());
                if (sku) {
                    addToCart(product, sku);
                    found = true;
                    break;
                }
            }
            if (!found) {
                setUiPopup({ type: 'info', title: 'Barcode Not Found', message: "Barcode not found in this location's catalog!" });
            }
            setScanInput('');
        }
    };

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
                textClass: 'text-gray-500',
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
                textClass: 'text-red-600',
                badgeBg: 'bg-red-50 text-red-700',
                profit,
                pct,
            };
        }
        if (pct <= 10) {
            return {
                status: 'yellow' as const,
                dotClass: 'bg-amber-400',
                textClass: 'text-amber-600',
                badgeBg: 'bg-amber-50 text-amber-700',
                profit,
                pct,
            };
        }
        return {
            status: 'green' as const,
            dotClass: 'bg-emerald-500',
            textClass: 'text-emerald-600',
            badgeBg: 'bg-emerald-50 text-emerald-700',
            profit,
            pct,
        };
    };

    const updateItemCustomPrice = (sku_id: number, rawVal: string) => {
        if (!isAdmin) return;
        const trimmed = rawVal.trim();
        const parsed = trimmed === '' ? null : Number(trimmed);
        setCart(prev => prev.map(i => {
            if (i.sku_id !== sku_id) return i;
            if (parsed === null || isNaN(parsed) || parsed < 0) {
                return { ...i, custom_price: null };
            }
            return { ...i, custom_price: parsed };
        }));
        setCustomTotalInput('');
        setEditingItemSkuId(null);
    };

    const applyCustomTotal = (rawVal: string) => {
        if (!isAdmin) return;
        const trimmed = rawVal.trim();
        if (trimmed === '' || isNaN(Number(trimmed)) || Number(trimmed) < 0) {
            setCustomTotalInput('');
        } else {
            setCustomTotalInput(trimmed);
        }
        setEditingTotal(false);
    };

    const catalogSubtotal = useMemo(() => cart.reduce((sum, item) => sum + (item.price * item.qty), 0), [cart]);
    const subtotal = useMemo(
        () => cart.reduce((sum, item) => sum + (((isAdmin && item.custom_price != null) ? item.custom_price : item.price) * item.qty), 0),
        [cart, isAdmin]
    );

    const processedCart = useMemo(() => {
        let flatDiscountToDistribute = 0;
        
        const activeCoupon = selectedCouponCode ? coupons.find(c => c.code === selectedCouponCode) : null;
        
        if (activeCoupon) {
            // Check minimum cart value
            if (!activeCoupon.min_cart_value || subtotal >= activeCoupon.min_cart_value) {
                if (activeCoupon.type === 'percentage') {
                    flatDiscountToDistribute = subtotal * (activeCoupon.discount_amount / 100);
                    // Enforce max discount cap
                    if (activeCoupon.max_discount_amount && flatDiscountToDistribute > activeCoupon.max_discount_amount) {
                        flatDiscountToDistribute = activeCoupon.max_discount_amount;
                    }
                } else if (activeCoupon.type === 'fixed') {
                    flatDiscountToDistribute = activeCoupon.discount_amount;
                }
            }
        }

        if (flatDiscountToDistribute > subtotal) {
            flatDiscountToDistribute = subtotal;
        }

        let items = cart.map(item => {
            const effectiveBase = (isAdmin && item.custom_price != null) ? item.custom_price : item.price;
            const itemTotal = effectiveBase * item.qty;
            const itemWeight = subtotal > 0 ? (itemTotal / subtotal) : 0;
            const itemDiscount = flatDiscountToDistribute * itemWeight;
            
            let discountedPricePerUnit = effectiveBase - (itemDiscount / item.qty);
            if (discountedPricePerUnit < 0) discountedPricePerUnit = 0;

            return {
                ...item,
                original_price: item.price,
                effective_base_price: effectiveBase,
                price: discountedPricePerUnit,
                purchase_price: isAdmin ? getPurchasePriceForSku(item.sku_id, item.purchase_price) : undefined,
            };
        });

        // Admin Case 2: Custom Total override -> apply the same discount/markup percentage to each product
        if (isAdmin && customTotalInput !== '' && !isNaN(Number(customTotalInput)) && items.length > 0) {
            const targetTotal = Math.max(0, Number(customTotalInput));
            const currentSum = items.reduce((sum, i) => sum + (i.price * i.qty), 0);

            if (currentSum > 0 && Math.abs(currentSum - targetTotal) > 0.0001) {
                const ratio = targetTotal / currentSum;
                items = items.map(i => ({ ...i, price: Math.max(0, i.price * ratio) }));
            }
        }

        return items;
    }, [cart, selectedCouponCode, coupons, subtotal, isAdmin, customTotalInput, catalog]);

    const finalTotal = useMemo(() => processedCart.reduce((sum, item) => sum + (item.price * item.qty), 0), [processedCart]);
    const total = Math.round(finalTotal);
    const globalDiscountAmount = Math.max(0, catalogSubtotal - finalTotal);
    const totalPurchaseCost = useMemo(
        () => (isAdmin ? processedCart.reduce((sum, item) => sum + ((item.purchase_price || 0) * item.qty), 0) : 0),
        [processedCart, isAdmin]
    );
    const totalMarginInfo = useMemo(
        () => (isAdmin ? getMarginInfo(finalTotal, totalPurchaseCost) : null),
        [isAdmin, finalTotal, totalPurchaseCost]
    );
    
    const totalTendered = paymentMethod === 'split' 
        ? ((typeof cashAmount === 'number' ? cashAmount : 0) + (typeof upiAmount === 'number' ? upiAmount : 0))
        : (paymentMethod === 'cash' ? (typeof cashAmount === 'number' ? cashAmount : 0) : total);
    const changeDue = totalTendered >= total ? totalTendered - total : 0;
    const canCheckout = paymentMethod === 'upi' || totalTendered >= total;

    // -------------------------------------------------------------
    // Offline Order Sync Engine (Phase 3 & 4)
    // -------------------------------------------------------------
    const initiateCheckout = () => {
        if (cart.length === 0) return;
        setCustomerName('');
        setCustomerPhone('');
        setPaymentMethod('cash');
        setCashAmount('');
        setUpiAmount('');
        setShowCheckoutModal(true);
    };

    const processSale = (shouldPrint: boolean = true) => {
        // 1. Create a unique order payload
        const uuid = crypto.randomUUID ? crypto.randomUUID() : Math.random().toString();
        const orderNumber = 'POS-' + uuid.substring(0, 6).toUpperCase();
        
        const newOrder = {
            uuid: uuid,
            order_number: orderNumber,
            location_id: selectedLocation,
            total_amount: total,
            discount_amount: globalDiscountAmount,
            coupon_code: selectedCouponCode,
            customer_name: customerName,
            customer_phone: customerPhone ? `${customerCountryCode}${customerPhone}` : '',
            payment_method: paymentMethod,
            amount_cash: paymentMethod === 'cash' ? total : (paymentMethod === 'split' ? (total - (typeof upiAmount === 'number' ? upiAmount : 0)) : 0),
            amount_upi: paymentMethod === 'upi' ? total : (paymentMethod === 'split' ? (typeof upiAmount === 'number' ? upiAmount : 0) : 0),
            items: processedCart,
            created_at: new Date().toISOString(),
            send_digital_receipt: !shouldPrint // if shouldPrint is false, we definitely want digital receipt. If true, we still send it as per our earlier logic (default true in backend). Let's just pass true or rely on backend.
        };

        // 2. Add to local sync queue
        const updatedQueue = [...syncQueue, newOrder];
        setSyncQueue(updatedQueue);
        localStorage.setItem('pos_sync_queue', JSON.stringify(updatedQueue));

        // 3. Trigger Print Receipt if requested
        if (shouldPrint) {
            printReceipt(newOrder);
        }

        // 4. Reset UI
        const saleSummary = {
            orderNumber,
            totalAmount: total,
            paymentMethod: paymentMethod.toUpperCase(),
            changeDue: (paymentMethod === 'cash' || paymentMethod === 'split') && changeDue > 0 ? changeDue : 0,
        };
        setCart([]);
        setSelectedCouponCode('');
        setCustomTotalInput('');
        setEditingTotal(false);
        setEditingItemSkuId(null);
        setCustomerName('');
        setCustomerPhone('');
        setCustomerCountryCode('+91');
        setCustomerNameDraft('');
        setCustomerPhoneDraft('');
        setCustomerCountryCodeDraft('+91');
        setPaymentMethod('cash');
        setCashAmount('');
        setUpiAmount('');
        setShowCheckoutModal(false);
        setUiPopup({
            type: 'success',
            title: 'Sale Complete',
            message: shouldPrint ? 'Bill sent to printer and order queued for sync.' : 'Order completed and digital receipt queued.',
            ...saleSummary,
        });

        // 5. Try to sync in the background automatically
        syncOrders(updatedQueue);
    };

    const syncOrders = async (queueToSync = syncQueue) => {
        if (queueToSync.length === 0) return;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const response = await fetch(`${posBaseUrl}/api/orders`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ orders: queueToSync })
            });

            if (response.ok) {
                // Successfully synced to the master database!
                setSyncQueue([]);
                localStorage.setItem('pos_sync_queue', JSON.stringify([]));
            } else {
                try {
                    const errorData = await response.json();
                    setUiPopup({ type: 'error', title: 'Sync Error', message: errorData.message || errorData.error || 'Unknown server error' });
                } catch(e) {
                    setUiPopup({ type: 'error', title: 'Sync Error', message: 'Server returned ' + response.status });
                }
            }
        } catch (error) {
            console.log("Offline or Server Unreachable. Order remains in queue.", error);
        }
    };

    // -------------------------------------------------------------
    // Receipt Auto-Printing (Phase 4)
    // -------------------------------------------------------------
    const printReceipt = (order: any) => {
        if (!printIframeRef.current) return;
        const iframe = printIframeRef.current;
        const doc = iframe.contentDocument || iframe.contentWindow?.document;
        if (!doc) return;

        // Construct HTML for the 80mm thermal receipt
        const html = `
            <html>
            <head>
                <style>
                    body { font-family: monospace; width: 300px; margin: 0 auto; color: #000; font-size: 12px; }
                    .center { text-align: center; }
                    .bold { font-weight: bold; }
                    .border-b { border-bottom: 1px dashed #000; margin-bottom: 10px; padding-bottom: 10px; }
                    .border-t { border-top: 1px dashed #000; margin-top: 10px; padding-top: 10px; }
                    table { width: 100%; border-collapse: collapse; }
                    th { text-align: left; font-weight: bold; padding-bottom: 5px; }
                    td { padding: 2px 0; }
                    .text-right { text-align: right; }
                    .text-center { text-align: center; }
                </style>
            </head>
            <body>
                <div class="center border-b">
                    <h2 style="margin:0; font-size:18px;">VYORA POS</h2>
                    <p style="margin:2px 0;">Receipt #: ${order.order_number}</p>
                    <p style="margin:2px 0;">Date: ${new Date(order.created_at).toLocaleString()}</p>
                </div>
                
                ${order.customer_name || order.customer_phone ? `
                <div class="border-b">
                    ${order.customer_name ? `<p style="margin:2px 0;">Customer: ${order.customer_name}</p>` : ''}
                    ${order.customer_phone ? `<p style="margin:2px 0;">Phone: ${order.customer_phone}</p>` : ''}
                </div>
                ` : ''}

                <table>
                    <thead>
                        <tr style="border-bottom: 1px dashed #000;">
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${order.items.map((item: any) => `
                        <tr>
                            <td>
                                ${item.name}
                                ${item.price < item.original_price ? `<br><small style="color: #666;">(₹${item.price.toFixed(2)} ea)</small>` : ''}
                            </td>
                            <td class="text-center">${item.qty}</td>
                            <td class="text-right">${(item.price * item.qty).toFixed(2)}</td>
                        </tr>
                        `).join('')}
                    </tbody>
                </table>

                <div class="border-t border-b">
                    ${order.discount_amount && order.discount_amount > 0 ? `
                    <div style="display:flex; justify-content:space-between; margin-bottom: 4px;">
                        <span>Subtotal</span>
                        <span>${(order.total_amount + order.discount_amount).toFixed(2)}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom: 4px;">
                        <span>Discount Applied</span>
                        <span>-${order.discount_amount.toFixed(2)}</span>
                    </div>
                    ` : ''}
                    <div style="display:flex; justify-content:space-between; font-size:14px;" class="bold">
                        <span>TOTAL</span>
                        <span>${order.total_amount.toFixed(2)}</span>
                    </div>
                </div>

                <div class="center" style="margin-top:20px;">
                    <p>Thank you for shopping!</p>
                    <!-- Simulated 1D Barcode using CSS for Returns -->
                    <div style="margin-top:10px; height: 40px; background: repeating-linear-gradient(90deg, #000, #000 2px, transparent 2px, transparent 4px, #000 4px, #000 5px, transparent 5px, transparent 8px);"></div>
                    <p style="margin-top:2px;">${order.order_number}</p>
                </div>
            </body>
            </html>
        `;

        doc.open();
        doc.write(html);
        doc.close();

        // Print after it renders
        setTimeout(() => {
            iframe.contentWindow?.focus();
            iframe.contentWindow?.print();
        }, 200);
    };

    return (
        <PosLayout 
            title="POS Terminal" 
            syncCount={syncQueue.length} 
            onSync={() => syncOrders(syncQueue)}
        >
            {/* Camera Barcode Scanner */}
            {showCamera && (
                <CameraScanner
                    onClose={() => setShowCamera(false)}
                    onScan={(code) => {
                        setShowCamera(false);
                        // Find the matching SKU across the catalog
                        let found = false;
                        for (const product of catalog) {
                            const sku = product.skus?.find(
                                (s: any) => s.barcode === code || s.short_code === code
                            );
                            if (sku) {
                                addToCart(product, sku);
                                found = true;
                                break;
                            }
                        }
                        if (!found) {
                            setUiPopup({ type: 'info', title: 'Product Not Found', message: `No product found for barcode: ${code}` });
                        }
                    }}
                />
            )}

            {/* Hidden Iframe for Thermal Printing */}
            <iframe ref={printIframeRef} style={{ display: 'none' }} title="Receipt Printer" />

            {/* CHECKOUT MODAL */}
            {showCheckoutModal && (
                <div className="absolute inset-0 z-[100] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white p-6 md:p-8 rounded-2xl shadow-2xl max-w-3xl w-full border border-gray-100">
                        <div className="flex justify-between items-center mb-6 border-b border-gray-100 pb-4">
                            <div>
                                <h2 className="text-xl font-black tracking-tight text-gray-900">Complete Sale</h2>
                                <p className="text-xs text-gray-500 mt-0.5">Confirm payment method and optional customer receipt details.</p>
                            </div>
                            <button onClick={() => setShowCheckoutModal(false)} className="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-900 flex items-center justify-center font-bold transition-colors">✕</button>
                        </div>
                        
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">
                            
                            {/* Left Side: Summary & Customer */}
                            <div className="space-y-5 border-r-0 md:border-r border-gray-100 md:pr-8">
                                <div className="bg-gray-50/90 p-5 rounded-2xl border border-gray-100 text-center">
                                    <p className="text-[11px] text-gray-400 uppercase tracking-wider font-bold mb-1">Total Amount Due</p>
                                    <p className="text-4xl font-black text-gray-900 tabular-nums">₹{total}</p>
                                </div>

                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-[11px] font-bold text-gray-500 mb-1.5 uppercase tracking-wider">Customer Phone (Optional)</label>
                                        <input 
                                            type="tel" 
                                            inputMode="numeric"
                                            placeholder="Send WhatsApp Receipt"
                                            value={customerPhone}
                                            onChange={(e) => setCustomerPhone(e.target.value.replace(/[^0-9]/g, ''))}
                                            className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-[11px] font-bold text-gray-500 mb-1.5 uppercase tracking-wider">Customer Name (Optional)</label>
                                        <input 
                                            type="text" 
                                            placeholder="For receipt"
                                            value={customerName}
                                            onChange={(e) => setCustomerName(e.target.value.replace(/[^a-zA-Z\s]/g, ''))}
                                            className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white"
                                        />
                                    </div>
                                </div>
                            </div>

                            {/* Right Side: Payment Details */}
                            <div className="space-y-5">
                                <div>
                                    <label className="block text-[11px] font-bold text-gray-500 mb-2.5 uppercase tracking-wider">Payment Method</label>
                                    <div className="grid grid-cols-3 gap-2">
                                        <button 
                                            onClick={() => setPaymentMethod('cash')}
                                            className={`py-2.5 rounded-xl font-bold text-xs transition-all border ${paymentMethod === 'cash' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 hover:border-gray-300'}`}
                                        >
                                            Cash
                                        </button>
                                        <button 
                                            onClick={() => setPaymentMethod('upi')}
                                            className={`py-2.5 rounded-xl font-bold text-xs transition-all border ${paymentMethod === 'upi' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 hover:border-gray-300'}`}
                                        >
                                            UPI
                                        </button>
                                        <button 
                                            onClick={() => setPaymentMethod('split')}
                                            className={`py-2.5 rounded-xl font-bold text-xs transition-all border ${paymentMethod === 'split' ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 hover:border-gray-300'}`}
                                        >
                                            Split
                                        </button>
                                    </div>
                                </div>

                                {paymentMethod === 'cash' && (
                                    <div className="bg-amber-50/70 p-4 rounded-2xl border border-amber-100">
                                        <label className="block text-[11px] font-bold text-amber-800 mb-2 uppercase tracking-wider">Cash Tendered by Customer</label>
                                        <input 
                                            type="number" 
                                            placeholder="Enter amount handed to you"
                                            value={cashAmount}
                                            onChange={(e) => setCashAmount(e.target.value ? Number(e.target.value) : '')}
                                            className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white text-lg font-black text-gray-900"
                                        />
                                    </div>
                                )}

                                {paymentMethod === 'upi' && (
                                    <div className="bg-blue-50/70 p-4 rounded-2xl border border-blue-100 text-center">
                                        <p className="text-xs font-bold uppercase tracking-wider text-blue-700 mb-1">Collect via UPI</p>
                                        <p className="text-2xl font-black text-gray-900 tabular-nums">₹{total}</p>
                                    </div>
                                )}

                                {paymentMethod === 'split' && (
                                    <div className="bg-purple-50/70 p-4 rounded-2xl border border-purple-100 space-y-3.5">
                                        <div>
                                            <label className="block text-[11px] font-bold text-purple-800 mb-1.5 uppercase tracking-wider">UPI Amount Paid</label>
                                            <input 
                                                type="number" 
                                                placeholder="e.g. 500"
                                                value={upiAmount}
                                                onChange={(e) => setUpiAmount(e.target.value ? Number(e.target.value) : '')}
                                                className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white text-base font-black text-purple-700"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-[11px] font-bold text-purple-800 mb-1.5 uppercase tracking-wider">Cash Tendered</label>
                                            <input 
                                                type="number" 
                                                placeholder="Amount handed to you"
                                                value={cashAmount}
                                                onChange={(e) => setCashAmount(e.target.value ? Number(e.target.value) : '')}
                                                className="w-full border border-gray-200 rounded-xl px-3.5 py-2.5 outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white text-base font-black text-gray-900"
                                            />
                                        </div>
                                    </div>
                                )}

                                {(paymentMethod === 'cash' || paymentMethod === 'split') && typeof cashAmount === 'number' && totalTendered >= total && (
                                    <div className="bg-emerald-100 text-emerald-800 px-4 py-3 rounded-xl font-bold text-center text-sm border border-emerald-200">
                                        Change to give: <span className="text-lg font-black tabular-nums">₹{changeDue}</span>
                                    </div>
                                )}

                                {(paymentMethod === 'cash' || paymentMethod === 'split') && totalTendered > 0 && totalTendered < total && (
                                    <div className="bg-rose-50 text-rose-700 px-4 py-3 rounded-xl font-bold text-center text-xs border border-rose-200">
                                        Amount is short by ₹{total - totalTendered}
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="flex flex-col sm:flex-row gap-3 mt-7 border-t border-gray-100 pt-5">
                            <button 
                                disabled={!canCheckout}
                                onClick={() => processSale(false)}
                                className="flex-1 bg-white text-gray-700 border border-gray-200 py-3 px-4 rounded-xl font-bold text-xs hover:bg-gray-50 hover:border-gray-300 transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Proceed & Digital Receipt
                            </button>
                            <button 
                                disabled={!canCheckout}
                                onClick={() => processSale(true)}
                                className="flex-1 bg-gray-900 text-white py-3 px-4 rounded-xl font-bold text-xs hover:bg-black transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Process & Print Bill
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* START SHIFT OVERLAY */}
            {!shiftStarted && (
                <div className="absolute inset-0 z-50 bg-gray-100/90 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white p-7 sm:p-8 rounded-2xl shadow-2xl max-w-md w-full border border-gray-100">
                        <div className="text-center mb-7">
                            <span className="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-700 mb-3">
                                Point of Sale
                            </span>
                            <h2 className="text-2xl font-black tracking-tight text-gray-900">Vyora POS</h2>
                            <p className="text-sm text-gray-500 mt-1">Select your store or market location to begin your shift.</p>
                        </div>
                        
                        <div className="space-y-5">
                            <div>
                                <label className="block text-[11px] font-bold text-gray-500 mb-2 uppercase tracking-wider">Location / Market</label>
                                <select 
                                    className="w-full border border-gray-200 rounded-xl px-3.5 py-3 text-sm outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-white font-semibold text-gray-800"
                                    value={selectedLocation}
                                    onChange={(e) => setSelectedLocation(e.target.value)}
                                >
                                    <option value="">-- Select a Location --</option>
                                    {locations.map(loc => (
                                        <option key={loc.id} value={loc.id}>{loc.name}</option>
                                    ))}
                                </select>
                                {locations.length === 0 && !isSyncing && (
                                    <div className="mt-2.5 flex items-center justify-between text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                        <span className="font-semibold">No stores loaded.</span>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                fetch(`${posBaseUrl}/api/locations`)
                                                    .then(res => res.json())
                                                    .then(data => setLocations(data))
                                                    .catch(() => setUiPopup({ type: 'error', title: 'Connection Error', message: 'Could not reach server.' }));
                                            }}
                                            className="font-bold text-gray-900 underline ml-2"
                                        >
                                            Retry
                                        </button>
                                    </div>
                                )}
                            </div>

                            <button 
                                onClick={handleStartShift}
                                disabled={isSyncing || !selectedLocation}
                                className="w-full bg-gray-900 text-white py-3.5 px-4 rounded-xl font-bold text-sm hover:bg-black transition-colors shadow-sm disabled:opacity-50"
                            >
                                {isSyncing ? "Downloading Catalog..." : "Start Shift"}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* MAIN DASHBOARD */}
            <div className={`flex w-full h-full min-h-0 relative bg-gray-50 ${!shiftStarted ? 'blur-md pointer-events-none' : ''}`}>
                
                {/* Left Side: Product Grid */}
                <div className={`w-full lg:w-3/5 bg-gray-50 flex flex-col h-full min-h-0 transition-all ${cartVisible ? 'hidden lg:flex' : 'flex'}`}>
                    
                    <div className="px-4 py-3.5 border-b border-gray-100 sticky top-0 bg-white z-10 flex items-center gap-3">
                        <div className="relative flex-1">
                            <div className="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                                </svg>
                            </div>
                            <input
                                type="text"
                                placeholder="Scan barcode or search products..."
                                value={scanInput}
                                onChange={(e) => setScanInput(e.target.value)}
                                onKeyDown={handleScan}
                                className="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-gray-900 focus:border-transparent outline-none text-sm transition-shadow bg-gray-50/70 focus:bg-white text-gray-900"
                                autoFocus
                            />
                        </div>
                        {/* Camera Scan Button — for phones/tablets */}
                        <button
                            type="button"
                            onClick={() => setShowCamera(true)}
                            className="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 hover:bg-black text-white font-bold rounded-xl transition-colors whitespace-nowrap text-xs shadow-sm"
                            title="Scan with camera"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path strokeLinecap="round" strokeLinejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span className="hidden sm:inline">Scan</span>
                        </button>
                    </div>
                    
                    <div
                        className="flex-1 min-h-0 p-4 overflow-y-auto touch-pan-y overscroll-contain bg-gray-50/70"
                        style={{ WebkitOverflowScrolling: 'touch' }}
                    >
                        {filteredCatalog.length === 0 ? (
                            <div className="h-full flex flex-col items-center justify-center text-gray-400 space-y-2 py-20">
                                <svg className="w-12 h-12 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <p className="text-sm font-semibold text-gray-500">
                                    {catalog.length === 0 ? 'Catalog is empty' : 'No matching products found'}
                                </p>
                                {scanInput && (
                                    <button
                                        type="button"
                                        onClick={() => setScanInput('')}
                                        className="text-xs font-bold text-gray-900 underline"
                                    >
                                        Clear search
                                    </button>
                                )}
                            </div>
                        ) : (
                            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 pb-28 lg:pb-4">
                                {filteredCatalog.map((product) => {
                                    const primarySku = product.skus && product.skus.length > 0 ? product.skus[0] : null;
                                    
                                    return (
                                        <div 
                                            key={product.id} 
                                            onClick={() => setVariantProduct(product)}
                                            className="bg-white border border-gray-100 rounded-2xl p-3 shadow-sm hover:shadow-md hover:border-gray-300 cursor-pointer transition-all active:scale-[0.98] group"
                                        >
                                            <div className="aspect-square bg-gray-50/70 rounded-xl mb-2.5 flex items-center justify-center text-gray-400 group-hover:bg-gray-100/70 transition-colors overflow-hidden border border-gray-100 relative">
                                                {product.image ? (
                                                    <img src={product.image} alt={product.name} className="object-cover w-full h-full mix-blend-multiply" />
                                                ) : (
                                                    <span className="text-xl opacity-40">📷</span>
                                                )}
                                                {product.skus && product.skus.length > 1 && (
                                                    <span className="absolute bottom-1.5 right-1.5 bg-gray-900/90 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                                                        {product.skus.length} variants
                                                    </span>
                                                )}
                                            </div>
                                            <h3 className="text-xs sm:text-sm font-semibold text-gray-800 line-clamp-2 leading-snug">{product.name}</h3>
                                            <p className="text-gray-900 font-black mt-1.5 text-base tabular-nums">
                                                ₹{primarySku ? primarySku.selling_price : '0'}
                                            </p>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </div>

                {/* Right Side: Cart */}
                <div className={`w-full lg:w-2/5 bg-white flex-col h-full min-h-0 border-l border-gray-100 shadow-2xl lg:shadow-none absolute lg:relative z-40 lg:z-auto ${cartVisible ? 'flex' : 'hidden lg:flex'}`}>
                    
                    <div className="lg:hidden px-4 py-3.5 bg-gray-900 text-white flex justify-between items-center">
                        <div className="flex items-center gap-2">
                            <h2 className="text-base font-bold tracking-tight">Current Cart</h2>
                            {cart.length > 0 && (
                                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white/15 text-white tabular-nums">
                                    {cart.reduce((s, i) => s + i.qty, 0)}
                                </span>
                            )}
                        </div>
                        <div className="flex items-center gap-2.5">
                            {isAdmin && (
                                <div className="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => setMarginViewMode(prev => prev === 'badge' ? 'none' : 'badge')}
                                        title="Toggle Margin Color Badges"
                                        aria-label="Toggle Margin Color Badges"
                                        className={`w-6 h-6 rounded-full bg-emerald-500 border-2 transition ${marginViewMode === 'badge' ? 'border-white ring-2 ring-emerald-400 scale-110' : 'border-emerald-700 opacity-75 hover:opacity-100'}`}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setMarginViewMode(prev => prev === 'details' ? 'none' : 'details')}
                                        title="Toggle Purchase Value & Profit/Loss"
                                        aria-label="Toggle Purchase Value & Profit/Loss"
                                        className={`w-6 h-6 rounded-full bg-blue-500 border-2 transition ${marginViewMode === 'details' ? 'border-white ring-2 ring-blue-400 scale-110' : 'border-blue-700 opacity-75 hover:opacity-100'}`}
                                    />
                                </div>
                            )}
                            <button onClick={() => setCartVisible(false)} className="w-8 h-8 rounded-lg bg-gray-800 hover:bg-gray-700 flex items-center justify-center text-sm transition">
                                ✕
                            </button>
                        </div>
                    </div>

                    <div className="px-5 py-4 bg-white border-b border-gray-100 flex justify-between items-center z-10">
                        <div>
                            <div className="hidden lg:flex items-center gap-2">
                                <h2 className="text-base font-bold text-gray-900">Current Cart</h2>
                                {cart.length > 0 && (
                                    <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-gray-100 text-gray-700 tabular-nums">
                                        {cart.reduce((s, i) => s + i.qty, 0)}
                                    </span>
                                )}
                            </div>
                            {customerName && (
                                <p className="text-xs text-gray-500 mt-1 font-medium">👤 {customerName} {customerPhone && `· ${customerCountryCode} ${customerPhone}`}</p>
                            )}
                        </div>
                        {isAdmin && (
                            <div className="hidden lg:flex items-center gap-2">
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
                    </div>

                    <div
                        className="flex-1 min-h-0 p-4 overflow-y-auto touch-pan-y overscroll-contain space-y-2.5 bg-gray-50/70"
                        style={{ WebkitOverflowScrolling: 'touch' }}
                    >
                        {cart.length === 0 ? (
                            <div className="h-full flex flex-col items-center justify-center text-gray-400 space-y-2 py-16">
                                <svg className="w-10 h-10 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                                <p className="text-sm font-semibold text-gray-500">Scan or tap items to add to cart</p>
                            </div>
                        ) : (
                            processedCart.map(item => (
                                <div key={item.sku_id} className="flex flex-col bg-white p-3.5 rounded-2xl shadow-sm border border-gray-100 hover:border-gray-200 transition-colors gap-2.5">
                                    <div className="flex gap-3.5">
                                        <div className="w-14 h-14 bg-gray-50 rounded-xl overflow-hidden flex-shrink-0 border border-gray-100">
                                            <img 
                                                src={item.image || `https://ui-avatars.com/api/?name=${encodeURIComponent(item.name)}&background=f3f4f6&color=374151`} 
                                                alt={item.name} 
                                                className="w-full h-full object-cover"
                                                onError={(e) => { (e.target as HTMLImageElement).src = `https://ui-avatars.com/api/?name=${encodeURIComponent(item.name)}&background=f3f4f6&color=374151`; }}
                                            />
                                        </div>
                                        
                                        <div className="flex-1 min-w-0">
                                            <div className="flex justify-between items-start gap-2">
                                                <h3 className="text-sm font-bold text-gray-900 truncate" title={item.name}>{item.name}</h3>
                                                <button onClick={() => updateQty(item.sku_id, 0)} className="text-gray-400 hover:text-rose-600 transition-colors p-1 -mr-1 rounded-lg hover:bg-rose-50 shrink-0" title="Remove item">
                                                    <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </div>
                                            
                                            <div className="flex flex-wrap gap-1.5 mt-1.5">
                                                {item.color_name && item.color_name !== 'Default' && (
                                                    <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                        {item.color_name}
                                                    </span>
                                                )}
                                                {item.size_name && item.size_name !== 'Default' && (
                                                    <span className="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] rounded-md font-bold uppercase tracking-wider">
                                                        {item.size_name}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    {(() => {
                                        const itemMargin = isAdmin ? getMarginInfo(item.price, item.purchase_price || 0) : null;
                                        const itemLinePurchase = (item.purchase_price || 0) * item.qty;
                                        const itemLineProfit = (item.price * item.qty) - itemLinePurchase;
                                        const isEditingThis = isAdmin && editingItemSkuId === item.sku_id;

                                        return (
                                            <div className="flex flex-col pt-2.5 border-t border-gray-100 gap-2">
                                                <div className="flex items-center justify-between">
                                                    <div className="flex items-center gap-2">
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
                                                                    updateItemCustomPrice(item.sku_id, editingItemPriceVal);
                                                                }}
                                                                className="flex items-center gap-1"
                                                            >
                                                                <span className="text-sm font-bold text-gray-700">₹</span>
                                                                <input
                                                                    type="number"
                                                                    step="any"
                                                                    min="0"
                                                                    autoFocus
                                                                    value={editingItemPriceVal}
                                                                    onFocus={(e) => e.currentTarget.select()}
                                                                    onChange={(e) => setEditingItemPriceVal(e.target.value)}
                                                                    onBlur={() => updateItemCustomPrice(item.sku_id, editingItemPriceVal)}
                                                                    onKeyDown={(e) => {
                                                                        if (e.key === 'Escape') setEditingItemSkuId(null);
                                                                    }}
                                                                    className="w-24 px-2 py-1 text-sm font-bold border border-gray-900 rounded-lg focus:outline-none tabular-nums"
                                                                />
                                                            </form>
                                                        ) : (
                                                            <div className="flex items-baseline gap-2">
                                                                {isAdmin ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            setEditingItemSkuId(item.sku_id);
                                                                            setEditingItemPriceVal(item.price.toFixed(2).replace(/\.00$/, ''));
                                                                        }}
                                                                        title="Click to set custom price"
                                                                        className="font-black text-base text-gray-900 hover:underline decoration-dashed underline-offset-4 cursor-pointer text-left tabular-nums"
                                                                    >
                                                                        ₹{item.price.toFixed(2)}
                                                                    </button>
                                                                ) : (
                                                                    <span className="font-black text-base text-gray-900 tabular-nums">
                                                                        ₹{item.price.toFixed(2)}
                                                                    </span>
                                                                )}
                                                                {item.price < item.original_price && (
                                                                    <span className="text-xs text-gray-400 line-through tabular-nums">
                                                                        ₹{item.original_price}
                                                                    </span>
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>

                                                    <div className="flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-xl p-0.5">
                                                        <button onClick={() => updateQty(item.sku_id, item.qty - 1)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 hover:text-gray-900 hover:bg-gray-50 active:scale-95 transition text-sm">-</button>
                                                        <span className="font-bold text-gray-900 w-5 text-center text-xs tabular-nums">{item.qty}</span>
                                                        <button onClick={() => updateQty(item.sku_id, item.qty + 1)} className="w-7 h-7 bg-white rounded-lg shadow-sm flex items-center justify-center font-bold text-gray-700 hover:text-gray-900 hover:bg-gray-50 active:scale-95 transition text-sm">+</button>
                                                    </div>
                                                </div>

                                                {isAdmin && marginViewMode === 'details' && itemMargin && (
                                                    <div className={`text-[11px] font-semibold flex flex-wrap items-center gap-2 px-2.5 py-1 rounded-lg ${itemMargin.badgeBg}`}>
                                                        {itemMargin.status === 'unknown' ? (
                                                            <span>Purchase price not set</span>
                                                        ) : (
                                                            <>
                                                                <span>Buy: ₹{itemLinePurchase.toFixed(2)}</span>
                                                                <span>·</span>
                                                                <span>
                                                                    {itemLineProfit >= 0 ? 'Profit' : 'Loss'}: {itemLineProfit >= 0 ? '+' : '-'}₹{Math.abs(itemLineProfit).toFixed(2)} ({itemMargin.pct >= 0 ? '+' : ''}{itemMargin.pct.toFixed(1)}%)
                                                                </span>
                                                            </>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })()}
                                </div>
                            ))
                        )}
                    </div>

                    <div className="px-5 py-4 bg-white border-t border-gray-100 space-y-2.5 z-10 shadow-[0_-4px_12px_-4px_rgba(0,0,0,0.04)]">
                        {cart.length > 0 && coupons.length > 0 && (
                            <div className="flex flex-col gap-1.5 mb-2 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                                <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Apply Offline Offer</label>
                                <select 
                                    value={selectedCouponCode} 
                                    onChange={(e) => setSelectedCouponCode(e.target.value)}
                                    className="bg-white border border-gray-200 text-gray-900 text-xs font-semibold rounded-xl focus:ring-2 focus:ring-gray-900 focus:border-transparent block w-full px-3 py-2 outline-none"
                                >
                                    <option value="">No offer applied</option>
                                    {coupons.map(c => {
                                        const disabled = c.min_cart_value && subtotal < c.min_cart_value;
                                        let label = c.code;
                                        if (c.type === 'percentage') label += ` (${c.discount_amount}%)`;
                                        if (c.type === 'fixed') label += ` (₹${c.discount_amount})`;
                                        if (c.min_cart_value) label += ` - Min ₹${c.min_cart_value}`;
                                        
                                        return (
                                            <option key={c.code} value={c.code} disabled={disabled}>
                                                {label} {disabled ? '(Min value not met)' : ''}
                                            </option>
                                        );
                                    })}
                                </select>
                            </div>
                        )}

                        <div className="flex justify-between text-gray-500 font-medium text-xs px-0.5">
                            <span>Subtotal</span>
                            <span className={`tabular-nums ${globalDiscountAmount > 0 ? "line-through text-gray-400" : "text-gray-700 font-semibold"}`}>₹{catalogSubtotal.toFixed(2)}</span>
                        </div>
                        {globalDiscountAmount > 0 && (
                            <div className="flex justify-between text-emerald-600 font-bold text-xs px-0.5">
                                <span>
                                    Discount Applied
                                    {catalogSubtotal > 0 && (
                                        <span className="ml-1.5 text-[11px] font-semibold">
                                            ({((globalDiscountAmount / catalogSubtotal) * 100).toFixed(1).replace(/\.0$/, '')}%)
                                        </span>
                                    )}
                                </span>
                                <span className="tabular-nums">-₹{globalDiscountAmount.toFixed(2)}</span>
                            </div>
                        )}
                        <div className="pt-3 border-t border-gray-100 px-0.5 mt-1 space-y-2">
                            <div className="flex justify-between items-center font-black text-2xl text-gray-900">
                                <div className="flex items-center gap-2">
                                    {isAdmin && cart.length > 0 && marginViewMode !== 'none' && totalMarginInfo && (
                                        <span
                                            className={`w-3 h-3 rounded-full shrink-0 ${totalMarginInfo.dotClass}`}
                                            title={totalMarginInfo.status === 'unknown' ? 'Purchase price not set' : `Total Margin: ${totalMarginInfo.pct.toFixed(1)}%`}
                                        />
                                    )}
                                    <span className="text-base font-bold text-gray-900">Total</span>
                                    {isAdmin && customTotalInput !== '' && (
                                        <button
                                            type="button"
                                            onClick={() => setCustomTotalInput('')}
                                            className="text-xs font-semibold text-gray-500 hover:text-gray-900 underline"
                                        >
                                            Reset
                                        </button>
                                    )}
                                </div>
                                {isAdmin && editingTotal ? (
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            applyCustomTotal(totalDraftVal);
                                        }}
                                        className="flex items-center gap-1"
                                    >
                                        <span>₹</span>
                                        <input
                                            type="number"
                                            step="any"
                                            min="0"
                                            autoFocus
                                            value={totalDraftVal}
                                            onFocus={(e) => e.currentTarget.select()}
                                            onChange={(e) => setTotalDraftVal(e.target.value)}
                                            onBlur={() => applyCustomTotal(totalDraftVal)}
                                            onKeyDown={(e) => {
                                                if (e.key === 'Escape') setEditingTotal(false);
                                            }}
                                            className="w-28 px-2.5 py-1 text-xl font-black border-2 border-gray-900 rounded-xl text-right focus:outline-none tabular-nums"
                                        />
                                    </form>
                                ) : isAdmin && cart.length > 0 ? (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditingTotal(true);
                                            setTotalDraftVal(String(total));
                                        }}
                                        title="Click to enter negotiated total price"
                                        className="hover:underline decoration-dashed underline-offset-4 cursor-pointer tabular-nums"
                                    >
                                        ₹{total.toFixed(2)}
                                    </button>
                                ) : (
                                    <span className="tabular-nums">₹{total.toFixed(2)}</span>
                                )}
                            </div>

                            {isAdmin && cart.length > 0 && marginViewMode === 'details' && totalMarginInfo && (
                                <div className={`text-[11px] font-semibold flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl ${totalMarginInfo.badgeBg}`}>
                                    {totalMarginInfo.status === 'unknown' ? (
                                        <span>Total purchase price not set</span>
                                    ) : (
                                        <>
                                            <span>Total Buy: ₹{totalPurchaseCost.toFixed(2)}</span>
                                            <span>
                                                {totalMarginInfo.profit >= 0 ? 'Profit' : 'Loss'}: {totalMarginInfo.profit >= 0 ? '+' : '-'}₹{Math.abs(totalMarginInfo.profit).toFixed(2)} ({totalMarginInfo.pct >= 0 ? '+' : ''}{totalMarginInfo.pct.toFixed(1)}%)
                                            </span>
                                        </>
                                    )}
                                </div>
                            )}
                        </div>
                        <button 
                            disabled={cart.length === 0}
                            onClick={initiateCheckout}
                            className="w-full bg-gray-900 text-white py-3.5 px-4 rounded-xl font-bold text-sm hover:bg-black transition-colors active:scale-[0.99] shadow-sm mt-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Checkout (₹{total})
                        </button>
                    </div>
                </div>

                {/* Mobile Cart Toggle Button */}
                <div className={`lg:hidden fixed bottom-6 right-6 z-30 transition-transform ${cartVisible ? 'translate-y-24' : 'translate-y-0'}`}>
                    <button 
                        onClick={() => setCartVisible(true)}
                        className="bg-gray-900 text-white rounded-full px-5 py-3.5 shadow-xl flex items-center justify-center gap-2 font-bold text-sm hover:bg-black active:scale-95 transition border border-gray-800"
                    >
                        <span>🛒 View Cart</span>
                        <span className="px-2 py-0.5 rounded-full bg-white/15 text-xs tabular-nums">₹{total}</span>
                    </button>
                </div>
                
            </div>

            {/* ── VARIANT PICKER MODAL ── */}
            {variantProduct && (() => {
                // Compute unique colors and sizes from the product's SKUs
                const uniqueColors = Array.from(
                    new Map(variantProduct.skus.map((s: any) => [s.color_name, s])).values()
                ) as any[];
                const activeColor = selectedColor || uniqueColors[0]?.color_name;
                const sizesForColor = variantProduct.skus.filter((s: any) => s.color_name === activeColor);
                const selectedSku = sizesForColor.length === 1 ? sizesForColor[0] : null;

                return (
                    <div
                        className="fixed inset-0 z-[200] bg-black/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
                        onClick={() => { setVariantProduct(null); setSelectedColor(''); }}
                    >
                        <div
                            className="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-2xl overflow-hidden"
                            onClick={e => e.stopPropagation()}
                        >
                            {/* Header */}
                            <div className="flex items-center justify-between px-5 pt-5 pb-4">
                                <div className="flex items-center gap-3">
                                    {variantProduct.image && (
                                        <img src={variantProduct.image} className="w-12 h-12 object-cover rounded-xl border border-gray-100" />
                                    )}
                                    <div>
                                        <h3 className="font-bold text-gray-900 text-base leading-tight">{variantProduct.name}</h3>
                                        <p className="text-xs text-gray-400 mt-0.5">Select a variant to add</p>
                                    </div>
                                </div>
                                <button
                                    onClick={() => { setVariantProduct(null); setSelectedColor(''); }}
                                    className="text-gray-400 hover:text-black w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 text-lg transition"
                                >✕</button>
                            </div>

                            <div className="px-5 pb-6 space-y-6">
                                {/* Color Swatches */}
                                {uniqueColors.length > 0 && (
                                    <div>
                                        <p className="text-sm font-bold text-gray-700 mb-3">Color Variant:</p>
                                        <div className="flex gap-3 flex-wrap">
                                            {uniqueColors.map((sku: any) => (
                                                <button
                                                    key={sku.color_name}
                                                    onClick={() => setSelectedColor(sku.color_name)}
                                                    className={`flex flex-col items-center gap-1.5 group`}
                                                >
                                                    <div className={`w-16 h-16 rounded-xl overflow-hidden border-2 transition-all ${activeColor === sku.color_name ? 'border-black scale-105 shadow-md' : 'border-transparent bg-gray-100'}`}>
                                                        {sku.image ? (
                                                            <img src={sku.image} className="w-full h-full object-cover" />
                                                        ) : (
                                                            <div className="w-full h-full bg-gray-200 flex items-center justify-center text-gray-400 text-xl">👕</div>
                                                        )}
                                                    </div>
                                                    <span className={`text-[11px] font-semibold transition-colors ${activeColor === sku.color_name ? 'text-black' : 'text-gray-400'}`}>
                                                        {sku.color_name}
                                                    </span>
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {/* Size Buttons */}
                                <div>
                                    <p className="text-sm font-bold text-gray-700 mb-3">Select Size</p>
                                    <div className="flex gap-2 flex-wrap">
                                        {sizesForColor.map((sku: any) => (
                                            <button
                                                key={sku.id}
                                                onClick={() => {
                                                    addToCart(variantProduct, sku);
                                                    setVariantProduct(null);
                                                    setSelectedColor('');
                                                }}
                                                disabled={sku.stock === 0}
                                                className={`relative px-5 py-3 rounded-xl border-2 font-bold text-sm transition-all
                                                    ${sku.stock === 0
                                                        ? 'border-gray-100 text-gray-300 cursor-not-allowed bg-gray-50'
                                                        : 'border-gray-200 text-gray-900 hover:border-black hover:bg-black hover:text-white active:scale-95 bg-white shadow-sm'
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
                                    {/* Price line */}
                                    <div className="mt-4 flex items-center justify-between text-sm text-gray-500 border-t border-gray-100 pt-3">
                                        <span>Price</span>
                                        <span className="font-bold text-black text-lg">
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

            {/* ── CUSTOMER MODAL ── */}
            {showCustomerModal && (
                <div className="fixed inset-0 z-[200] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white w-full max-w-sm rounded-2xl shadow-2xl overflow-hidden">
                        <div className="flex items-center justify-between p-5 border-b border-gray-100">
                            <h3 className="font-bold text-gray-900 text-lg">Customer Details</h3>
                            <button onClick={() => setShowCustomerModal(false)} className="text-gray-400 hover:text-black p-1 rounded-full hover:bg-gray-100">✕</button>
                        </div>
                        <div className="p-5 space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">Name</label>
                                <input
                                    type="text"
                                    placeholder="Customer name"
                                    value={customerNameDraft}
                                    onChange={e => setCustomerNameDraft(e.target.value.replace(/[^a-zA-Z\s]/g, ''))}
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-1 focus:ring-black focus:border-black outline-none"
                                    autoFocus
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1">Phone (for WhatsApp receipt)</label>
                                <div className="flex gap-2">
                                    <div className="w-[110px] shrink-0">
                                        <CountryCodePicker
                                            value={customerCountryCodeDraft}
                                            onChange={setCustomerCountryCodeDraft}
                                        />
                                    </div>
                                    <input
                                        type="tel"
                                        inputMode="numeric"
                                        placeholder="Mobile number"
                                        value={customerPhoneDraft}
                                        onChange={e => setCustomerPhoneDraft(e.target.value.replace(/[^0-9]/g, ''))}
                                        className="flex-1 border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-1 focus:ring-black focus:border-black outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                        <div className="p-5 pt-0 flex gap-3">
                            {(customerName || customerPhone) && (
                                <button
                                    onClick={() => { setCustomerName(''); setCustomerPhone(''); setCustomerCountryCode('+91'); setShowCustomerModal(false); }}
                                    className="flex-1 border border-red-200 text-red-600 py-2.5 rounded-xl font-semibold text-sm hover:bg-red-50 transition"
                                >
                                    Remove
                                </button>
                            )}
                            <button
                                onClick={() => {
                                    setCustomerName(customerNameDraft);
                                    setCustomerPhone(customerPhoneDraft);
                                    setCustomerCountryCode(customerCountryCodeDraft);
                                    setShowCustomerModal(false);
                                }}
                                className="flex-1 bg-black text-white py-2.5 rounded-xl font-bold text-sm hover:bg-gray-900 transition"
                            >
                                Save
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* UI Notification / Sale Complete Modal */}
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
                                    {uiPopup.orderNumber && (
                                        <div className="flex justify-between items-center">
                                            <span className="text-gray-500 font-semibold">Order #</span>
                                            <span className="font-bold font-mono text-gray-900">{uiPopup.orderNumber}</span>
                                        </div>
                                    )}
                                    {uiPopup.totalAmount !== undefined && (
                                        <div className="flex justify-between items-center">
                                            <span className="text-gray-500 font-semibold">Total Paid</span>
                                            <span className="font-black text-emerald-600 tabular-nums">₹{uiPopup.totalAmount.toFixed(2)}</span>
                                        </div>
                                    )}
                                    {uiPopup.paymentMethod && (
                                        <div className="flex justify-between items-center">
                                            <span className="text-gray-500 font-semibold">Payment Method</span>
                                            <span className="font-bold text-gray-900">{uiPopup.paymentMethod}</span>
                                        </div>
                                    )}
                                    {uiPopup.changeDue !== undefined && uiPopup.changeDue > 0 && (
                                        <div className="flex justify-between items-center pt-1.5 border-t border-gray-200/70">
                                            <span className="text-gray-500 font-semibold">Change Due</span>
                                            <span className="font-black text-blue-600 tabular-nums">₹{uiPopup.changeDue.toFixed(2)}</span>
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

        </PosLayout>
    );
}

Dashboard.layout = (page: React.ReactNode) => page;
