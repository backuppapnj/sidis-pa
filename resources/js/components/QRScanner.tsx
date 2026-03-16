"use client";

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Html5Qrcode, Html5QrcodeResult } from 'html5-qrcode';
import {
    AlertCircle,
    CheckCircle2,
    Keyboard,
    RefreshCw,
    ScanLine,
    X,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';

type ScanStatus = 'idle' | 'scanning' | 'success' | 'error';
type ScannerError =
    | 'PERMISSION_DENIED'
    | 'CAMERA_NOT_FOUND'
    | 'QR_CODE_INVALID'
    | 'NETWORK_ERROR'
    | 'UNKNOWN';

interface QRScannerProps {
    onScan: (data: string) => Promise<boolean>;
    onManualEntry?: (nip: string) => Promise<boolean>;
    onClose: () => void;
    isOpen: boolean;
    title?: string;
    description?: string;
}

export function QRScanner({
    onScan,
    onManualEntry,
    onClose,
    isOpen,
    title = 'Scan QR Code',
    description = 'Arahkan kamera ke QR code untuk melakukan presensi',
}: QRScannerProps) {
    const scannerRef = useRef<Html5Qrcode | null>(null);
    const containerRef = useRef<HTMLDivElement>(null);
    const [status, setStatus] = useState<ScanStatus>('idle');
    const [error, setError] = useState<ScannerError | null>(null);
    const [errorMessage, setErrorMessage] = useState('');
    const [cameras, setCameras] = useState<{ id: string; label: string }[]>([]);
    const [selectedCamera, setSelectedCamera] = useState('');
    const [showManualEntry, setShowManualEntry] = useState(false);
    const [manualNip, setManualNip] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [scanResult, setScanResult] = useState<string | null>(null);

    // Initialize cameras
    useEffect(() => {
        if (!isOpen) return;

        const initCameras = async () => {
            try {
                const devices = await Html5Qrcode.getCameras();
                if (devices && devices.length > 0) {
                    setCameras(devices);
                    setSelectedCamera(devices[0].id);
                } else {
                    setError('CAMERA_NOT_FOUND');
                    setErrorMessage(
                        'Tidak ada kamera yang tersedia. Silakan gunakan input manual.'
                    );
                }
            } catch (err) {
                setError('PERMISSION_DENIED');
                setErrorMessage(
                    'Akses kamera ditolak. Mohon izinkan akses kamera di pengaturan browser.'
                );
            }
        };

        initCameras();
    }, [isOpen]);

    // Start scanner when camera is selected
    useEffect(() => {
        if (!isOpen || !selectedCamera || !containerRef.current) return;

        const startScanner = async () => {
            try {
                // Clean up existing scanner
                if (scannerRef.current) {
                    await scannerRef.current.stop();
                    scannerRef.current = null;
                }

                const scanner = new Html5Qrcode('qr-reader');
                scannerRef.current = scanner;

                setStatus('scanning');

                await scanner.start(
                    selectedCamera,
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 },
                        aspectRatio: 1.0,
                    },
                    handleScanSuccess,
                    handleScanFailure
                );
            } catch (err) {
                setError('UNKNOWN');
                setErrorMessage(
                    'Gagal memulai scanner. Silakan coba lagi atau gunakan input manual.'
                );
                setStatus('error');
            }
        };

        startScanner();

        return () => {
            if (scannerRef.current) {
                scannerRef.current.stop().catch(() => {});
                scannerRef.current = null;
            }
        };
    }, [isOpen, selectedCamera]);

    const handleScanSuccess = useCallback(
        async (decodedText: string, result: Html5QrcodeResult) => {
            if (isSubmitting) return;

            setIsSubmitting(true);
            setStatus('success');
            setScanResult(decodedText);

            try {
                // Play success sound
                playSuccessSound();

                // Vibrate on mobile
                if (navigator.vibrate) {
                    navigator.vibrate([100, 50, 100]);
                }

                // Process the scan
                const success = await onScan(decodedText);

                if (success) {
                    // Close after short delay to show success
                    setTimeout(() => {
                        handleClose();
                    }, 1500);
                } else {
                    setIsSubmitting(false);
                    setStatus('scanning');
                    setScanResult(null);
                }
            } catch (err) {
                setIsSubmitting(false);
                setStatus('error');
                setError('UNKNOWN');
                setErrorMessage('Terjadi kesalahan saat memproses scan.');
            }
        },
        [isSubmitting, onScan]
    );

    const handleScanFailure = useCallback((error: string) => {
        // This is called frequently when no QR code is found
        // We don't need to do anything here
    }, []);

    const playSuccessSound = () => {
        try {
            const audioContext = new (window.AudioContext ||
                (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.value = 880; // A5 note
            oscillator.type = 'sine';

            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(
                0.01,
                audioContext.currentTime + 0.5
            );

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        } catch (err) {
            // Silent fail - sound is not critical
        }
    };

    const handleManualSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        if (!onManualEntry || !manualNip.trim() || isSubmitting) return;

        setIsSubmitting(true);

        try {
            const success = await onManualEntry(manualNip.trim());

            if (success) {
                handleClose();
            }
        } catch (err) {
            setError('UNKNOWN');
            setErrorMessage('Terjadi kesalahan saat memproses NIP.');
        } finally {
            setIsSubmitting(false);
        }
    };

    const handleClose = () => {
        if (scannerRef.current) {
            scannerRef.current.stop().catch(() => {});
            scannerRef.current = null;
        }

        setStatus('idle');
        setError(null);
        setErrorMessage('');
        setScanResult(null);
        setManualNip('');
        setShowManualEntry(false);
        setIsSubmitting(false);

        onClose();
    };

    const getStatusIcon = () => {
        switch (status) {
            case 'scanning':
                return <ScanLine className="h-8 w-8 animate-pulse text-[#1a5276]" />;
            case 'success':
                return (
                    <CheckCircle2 className="h-8 w-8 text-green-600" />
                );
            case 'error':
                return (
                    <AlertCircle className="h-8 w-8 text-red-600" />
                );
            default:
                return null;
        }
    };

    const getStatusMessage = () => {
        switch (status) {
            case 'scanning':
                return 'Arahkan kamera ke QR code';
            case 'success':
                return 'Scan berhasil! Memproses...';
            case 'error':
                return errorMessage || 'Terjadi kesalahan';
            default:
                return '';
        }
    };

    return (
        <Dialog open={isOpen} onOpenChange={handleClose}>
            <DialogContent className="max-w-md p-0 sm:max-w-lg">
                <DialogHeader className="px-6 pt-6">
                    <DialogTitle className="text-[#1a5276]">{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <div className="space-y-4 px-6 pb-6">
                    {/* Scanner Container */}
                    {!showManualEntry && (
                        <div className="relative aspect-square overflow-hidden rounded-lg border-2 border-dashed border-[#1a5276] bg-gray-100">
                            {/* QR Scanner Element */}
                            <div
                                ref={containerRef}
                                id="qr-reader"
                                className="absolute inset-0 h-full w-full"
                                style={{
                                    opacity: status === 'scanning' ? 1 : 0.5,
                                }}
                            />

                            {/* Status Overlay */}
                            <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/10">
                                {getStatusIcon()}
                                <p
                                    className={`text-center text-sm font-medium ${
                                        status === 'error'
                                            ? 'text-red-600'
                                            : status === 'success'
                                              ? 'text-green-600'
                                              : 'text-[#1a5276]'
                                    }`}
                                >
                                    {getStatusMessage()}
                                </p>
                                {scanResult && (
                                    <p className="max-w-[200px] truncate text-xs text-gray-600">
                                        {scanResult}
                                    </p>
                                )}
                            </div>

                            {/* Corner Markers */}
                            <div className="pointer-events-none absolute inset-4">
                                <div className="absolute left-0 top-0 h-8 w-8 border-l-4 border-t-4 border-[#f39c12]" />
                                <div className="absolute right-0 top-0 h-8 w-8 border-r-4 border-t-4 border-[#f39c12]" />
                                <div className="absolute bottom-0 left-0 h-8 w-8 border-b-4 border-l-4 border-[#f39c12]" />
                                <div className="absolute bottom-0 right-0 h-8 w-8 border-b-4 border-r-4 border-[#f39c12]" />
                            </div>
                        </div>
                    )}

                    {/* Camera Selection */}
                    {!showManualEntry && cameras.length > 1 && (
                        <div className="space-y-2">
                            <Label htmlFor="camera-select">
                                Pilih Kamera
                            </Label>
                            <Select
                                value={selectedCamera}
                                onValueChange={setSelectedCamera}
                            >
                                <SelectTrigger id="camera-select">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {cameras.map((camera) => (
                                        <SelectItem
                                            key={camera.id}
                                            value={camera.id}
                                        >
                                            {camera.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    )}

                    {/* Manual Entry Form */}
                    {showManualEntry && (
                        <form
                            onSubmit={handleManualSubmit}
                            className="space-y-4"
                        >
                            <div className="space-y-2">
                                <Label htmlFor="manual-nip">
                                    Masukkan NIP
                                </Label>
                                <Input
                                    id="manual-nip"
                                    type="text"
                                    placeholder="Contoh: 198501012010011"
                                    value={manualNip}
                                    onChange={(e) =>
                                        setManualNip(e.target.value)
                                    }
                                    maxLength={18}
                                    pattern="\d{18}"
                                    autoFocus
                                    aria-describedby="nip-help"
                                />
                                <p
                                    id="nip-help"
                                    className="text-xs text-gray-500"
                                >
                                    Masukkan 18 digit NIP tanpa spasi
                                </p>
                            </div>

                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setShowManualEntry(false);
                                        setManualNip('');
                                    }}
                                    className="flex-1"
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={
                                        !manualNip.trim() ||
                                        manualNip.length !== 18 ||
                                        isSubmitting
                                    }
                                    className="flex-1 bg-[#1a5276] hover:bg-[#154360]"
                                >
                                    {isSubmitting ? (
                                        <>
                                            <RefreshCw className="mr-2 h-4 w-4 animate-spin" />
                                            Memproses...
                                        </>
                                    ) : (
                                        'Kirim'
                                    )}
                                </Button>
                            </div>
                        </form>
                    )}

                    {/* Error Message */}
                    {error && (
                        <div
                            className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                            role="alert"
                        >
                            <AlertCircle className="mt-0.5 h-4 w-4 flex-shrink-0" />
                            <div>
                                <p className="font-medium">Terjadi Kesalahan</p>
                                <p>{errorMessage}</p>
                            </div>
                        </div>
                    )}

                    {/* Action Buttons */}
                    {!showManualEntry && (
                        <div className="flex flex-wrap gap-2">
                            {onManualEntry && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setShowManualEntry(true)}
                                    className="flex-1"
                                >
                                    <Keyboard className="mr-2 h-4 w-4" />
                                    Input Manual
                                </Button>
                            )}

                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    if (scannerRef.current) {
                                        scannerRef.current
                                            .stop()
                                            .then(() => {
                                                setStatus('idle');
                                                setTimeout(() => {
                                                    setSelectedCamera(
                                                        selectedCamera
                                                    );
                                                }, 100);
                                            })
                                            .catch(() => {});
                                    }
                                }}
                                disabled={status !== 'scanning'}
                            >
                                <RefreshCw className="mr-2 h-4 w-4" />
                                Ulang
                            </Button>

                            <Button
                                type="button"
                                variant="ghost"
                                onClick={handleClose}
                                className="ml-auto"
                            >
                                <X className="mr-2 h-4 w-4" />
                                Tutup
                            </Button>
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}
