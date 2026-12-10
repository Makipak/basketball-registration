import { Clock, Minus, Plus } from 'lucide-react';
import { useMemo } from 'react';

interface Props {
    /** "HH:MM" (24 jam), atau string kosong bila belum dipilih */
    time: string;
    /** "N min", mis. "120 min" */
    duration: string;
    onTimeChange: (value: string) => void;
    onDurationChange: (value: string) => void;
    /** Jam yang sering dipakai (mis. dari jadwal yang sudah ada) untuk pilihan cepat */
    suggestions?: string[];
    error?: string;
    selectClassName: string;
}

const HOURS = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
const MINUTES = Array.from({ length: 12 }, (_, i) => String(i * 5).padStart(2, '0'));
const DURATION_PRESETS = [60, 90, 120];
const DURATION_STEP = 15;
const DURATION_MIN = 15;
const DURATION_MAX = 360;
const DEFAULT_SUGGESTIONS = ['08:00', '10:00', '15:00', '16:30', '19:00'];

const parseMinutes = (duration: string): number => {
    const n = parseInt(duration, 10);
    return Number.isFinite(n) && n > 0 ? n : 0;
};

const humanize = (total: number): string => {
    const h = Math.floor(total / 60);
    const m = total % 60;
    if (h && m) return `${h} jam ${m} menit`;
    if (h) return `${h} jam`;
    return `${m} menit`;
};

export default function SessionTimePicker({
    time,
    duration,
    onTimeChange,
    onDurationChange,
    suggestions,
    error,
    selectClassName,
}: Props) {
    const [hour = '', minute = ''] = time ? time.split(':') : [];
    const minutes = parseMinutes(duration);

    const quick = useMemo(() => {
        const list = suggestions && suggestions.length > 0 ? suggestions : DEFAULT_SUGGESTIONS;
        return list.slice(0, 5);
    }, [suggestions]);

    // Ringkasan "15:00 – 17:00" (melewati tengah malam ditandai +1 hari)
    const summary = useMemo(() => {
        if (!hour || !minute || !minutes) return null;
        const start = parseInt(hour, 10) * 60 + parseInt(minute, 10);
        const endTotal = start + minutes;
        const end = endTotal % 1440;
        const hh = String(Math.floor(end / 60)).padStart(2, '0');
        const mm = String(end % 60).padStart(2, '0');
        return `${hour}:${minute} – ${hh}:${mm}${endTotal >= 1440 ? ' (+1 hari)' : ''}`;
    }, [hour, minute, minutes]);

    const setDuration = (n: number) => {
        const clamped = Math.min(DURATION_MAX, Math.max(DURATION_MIN, n));
        onDurationChange(`${clamped} min`);
    };

    const chip = (active: boolean) =>
        `rounded-lg border-2 px-3 py-1.5 text-xs font-black tracking-wide transition-all ${
            active
                ? 'border-blue-600 bg-blue-600 text-white'
                : 'border-slate-300 bg-white text-slate-700 hover:border-blue-400 hover:text-blue-700'
        }`;

    return (
        <div className="space-y-4">
            {/* Waktu mulai */}
            <div className="space-y-2">
                <p className="ml-1 text-[10px] font-black uppercase text-slate-700">Jam Mulai</p>

                <div className="flex flex-wrap gap-2">
                    {quick.map((t) => (
                        <button key={t} type="button" onClick={() => onTimeChange(t)} className={chip(time === t)}>
                            {t}
                        </button>
                    ))}
                </div>

                <div className="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                    <select
                        aria-label="Jam"
                        className={selectClassName}
                        value={hour}
                        required
                        onChange={(e) => onTimeChange(e.target.value ? `${e.target.value}:${minute || '00'}` : '')}
                    >
                        <option value="">Jam</option>
                        {HOURS.map((h) => (
                            <option key={h} value={h}>
                                {h}
                            </option>
                        ))}
                    </select>
                    <span className="text-lg font-black text-slate-400">:</span>
                    <select
                        aria-label="Menit"
                        className={selectClassName}
                        value={minute}
                        disabled={!hour}
                        onChange={(e) => onTimeChange(`${hour}:${e.target.value}`)}
                    >
                        <option value="" disabled>
                            Menit
                        </option>
                        {/* Jaga nilai yang bukan kelipatan 5 (mis. dari jadwal lama) agar tidak hilang dari dropdown */}
                        {minute && !MINUTES.includes(minute) && <option value={minute}>{minute}</option>}
                        {MINUTES.map((m) => (
                            <option key={m} value={m}>
                                {m}
                            </option>
                        ))}
                    </select>
                </div>

                {error && <p className="mt-1 text-[11px] font-bold uppercase text-rose-600">{error}</p>}
            </div>

            {/* Durasi */}
            <div className="space-y-2">
                <p className="ml-1 text-[10px] font-black uppercase text-slate-700">Durasi</p>

                <div className="flex flex-wrap items-center gap-2">
                    {DURATION_PRESETS.map((d) => (
                        <button key={d} type="button" onClick={() => setDuration(d)} className={chip(minutes === d)}>
                            {d} min
                        </button>
                    ))}

                    <div className="ml-auto inline-flex items-center overflow-hidden rounded-xl border-2 border-slate-300 bg-white">
                        <button
                            type="button"
                            aria-label="Kurangi 15 menit"
                            disabled={minutes <= DURATION_MIN}
                            onClick={() => setDuration((minutes || 60) - DURATION_STEP)}
                            className="p-2.5 text-slate-700 transition-colors hover:bg-slate-100 disabled:opacity-30"
                        >
                            <Minus size={16} />
                        </button>
                        <span className="min-w-[4.5rem] text-center text-sm font-black text-slate-900">
                            {minutes || '—'} <span className="text-[10px] text-slate-500">min</span>
                        </span>
                        <button
                            type="button"
                            aria-label="Tambah 15 menit"
                            disabled={minutes >= DURATION_MAX}
                            onClick={() => setDuration((minutes || 45) + DURATION_STEP)}
                            className="p-2.5 text-slate-700 transition-colors hover:bg-slate-100 disabled:opacity-30"
                        >
                            <Plus size={16} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Ringkasan */}
            <div
                className={`flex items-center gap-2 rounded-xl border-2 border-dashed px-4 py-3 text-xs font-black uppercase tracking-wide ${
                    summary ? 'border-blue-300 bg-blue-50 text-blue-800' : 'border-slate-300 text-slate-400'
                }`}
            >
                <Clock size={14} />
                {summary ? `${summary} · ${humanize(minutes)}` : 'Pilih jam mulai untuk melihat jam selesai'}
            </div>
        </div>
    );
}
