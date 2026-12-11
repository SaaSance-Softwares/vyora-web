import { useAuthStore } from '@/store/auth';
import { useUIStore } from '@/store/ui';
import { useState, useEffect } from 'react';
import { Link, usePage } from '@inertiajs/react';
import api from '@/lib/api';
import CountryCodePicker, { COUNTRIES } from '@/Components/auth/CountryCodePicker';
import { formatPrice } from '@/lib/utils';
import {
    User, Lock, MapPin, Package, LogOut, ChevronRight,
    Eye, EyeOff, Check, AlertCircle, Plus, Trash2, Pencil,
    ArrowRight, Shield, Bell, Gift, Wallet, Share2
} from 'lucide-react';
import ReferEarnSection from '@/Components/Account/ReferEarnSection';

// ── Section tab ids ──────────────────────────────────────────────────────────
type Tab = 'profile' | 'security' | 'addresses' | 'orders' | 'gift-cards' | 'refer-earn' | 'dpdp';

// ── Reusable section card ────────────────────────────────────────────────────
function SectionCard({ title, icon: Icon, children }: { title: string; icon: any; children: React.ReactNode }) {
    return (
        <div className="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_20px_rgba(0,0,0,0.04)] overflow-hidden">
            <div className="flex items-center gap-3 px-6 py-4 border-b border-gray-50">
                <div className="w-8 h-8 rounded-xl bg-gray-50 flex items-center justify-center">
                    <Icon className="w-4 h-4 text-gray-700" />
                </div>
                <h2 className="text-sm font-bold text-gray-900 uppercase tracking-wider">{title}</h2>
            </div>
            <div className="px-6 py-6">{children}</div>
        </div>
    );
}

// ── Input field ─────────────────────────────────────────────────────────────
function Field({ label, ...props }: { label: string } & React.InputHTMLAttributes<HTMLInputElement>) {
    return (
        <div className="flex flex-col gap-1.5">
            <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">{label}</label>
            <input
                {...props}
                className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:border-gray-900 focus:ring-1 focus:ring-gray-900 transition-all disabled:bg-gray-50 disabled:text-gray-400 read-only:bg-gray-100 read-only:text-gray-600 read-only:cursor-not-allowed read-only:focus:ring-0 read-only:focus:border-gray-200"
            />
        </div>
    );
}

// ── Profile section ──────────────────────────────────────────────────────────
function ProfileSection({ user, onSaved }: { user: any; onSaved: () => void }) {
    const [name, setName]   = useState(user?.name || '');
    const [email, setEmail] = useState(user?.email || '');
    const [phone, setPhone] = useState(user?.phone || '');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setName(user?.name || '');
        setEmail(user?.email || '');
        setPhone(user?.phone || '');
    }, [user]);
    const [saved, setSaved]   = useState(false);
    const [error, setError]   = useState('');

    const handleSave = async () => {
        setSaving(true); setError('');
        try {
            await api.put('/api/account/profile', { name, email, phone });
            setSaved(true);
            onSaved();
            setTimeout(() => setSaved(false), 3000);
        } catch (e: any) {
            setError(e.response?.data?.message || 'Could not save. Try again.');
        } finally { setSaving(false); }
    };

    return (
        <SectionCard title="Personal Details" icon={User}>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Field label="Full Name" value={name} onChange={e => setName(e.target.value)} placeholder="Your name" />
                <Field label="Email Address" value={email} onChange={e => setEmail(e.target.value)} type="email" placeholder="you@example.com" />
                <Field label="Phone Number" value={phone} onChange={e => setPhone(e.target.value)} placeholder="+91 98765 43210" />
            </div>
            {error && <p className="mt-3 text-xs text-red-500 flex items-center gap-1"><AlertCircle className="w-3.5 h-3.5" />{error}</p>}
            <div className="mt-6 flex items-center gap-3">
                <button onClick={handleSave} disabled={saving}
                    className="flex items-center gap-2 bg-black text-white text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl hover:bg-gray-800 transition-all disabled:opacity-50 active:scale-[0.98]">
                    {saved ? <><Check className="w-3.5 h-3.5" /> Saved!</> : saving ? 'Saving…' : 'Save Changes'}
                </button>
            </div>
        </SectionCard>
    );
}

