import React, { useRef, useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import newsRoutes from '@/routes/admin/news';
import AdminLayout from '@/components/sidebar-admin';
import {
    Plus, Trash2, X, Save, Newspaper, ExternalLink,
    Eye, EyeOff, Pencil, ImagePlus, AlertCircle, Instagram,
} from 'lucide-react';

type MediaType = 'IMAGE' | 'VIDEO' | 'CAROUSEL_ALBUM';

interface NewsPost {
    id: number;
    permalink: string;
    image_url: string | null;
    media_type: MediaType;
    caption: string | null;
    posted_at: string; // YYYY-MM-DD
    is_published: boolean;
}

interface Props {
    posts: NewsPost[];
}

const today = () => new Date().toISOString().slice(0, 10);

export default function NewsAdmin({ posts }: Props) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editing, setEditing] = useState<NewsPost | null>(null);
    const [preview, setPreview] = useState<string | null>(null);
    const fileRef = useRef<HTMLInputElement>(null);

    const { data, setData, post, reset, processing, errors, clearErrors } = useForm<{
        _method: 'post' | 'put';
        permalink: string;
        image: File | null;
        media_type: MediaType;
        caption: string;
        posted_at: string;
    }>({
        _method: 'post',
        permalink: '',
        image: null,
        media_type: 'IMAGE',
        caption: '',
        posted_at: today(),
    });

    const closeForm = () => {
        setIsFormOpen(false);
        setEditing(null);
        setPreview(null);
        reset();
        clearErrors();
        if (fileRef.current) fileRef.current.value = '';
    };

    const openCreate = () => {
        if (isFormOpen && !editing) return closeForm();
        closeForm();
        setIsFormOpen(true);
    };

    const openEdit = (item: NewsPost) => {
        closeForm();
        setEditing(item);
        setIsFormOpen(true);
        setPreview(item.image_url);
        setData({
            _method: 'put',
            permalink: item.permalink,
            image: null,
            media_type: item.media_type,
            caption: item.caption ?? '',
            posted_at: item.posted_at,
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const onFile = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        setData('image', file);
        if (file) setPreview(URL.createObjectURL(file));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        // Upload file butuh multipart; update memakai POST + _method=PUT (spoofing Laravel)
        const url = editing ? newsRoutes.update.url(editing.id) : newsRoutes.store.url();
        post(url, { forceFormData: true, preserveScroll: true, onSuccess: closeForm });
    };

    const togglePublish = (item: NewsPost) => {
        router.put(
            newsRoutes.update.url(item.id),
            { is_published: !item.is_published },
            { preserveScroll: true },
        );
    };

    const handleDelete = (item: NewsPost) => {
        if (confirm('Hapus berita ini secara permanen? Gambarnya juga akan dihapus.')) {
            router.delete(newsRoutes.destroy.url(item.id), { preserveScroll: true });
        }
    };

    const inputCls =
        'w-full bg-white border-2 border-slate-300 rounded-xl p-4 text-sm font-bold text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100 transition-all';
    const labelCls = 'block text-xs font-black uppercase text-slate-800 ml-1 mb-1';
    const errCls = 'text-rose-600 text-[11px] font-bold uppercase mt-1';

    return (
        <AdminLayout>
            <Head title="Manage Latest News | Admin" />

            <div className="p-8">
                {/* Header */}
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-10 font-medium italic">
                    <div>
                        <h1 className="text-5xl font-black uppercase tracking-tighter text-slate-900 leading-none">
                            LATEST <span className="text-blue-700">NEWS</span>
                        </h1>
                        <p className="text-slate-600 text-sm font-bold mt-2 uppercase tracking-widest flex items-center gap-2 font-sans not-italic">
                            <Newspaper size={16} className="text-blue-600" /> Curate Instagram Posts for Homepage
                        </p>
                    </div>

                    <button
                        onClick={openCreate}
                        className={`flex items-center gap-3 px-8 py-4 rounded-2xl text-xs font-black uppercase tracking-[0.2em] transition-all shadow-xl font-sans not-italic ${
                            isFormOpen ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-slate-900 text-white hover:bg-blue-700'
                        }`}
                    >
                        {isFormOpen ? <X size={18} /> : <Plus size={18} />}
                        {isFormOpen ? 'Close Form' : 'Add New Post'}
                    </button>
                </div>

                {/* Info */}
                <div className="mb-8 flex gap-3 rounded-2xl border-2 border-blue-200 bg-blue-50 p-5 font-sans not-italic">
                    <Instagram size={20} className="mt-0.5 shrink-0 text-blue-700" />
                    <p className="text-xs font-semibold text-slate-700 leading-relaxed">
                        Homepage menampilkan <b>6 postingan terbaru</b> yang berstatus Published. Salin link dari Instagram
                        (<span className="font-mono">instagram.com/p/…</span> atau <span className="font-mono">/reel/…</span>) lalu paste di form.
                        Tanpa upload gambar, postingan tampil sebagai <b>embed Instagram asli</b>. Hanya berfungsi untuk akun/postingan yang publik.
                    </p>
                </div>

                {/* Form */}
                {isFormOpen && (
                    <div className="mb-10 bg-slate-50 p-8 rounded-[2.5rem] border-2 border-slate-300 shadow-2xl animate-in fade-in slide-in-from-top-4 duration-300">
                        <div className="mb-6">
                            <h2 className="text-lg font-black uppercase text-slate-900 tracking-wide">
                                {editing ? 'Edit Post' : 'New Instagram Post'}
                            </h2>
                            <p className="text-xs font-semibold text-slate-500 mt-1 uppercase tracking-widest">
                                {editing ? 'Kosongkan gambar jika tidak ingin menggantinya' : 'Cukup paste link Instagram lalu klik Publish'}
                            </p>
                        </div>

                        <form onSubmit={handleSubmit} className="grid grid-cols-1 lg:grid-cols-3 gap-6 font-sans not-italic">
                            {/* Image */}
                            <div className="space-y-2">
                                <label className={labelCls}>Gambar / Cover <span className="text-slate-400">(opsional)</span></label>
                                <label className="flex aspect-square cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-white text-slate-400 transition-all hover:border-blue-600 hover:text-blue-600">
                                    {preview ? (
                                        <img src={preview} alt="Preview" className="h-full w-full object-cover" />
                                    ) : (
                                        <>
                                            <ImagePlus size={36} />
                                            <span className="mt-2 text-[11px] font-black uppercase">Klik untuk upload</span>
                                        </>
                                    )}
                                    <input ref={fileRef} type="file" accept="image/png,image/jpeg,image/webp" className="hidden" onChange={onFile} />
                                </label>
                                <p className="text-[10px] font-semibold leading-snug text-slate-500">
                                    Kosongkan untuk menampilkan embed Instagram asli (cukup paste link). Upload gambar jika ingin tampil memakai desain card website.
                                </p>
                                {errors.image && <p className={errCls}>{errors.image}</p>}
                            </div>

                            {/* Link + type + date */}
                            <div className="space-y-2">
                                <label className={labelCls}>Link Instagram</label>
                                <input
                                    type="url"
                                    placeholder="https://www.instagram.com/p/XXXXXXXX/"
                                    className={inputCls}
                                    value={data.permalink}
                                    onChange={(e) => setData('permalink', e.target.value)}
                                    required
                                />
                                {errors.permalink && <p className={errCls}>{errors.permalink}</p>}

                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase text-slate-700 ml-1 mb-1">Tipe</label>
                                        <select
                                            className={inputCls}
                                            value={data.media_type}
                                            onChange={(e) => setData('media_type', e.target.value as MediaType)}
                                        >
                                            <option value="IMAGE">Foto</option>
                                            <option value="VIDEO">Video / Reel</option>
                                            <option value="CAROUSEL_ALBUM">Carousel</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-[10px] font-black uppercase text-slate-700 ml-1 mb-1">Tanggal Post</label>
                                        <input
                                            type="date"
                                            className={inputCls}
                                            value={data.posted_at}
                                            onChange={(e) => setData('posted_at', e.target.value)}
                                            required
                                        />
                                    </div>
                                </div>
                                {errors.media_type && <p className={errCls}>{errors.media_type}</p>}
                                {errors.posted_at && <p className={errCls}>{errors.posted_at}</p>}
                            </div>

                            {/* Caption */}
                            <div className="space-y-2">
                                <label className={labelCls}>Caption</label>
                                <textarea
                                    rows={7}
                                    maxLength={500}
                                    placeholder="Salin caption dari Instagram (maks 500 karakter)"
                                    className={inputCls + ' resize-none'}
                                    value={data.caption}
                                    onChange={(e) => setData('caption', e.target.value)}
                                />
                                <p className="text-right text-[10px] font-bold text-slate-400">{data.caption.length}/500</p>
                                {errors.caption && <p className={errCls}>{errors.caption}</p>}
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="lg:col-span-3 bg-blue-700 text-white py-5 rounded-2xl font-black uppercase tracking-[0.3em] text-xs hover:bg-slate-900 transition-all flex items-center justify-center gap-3 shadow-lg disabled:opacity-50"
                            >
                                {processing ? (
                                    <div className="animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent" />
                                ) : (
                                    <Save size={18} />
                                )}
                                {processing ? 'Menyimpan...' : editing ? 'Save Changes' : 'Confirm & Publish Post'}
                            </button>
                        </form>
                    </div>
                )}

                {/* Table */}
                <div className="bg-white rounded-[2.5rem] border-2 border-slate-100 shadow-xl overflow-hidden font-sans not-italic">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse">
                            <thead>
                                <tr className="bg-slate-900 text-white">
                                    <th className="p-6 text-[11px] uppercase font-black tracking-widest">Preview</th>
                                    <th className="p-6 text-[11px] uppercase font-black tracking-widest">Caption</th>
                                    <th className="p-6 text-[11px] uppercase font-black tracking-widest">Link</th>
                                    <th className="p-6 text-[11px] uppercase font-black tracking-widest text-center">Status</th>
                                    <th className="p-6 text-[11px] uppercase font-black tracking-widest text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y-2 divide-slate-50">
                                {posts.map((item) => (
                                    <tr key={item.id} className="hover:bg-blue-50/30 transition-colors group">
                                        <td className="p-6">
                                            {item.image_url ? (
                                                <img
                                                    src={item.image_url}
                                                    alt=""
                                                    className={`h-20 w-20 rounded-xl object-cover shadow-sm ${item.is_published ? '' : 'opacity-40 grayscale'}`}
                                                />
                                            ) : (
                                                <div
                                                    className={`flex h-20 w-20 flex-col items-center justify-center gap-1 rounded-xl bg-gradient-to-br from-fuchsia-500 via-rose-500 to-amber-400 text-white shadow-sm ${item.is_published ? '' : 'opacity-40 grayscale'}`}
                                                >
                                                    <Instagram size={22} />
                                                    <span className="text-[9px] font-black uppercase">Embed</span>
                                                </div>
                                            )}
                                        </td>
                                        <td className="p-6 max-w-sm">
                                            <p className="line-clamp-2 text-sm font-bold text-slate-900">{item.caption || <i className="text-slate-400">Tanpa caption</i>}</p>
                                            <div className="mt-2 flex gap-2">
                                                <span className="text-[9px] font-black px-2 py-0.5 rounded bg-slate-900 text-white uppercase">{item.media_type.replace('_', ' ')}</span>
                                                <span className="text-[9px] font-black px-2 py-0.5 rounded bg-orange-500 text-white uppercase">{item.posted_at}</span>
                                            </div>
                                        </td>
                                        <td className="p-6">
                                            <a
                                                href={item.permalink}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center gap-1.5 text-[11px] font-black uppercase text-blue-700 hover:underline"
                                            >
                                                <ExternalLink size={12} /> Buka di IG
                                            </a>
                                        </td>
                                        <td className="p-6 text-center">
                                            <button
                                                onClick={() => togglePublish(item)}
                                                className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-tighter border-2 transition-all shadow-sm ${
                                                    item.is_published
                                                        ? 'bg-emerald-50 border-emerald-500 text-emerald-700 hover:bg-emerald-500 hover:text-white'
                                                        : 'bg-slate-100 border-slate-400 text-slate-600 hover:bg-slate-600 hover:text-white'
                                                }`}
                                            >
                                                {item.is_published ? <Eye size={12} /> : <EyeOff size={12} />}
                                                {item.is_published ? 'Published' : 'Hidden'}
                                            </button>
                                        </td>
                                        <td className="p-6 text-right">
                                            <div className="inline-flex gap-2">
                                                <button
                                                    onClick={() => openEdit(item)}
                                                    className="p-3 rounded-xl bg-slate-100 text-slate-500 hover:bg-blue-700 hover:text-white transition-all shadow-sm"
                                                    aria-label="Edit"
                                                >
                                                    <Pencil size={16} />
                                                </button>
                                                <button
                                                    onClick={() => handleDelete(item)}
                                                    className="p-3 rounded-xl bg-slate-100 text-slate-400 hover:bg-rose-600 hover:text-white transition-all shadow-sm"
                                                    aria-label="Hapus"
                                                >
                                                    <Trash2 size={16} />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {posts.length === 0 && (
                        <div className="p-20 text-center flex flex-col items-center bg-slate-50/50">
                            <AlertCircle size={48} className="text-slate-200 mb-4" />
                            <h3 className="text-xl font-black uppercase text-slate-400 italic">Belum ada berita</h3>
                            <p className="text-slate-400 text-xs font-bold uppercase mt-1">
                                Homepage masih memakai data contoh. Klik "Add New Post" untuk memulai
                            </p>
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
