import { Head, Link } from '@inertiajs/react';
import {
    Users,
    Calendar,
    DollarSign,
    ChevronRight,
    CheckCircle2,
    Clock,
    BarChart3,
    type LucideIcon,
} from 'lucide-react';
import AdminLayout from '@/components/sidebar-admin';

interface Stat {
    key: 'members' | 'sessions' | 'bookings' | 'revenue';
    label: string;
    value: string;
    trend: string;
}

interface RecentBooking {
    id: number;
    user: string;
    class: string;
    date: string;
    status: 'Lunas' | 'Pending' | 'Disetujui' | 'Ditolak';
    href: string;
}

interface Activity {
    text: string;
    name: string;
    time: string;
}

interface Props {
    stats: Stat[];
    recentBookings: RecentBooking[];
    awaitingReview: number;
    activities: Activity[];
}

const STAT_STYLE: Record<Stat['key'], { icon: LucideIcon; color: string }> = {
    members: { icon: Users, color: 'bg-blue-600' },
    sessions: { icon: Calendar, color: 'bg-orange-500' },
    bookings: { icon: CheckCircle2, color: 'bg-green-500' },
    revenue: { icon: DollarSign, color: 'bg-slate-900' },
};

const STATUS_STYLE: Record<RecentBooking['status'], string> = {
    Lunas: 'bg-green-100 text-green-600',
    Disetujui: 'bg-blue-100 text-blue-600',
    Pending: 'bg-orange-100 text-orange-600',
    Ditolak: 'bg-red-100 text-red-600',
};

