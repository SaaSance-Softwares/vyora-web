import React, { useState, useEffect } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';

export default function PosLayout({ 
    children, 
    title, 
    syncCount = 0, 
    onSync = undefined 
}: { 
    children: React.ReactNode, 
    title?: string,
    syncCount?: number,
    onSync?: () => void
}) {
    const [showOptionsModal, setShowOptionsModal] = useState(false);
    const [showIosPrompt, setShowIosPrompt] = useState(false);
    const [layoutNotice, setLayoutNotice] = useState<string | null>(null);
    const [posBaseUrl, setPosBaseUrl] = useState('');
    const { url } = usePage();
    const isReturnsPage = url.includes('/returns');

    useEffect(() => {
        if (typeof window !== 'undefined') setPosBaseUrl('/' + window.location.pathname.split('/')[1]);
        // Detect iOS device
        const isIos = () => {
            const userAgent = window.navigator.userAgent.toLowerCase();
            return /iphone|ipad|ipod/.test(userAgent);
        };
        // Detect if already running in standalone PWA mode
        const isInStandaloneMode = () => {
            return ('standalone' in window.navigator) && !!(window.navigator as any).standalone;
        };

        if (isIos() && !isInStandaloneMode()) {
            const hasSeenPrompt = localStorage.getItem('has_seen_ios_pwa_prompt');
            if (!hasSeenPrompt) {
                // Show prompt after a short delay so it doesn't jarringly block the UI immediately
                setTimeout(() => setShowIosPrompt(true), 2000);
            }
        }
    }, []);

    const dismissIosPrompt = () => {
        localStorage.setItem('has_seen_ios_pwa_prompt', 'true');
        setShowIosPrompt(false);
    };

    const handleEndShift = () => {
        if (syncCount > 0) {
            setLayoutNotice('You have pending offline orders! Please connect to the internet and sync before ending your shift.');
            return;
        }
        
        if (confirm("Are you sure you want to end this shift? This will clear your current POS session.")) {
            localStorage.removeItem('pos_catalog');
            localStorage.removeItem('pos_location_id');
            localStorage.removeItem('pos_location');
            localStorage.removeItem('pos_sync_queue');
            window.location.reload();
        }
    };

    const handleLogout = (e: React.MouseEvent) => {
        if (syncCount > 0) {
            if (!confirm(`You have ${syncCount} pending offline order(s) that have not synced yet. Are you sure you want to log out?`)) {
                e.preventDefault();
                return;
            }
        }
    };

    const handleHardRefresh = async () => {
        if (confirm("This will refresh the POS app and update to the latest version. Proceed?")) {
            if ('serviceWorker' in navigator) {
                const registrations = await navigator.serviceWorker.getRegistrations();
                for (let registration of registrations) {
                    await registration.unregister();
                }
            }
            if ('caches' in window) {
                const keys = await caches.keys();
                for (let key of keys) {
                    await caches.delete(key);
                }
            }
            window.location.reload();
        }
    };

    return (
        <div className="min-h-[100dvh] h-[100dvh] bg-gray-50 flex flex-col font-sans overflow-hidden">
            {title && <Head title={title} />}

            {/* Top Navbar */}
            <header className="bg-black text-white shadow-md z-10 relative border-b border-gray-800">
                <div className="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <div className="flex items-center">
                        <Link href={posBaseUrl || '#'} className="font-bold text-xl tracking-tight uppercase hover:text-gray-300">Vyora POS</Link>
                        <span className="ml-4 px-3 py-1 bg-gray-800 text-xs rounded-full uppercase tracking-widest hidden sm:inline-block font-semibold">
                            Offline Ready
                        </span>
                    </div>
                    <div className="flex items-center space-x-6">
                        {posBaseUrl && (
                            <Link href={isReturnsPage ? posBaseUrl : `${posBaseUrl}/returns`} className="text-gray-300 hover:text-white font-bold text-sm uppercase tracking-wider hidden sm:block bg-gray-800 px-3 py-1.5 rounded-lg border border-gray-700 transition active:scale-95">
                                {isReturnsPage ? 'Sales' : 'Returns & Exchanges'}
                            </Link>
                        )}
                        
                        {/* Dynamic Sync Indicator */}
                        <div 
                            className={`flex items-center space-x-2 text-sm font-medium ${syncCount > 0 ? 'cursor-pointer hover:opacity-80' : ''}`}
                            onClick={syncCount > 0 && onSync ? onSync : undefined}
                        >
                            {syncCount === 0 ? (
                                <>
                                    <span className="h-3 w-3 bg-green-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(34,197,94,0.6)]"></span>
                                    <span className="hidden sm:inline text-gray-300">Online & Synced</span>
                                </>
                            ) : (
                                <>
                                    <span className="h-3 w-3 bg-red-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(239,68,68,0.6)]"></span>
                                    <span className="hidden sm:inline text-white font-bold">{syncCount} Pending Sync</span>
                                </>
                            )}
                        </div>
                        
                        <button 
                            onClick={() => setShowOptionsModal(true)}
                            className="bg-gray-800 hover:bg-gray-700 px-3.5 py-1.5 rounded-xl text-xs transition font-bold shadow-sm border border-gray-700 flex items-center gap-1.5"
                        >
                            <svg className="w-4 h-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Options</span>
                        </button>
                    </div>
                </div>
            </header>

            {/* Main POS Workspace */}
            <main className="flex-1 min-h-0 flex overflow-hidden relative">
                {children}

                {/* Options Modal */}
                {showOptionsModal && (
                    <div
                        className="absolute inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
                        onClick={() => setShowOptionsModal(false)}
                    >
                        <div
                            className="bg-white border border-gray-100 rounded-2xl shadow-2xl max-w-sm w-full overflow-hidden animate-fade-in-up"
                            onClick={(e) => e.stopPropagation()}
                        >
                            <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                                <div>
                                    <h2 className="text-base font-bold text-gray-900">POS Options</h2>
                                    <p className="text-xs text-gray-500 mt-0.5">Session &amp; system actions</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setShowOptionsModal(false)}
                                    className="w-8 h-8 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-900 flex items-center justify-center text-sm font-bold transition-colors"
                                >
                                    ✕
                                </button>
                            </div>
                            
                            <div className="p-5 space-y-2.5">
                                {posBaseUrl && (
                                    <Link 
                                        href={isReturnsPage ? posBaseUrl : `${posBaseUrl}/returns`} 
                                        className="w-full bg-gray-900 hover:bg-black text-white px-4 py-3 rounded-xl font-bold text-xs shadow-sm transition-colors flex items-center justify-center gap-2"
                                    >
                                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                            {isReturnsPage ? (
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                            ) : (
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            )}
                                        </svg>
                                        <span>{isReturnsPage ? 'Sales Register' : 'Returns & Exchanges'}</span>
                                    </Link>
                                )}

                                <button 
                                    type="button"
                                    onClick={handleHardRefresh}
                                    className="w-full bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-4 py-3 rounded-xl font-bold text-xs transition-colors flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Hard Refresh App</span>
                                </button>

                                <button 
                                    type="button"
                                    onClick={handleEndShift}
                                    className="w-full bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 hover:border-gray-300 px-4 py-3 rounded-xl font-bold text-xs shadow-sm transition-colors flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>End Shift</span>
                                </button>

                                <Link 
                                    href="/logout" 
                                    method="post" 
                                    as="button" 
                                    onClick={handleLogout}
                                    className="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-4 py-3 rounded-xl font-bold text-xs transition-colors flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Exit POS (Log Out)</span>
                                </Link>
                            </div>

                            <div className="px-5 pb-5">
                                <button 
                                    type="button"
                                    onClick={() => setShowOptionsModal(false)}
                                    className="w-full py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl font-bold text-xs transition-colors"
                                >
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {/* Custom iOS PWA Prompt */}
                {showIosPrompt && (
                    <div className="absolute bottom-4 left-4 right-4 z-50 bg-white shadow-2xl border border-gray-200 rounded-xl p-4 flex flex-col gap-3 animate-fade-in-up md:max-w-md md:left-auto">
                        <div className="flex justify-between items-start">
                            <h3 className="font-bold text-black text-lg">Install Vyora POS</h3>
                            <button onClick={dismissIosPrompt} className="text-gray-400 hover:text-black p-1">
                                ✕
                            </button>
                        </div>
                        <p className="text-sm text-gray-600">
                            Install this web app on your iPhone for a full-screen, native experience.
                        </p>
                        <div className="bg-gray-50 rounded-lg p-3 text-sm text-gray-800 flex flex-col gap-2 font-medium">
                            <div className="flex items-center gap-2">
                                <span className="bg-white w-6 h-6 rounded flex items-center justify-center shadow-sm border border-gray-200 text-blue-500 text-lg">↑</span>
                                <span>1. Tap the <b>Share</b> button in Safari</span>
                            </div>
                            <div className="flex items-center gap-2">
                                <span className="bg-white w-6 h-6 rounded flex items-center justify-center shadow-sm border border-gray-200 text-lg">⊞</span>
                                <span>2. Tap <b>Add to Home Screen</b></span>
                            </div>
                        </div>
                    </div>
                )}

                {layoutNotice && (
                    <div className="fixed inset-0 z-[260] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" onClick={() => setLayoutNotice(null)}>
                        <div className="bg-white rounded-2xl shadow-2xl max-w-sm w-full border border-gray-100 p-6 text-center space-y-4" onClick={e => e.stopPropagation()}>
                            <div className="w-12 h-12 rounded-2xl mx-auto flex items-center justify-center bg-amber-50 text-amber-600">
                                <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" />
                                </svg>
                            </div>
                            <div>
                                <h3 className="text-base font-bold text-gray-900">Sync Required</h3>
                                <p className="text-xs text-gray-500 mt-1">{layoutNotice}</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setLayoutNotice(null)}
                                className="w-full py-2.5 px-4 bg-gray-900 hover:bg-black text-white rounded-xl font-bold text-xs shadow-sm transition-colors"
                            >
                                OK
                            </button>
                        </div>
                    </div>
                )}
            </main>
        </div>
    );
}