// ── Security section ─────────────────────────────────────────────────────────
function SecuritySection() {
    const [current, setCurrent]   = useState('');
    const [newPwd, setNewPwd]     = useState('');
    const [confirm, setConfirm]   = useState('');
    const [showCur, setShowCur]   = useState(false);
    const [showNew, setShowNew]   = useState(false);
    const [saving, setSaving]     = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const [deleteStep, setDeleteStep] = useState(1);
    const [deleteOtp, setDeleteOtp] = useState('');
    const [sendingOtp, setSendingOtp] = useState(false);
    const [success, setSuccess]   = useState('');
    const [error, setError]       = useState('');

    const logout = useAuthStore(state => state.logout);

    const handleChange = async () => {
        if (newPwd !== confirm) { setError('Passwords do not match.'); return; }
        if (newPwd.length < 8)  { setError('Password must be at least 8 characters.'); return; }
        setSaving(true); setError(''); setSuccess('');
        try {
            await api.put('/api/account/password', { current_password: current, password: newPwd, password_confirmation: confirm });
            setSuccess('Password changed successfully!');
            setCurrent(''); setNewPwd(''); setConfirm('');
        } catch (e: any) {
            setError(e.response?.data?.message || 'Could not change password.');
        } finally { setSaving(false); }
    };

    const handleRequestDeleteOtp = async () => {
        setSendingOtp(true);
        setError('');
        try {
            await api.post('/api/user/delete-account/otp');
            setDeleteStep(2);
        } catch (e: any) {
            setError(e.response?.data?.message || 'Could not send OTP.');
        } finally {
            setSendingOtp(false);
        }
    };

    const handleDeleteAccount = async () => {
        if (!deleteOtp || deleteOtp.length !== 6) {
            setError('Please enter a valid 6-digit OTP.');
            return;
        }
        setDeleting(true);
        setError('');
        try {
            await api.delete('/api/user/delete-account', { data: { otp: deleteOtp } });
            setShowDeleteModal(false);
            alert('Your account has been successfully deleted/anonymized.');
            logout();
            window.location.href = '/';
        } catch (e: any) {
            setError(e.response?.data?.errors?.otp?.[0] || e.response?.data?.message || 'Could not delete account.');
            setDeleting(false);
        }
    };

    return (
        <SectionCard title="Security" icon={Lock}>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {/* Current password */}
                <div className="flex flex-col gap-1.5 sm:col-span-2">
                    <div className="flex justify-between items-center">
                        <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Current Password</label>
                        <span className="text-[10px] text-gray-400 italic">If you do not remember, logout and forget password.</span>
                    </div>
                    <div className="relative">
                        <input type={showCur ? 'text' : 'password'} value={current} onChange={e => setCurrent(e.target.value)}
                            className="w-full border border-gray-200 rounded-xl px-4 py-2.5 pr-10 text-sm focus:outline-none focus:border-gray-900 focus:ring-1 focus:ring-gray-900 transition-all"
                            placeholder="Enter current password" />
                        <button type="button" onClick={() => setShowCur(v => !v)} className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
                            {showCur ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                        </button>
                    </div>
                </div>
                <div className="flex flex-col gap-1.5">
                    <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">New Password</label>
                    <div className="relative">
                        <input type={showNew ? 'text' : 'password'} value={newPwd} onChange={e => setNewPwd(e.target.value)}
                            className="w-full border border-gray-200 rounded-xl px-4 py-2.5 pr-10 text-sm focus:outline-none focus:border-gray-900 focus:ring-1 focus:ring-gray-900 transition-all"
                            placeholder="Min 8 characters" />
                        <button type="button" onClick={() => setShowNew(v => !v)} className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
                            {showNew ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                        </button>
                    </div>
                </div>
                <Field label="Confirm New Password" type="password" value={confirm} onChange={(e: React.ChangeEvent<HTMLInputElement>) => setConfirm(e.target.value)} placeholder="Repeat new password" />
            </div>
            {error   && <p className="mt-3 text-xs text-red-500 flex items-center gap-1"><AlertCircle className="w-3.5 h-3.5" />{error}</p>}
            {success && <p className="mt-3 text-xs text-green-600 flex items-center gap-1"><Check className="w-3.5 h-3.5" />{success}</p>}
            <div className="mt-6">
                <button onClick={handleChange} disabled={saving || deleting}
                    className="flex items-center gap-2 bg-black text-white text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl hover:bg-gray-800 transition-all disabled:opacity-50 active:scale-[0.98]">
                    {saving ? 'Updating…' : 'Update Password'}
                </button>
            </div>

            <div className="mt-12 pt-6 border-t border-red-50">
                <h3 className="text-sm font-bold text-red-600 uppercase tracking-wider mb-2">Danger Zone</h3>
                <p className="text-xs text-gray-500 mb-4">
                    Permanently delete your account. If you have placed orders, your profile data will be anonymized to maintain order history. This action cannot be undone.
                </p>
                <button onClick={() => { setShowDeleteModal(true); setDeleteStep(1); setDeleteOtp(''); setError(''); }} disabled={deleting}
                    className="flex items-center gap-2 bg-red-50 text-red-600 text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl border border-red-100 hover:bg-red-600 hover:text-white transition-all disabled:opacity-50 active:scale-[0.98]">
                    {deleting ? 'Deleting...' : 'Delete Account'}
                </button>
            </div>

            {/* Custom Delete Confirmation Modal */}
            {showDeleteModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl animate-in fade-in zoom-in-95 duration-200">
                        <div className="p-6">
                            <div className="w-12 h-12 rounded-full bg-red-50 flex items-center justify-center mb-4">
                                <AlertCircle className="w-6 h-6 text-red-600" />
                            </div>
                            <h2 className="text-xl font-black text-gray-900 mb-2 tracking-tight">Delete Account</h2>
                            
                            {deleteStep === 1 ? (
                                <>
                                    <p className="text-sm text-gray-500 mb-6">
                                        Are you absolutely sure you want to delete your account? This action cannot be undone. If you have pending or past orders, your profile data will be anonymized to preserve order history.
                                    </p>
                                    {error && <p className="mb-4 text-xs text-red-500">{error}</p>}
                                    <div className="flex gap-3 justify-end">
                                        <button onClick={() => setShowDeleteModal(false)}
                                            className="px-5 py-2.5 rounded-xl text-sm font-bold text-gray-600 hover:bg-gray-100 transition-colors">
                                            Cancel
                                        </button>
                                        <button onClick={handleRequestDeleteOtp} disabled={sendingOtp}
                                            className="px-5 py-2.5 rounded-xl text-sm font-bold bg-red-600 text-white hover:bg-red-700 transition-colors disabled:opacity-50 flex items-center gap-2">
                                            {sendingOtp && <div className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                                            Request OTP
                                        </button>
                                    </div>
                                </>
                            ) : (
                                <>
                                    <p className="text-sm text-gray-500 mb-4">
                                        We've sent a 6-digit OTP to your registered WhatsApp/Email. Please enter it below to confirm deletion.
                                    </p>
                                    <div className="mb-6">
                                        <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1 block">Enter OTP</label>
                                        <input
                                            type="text"
                                            inputMode="numeric"
                                            pattern="[0-9]*"
                                            value={deleteOtp}
                                            onChange={e => setDeleteOtp(e.target.value)}
                                            maxLength={6}
                                            className="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-center tracking-[0.5em] font-bold text-lg focus:outline-none focus:border-gray-900 focus:ring-1 focus:ring-gray-900 transition-all"
                                            placeholder="------"
                                        />
                                    </div>
                                    {error && <p className="mb-4 text-xs text-red-500">{error}</p>}
                                    <div className="flex gap-3 justify-end">
                                        <button onClick={() => setShowDeleteModal(false)}
                                            className="px-5 py-2.5 rounded-xl text-sm font-bold text-gray-600 hover:bg-gray-100 transition-colors">
                                            Cancel
                                        </button>
                                        <button onClick={handleDeleteAccount} disabled={deleting || !deleteOtp || deleteOtp.length !== 6}
                                            className="px-5 py-2.5 rounded-xl text-sm font-bold bg-red-600 text-white hover:bg-red-700 transition-colors disabled:opacity-50 flex items-center gap-2">
                                            {deleting && <div className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />}
                                            Confirm Deletion
                                        </button>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </SectionCard>
    );
}

// ── Addresses section ────────────────────────────────────────────────────────
interface Address {
    id: number;
    name: string;
    phone: string;
    address_line1: string;
    address_line2?: string;
    city: string;
    district?: string;
    state: string;
    zip_code: string;
    country: string;
    is_default: boolean;
}

function AddressCard({ addr, onDelete, onSetDefault, onEdit }: { addr: Address; onDelete: (id: number) => void; onSetDefault: (id: number) => void; onEdit: (addr: Address) => void }) {
    return (
        <div className={`relative p-4 rounded-xl border transition-all ${addr.is_default ? 'border-gray-900 bg-gray-50' : 'border-gray-200 bg-white'}`}>
            {addr.is_default && (
                <span className="absolute top-3 right-3 text-[9px] font-black uppercase tracking-widest bg-gray-900 text-white px-2 py-0.5 rounded-full">Default</span>
            )}
            <p className="text-sm font-bold text-gray-900">{addr.name}</p>
            <p className="text-xs text-gray-500 mt-0.5">{addr.phone}</p>
            <p className="text-xs text-gray-600 mt-2 leading-relaxed">
                {addr.address_line1}{addr.address_line2 ? `, ${addr.address_line2}` : ''}<br />
                {addr.city}{addr.district ? `, ${addr.district}` : ''}, {addr.state} – {addr.zip_code}<br />
                {addr.country}
            </p>
            <div className="flex items-center gap-3 mt-3">
                {!addr.is_default && (
                    <button onClick={() => onSetDefault(addr.id)} className="text-[11px] font-semibold text-gray-500 hover:text-gray-900 transition-colors underline underline-offset-2">
                        Set Default
                    </button>
                )}
                <div className="flex items-center gap-3 ml-auto">
                    <button onClick={() => onEdit(addr)} className="text-[11px] font-semibold text-blue-500 hover:text-blue-700 transition-colors flex items-center gap-0.5">
                        <Pencil className="w-3 h-3" /> Edit
                    </button>
                    <button onClick={() => onDelete(addr.id)} className="text-[11px] font-semibold text-red-400 hover:text-red-600 transition-colors flex items-center gap-0.5">
                        <Trash2 className="w-3 h-3" /> Remove
                    </button>
                </div>
            </div>
        </div>
    );
}

function AddressesSection() {
    const [addresses, setAddresses] = useState<Address[]>([]);
    const [loading, setLoading] = useState(true);
    const [showForm, setShowForm] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [form, setForm] = useState({ name: '', phone: '', line1: '', line2: '', city: '', district: '', state: '', pincode: '', country: 'India' });
    const [locked, setLocked] = useState({ city: false, district: false, state: false, country: true });
    const [activeCountryId, setActiveCountryId] = useState<number | null>(null);
    const [countryCode, setCountryCode] = useState('+91');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        // Fetch active country on mount
        api.get('/api/localization/countries').then(res => {
            if (res.data && res.data.length > 0) {
                setActiveCountryId(res.data[0].id);
                setForm(p => ({ ...p, country: res.data[0].name }));
            }
        }).catch(() => {});
    }, []);

    useEffect(() => {
        const fetchPincode = async () => {
            if (form.pincode.length === 6 && activeCountryId) {
                try {
                    const res = await api.get(`/api/localization/postal-code/${activeCountryId}/${form.pincode}`);
                    if (res.data.found) {
                        setForm(p => ({
                            ...p,
                            city: res.data.city || p.city,
                            district: res.data.district || p.district,
                            state: res.data.state || p.state,
                        }));
                        setLocked(p => ({
                            ...p,
                            city: !!res.data.city,
                            district: !!res.data.district,
                            state: !!res.data.state,
                        }));
                    } else {
                        setLocked(p => ({ ...p, city: false, district: false, state: false }));
                    }
                } catch (e) {
                    setLocked(p => ({ ...p, city: false, district: false, state: false }));
                }
            } else if (form.pincode.length < 6) {
                setLocked(p => ({ ...p, city: false, district: false, state: false }));
            }
        };
        fetchPincode();
    }, [form.pincode]);

    const load = async () => {
        try { const r = await api.get('/api/account/addresses'); setAddresses(r.data); }
        catch { setAddresses([]); } finally { setLoading(false); }
    };
    useEffect(() => { load(); }, []);

    const handleAdd = async () => {
        setSaving(true); setError('');
        
        let finalPhone = form.phone.trim();
        if (finalPhone.startsWith(countryCode)) {
            finalPhone = finalPhone.substring(countryCode.length);
        }
        const rawCode = countryCode.replace('+', '');
        if (finalPhone.startsWith(rawCode)) {
            finalPhone = finalPhone.substring(rawCode.length);
        }
        finalPhone = `${countryCode}${finalPhone}`;

        try {
            if (editingId) {
                await api.put(`/api/account/addresses/${editingId}`, { ...form, phone: finalPhone });
            } else {
                await api.post('/api/account/addresses', { ...form, phone: finalPhone });
            }
            setShowForm(false);
            setEditingId(null);
            setForm({ name: '', phone: '', line1: '', line2: '', city: '', district: '', state: '', pincode: '', country: form.country });
            setCountryCode('+91');
            setLocked({ city: false, district: false, state: false, country: true });
            load();
        } catch (e: any) { setError(e.response?.data?.message || 'Could not save address.'); }
        finally { setSaving(false); }
    };

    const handleEdit = (addr: Address) => {
        let ph = addr.phone || '';
        let cCode = '+91'; // Default
        
        // Sort dial codes by length descending so +918 matches before +91
        const sortedCodes = [...COUNTRIES].sort((a, b) => b.dial_code.length - a.dial_code.length);
        
        let foundCode = false;
        
        if (ph.startsWith('+')) {
            for (const country of sortedCodes) {
                if (ph.startsWith(country.dial_code)) {
                    cCode = country.dial_code;
                    ph = ph.substring(country.dial_code.length);
                    foundCode = true;
                    break;
                }
            }
        } 
        
        // Fallback for missing '+'
        if (!foundCode && ph.length > 10) {
            for (const country of sortedCodes) {
                const codeWithoutPlus = country.dial_code.replace('+', '');
                if (ph.startsWith(codeWithoutPlus) && ph.length > codeWithoutPlus.length + 5) {
                    cCode = country.dial_code;
                    ph = ph.substring(codeWithoutPlus.length);
                    break;
                }
            }
        }

        setCountryCode(cCode);
        setForm({
            name: addr.name, phone: ph, line1: addr.address_line1,
            line2: addr.address_line2 || '', city: addr.city, district: addr.district || '', state: addr.state, pincode: addr.zip_code, country: addr.country || form.country
        });
        setEditingId(addr.id);
        setShowForm(true);
    };

    const [deleteConfirmId, setDeleteConfirmId] = useState<number | null>(null);

    const handleDeleteClick = (id: number) => {
        setDeleteConfirmId(id);
    };

    const confirmDelete = async () => {
        if (deleteConfirmId === null) return;
        try { 
            await api.delete(`/api/account/addresses/${deleteConfirmId}`); 
            setDeleteConfirmId(null);
            load(); 
        } catch {}
    };
    const handleDefault = async (id: number) => {
        try { await api.put(`/api/account/addresses/${id}/default`); load(); } catch {}
    };

    const f = (k: string, v: string) => setForm(p => ({ ...p, [k]: v }));

    return (
        <SectionCard title="Saved Addresses" icon={MapPin}>
            {loading ? (
                <div className="space-y-3">{[1,2].map(i => <div key={i} className="h-24 rounded-xl bg-gray-50 animate-pulse" />)}</div>
            ) : addresses.length === 0 && !showForm ? (
                <p className="text-sm text-gray-400 text-center py-6">No saved addresses yet.</p>
            ) : (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {addresses.map(a => (
                        <AddressCard key={a.id} addr={a} onDelete={handleDeleteClick} onSetDefault={handleDefault} onEdit={handleEdit} />
                    ))}
                </div>
            )}

            {showForm && (
                <div className="mt-4 p-4 rounded-xl border border-gray-200 bg-gray-50 space-y-3">
                    <p className="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">{editingId ? 'Edit Address' : 'New Address'}</p>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <Field label="Full Name" value={form.name} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('name', e.target.value)} placeholder="Recipient name" />
                        <div className="flex flex-col gap-1.5">
                            <label className="text-[11px] font-bold text-gray-500 uppercase tracking-wider">Phone</label>
                            <div className="flex bg-white rounded-xl overflow-hidden focus-within:ring-1 focus-within:ring-gray-900 focus-within:border-gray-900 border border-gray-200 transition-all">
                                <CountryCodePicker value={countryCode} onChange={setCountryCode} />
                                <input 
                                    value={form.phone} 
                                    onChange={e => f('phone', e.target.value.replace(/\D/g, ''))} 
                                    placeholder="10-digit number"
                                    className="flex-1 bg-transparent px-3.5 py-2.5 text-sm focus:outline-none" 
                                />
                            </div>
                        </div>
                        <Field label="Address Line 1" value={form.line1} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('line1', e.target.value)} placeholder="House / Flat / Street" />
                        <Field label="Address Line 2" value={form.line2} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('line2', e.target.value)} placeholder="Area / Landmark (optional)" />
                        <Field label="Pincode" value={form.pincode} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('pincode', e.target.value)} placeholder="6-digit pincode" />
                        <Field label="State" value={form.state} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('state', e.target.value)} placeholder="State" readOnly={locked.state} />
                        <Field label="City" value={form.city} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('city', e.target.value)} placeholder="City" readOnly={locked.city} />
                        <Field label="District" value={form.district} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('district', e.target.value)} placeholder="District (optional)" readOnly={locked.district} />
                        <Field label="Country" value={form.country} onChange={(e: React.ChangeEvent<HTMLInputElement>) => f('country', e.target.value)} placeholder="Country" readOnly={locked.country} />
                    </div>
                    {error && <p className="text-xs text-red-500 flex items-center gap-1"><AlertCircle className="w-3.5 h-3.5" />{error}</p>}
                    <div className="flex gap-2 pt-1">
                        <button onClick={handleAdd} disabled={saving}
                            className="flex items-center gap-2 bg-black text-white text-xs font-bold uppercase tracking-wider px-5 py-2 rounded-xl hover:bg-gray-800 transition-all disabled:opacity-50">
                            {saving ? 'Saving…' : 'Save Address'}
                        </button>
                        <button onClick={() => { setShowForm(false); setEditingId(null); setForm({ name: '', phone: '', line1: '', line2: '', city: '', district: '', state: '', pincode: '', country: form.country }); setCountryCode('+91'); setLocked({ city: false, district: false, state: false, country: true }); }} className="text-xs text-gray-500 font-medium hover:text-gray-800 px-3 py-2 rounded-xl hover:bg-gray-100 transition-all">
                            Cancel
                        </button>
                    </div>
                </div>
            )}

            {!showForm && (
                <button onClick={() => setShowForm(true)}
                    className="mt-4 flex items-center gap-2 text-xs font-bold text-gray-600 hover:text-gray-900 border border-dashed border-gray-300 hover:border-gray-500 px-4 py-2.5 rounded-xl w-full justify-center transition-all">
                    <Plus className="w-4 h-4" /> Add New Address
                </button>
            )}

            {/* Delete Address Confirmation Modal */}
            {deleteConfirmId !== null && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="bg-white rounded-2xl w-full max-w-sm overflow-hidden shadow-2xl animate-in fade-in zoom-in-95 duration-200">
                        <div className="p-6">
                            <h3 className="text-xl font-bold text-gray-900 mb-2">Delete Address</h3>
                            <p className="text-sm text-gray-500 mb-6">Are you sure you want to remove this address? This action cannot be undone.</p>
                            <div className="flex gap-3 justify-end">
                                <button onClick={() => setDeleteConfirmId(null)}
                                    className="px-5 py-2.5 rounded-xl text-sm font-bold text-gray-600 hover:bg-gray-100 transition-colors">
                                    Cancel
                                </button>
                                <button onClick={confirmDelete}
                                    className="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-red-600 hover:bg-red-700 transition-colors">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </SectionCard>
    );
}