export default function AdminDashboard({
    stats = [],
    recentBookings = [],
    awaitingReview = 0,
    activities = [],
}: Props) {
    return (
        <AdminLayout>
            <Head title="Admin Dashboard | RoringBasketball" />

            <div className="flex flex-col gap-6 md:gap-8 italic font-medium">
                
                {/* Header Section */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl sm:text-3xl font-black uppercase tracking-tight text-slate-900 leading-none">
                            Admin <span className="text-[#0056b3]">Dashboard</span>
                        </h1>
                        <p className="text-slate-500 text-sm font-bold mt-2 uppercase tracking-widest">
                            Overview aktivitas Roring Basketball
                        </p>
                    </div>

                    <div className="flex flex-col sm:flex-row gap-4">
                        <Link 
                            href="/admin/analytics" 
                            className="w-full sm:w-auto bg-[#0056b3] hover:bg-blue-700 text-white px-6 sm:px-10 py-3.5 sm:py-4 rounded-xl font-black text-[11px] sm:text-xs transition-all text-center uppercase tracking-widest shadow-xl shadow-blue-600/20 active:scale-95 flex items-center justify-center gap-2"
                        >
                            <BarChart3 size={16} className="mb-0.5" /> {/* Sedikit offset biar sejajar dengan font black */}
                            Lihat Diagram
                        </Link>
                    </div>
                
                </div>

                {/* Stats Grid */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    {stats.map((stat) => {
                        const { icon: Icon, color } = STAT_STYLE[stat.key];
                        return (
                        <div key={stat.key} className="bg-white p-5 md:p-6 rounded-[1.5rem] md:rounded-[2rem] border border-slate-100 shadow-sm hover:shadow-md transition-all">
                            <div className="flex items-center justify-between mb-4">
                                <div className={`${color} p-3 rounded-2xl text-white`}>
                                    <Icon size={20} />
                                </div>
                                <span className="text-[10px] font-bold text-green-500 bg-green-50 px-2 py-1 rounded-lg">
                                    {stat.trend}
                                </span>
                            </div>
                            <h3 className="text-slate-500 text-xs font-bold uppercase tracking-widest">{stat.label}</h3>
                            <p className="text-2xl font-black text-slate-900 mt-1">{stat.value}</p>
                        </div>
                        );
                    })}
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    {/* Main Table Section */}
                    <div className="lg:col-span-2 bg-white rounded-[1.5rem] md:rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
                        <div className="p-5 md:p-8 border-b border-slate-50 flex items-center justify-between gap-3">
                            <h3 className="font-black uppercase italic tracking-tight text-slate-900">Pendaftaran Terbaru</h3>
                            <Link href="/admin/manage-member" className="text-xs font-bold text-[#0056b3] hover:underline uppercase">Lihat Semua</Link>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[520px] text-left">
                                <thead className="bg-slate-50 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                    <tr>
                                        <th className="px-4 sm:px-6 lg:px-8 py-4">Member</th>
                                        <th className="px-4 sm:px-6 lg:px-8 py-4">Program</th>
                                        <th className="px-4 sm:px-6 lg:px-8 py-4 text-center">Status</th>
                                        <th className="px-4 sm:px-6 lg:px-8 py-4"></th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-50">
                                    {recentBookings.length === 0 && (
                                        <tr>
                                            <td colSpan={4} className="px-8 py-10 text-center text-xs font-bold uppercase tracking-widest text-slate-400">
                                                Belum ada pendaftaran
                                            </td>
                                        </tr>
                                    )}
                                    {recentBookings.map((booking) => (
                                        <tr key={booking.id} className="hover:bg-slate-50/50 transition-colors">
                                            <td className="px-4 sm:px-6 lg:px-8 py-4 md:py-5">
                                                <span className="text-sm font-bold text-slate-900">{booking.user}</span>
                                            </td>
                                            <td className="px-4 sm:px-6 lg:px-8 py-4 md:py-5">
                                                <span className="text-xs font-medium text-slate-600 uppercase">{booking.class}</span>
                                            </td>
                                            <td className="px-4 sm:px-6 lg:px-8 py-4 md:py-5 text-center">
                                                <span className={`text-[9px] font-black uppercase px-2 py-1 rounded-md ${STATUS_STYLE[booking.status]}`}>
                                                    {booking.status}
                                                </span>
                                            </td>
                                            <td className="px-4 sm:px-6 lg:px-8 py-4 md:py-5 text-right">
                                                <Link href={booking.href} className="inline-block text-slate-400 hover:text-slate-900 p-1" title="Lihat detail">
                                                    <ChevronRight size={16} />
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Sidebar Info */}
                    <div className="flex flex-col gap-6">
                        <div className="bg-slate-900 rounded-[1.5rem] md:rounded-[2.5rem] p-6 md:p-8 text-white relative overflow-hidden group">
                            <div className="relative z-10">
                                <h3 className="text-xl font-black uppercase italic mb-2">Peringatan</h3>
                                <p className="text-slate-400 text-sm leading-relaxed mb-6 font-bold uppercase">
                                    {awaitingReview > 0
                                        ? `Ada ${awaitingReview} pendaftar yang menunggu review.`
                                        : 'Tidak ada pendaftar yang menunggu review.'}
                                </p>
                                {awaitingReview > 0 && (
                                    <Link
                                        href="/admin/manage-member"
                                        className="block w-full bg-orange-500 hover:bg-orange-600 py-3 rounded-xl font-bold text-xs uppercase tracking-widest transition-all text-center"
                                    >
                                        Review Sekarang
                                    </Link>
                                )}
                            </div>
                            <Clock size={120} className="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-110 transition-transform duration-500" />
                        </div>

                        <div className="bg-white rounded-[1.5rem] md:rounded-[2.5rem] border border-slate-100 p-6 md:p-8 shadow-sm">
                            <h3 className="font-black uppercase italic tracking-tight text-slate-900 mb-6">Log Aktivitas</h3>
                            <div className="space-y-6">
                                {activities.length === 0 && (
                                    <p className="text-xs font-bold uppercase tracking-widest text-slate-400">Belum ada aktivitas</p>
                                )}
                                {activities.map((a, i) => (
                                    <div key={i} className="flex gap-4 border-b border-slate-50 pb-4 last:border-0">
                                        <div className="w-2 h-2 rounded-full bg-blue-500 mt-1.5 shrink-0"></div>
                                        <div>
                                            <p className="text-xs text-slate-600 leading-snug">
                                                <span className="font-bold text-slate-900 italic">System:</span> {a.text} <span className="font-bold">{a.name}</span>.
                                            </p>
                                            <span className="text-[10px] text-slate-400 uppercase font-bold italic">{a.time}</span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}