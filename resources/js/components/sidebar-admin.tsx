import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard, Users, Calendar,
    LogOut, ChevronRight, BarChart3,
    UserCircle, Menu, X,
    ShieldCheck, PanelLeftClose, PanelLeftOpen, Newspaper
} from 'lucide-react';
import type { ReactNode} from 'react';
import { useState, useEffect } from 'react';

interface Props {
    children: ReactNode;
    breadcrumbs?: { label: string; href: string }[];
}

const COLLAPSE_KEY = 'admin-sidebar-collapsed';

export default function AdminLayout({ children }: Props) {
    const { url, props } = usePage();
    const { auth } = props as any;
    const [isSidebarOpen, setIsSidebarOpen] = useState(false);
    // Mode ciut (hanya ikon) untuk desktop; statusnya disimpan di localStorage
    const [isCollapsed, setIsCollapsed] = useState(() => {
        try {
            return typeof window !== 'undefined' && localStorage.getItem(COLLAPSE_KEY) === '1';
        } catch {
            // localStorage bisa diblokir (mode privat), pakai default
            return false;
        }
    });

    // Path tanpa query string, dipakai untuk menandai menu aktif
    const pathname = (url || '').split('?')[0];

    const toggleCollapsed = () => {
        setIsCollapsed((prev) => {
            const next = !prev;

            try {
                localStorage.setItem(COLLAPSE_KEY, next ? '1' : '0');
            } catch {
                // abaikan
            }

            return next;
        });
    };

    useEffect(() => {
        const handleResize = () => {
            if (window.innerWidth >= 768) {
                setIsSidebarOpen(false);
            }
        };

        window.addEventListener('resize', handleResize);

        return () => window.removeEventListener('resize', handleResize);
    }, []);

    // Cegah body ikut scroll saat drawer mobile terbuka
    useEffect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        document.body.style.overflow = isSidebarOpen ? 'hidden' : '';

        return () => {
            document.body.style.overflow = '';
        };
    }, [isSidebarOpen]);

    const navigation = [
        {
            name: 'Dashboard',
            href: '/admin',
            icon: LayoutDashboard,
            match: (path: string) => path === '/admin' || path === '/admin/dashboard',
        },
        {
            name: 'Manage Member',
            href: '/admin/manage-member',
            icon: Users,
            match: (path: string) =>
                path.startsWith('/admin/manage-member') || path.startsWith('/admin/registration-detail'),
        },
        {
            name: 'Members',
            href: '/admin/member',
            icon: UserCircle,
            match: (path: string) =>
                path === '/admin/member' || path.startsWith('/admin/member-detail'),
        },
        {
            name: 'Analytics',
            href: '/admin/analytics',
            icon: BarChart3,
            match: (path: string) => path.startsWith('/admin/analytics'),
        },
        {
            name: 'Schedule',
            href: '/admin/schedule',
            icon: Calendar,
            match: (path: string) => path.startsWith('/admin/schedule'),
        },
        {
            name: 'Latest News',
            href: '/admin/news',
            icon: Newspaper,
            match: (path: string) => path.startsWith('/admin/news'),
        },
    ];

    const toggleSidebar = () => setIsSidebarOpen(!isSidebarOpen);

    return (
        <div className="min-h-screen md:h-screen bg-slate-50 flex flex-col md:flex-row md:overflow-hidden">

            {/* CSS INJECT */}
            <style dangerouslySetInnerHTML={{ __html: `
                .no-scrollbar::-webkit-scrollbar { display: none; }
                .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
            `}} />

            {/* MOBILE HEADER */}
            <header className="md:hidden bg-slate-950 text-white px-3 py-3 flex items-center justify-between sticky top-0 z-[60] border-b border-slate-800 shadow-xl">
                <div className="flex items-center gap-2.5 min-w-0">
                    <img src="/images/logo/Roar-B.webp" className="h-6 w-auto grayscale brightness-200" alt="Logo" />
                    <span className="text-[13px] font-black tracking-tighter uppercase italic truncate">
                        RORING<span className="text-blue-600">.</span>HQ
                    </span>
                </div>

                <div className="flex items-center gap-2 shrink-0">
                    <div className="flex items-center gap-1 bg-blue-600/10 border border-blue-500/20 py-1 px-2 rounded-lg">
                        <ShieldCheck className="w-3.5 h-3.5 text-green-500" />
                        <span className="text-[10px] font-black uppercase tracking-tighter text-green-500">Admin</span>
                    </div>
                    <button
                        onClick={toggleSidebar}
                        aria-label="Buka menu admin"
                        aria-expanded={isSidebarOpen}
                        className="p-2.5 bg-slate-900 rounded-xl text-white active:scale-95 transition-transform border border-slate-800"
                    >
                        {isSidebarOpen ? <X className="w-5 h-5 text-red-500" /> : <Menu className="w-5 h-5 text-white" />}
                    </button>
                </div>
            </header>

            {/* OVERLAY */}
            <div
                className={`fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-[70] transition-opacity duration-300 md:hidden ${
                    isSidebarOpen ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none'
                }`}
                onClick={() => setIsSidebarOpen(false)}
                aria-hidden="true"
            />

            {/* SIDEBAR */}
            <aside className={`
                fixed inset-y-0 left-0 w-[82vw] max-w-72 bg-slate-950 border-r border-slate-900 flex flex-col z-[80]
                transition-transform duration-300 ease-in-out transform
                ${isSidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'}
                md:relative md:translate-x-0 md:h-full md:max-w-none md:flex-shrink-0 md:transition-[width] md:duration-300
                ${isCollapsed ? 'md:w-20' : 'md:w-64'}
            `}>

                {/* BRANDING */}
                <div className={`px-5 py-5 md:p-8 border-b border-slate-900 flex items-center justify-between ${isCollapsed ? 'md:justify-center md:px-0' : ''}`}>
                    <div className={`flex items-center gap-3 min-w-0 ${isCollapsed ? 'md:hidden' : ''}`}>
                        <img src="/images/logo/roringlogo.webp" className="h-7 w-auto grayscale brightness-200" alt="Logo" />
                        <span className="text-lg md:text-xl font-black tracking-tighter uppercase text-white italic leading-none truncate">
                            RORING<span className="text-blue-600">.</span>HQ
                        </span>
                    </div>
                    <button
                        onClick={() => setIsSidebarOpen(false)}
                        aria-label="Tutup menu admin"
                        className="md:hidden p-2 text-slate-400 hover:text-white transition-colors"
                    >
                        <X className="w-5 h-5" />
                    </button>
                    <button
                        onClick={toggleCollapsed}
                        aria-label={isCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                        aria-expanded={!isCollapsed}
                        title={isCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                        className="hidden md:inline-flex items-center justify-center p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 active:scale-95 transition-all border border-slate-800"
                    >
                        {isCollapsed ? <PanelLeftOpen className="w-5 h-5" /> : <PanelLeftClose className="w-5 h-5" />}
                    </button>
                </div>

                {/* NAV LINKS */}
                <nav className={`flex-1 overflow-y-auto p-4 md:p-6 space-y-1.5 no-scrollbar ${isCollapsed ? 'md:px-3' : ''}`}>
                    <p className={`text-[10px] font-black text-slate-500 uppercase tracking-[0.2em] mb-3 px-3 ${isCollapsed ? 'md:hidden' : ''}`}>Main Menu</p>

                    {navigation.map((item) => {
                        const isActive = item.match(pathname);

                        return (
                            <Link
                                key={item.name}
                                href={item.href}
                                onClick={() => setIsSidebarOpen(false)}
                                title={isCollapsed ? item.name : undefined}
                                aria-label={item.name}
                                aria-current={isActive ? 'page' : undefined}
                                className={`
                                    group flex items-center justify-between p-3.5 rounded-xl transition-all duration-200
                                    ${isCollapsed ? 'md:justify-center md:p-3' : ''}
                                    ${isActive
                                        ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/20'
                                        : 'text-slate-400 hover:bg-slate-900 hover:text-white'}
                                `}
                            >
                                <div className={`flex items-center gap-3 min-w-0 ${isCollapsed ? 'md:justify-center' : ''}`}>
                                    <item.icon className={`w-5 h-5 shrink-0 transition-colors ${isActive ? 'text-white' : 'text-slate-500 group-hover:text-blue-500'}`} />
                                    <span className={`text-[11px] font-black uppercase tracking-widest truncate ${isCollapsed ? 'md:hidden' : ''}`}>{item.name}</span>
                                </div>
                                {isActive && <ChevronRight className={`w-4 h-4 opacity-50 shrink-0 ${isCollapsed ? 'md:hidden' : ''}`} />}
                            </Link>
                        );
                    })}
                </nav>

                {/* PROFILE & LOGOUT */}
                <div className={`p-4 md:p-6 bg-slate-900/40 border-t border-slate-900 ${isCollapsed ? 'md:px-3' : ''}`}>
                    <div className={`flex items-center gap-3 mb-4 px-1 ${isCollapsed ? 'md:justify-center md:px-0' : ''}`}>
                        <div className="relative group shrink-0">
                            <div className="w-10 h-10 bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl flex items-center justify-center border border-white/10 shadow-inner">
                                <UserCircle className="w-6 h-6 text-white" />
                            </div>
                            <div className="absolute -top-1 -right-1 bg-green-500 border-2 border-slate-950 rounded-full p-0.5">
                                <ShieldCheck className="w-2.5 h-2.5 text-white" />
                            </div>
                        </div>
                        <div className={`flex-1 min-w-0 ${isCollapsed ? 'md:hidden' : ''}`}>
                            <p className="text-[11px] font-black text-white uppercase truncate">
                                {auth?.user?.name || 'Ahmad Sanusi'}
                            </p>
                            <p className="text-[8px] font-bold text-green-500 uppercase tracking-widest flex items-center gap-1">
                                <span className="w-1 h-1 bg-green-500 rounded-full animate-pulse"></span>
                                {auth?.user?.role || 'Administrator'}
                            </p>
                        </div>
                    </div>

                    <Link
                        method="post"
                        as="button"
                        href="/logout"
                        aria-label="Sign Out"
                        title={isCollapsed ? 'Sign Out' : undefined}
                        className={`w-full flex items-center justify-center gap-2.5 p-3.5 bg-red-500/10 hover:bg-red-600 text-red-500 hover:text-white transition-all rounded-xl text-[10px] font-black uppercase tracking-[0.15em] border border-red-500/20 hover:border-red-600 group ${isCollapsed ? 'md:px-2' : ''}`}
                    >
                        <LogOut className="w-4 h-4 shrink-0 group-hover:-translate-x-0.5 transition-transform" />
                        <span className={isCollapsed ? 'md:hidden' : ''}>Sign Out</span>
                    </Link>
                </div>
            </aside>

            {/* MAIN CONTENT AREA */}
            <main className="flex-1 min-w-0 relative bg-slate-50 md:h-full md:overflow-y-auto">
                <div className="p-4 sm:p-6 lg:p-8 max-w-[1440px] mx-auto animate-in fade-in duration-500">
                    {children}
                </div>
            </main>
        </div>
    );
}