// ── DPDP Section ─────────────────────────────────────────────────────────────
function DpdpSection({ user, onSaved }: { user: any, onSaved: () => void }) {
    const [saving, setSaving] = useState(false);
    const { settings } = usePage().props as any;
    const marketingConfig = settings?.marketing_consent_fields || { email: true, sms: false, whatsapp: false };

    const toggleMarketing = async (channel: string, checked: boolean) => {
        if (!user.marketing_preferences) user.marketing_preferences = {};
        user.marketing_preferences[channel] = checked;
        if (channel === 'email') user.has_consented_to_marketing = checked;
        setSaving(true);
        
        try {
            const newPrefs = { 
                ...(user?.marketing_preferences || {}), 
                [channel]: checked,
                [`${channel}_timestamp`]: new Date().toISOString()
            };
            const payload: any = { 
                name: user.name, 
                email: user.email, 
                phone: user.phone,
                marketing_preferences: newPrefs 
            };
            if (channel === 'email') {
                payload.has_consented_to_marketing = checked;
            }
            await api.put('/api/account/profile', payload);
            onSaved();
        } catch (e) {
            console.error('Could not update marketing consent', e);
        } finally {
            setSaving(false);
        }
    };

    const hasAnyMarketing = (user?.has_consented_to_marketing) || Object.values(user?.marketing_preferences || {}).some(v => v);

    return (
        <SectionCard title="Digital Personal Data Protection" icon={Shield}>
            <div className="space-y-4">
                <p className="text-sm text-gray-600">
                    As per the Digital Personal Data Protection (DPDP) Act, here are your consent details.
                </p>
                <div className="bg-gray-50 p-6 rounded-xl space-y-6 border border-gray-100">
                    {/* Terms Group */}
                    <div className="space-y-3">
                        <div className="flex justify-between items-start text-sm">
                            <div>
                                <span className="text-gray-900 font-bold uppercase tracking-wider text-xs block mb-1">Terms & Privacy Policy</span>
                                <p className="text-[11px] text-gray-500 max-w-xs leading-relaxed">
                                    user need to be accepted to login, if you do not agree the terms and condition, you need to delete the account
                                </p>
                            </div>
                            <span className="font-bold text-green-600">{user?.has_consented_to_terms ? 'Accepted' : 'Not Accepted'}</span>
                        </div>
                        {user?.has_consented_to_terms && user?.consent_timestamp && (
                            <div className="bg-white p-3 rounded-lg border border-gray-100 text-[11px] flex justify-between items-center text-gray-500">
                                <span><span className="font-semibold text-gray-700">Timestamp:</span> {new Date(user.consent_timestamp).toLocaleString()}</span>
                                <span><span className="font-semibold text-gray-700">IP:</span> {user.consent_ip_address}</span>
                            </div>
                        )}
                    </div>
                    
                    <hr className="border-gray-200" />

                    {/* Marketing Group */}
                    <div className="space-y-4">
                        <div>
                            <span className="text-gray-900 font-bold uppercase tracking-wider text-xs block mb-1">Marketing Communications</span>
                            <p className="text-[11px] text-gray-500 leading-relaxed">
                                Manage how you receive exclusive offers and updates.
                            </p>
                        </div>

                        <div className="bg-white rounded-xl border border-gray-100 overflow-hidden divide-y divide-gray-100 shadow-sm">
                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">WhatsApp Marketing</span>
                                        <span className="text-xs text-gray-500 block">Receive offers via WhatsApp.</span>
                                        {user?.marketing_preferences?.whatsapp_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.marketing_preferences.whatsapp_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input type="checkbox" className="sr-only peer" checked={!!user?.marketing_preferences?.whatsapp} onChange={(e) => toggleMarketing('whatsapp', e.target.checked)} disabled={saving} />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>

                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">Email Marketing</span>
                                        <span className="text-xs text-gray-500 block">Receive offers via Email.</span>
                                        {user?.marketing_preferences?.email_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.marketing_preferences.email_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input type="checkbox" className="sr-only peer" checked={!!(user?.marketing_preferences?.email || user?.has_consented_to_marketing)} onChange={(e) => toggleMarketing('email', e.target.checked)} disabled={saving} />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>
                            
                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">SMS Marketing</span>
                                        <span className="text-xs text-gray-500 block">Receive offers via SMS.</span>
                                        {user?.marketing_preferences?.sms_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.marketing_preferences.sms_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input type="checkbox" className="sr-only peer" checked={!!user?.marketing_preferences?.sms} onChange={(e) => toggleMarketing('sms', e.target.checked)} disabled={saving} />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr className="border-gray-200" />

                    {/* Tracking Group */}
                    <div className="space-y-4">
                        <div>
                            <span className="text-gray-900 font-bold uppercase tracking-wider text-xs block mb-1">Tracking & Cookies</span>
                            <p className="text-[11px] text-gray-500 leading-relaxed">
                                Manage how third-party integrations track your activity across our website.
                            </p>
                        </div>
                        
                        <div className="bg-white rounded-xl border border-gray-100 overflow-hidden divide-y divide-gray-100 shadow-sm">
                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">Google Analytics</span>
                                        <span className="text-xs text-gray-500 block">Helps us understand how you use the site so we can improve it.</span>
                                        {user?.tracking_consent?.google_analytics_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.tracking_consent.google_analytics_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input 
                                            type="checkbox" 
                                            className="sr-only peer"
                                            checked={user?.tracking_consent?.google_analytics ?? false}
                                            onChange={async (e) => {
                                                const checked = e.target.checked;
                                                if (!user.tracking_consent) user.tracking_consent = {};
                                                user.tracking_consent.google_analytics = checked;
                                                setSaving(true);
                                                const newConsent = { ...user.tracking_consent, google_analytics: checked, google_analytics_timestamp: new Date().toISOString() };
                                                try {
                                                    await api.put('/api/account/profile', { name: user.name, email: user.email, tracking_consent: newConsent });
                                                    onSaved();
                                                } finally { setSaving(false); }
                                            }}
                                            disabled={saving}
                                        />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>
                            
                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">Meta Pixel</span>
                                        <span className="text-xs text-gray-500 block">Allows us to show you personalized ads on Facebook and Instagram.</span>
                                        {user?.tracking_consent?.meta_pixel_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.tracking_consent.meta_pixel_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input 
                                            type="checkbox" 
                                            className="sr-only peer"
                                            checked={user?.tracking_consent?.meta_pixel ?? false}
                                            onChange={async (e) => {
                                                const checked = e.target.checked;
                                                if (!user.tracking_consent) user.tracking_consent = {};
                                                user.tracking_consent.meta_pixel = checked;
                                                setSaving(true);
                                                const newConsent = { ...user.tracking_consent, meta_pixel: checked, meta_pixel_timestamp: new Date().toISOString() };
                                                try {
                                                    await api.put('/api/account/profile', { name: user.name, email: user.email, tracking_consent: newConsent });
                                                    onSaved();
                                                } finally { setSaving(false); }
                                            }}
                                            disabled={saving}
                                        />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>

                            <div className="p-4 hover:bg-gray-50/50 transition-colors">
                                <div className="flex justify-between items-center">
                                    <div className="pr-4">
                                        <span className="text-sm font-semibold text-gray-900 block mb-0.5">Snapchat Pixel</span>
                                        <span className="text-xs text-gray-500 block">Allows us to show you personalized ads on Snapchat.</span>
                                        {user?.tracking_consent?.snapchat_pixel_timestamp && (
                                            <span className="text-[10px] text-gray-400 mt-1 block">Timestamp: {new Date(user.tracking_consent.snapchat_pixel_timestamp).toLocaleString()}</span>
                                        )}
                                    </div>
                                    <label className="flex items-center cursor-pointer relative shrink-0">
                                        <input 
                                            type="checkbox" 
                                            className="sr-only peer"
                                            checked={user?.tracking_consent?.snapchat_pixel ?? false}
                                            onChange={async (e) => {
                                                const checked = e.target.checked;
                                                if (!user.tracking_consent) user.tracking_consent = {};
                                                user.tracking_consent.snapchat_pixel = checked;
                                                setSaving(true);
                                                const newConsent = { ...user.tracking_consent, snapchat_pixel: checked, snapchat_pixel_timestamp: new Date().toISOString() };
                                                try {
                                                    await api.put('/api/account/profile', { name: user.name, email: user.email, tracking_consent: newConsent });
                                                    onSaved();
                                                } finally { setSaving(false); }
                                            }}
                                            disabled={saving}
                                        />
                                        <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gray-900"></div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {!user?.has_consented_to_terms && (
                    <div className="mt-4">
                        <a href="/consent" className="text-blue-600 hover:underline text-sm font-bold">Review & Accept Consent</a>
                    </div>
                )}
            </div>
        </SectionCard>
    );
}

// ── Page ─────────────────────────────────────────────────────────────────────
export default function AccountPage() {
    const { user, logout } = useAuthStore();
    const { openAuthModal } = useUIStore();
    const [mounted, setMounted] = useState(false);
    const getInitialTab = (): Tab => {
        if (typeof window !== 'undefined') {
            const params = new URLSearchParams(window.location.search);
            const t = params.get('tab') as Tab;
            if (t && ['profile', 'security', 'addresses', 'orders', 'gift-cards', 'refer-earn', 'dpdp'].includes(t)) {
                return t;
            }
        }
        return 'profile';
    };

    const [activeTab, setActiveTab] = useState<Tab>(getInitialTab);
    const [userData, setUserData] = useState<any>(null);
    const [latestOrders, setLatestOrders] = useState<any[]>([]);
    const [ordersLoading, setOrdersLoading] = useState(false);
    const [latestGiftCards, setLatestGiftCards] = useState<any[]>([]);
    const [giftCardsLoading, setGiftCardsLoading] = useState(false);

    const handleTabChange = (tab: Tab) => {
        setActiveTab(tab);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        }
    };

    const authAppearance = { ux_mode: 'modal' };
    const isModalMode = true;

    useEffect(() => {
        setMounted(true);
        if (user) {
            api.get('/api/user').then(r => setUserData(r.data)).catch(() => setUserData(user));
        }
    }, [user]);

    useEffect(() => {
        if (activeTab === 'gift-cards' && latestGiftCards.length === 0 && user) {
            setGiftCardsLoading(true);
            api.get('/api/gift-cards/my-cards').then(r => {
                setLatestGiftCards(Array.isArray(r.data) ? r.data.slice(0, 4) : []);
            }).catch(() => {}).finally(() => setGiftCardsLoading(false));
        }
        
        if (activeTab === 'orders' && latestOrders.length === 0 && user) {
            setOrdersLoading(true);
            api.get('/api/my-orders?page=1').then(r => {
                setLatestOrders(r.data.data.slice(0, 6));
            }).catch(() => {}).finally(() => setOrdersLoading(false));
        }
    }, [activeTab, user, latestOrders.length]);

    if (!mounted) return <div className="min-h-[60vh]" />;

    if (!user) {
        return (
            <div className="min-h-[70vh] flex flex-col items-center justify-center px-4">
                <div className="w-20 h-20 rounded-full bg-gray-50 border border-gray-100 flex items-center justify-center mb-6">
                    <User className="w-8 h-8 text-gray-300" />
                </div>
                <h1 className="text-2xl font-black text-gray-900 mb-2">Sign in to your account</h1>
                <p className="text-sm text-gray-500 mb-8">View your profile, orders, addresses and more.</p>
                <Link href="/login" className="flex items-center gap-2 bg-black text-white px-8 py-3 rounded-xl font-bold text-sm hover:bg-gray-800 transition-all shadow-lg shadow-black/10">
                    Sign In <ArrowRight className="w-4 h-4" />
                </Link>
            </div>
        );
    }

    const navTabs: { id: Tab; label: string; icon: any }[] = [
        { id: 'profile',     label: 'Profile',     icon: User    },
        { id: 'security',    label: 'Security',    icon: Lock    },
        { id: 'addresses',   label: 'Addresses',   icon: MapPin  },
        { id: 'orders',      label: 'Orders',      icon: Package },
        { id: 'gift-cards',  label: 'Gift Cards',  icon: Gift    },
        { id: 'refer-earn',  label: 'Refer & Earn',icon: Share2  },
        { id: 'dpdp',        label: 'DPDP Consent',icon: Shield  },
    ];

    return (
        <div className="max-w-7xl mx-auto px-4 py-12">

            {/* Header */}
            <div className="flex items-center justify-between mb-10">
                <div className="flex items-center gap-4">
                    <div className="w-14 h-14 rounded-2xl bg-gray-900 flex items-center justify-center text-white text-xl font-black shadow-lg">
                        {(userData?.name || user.name || 'U')[0].toUpperCase()}
                    </div>
                    <div>
                        <h1 className="text-2xl font-black text-gray-900 tracking-tight">{userData?.name || user.name}</h1>
                        <p className="text-sm text-gray-500">{userData?.email || user.email}</p>
                    </div>
                </div>
                <button onClick={logout}
                    className="flex items-center gap-2 text-xs font-bold text-gray-400 hover:text-red-500 border border-gray-200 hover:border-red-200 hover:bg-red-50 px-4 py-2 rounded-xl transition-all uppercase tracking-wider">
                    <LogOut className="w-3.5 h-3.5" /> Sign Out
                </button>
            </div>

            <div className="flex flex-col md:flex-row gap-4 md:gap-6">

                {/* Mobile Horizontal Tab Bar (Visible < md) */}
                <div className="md:hidden -mx-4 px-4 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <div className="flex items-center gap-2 pb-1 w-max">
                        {navTabs.map(tab => (
                            <button
                                key={tab.id}
                                onClick={() => handleTabChange(tab.id)}
                                className={`flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all border
                                    ${activeTab === tab.id
                                        ? 'bg-gray-900 text-white border-gray-900 shadow-sm'
                                        : 'bg-white text-gray-600 border-gray-200 hover:text-gray-900'}`}
                            >
                                <tab.icon className="w-3.5 h-3.5 shrink-0" />
                                <span>{tab.label}</span>
                            </button>
                        ))}
                    </div>
                </div>

                {/* Desktop Sidebar Nav (Visible >= md) */}
                <aside className="hidden md:block md:w-52 shrink-0">
                    <nav className="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_20px_rgba(0,0,0,0.04)] overflow-hidden">
                        {navTabs.map(tab => (
                            <button key={tab.id} onClick={() => handleTabChange(tab.id)}
                                className={`w-full flex items-center gap-3 px-4 py-3.5 text-sm font-semibold transition-all border-l-2
                                    ${activeTab === tab.id
                                        ? 'border-gray-900 bg-gray-50 text-gray-900'
                                        : 'border-transparent text-gray-500 hover:text-gray-900 hover:bg-gray-50'}`}>
                                <tab.icon className="w-4 h-4 shrink-0" />
                                {tab.label}
                                {activeTab === tab.id && <ChevronRight className="w-3.5 h-3.5 ml-auto" />}
                            </button>
                        ))}
                    </nav>
                </aside>

                {/* Content */}
                <main className="flex-1 space-y-6 min-w-0">
                    {activeTab === 'profile'     && <ProfileSection user={userData || user} onSaved={() => { useAuthStore.getState().checkAuth().then(() => api.get('/api/user').then(r => setUserData(r.data))); }} />}
                    {activeTab === 'security'    && <SecuritySection />}
                    {activeTab === 'addresses'   && <AddressesSection />}
                    {activeTab === 'refer-earn'  && <ReferEarnSection />}
                    {activeTab === 'orders'      && (
                        <SectionCard title="Recent Orders" icon={Package}>
                            {ordersLoading ? (
                                <div className="space-y-3">{[1,2,3].map(i => <div key={i} className="h-20 rounded-xl bg-gray-50 animate-pulse" />)}</div>
                            ) : latestOrders.length === 0 ? (
                                <div className="text-center py-8">
                                    <Package className="w-10 h-10 text-gray-200 mx-auto mb-3" />
                                    <p className="text-sm text-gray-500 mb-4">You haven't placed any orders yet.</p>
                                    <Link href="/shop" className="inline-flex items-center gap-2 bg-black text-white text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl hover:bg-gray-800 transition-all">
                                        Start Shopping <ArrowRight className="w-3.5 h-3.5" />
                                    </Link>
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    <div className="divide-y divide-gray-50 border border-gray-100 rounded-xl overflow-hidden">
                                        {latestOrders.map(order => (
                                            <div key={order.uuid} className="p-4 bg-white hover:bg-gray-50 transition-colors flex items-center justify-between gap-4">
                                                <div>
                                                    <h3 className="text-sm font-bold text-gray-900 mb-1">#{order.order_number}</h3>
                                                    <p className="text-xs text-gray-500">
                                                        {new Date(order.created_at).toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' })} • {order.items_count} {order.items_count === 1 ? 'Item' : 'Items'}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-4 text-right">
                                                    <div>
                                                        <p className="text-sm font-bold text-gray-900">{formatPrice(order.total_amount)}</p>
                                                        <p className="text-[10px] font-bold uppercase tracking-widest text-gray-400 mt-1">{order.status}</p>
                                                    </div>
                                                    <Link href={`/orders/${order.uuid}`} className="w-8 h-8 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-400 hover:text-black hover:border-black transition-all shrink-0">
                                                        <ChevronRight className="w-4 h-4" />
                                                    </Link>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                    <div className="pt-2 text-center">
                                        <Link href="/orders" className="inline-flex items-center gap-2 bg-gray-900 text-white text-xs font-bold uppercase tracking-wider px-6 py-3 rounded-xl hover:bg-black transition-all">
                                            View All Orders <ArrowRight className="w-3.5 h-3.5" />
                                        </Link>
                                    </div>
                                </div>
                            )}
                        </SectionCard>
                    )}
                    {activeTab === 'gift-cards' && (
                        <SectionCard title="Gift Cards" icon={Gift}>
                            {giftCardsLoading ? (
                                <div className="space-y-3">{[1,2,3].map(i => <div key={i} className="h-16 rounded-xl bg-gray-50 animate-pulse" />)}</div>
                            ) : latestGiftCards.length === 0 ? (
                                <div className="text-center py-8">
                                    <Gift className="w-10 h-10 text-gray-200 mx-auto mb-3" />
                                    <p className="text-sm text-gray-500 mb-4">Manage your gift cards, wallet balance, and send gifts.</p>
                                    <div className="flex gap-3 justify-center">
                                        <Link href="/gift-cards/my-cards" className="inline-flex items-center gap-2 bg-black text-white text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl hover:bg-gray-800 transition-all">
                                            <Wallet className="w-3.5 h-3.5" /> My Wallet
                                        </Link>
                                        <Link href="/gift-cards" className="inline-flex items-center gap-2 border border-gray-200 text-gray-600 text-xs font-bold uppercase tracking-wider px-6 py-2.5 rounded-xl hover:border-gray-400 transition-all">
                                            <Gift className="w-3.5 h-3.5" /> Buy Cards
                                        </Link>
                                    </div>
                                </div>
                            ) : (
                                <div className="space-y-6">
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left border-collapse">
                                            <thead>
                                                <tr className="border-b border-gray-100">
                                                    <th className="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Card Code</th>
                                                    <th className="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Type</th>
                                                    <th className="py-3 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Balance</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-50">
                                                {latestGiftCards.map(card => (
                                                    <tr key={card.id} className="hover:bg-gray-50/50 transition-colors">
                                                        <td className="py-4 px-4">
                                                            <p className="font-mono text-sm font-bold text-gray-900">{card.card_number}</p>
                                                            <p className="text-xs text-gray-500 mt-1">{card.status_badge?.label || card.status}</p>
                                                        </td>
                                                        <td className="py-4 px-4 text-sm text-gray-600 font-medium">
                                                            {card.template_name || 'Direct Gift'}
                                                        </td>
                                                        <td className="py-4 px-4 text-right">
                                                            <p className="text-sm font-bold text-gray-900">₹{card.remaining_amount?.toLocaleString()}</p>
                                                            {card.used_amount > 0 && <p className="text-xs text-gray-400 mt-1">₹{card.used_amount?.toLocaleString()} Used</p>}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="flex justify-center border-t border-gray-100 pt-4">
                                        <Link href="/gift-cards/my-cards" className="inline-flex items-center gap-2 text-xs font-bold text-black uppercase tracking-widest hover:text-gray-600 transition-all">
                                            View More <ArrowRight className="w-3.5 h-3.5" />
                                        </Link>
                                    </div>
                                </div>
                            )}
                        </SectionCard>
                    )}
                    {activeTab === 'dpdp'        && <DpdpSection user={userData || user} onSaved={() => { useAuthStore.getState().checkAuth().then(() => api.get('/api/user').then(r => setUserData(r.data))); }} />}
                </main>
            </div>
        </div>
    );
}
