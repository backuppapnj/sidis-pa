import { cva, type VariantProps } from 'class-variance-authority';
import {
    Briefcase,
    Calendar,
    CheckCircle2,
    Clock,
    FileText,
    MapPin,
    X,
    XCircle,
} from 'lucide-react';

type AttendanceStatusType =
    | 'hadir'
    | 'terlambat'
    | 'tidak_hadir'
    | 'izin'
    | 'cuti'
    | 'dinas_luar'
    | 'belum_checkin';

const statusVariants = cva(
    'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium transition-colors',
    {
        variants: {
            status: {
                hadir: 'bg-green-100 text-green-800 border border-green-200',
                terlambat: 'bg-amber-100 text-amber-800 border border-amber-200',
                tidak_hadir: 'bg-red-100 text-red-800 border border-red-200',
                izin: 'bg-cyan-100 text-cyan-800 border border-cyan-200',
                cuti: 'bg-gray-100 text-gray-800 border border-gray-200',
                dinas_luar: 'bg-indigo-100 text-indigo-800 border border-indigo-200',
                belum_checkin: 'bg-slate-100 text-slate-600 border border-slate-200',
            } as Record<AttendanceStatusType, string>,
        },
        defaultVariants: {
            status: 'belum_checkin',
        },
    }
);

const statusConfig: Record<
    AttendanceStatusType,
    {
        label: string;
        icon: React.ReactNode;
        screenReaderText: string;
    }
> = {
    hadir: {
        label: 'Hadir',
        icon: <CheckCircle2 className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Hadir, tepat waktu',
    },
    terlambat: {
        label: 'Terlambat',
        icon: <Clock className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Terlambat',
    },
    tidak_hadir: {
        label: 'Tidak Hadir',
        icon: <XCircle className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Tidak hadir, tidak ada keterangan',
    },
    izin: {
        label: 'Izin',
        icon: <FileText className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Izin, dengan surat keterangan',
    },
    cuti: {
        label: 'Cuti',
        icon: <Calendar className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Cuti',
    },
    dinas_luar: {
        label: 'Dinas Luar',
        icon: <Briefcase className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Dinas luar',
    },
    belum_checkin: {
        label: 'Belum Check-in',
        icon: <MapPin className="h-4 w-4" aria-hidden="true" />,
        screenReaderText: 'Status: Belum check-in',
    },
};

interface AttendanceStatusProps
    extends VariantProps<typeof statusVariants> {
    status: AttendanceStatusType;
    showLabel?: boolean;
    showIcon?: boolean;
    className?: string;
}

export function AttendanceStatus({
    status,
    showLabel = true,
    showIcon = true,
    className,
}: AttendanceStatusProps) {
    const config = statusConfig[status];

    return (
        <span
            className={`${statusVariants({ status })} ${className || ''}`}
            role="status"
            aria-label={config.screenReaderText}
        >
            {showIcon && config.icon}
            {showLabel && (
                <span className="hidden sm:inline">{config.label}</span>
            )}
        </span>
    );
}

// Attendance status badge with detailed information
interface AttendanceStatusBadgeProps {
    status: AttendanceStatusType;
    checkInTime?: string;
    checkOutTime?: string;
    location?: string;
    className?: string;
}

export function AttendanceStatusBadge({
    status,
    checkInTime,
    checkOutTime,
    location,
    className,
}: AttendanceStatusBadgeProps) {
    const config = statusConfig[status];

    return (
        <div
            className={`rounded-lg border p-4 ${
                status === 'hadir'
                    ? 'border-green-200 bg-green-50'
                    : status === 'terlambat'
                      ? 'border-amber-200 bg-amber-50'
                      : status === 'tidak_hadir'
                        ? 'border-red-200 bg-red-50'
                        : 'border-gray-200 bg-gray-50'
            } ${className || ''}`}
        >
            <div className="flex items-start gap-3">
                <div
                    className={`rounded-full p-2 ${
                        status === 'hadir'
                            ? 'bg-green-100'
                            : status === 'terlambat'
                              ? 'bg-amber-100'
                              : status === 'tidak_hadir'
                                ? 'bg-red-100'
                                : 'bg-gray-100'
                    }`}
                >
                    {config.icon}
                </div>

                <div className="flex-1">
                    <p className="font-medium text-gray-900">
                        {config.label}
                    </p>

                    {(checkInTime || checkOutTime) && (
                        <div className="mt-1 text-sm text-gray-600">
                            {checkInTime && (
                                <p>Masuk: {checkInTime}</p>
                            )}
                            {checkOutTime && (
                                <p>Pulang: {checkOutTime}</p>
                            )}
                        </div>
                    )}

                    {location && (
                        <p className="mt-1 flex items-center gap-1 text-xs text-gray-500">
                            <MapPin className="h-3 w-3" />
                            {location}
                        </p>
                    )}
                </div>
            </div>
        </div>
    );
}

export { statusConfig };
export type { AttendanceStatusType };
