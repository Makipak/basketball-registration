import { Head, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    CreditCard,
    Loader2,
    RefreshCw,
    ShieldCheck,
    XCircle,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';

type PaymentStatus =
    | 'unpaid'
    | 'pending'
    | 'challenge'
    | 'paid'
    | 'failed'
    | 'cancelled'
    | 'expired'
    | 'refunded';

interface SnapCallbacks {
    onSuccess?: (result: unknown) => void;
    onPending?: (result: unknown) => void;
    onError?: (result: unknown) => void;
    onClose?: () => void;
}

declare global {
    interface Window {
        snap?: { pay: (token: string, callbacks?: SnapCallbacks) => void };
    }
}

interface Props {
    registration: {
        order_id: string;
        name: string;
        amount: number;
        payment_status: PaymentStatus;
        approval_status: string;
        paid_at: string | null;
    };
    snapToken: string | null;
    clientKey: string | null;
    snapJsUrl: string;
    canRetry: boolean;
}

const POLL_INTERVAL_MS = 3000;
const POLL_MAX_TRIES = 20;
const RELOAD_PROPS = ['registration', 'snapToken', 'canRetry'];

const formatRupiah = (amount: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);

const isOpen = (status: PaymentStatus) =>
    status === 'unpaid' || status === 'pending' || status === 'challenge';

export default function Payment({
    registration,
    snapToken,
    clientKey,
    snapJsUrl,
    canRetry,
}: Props) {
    const status = registration.payment_status;

    const [snapReady, setSnapReady] = useState(
        () => typeof window !== 'undefined' && !!window.snap,
    );
    const [scriptError, setScriptError] = useState(false);
    const [checking, setChecking] = useState(false);
    const [retrying, setRetrying] = useState(false);

    const pollTimer = useRef<number | null>(null);
    const autoOpened = useRef(false);

    const stopPolling = useCallback(() => {
        if (pollTimer.current !== null) {
            window.clearInterval(pollTimer.current);
            pollTimer.current = null;
        }
    }, []);

    // Status HANYA dipercaya dari server (webhook / Status API), bukan dari callback Snap di browser.
    // Callback Snap cuma jadi pemicu untuk menanyakan status terbaru ke server.
    const startPolling = useCallback(() => {
        stopPolling();
        let tries = 0;

        pollTimer.current = window.setInterval(() => {
            tries += 1;
            router.reload({ only: RELOAD_PROPS });

            if (tries >= POLL_MAX_TRIES) {
                stopPolling();
            }
        }, POLL_INTERVAL_MS);
    }, [stopPolling]);

    useEffect(() => {
        if (!isOpen(status)) {
            stopPolling();
        }
    }, [status, stopPolling]);

    useEffect(() => stopPolling, [stopPolling]);

    // Muat snap.js sekali saja
    useEffect(() => {
        if (!clientKey || !snapToken || window.snap) {
            return;
        }

        const script = document.createElement('script');
        script.src = snapJsUrl;
        script.async = true;
        script.setAttribute('data-client-key', clientKey);
        script.onload = () => setSnapReady(true);
        script.onerror = () => setScriptError(true);
        document.body.appendChild(script);
    }, [clientKey, snapToken, snapJsUrl]);

    const openSnap = useCallback(() => {
        if (!snapToken || !window.snap) {
            return;
        }

        window.snap.pay(snapToken, {
            onSuccess: startPolling,
            onPending: startPolling,
            onError: startPolling,
            onClose: () => router.reload({ only: RELOAD_PROPS }),
        });
    }, [snapToken, startPolling]);

    // Buka popup otomatis sekali untuk order yang baru dibuat
    useEffect(() => {
        if (
            snapReady &&
            snapToken &&
            status === 'unpaid' &&
            !autoOpened.current
        ) {
            autoOpened.current = true;
            openSnap();
        }
    }, [snapReady, snapToken, status, openSnap]);

    const checkStatus = () => {
        setChecking(true);
        router.reload({
            only: RELOAD_PROPS,
            onFinish: () => setChecking(false),
        });
    };

    const retry = () => {
        router.post(
            `/program/member/pay/${registration.order_id}/retry`,
            {},
            {
                onStart: () => setRetrying(true),
                onFinish: () => setRetrying(false),
            },
        );
    };

    const view = describe(status, registration.approval_status);
    const showPayButton =
        !!snapToken &&
        (status === 'unpaid' || status === 'pending' || status === 'failed');

    return (
        <div className="min-h-screen bg-[#f8fafc] p-4 font-sans selection:bg-blue-600 selection:text-white md:p-8 lg:p-12">
            <Head title="Pembayaran | RoringBasketball" />

            <div className="mx-auto max-w-xl space-y-8">
                <a
                    href="/"
                    className="group flex items-center text-[11px] font-black tracking-[0.3em] text-slate-500 uppercase transition-all hover:text-blue-600"
                >
                    <ArrowLeft className="mr-2 h-4 w-4 transition-transform group-hover:-translate-x-1" />
                    Beranda
                </a>

                <div className="space-y-6 rounded-[3rem] border border-slate-200 bg-white p-8 shadow-2xl shadow-slate-200/40 md:p-12">
                    <div className="flex items-center justify-between">
                        <div className="rounded-xl bg-slate-950 px-4 py-2 text-[10px] font-black tracking-widest text-white uppercase">
                            Midtrans Payment
                        </div>
                        <ShieldCheck className="h-6 w-6 text-green-500" />
                    </div>

                    <div className="space-y-4 text-center">
                        <div
                            className={`mx-auto flex h-20 w-20 items-center justify-center rounded-full ${view.iconBg}`}
                        >
                            <view.Icon
                                className={`h-10 w-10 ${view.iconColor}`}
                            />
                        </div>
                        <h1 className="text-3xl font-black tracking-tighter text-slate-950 uppercase italic">
                            {view.title}
                        </h1>
                        <p className="mx-auto max-w-sm text-sm leading-relaxed font-bold text-slate-600">
                            {view.description}
                        </p>
                    </div>

                    <div className="space-y-3 rounded-[2rem] border border-slate-100 bg-slate-50 p-6">
                        <Row label="Atlet" value={registration.name} />
                        <Row
                            label="Biaya Pendaftaran"
                            value={formatRupiah(registration.amount)}
                        />
                        <Row
                            label="No. Order"
                            value={registration.order_id}
                            mono
                        />
                    </div>

                    {scriptError && (
                        <p className="rounded-2xl bg-red-50 p-4 text-xs font-bold text-red-600">
                            Gagal memuat jendela pembayaran Midtrans. Periksa
                            koneksi internetmu lalu muat ulang halaman ini.
                        </p>
                    )}

                    <div className="space-y-3">
                        {showPayButton && (
                            <button
                                onClick={openSnap}
                                disabled={!snapReady}
                                className="group flex h-16 w-full items-center justify-center rounded-[2rem] bg-slate-950 text-[13px] font-black tracking-[0.3em] text-white uppercase shadow-xl shadow-slate-300 transition-all hover:bg-blue-600 disabled:opacity-40"
                            >
                                {snapReady ? (
                                    <CreditCard className="mr-3 h-5 w-5" />
                                ) : (
                                    <Loader2 className="mr-3 h-5 w-5 animate-spin" />
                                )}
                                {status === 'pending'
                                    ? 'Lihat Instruksi Pembayaran'
                                    : status === 'failed'
                                      ? 'Coba Bayar Lagi'
                                      : 'Bayar Sekarang'}
                            </button>
                        )}

                        {canRetry && (
                            <button
                                onClick={retry}
                                disabled={retrying}
                                className="flex h-16 w-full items-center justify-center rounded-[2rem] bg-blue-600 text-[13px] font-black tracking-[0.3em] text-white uppercase shadow-xl shadow-blue-200 transition-all hover:bg-slate-950 disabled:opacity-40"
                            >
                                {retrying
                                    ? 'Memproses...'
                                    : 'Buat Pembayaran Baru'}
                            </button>
                        )}

                        {isOpen(status) && (
                            <button
                                onClick={checkStatus}
                                disabled={checking}
                                className="flex h-12 w-full items-center justify-center rounded-2xl border-2 border-slate-100 text-[11px] font-black tracking-widest text-slate-600 uppercase transition-all hover:border-blue-400 hover:text-blue-600 disabled:opacity-40"
                            >
                                <RefreshCw
                                    className={`mr-2 h-4 w-4 ${checking ? 'animate-spin' : ''}`}
                                />
                                Cek Status Pembayaran
                            </button>
                        )}
                    </div>

                    <p className="text-center text-[10px] font-black tracking-widest text-slate-400 uppercase">
                        Simpan halaman ini untuk melihat status pembayaranmu
                        kapan saja.
                    </p>
                </div>
            </div>
        </div>
    );
}

function Row({
    label,
    value,
    mono = false,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-[10px] font-black tracking-widest text-slate-400 uppercase">
                {label}
            </span>
            <span
                className={`text-right text-sm font-bold break-all text-slate-950 ${mono ? 'font-mono text-xs' : ''}`}
            >
                {value}
            </span>
        </div>
    );
}

function describe(status: PaymentStatus, approval: string) {
    switch (status) {
        case 'paid':
            return {
                Icon: CheckCircle2,
                iconBg: 'bg-green-100',
                iconColor: 'text-green-600',
                title: 'Pembayaran Berhasil',
                description:
                    approval === 'approved'
                        ? 'Terima kasih! Pendaftaranmu sudah dikonfirmasi. Sampai jumpa di lapangan.'
                        : 'Terima kasih! Pembayaranmu sudah kami terima dan pendaftaranmu sedang diverifikasi admin.',
            };
        case 'pending':
            return {
                Icon: Clock,
                iconBg: 'bg-orange-100',
                iconColor: 'text-orange-600',
                title: 'Menunggu Pembayaran',
                description:
                    'Selesaikan pembayaran sesuai instruksi. Status akan berubah otomatis begitu pembayaranmu terkonfirmasi.',
            };
        case 'challenge':
            return {
                Icon: Clock,
                iconBg: 'bg-orange-100',
                iconColor: 'text-orange-600',
                title: 'Pembayaran Ditinjau',
                description:
                    'Pembayaranmu sedang ditinjau oleh sistem keamanan. Hasilnya akan muncul di halaman ini.',
            };
        case 'failed':
            return {
                Icon: XCircle,
                iconBg: 'bg-red-100',
                iconColor: 'text-red-600',
                title: 'Pembayaran Gagal',
                description:
                    'Pembayaranmu ditolak. Kamu bisa mencoba lagi dengan metode atau kartu lain.',
            };
        case 'cancelled':
        case 'expired':
            return {
                Icon: XCircle,
                iconBg: 'bg-slate-100',
                iconColor: 'text-slate-500',
                title:
                    status === 'expired'
                        ? 'Pembayaran Kedaluwarsa'
                        : 'Pembayaran Dibatalkan',
                description:
                    'Batas waktu pembayaran sudah lewat atau dibatalkan. Buat pembayaran baru untuk melanjutkan.',
            };
        case 'refunded':
            return {
                Icon: RefreshCw,
                iconBg: 'bg-slate-100',
                iconColor: 'text-slate-500',
                title: 'Pembayaran Dikembalikan',
                description:
                    'Pembayaran ini sudah dikembalikan (refund). Hubungi admin bila ada pertanyaan.',
            };
        default:
            return {
                Icon: CreditCard,
                iconBg: 'bg-blue-100',
                iconColor: 'text-blue-600',
                title: 'Selesaikan Pembayaran',
                description:
                    'Pilih metode pembayaran yang kamu inginkan untuk menyelesaikan pendaftaran.',
            };
    }
}
