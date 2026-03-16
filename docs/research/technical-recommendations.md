# Technical Recommendations for SIKADIS
## Sistem Informasi Kedisiplinan - Pengadilan Agama Penajam

**Tech Stack:** Laravel 12 + Inertia.js + React (TypeScript) + SQLite (Dev) / MySQL 8 (Prod)
**Date:** March 2026

---

## Table of Contents
1. [Architecture Overview](#architecture-overview)
2. [QR Code Implementation Guide](#qr-code-implementation-guide)
3. [Attendance System Data Model](#attendance-system-data-model)
4. [Export Implementation Guide](#export-implementation-guide)
5. [Queue & Job Setup](#queue--job-setup)
6. [Security Hardening Checklist](#security-hardening-checklist)
7. [Package Recommendations](#package-recommendations)
8. [Code Examples](#code-examples)

---

## Architecture Overview

### Recommended Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── Attendance/
│   │   ├── Event/
│   │   ├── Export/
│   │   └── User/
│   ├── Middleware/
│   │   ├── EnsureIsPegawai.php
│   │   ├── EnsureIsAdmin.php
│   │   └── LogAccess.php
│   └── Requests/
│       ├── Attendance/
│       ├── Auth/
│       └── Event/
├── Models/
│   ├── User.php
│   ├── Pegawai.php
│   ├── Attendance.php
│   ├── Event.php
│   ├── EventAttendance.php
│   └── ExportLog.php
├── Services/
│   ├── QRCodeService.php
│   ├── AttendanceService.php
│   ├── ExportService.php
│   └── NotificationService.php
├── Traits/
│   ├── HasActivityLog.php
│   └── HasUuid.php
└── Enums/
    ├── AttendanceStatus.php
    ├── EventType.php
    ├── UserRole.php
    └── ExportFormat.php

database/
├── migrations/
└── seeders/
    ├── UserSeeder.php
    ├── PegawaiSeeder.php
    └── EventSeeder.php

resources/
├── js/
│   ├── Components/
│   │   ├── Common/
│   │   ├── QR/
│   │   ├── Attendance/
│   │   └── Export/
│   ├── Hooks/
│   │   ├── useQRScanner.ts
│   │   ├── useAttendance.ts
│   │   └── useExport.ts
│   ├── Lib/
│   │   ├── axios.ts
│   │   └── utils.ts
│   ├── Pages/
│   │   ├── Auth/
│   │   ├── Dashboard/
│   │   ├── Attendance/
│   │   ├── Event/
│   │   └── Report/
│   ├── Types/
│   │   ├── models.ts
│   │   ├── api.ts
│   │   └── index.ts
│   └── app.tsx
├── css/
└── views/

routes/
├── web.php
└── api.php (optional - use Inertia primarily)
```

### Key Architectural Decisions

1. **Inertia.js for SPA-like experience without API complexity**
   - No separate API layer needed
   - Server-side routing with client-side navigation
   - Shared data props between backend and frontend

2. **Service Layer Pattern**
   - Business logic in Services, not Controllers
   - Reusable across different entry points
   - Easier testing and maintenance

3. **Enum Classes for Type Safety**
   - PHP 8.1+ native enums for statuses and types
   - Type-safe comparisons throughout codebase

4. **Repository Pattern (Optional)**
   - For complex queries, use Repository classes
   - Keep Models clean with relationships only

---

## QR Code Implementation Guide

### QR Code Structure & Payload

Recommended QR Code Payload Structure (JSON):

```json
{
  "v": "1.0",
  "type": "attendance",
  "loc": "PA_PNJM",
  "ts": "2026-03-16T08:00:00+08:00",
  "exp": "2026-03-16T12:00:00+08:00",
  "nonce": "a1b2c3d4e5f6"
}
```

Fields:
- `v`: Version for future compatibility
- `type`: `attendance` for regular check-in, `event` for special events
- `loc`: Location identifier (PA_PNJM = Pengadilan Agama Penajam)
- `ts`: Timestamp when QR was generated
- `exp`: Expiration timestamp (QR valid for limited time)
- `nonce`: Random string to prevent replay attacks

### Server-Side Implementation

#### 1. Install QR Code Library

```bash
composer require simplesoftwareio/simple-qrcode
# OR (recommended - better image handling)
composer require endroid/qr-code
```

#### 2. QR Code Service

```php
<?php
// app/Services/QRCodeService.php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Illuminate\Support\Str;
use Carbon\Carbon;

class QRCodeService
{
    private const QR_VERSION = '1.0';
    private const LOCATION_CODE = 'PA_PNJM';
    private const QR_VALIDITY_MINUTES = 240; // 4 hours

    /**
     * Generate QR code payload for attendance
     */
    public function generateAttendancePayload(?Carbon $expiresAt = null): array
    {
        $now = Carbon::now();
        $expiry = $expiresAt ?? $now->copy()->addMinutes(self::QR_VALIDITY_MINUTES);

        $payload = [
            'v' => self::QR_VERSION,
            'type' => 'attendance',
            'loc' => self::LOCATION_CODE,
            'ts' => $now->toIso8601String(),
            'exp' => $expiry->toIso8601String(),
            'nonce' => Str::random(12),
        ];

        return [
            'payload' => $payload,
            'string' => json_encode($payload),
            'hash' => hash('sha256', json_encode($payload)),
        ];
    }

    /**
     * Generate QR code image
     */
    public function generateQRImage(string $data, int $size = 400): string
    {
        $qrCode = new QrCode($data);
        $qrCode->setSize($size);
        $qrCode->setEncoding(new Encoding('UTF-8'));
        $qrCode->setErrorCorrectionLevel(ErrorCorrectionLevel::High);
        $qrCode->setMargin(10);

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        return $result->getString();
    }

    /**
     * Validate QR code payload
     */
    public function validatePayload(array $payload): array
    {
        $errors = [];
        $now = Carbon::now();

        // Check version
        if (($payload['v'] ?? '') !== self::QR_VERSION) {
            $errors[] = 'Invalid QR version';
        }

        // Check location
        if (($payload['loc'] ?? '') !== self::LOCATION_CODE) {
            $errors[] = 'Invalid location';
        }

        // Check expiration
        $expiry = Carbon::parse($payload['exp'] ?? '2000-01-01');
        if ($now->isAfter($expiry)) {
            $errors[] = 'QR code expired';
        }

        // Check type
        if (!in_array($payload['type'] ?? '', ['attendance', 'event'])) {
            $errors[] = 'Invalid type';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
```

### Client-Side QR Scanning Implementation

#### 1. Install QR Scanner Library

```bash
npm install @zxing/browser
# OR
npm install html5-qrcode
```

#### 2. React Hook for QR Scanning

```typescript
// resources/js/Hooks/useQRScanner.ts
import { useState, useCallback, useRef, useEffect } from 'react';

interface QRScannerOptions {
  onSuccess: (decodedText: string) => void;
  onError?: (error: Error) => void;
}

interface QRScannerState {
  isScanning: boolean;
  hasPermission: boolean | null;
  error: string | null;
}

export function useQRScanner(options: QRScannerOptions) {
  const [state, setState] = useState<QRScannerState>({
    isScanning: false,
    hasPermission: null,
    error: null,
  });

  const videoRef = useRef<HTMLVideoElement>(null);
  const streamRef = useRef<MediaStream | null>(null);

  const requestCameraPermission = useCallback(async () => {
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment' },
      });

      streamRef.current = stream;

      if (videoRef.current) {
        videoRef.current.srcObject = stream;
      }

      setState((prev) => ({ ...prev, hasPermission: true }));
      return true;
    } catch (err) {
      setState((prev) => ({
        ...prev,
        hasPermission: false,
        error: 'Camera permission denied or not available',
      }));
      return false;
    }
  }, []);

  const startScanning = useCallback(async () => {
    if (!state.hasPermission) {
      const granted = await requestCameraPermission();
      if (!granted) return;
    }

    setState((prev) => ({ ...prev, isScanning: true }));

    // Dynamically import ZXing for QR scanning
    const { BrowserQRCodeReader } = await import('@zxing/browser');
    const codeReader = new BrowserQRCodeReader();

    if (videoRef.current) {
      codeReader.decodeFromVideoElement(
        videoRef.current,
        (result, error) => {
          if (result) {
            options.onSuccess(result.getText());
          }
          if (error && options.onError) {
            options.onError(error);
          }
        }
      );
    }
  }, [state.hasPermission, requestCameraPermission, options]);

  const stopScanning = useCallback(() => {
    setState((prev) => ({ ...prev, isScanning: false }));

    if (streamRef.current) {
      streamRef.current.getTracks().forEach((track) => track.stop());
      streamRef.current = null;
    }
  }, []);

  useEffect(() => {
    return () => {
      stopScanning();
    };
  }, [stopScanning]);

  return {
    videoRef,
    ...state,
    startScanning,
    stopScanning,
    requestCameraPermission,
  };
}
```

---

## Attendance System Data Model

### Entity Relationship Diagram

```
+---------------+       +------------------+       +------------------+
|     users     |       |    pegawai       |       |  attendance      |
+---------------+       +------------------+       +------------------+
| id            |<----->| id               |<----->| id               |
| email         |       | user_id          |       | pegawai_id       |
| password      |       | nip              |       | type             |
| role          |       | nama_lengkap     |       | check_in_at      |
| is_active     |       | jabatan          |       | check_out_at     |
| created_at    |       | unit_kerja       |       | location         |
| updated_at    |       | created_at       |       | qr_payload       |
+---------------+       +------------------+       | status           |
                                                   | metadata         |
                                                   | created_at       |
                                                   +------------------+
                                                              |
+---------------+       +------------------+                    |
|    events     |<----->| event_attendance |<-------------------+
+---------------+       +------------------+
| id            |       | id               |
| title         |       | event_id         |
| description   |       | pegawai_id       |
| type          |       | attendance_id    |
| start_at      |       | status           |
| end_at        |       | registered_at    |
| qr_code_data  |       | verified_by      |
| created_by    |       | notes            |
| created_at    |       | created_at       |
+---------------+       +------------------+
```

### Database Migrations

```php
<?php
// database/migrations/2026_03_16_000001_create_pegawai_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('nip', 20)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('jabatan', 50);
            $table->string('unit_kerja', 50);
            $table->string('no_hp', 15)->nullable();
            $table->text('alamat')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['unit_kerja', 'jabatan']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
```

```php
<?php
// database/migrations/2026_03_16_000002_create_attendances_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->enum('type', ['check_in', 'check_out', 'event'])->default('check_in');
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('location', 100)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('qr_payload')->nullable();
            $table->string('device_info', 255)->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->enum('status', ['on_time', 'late', 'early_leave', 'absent', 'on_leave'])->default('on_time');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['pegawai_id', 'check_in_at']);
            $table->index(['type', 'status']);
            $table->index(['check_in_at', 'check_out_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
```

```php
<?php
// database/migrations/2026_03_16_000003_create_events_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->enum('type', [
                'apel_pagi',
                'apel_sore',
                'briefing',
                'rapat',
                'training',
                'lainnya'
            ]);
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->string('location', 100)->nullable();
            $table->text('qr_code_data')->nullable();
            $table->timestamp('qr_expires_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->boolean('is_active')->default(true);
            $table->boolean('requires_attendance')->default(true);
            $table->timestamps();

            $table->index(['type', 'start_at']);
            $table->index(['is_active', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
```

```php
<?php
// database/migrations/2026_03_16_000004_create_event_attendances_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->foreignId('attendance_id')->nullable()->constrained('attendances');
            $table->enum('status', ['registered', 'attended', 'absent', 'excused', 'late'])->default('registered');
            $table->timestamp('registered_at');
            $table->timestamp('attended_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->string('verification_method', 20)->nullable(); // qr, manual, rfid
            $table->timestamps();

            $table->unique(['event_id', 'pegawai_id']);
            $table->index(['event_id', 'status']);
            $table->index(['pegawai_id', 'registered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attendances');
    }
};
```

### PHP Enums

```php
<?php
// app/Enums/AttendanceStatus.php

namespace App\Enums;

enum AttendanceStatus: string
{
    case ON_TIME = 'on_time';
    case LATE = 'late';
    case EARLY_LEAVE = 'early_leave';
    case ABSENT = 'absent';
    case ON_LEAVE = 'on_leave';

    public function label(): string
    {
        return match($this) {
            self::ON_TIME => 'Tepat Waktu',
            self::LATE => 'Terlambat',
            self::EARLY_LEAVE => 'Pulang Cepat',
            self::ABSENT => 'Tidak Hadir',
            self::ON_LEAVE => 'Izin/Cuti',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::ON_TIME => 'green',
            self::LATE => 'yellow',
            self::EARLY_LEAVE => 'orange',
            self::ABSENT => 'red',
            self::ON_LEAVE => 'blue',
        };
    }
}
```

```php
<?php
// app/Enums/EventType.php

namespace App\Enums;

enum EventType: string
{
    case APEL_PAGI = 'apel_pagi';
    case APEL_SORE = 'apel_sore';
    case BRIEFING = 'briefing';
    case RAPAT = 'rapat';
    case TRAINING = 'training';
    case LAINNYA = 'lainnya';

    public function label(): string
    {
        return match($this) {
            self::APEL_PAGI => 'Apel Pagi',
            self::APEL_SORE => 'Apel Sore',
            self::BRIEFING => 'Briefing',
            self::RAPAT => 'Rapat',
            self::TRAINING => 'Training',
            self::LAINNYA => 'Lainnya',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::APEL_PAGI, self::APEL_SORE => 'users',
            self::BRIEFING => 'presentation',
            self::RAPAT => 'handshake',
            self::TRAINING => 'graduation-cap',
            self::LAINNYA => 'calendar',
        };
    }
}
```

---

## Export Implementation Guide

### PDF Generation

#### Package: `barryvdh/laravel-dompdf`

```bash
composer require barryvdh/laravel-dompdf
```

Configuration:
```php
// config/dompdf.php (publish with: php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider")

return [
    'show_warnings' => false,
    'orientation' => 'portrait',
    'defines' => [
        'font_dir' => storage_path('fonts/'),
        'font_cache' => storage_path('fonts/'),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => realpath(base_path()),
        'enable_font_subsetting' => true,
        'pdf_backend' => 'CPDF',
        'default_media_type' => 'screen',
        'default_paper_size' => 'a4',
        'default_font' => 'serif',
        'dpi' => 96,
        'enable_php' => false,
        'enable_javascript' => true,
        'enable_remote' => true,
        'font_height_ratio' => 1.1,
        'enable_html5_parser' => true,
    ],
];
```

PDF Export Service:
```php
<?php
// app/Services/ExportService.php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ExportService
{
    /**
     * Generate attendance report PDF
     */
    public function generateAttendancePDF(
        Collection $attendances,
        Carbon $startDate,
        Carbon $endDate,
        ?string $unitKerja = null
    ): string {
        $filename = 'laporan-kehadiran-' . $startDate->format('Y-m-d') . '.pdf';
        $filepath = storage_path('app/exports/' . $filename);

        // Ensure directory exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        $pdf = PDF::loadView('exports.attendance-pdf', [
            'attendances' => $attendances,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'unitKerja' => $unitKerja,
            'generatedAt' => Carbon::now(),
        ]);

        $pdf->setPaper('a4', 'landscape');
        $pdf->save($filepath);

        return $filepath;
    }

    /**
     * Generate event attendance PDF
     */
    public function generateEventPDF($event): string
    {
        $filename = 'daftar-hadir-' . $event->id . '.pdf';
        $filepath = storage_path('app/exports/' . $filename);

        $pdf = PDF::loadView('exports.event-pdf', [
            'event' => $event,
            'attendances' => $event->attendances()->with('pegawai')->get(),
            'generatedAt' => Carbon::now(),
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->save($filepath);

        return $filepath;
    }

    /**
     * Generate Excel export
     */
    public function generateExcel(Collection $data, string $filename): string
    {
        $filepath = storage_path('app/exports/' . $filename);

        Excel::store(new class($data) implements \Maatwebsite\Excel\Concerns\FromCollection {
            private $data;

            public function __construct($data)
            {
                $this->data = $data;
            }

            public function collection()
            {
                return $this->data;
            }
        }, 'exports/' . $filename);

        return $filepath;
    }
}
```

### Excel/Word Export

#### Package: `phpoffice/phpspreadsheet` or `maatwebsite/excel`

```bash
composer require maatwebsite/excel
```

Excel Export Class:
```php
<?php
// app/Exports/AttendanceExport.php

namespace App\Exports;

use App\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceExport implements FromQuery, WithHeadings, WithMapping, WithStyles
{
    private $startDate;
    private $endDate;
    private $unitKerja;

    public function __construct($startDate, $endDate, $unitKerja = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->unitKerja = $unitKerja;
    }

    public function query()
    {
        $query = Attendance::query()
            ->with(['pegawai'])
            ->whereBetween('check_in_at', [$this->startDate, $this->endDate]);

        if ($this->unitKerja) {
            $query->whereHas('pegawai', function ($q) {
                $q->where('unit_kerja', $this->unitKerja);
            });
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'NIP',
            'Nama Lengkap',
            'Jabatan',
            'Unit Kerja',
            'Check In',
            'Check Out',
            'Status',
            'Lokasi',
            'Keterangan',
        ];
    }

    public function map($attendance): array
    {
        return [
            $attendance->check_in_at?->format('Y-m-d'),
            $attendance->pegawai->nip,
            $attendance->pegawai->nama_lengkap,
            $attendance->pegawai->jabatan,
            $attendance->pegawai->unit_kerja,
            $attendance->check_in_at?->format('H:i:s'),
            $attendance->check_out_at?->format('H:i:s'),
            $attendance->status->label(),
            $attendance->location,
            $attendance->notes,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
```

---

## Queue & Job Setup

### Configuration

```bash
# Update .env for database queue driver
QUEUE_CONNECTION=database
```

### Database Migration for Jobs

```bash
php artisan queue:table
php artisan migrate
```

### Job Classes

```php
<?php
// app/Jobs/ProcessAttendanceExport.php

namespace App\Jobs;

use App\Services\ExportService;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ExportCompletedNotification;

class ProcessAttendanceExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes
    public $tries = 3;

    public function __construct(
        private array $filters,
        private User $user
    ) {}

    public function handle(ExportService $exportService): void
    {
        try {
            $filepath = $exportService->generateAttendancePDF(
                collect(), // Query actual data here
                $this->filters['start_date'],
                $this->filters['end_date'],
                $this->filters['unit_kerja'] ?? null
            );

            // Notify user of completion
            $this->user->notify(new ExportCompletedNotification(
                'Laporan Kehadiran',
                $filepath
            ));

        } catch (\Exception $e) {
            \Log::error('Export failed: ' . $e->getMessage());
            
            $this->user->notify(new ExportCompletedNotification(
                'Laporan Kehadiran',
                null,
                $e->getMessage()
            ));
            
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('Export job failed permanently: ' . $exception->getMessage());
    }
}
```

```php
<?php
// app/Jobs/SendAttendanceNotification.php

namespace App\Jobs;

use App\Models\Pegawai;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAttendanceNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private Pegawai $pegawai,
        private string $type, // check_in, check_out, late
        private array $data
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        match($this->type) {
            'check_in' => $notificationService->notifyCheckIn($this->pegawai, $this->data),
            'check_out' => $notificationService->notifyCheckOut($this->pegawai, $this->data),
            'late' => $notificationService->notifyLate($this->pegawai, $this->data),
            default => null,
        };
    }
}
```

### Queue Worker Setup

```bash
# Development
php artisan queue:work --sleep=3 --tries=3

# Production (using Supervisor)
```

Supervisor configuration (`/etc/supervisor/conf.d/sikadis-worker.conf`):

```ini
[program:sikadis-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sikadis/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/sikadis
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/sikadis/storage/logs/worker.log
stopwaitsecs=3600
```

---

## Security Hardening Checklist

### 1. Authentication Best Practices

```php
<?php
// app/Http/Controllers/Auth/LoginController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LoginController extends Controller
{
    // Maximum login attempts
    private const MAX_ATTEMPTS = 5;
    
    // Decay minutes
    private const DECAY_MINUTES = 15;

    public function create()
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request)
    {
        // Rate limiting by IP + email
        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            
            return back()->withErrors([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        // Attempt authentication
        if (!Auth::attempt($request->validated(), $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_MINUTES * 60);

            return back()->withErrors([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        // Log successful login
        activity()
            ->causedBy(Auth::user())
            ->log('login');

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    public function destroy(Request $request)
    {
        // Log logout
        activity()
            ->causedBy(Auth::user())
            ->log('logout');

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
```

### 2. CSRF Protection

CSRF is automatically handled by Laravel and Inertia.js. Key points:

```php
<?php
// config/sanctum.php - Ensure CSRF cookie is properly configured

return [
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        env('APP_URL') ? ','.parse_url(env('APP_URL'), PHP_URL_HOST) : '',
        env('FRONTEND_URL') ? ','.parse_url(env('FRONTEND_URL'), PHP_URL_HOST) : ''
    ))),
    // ...
];
```

```typescript
// resources/js/Lib/axios.ts
import axios from 'axios';

const instance = axios.create({
  baseURL: '/',
  headers: {
    'X-Requested-With': 'XMLHttpRequest',
  },
  withCredentials: true, // Important for CSRF cookie
});

export default instance;
```

### 3. SQL Injection Prevention

Always use Eloquent or Query Builder with parameter binding:

```php
<?php

// BAD - SQL Injection vulnerability
$users = DB::select("SELECT * FROM pegawai WHERE nip = '$nip'");

// GOOD - Parameter binding
$users = DB::select('SELECT * FROM pegawai WHERE nip = ?', [$nip]);

// BETTER - Eloquent
$pegawai = Pegawai::where('nip', $nip)->first();

// Using query scopes for common filters
class Pegawai extends Model
{
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByUnitKerja($query, string $unitKerja)
    {
        return $query->where('unit_kerja', $unitKerja);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama_lengkap', 'LIKE', "%{$search}%")
              ->orWhere('nip', 'LIKE', "%{$search}%");
        });
    }
}

// Usage
$pegawai = Pegawai::active()
    ->byUnitKerja($request->unit_kerja)
    ->search($request->search)
    ->paginate(20);
```

### 4. XSS Prevention

Laravel's Blade and Inertia.js automatically escape output:

```php
<?php
// In Laravel Blade
// BAD
{{ $userInput }}

// GOOD - Blade automatically escapes
{{ $userInput }}

// Raw output - ONLY use with trusted content
{!! $trustedHtml !!}
```

```typescript
// In React/Inertia - JSX automatically escapes
// BAD
<div dangerouslySetInnerHTML={{ __html: userInput }} />

// GOOD
<div>{userInput}</div>
```

### 5. File Upload Security

```php
<?php
// app/Http/Controllers/User/ProfileController.php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdatePhotoRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function updatePhoto(UpdatePhotoRequest $request)
    {
        $pegawai = $request->user()->pegawai;

        // Delete old photo if exists
        if ($pegawai->foto) {
            Storage::disk('private')->delete($pegawai->foto);
        }

        // Validate file type and size in FormRequest
        $file = $request->file('photo');

        // Generate safe filename
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Store in private disk (not public)
        $path = $file->storeAs('photos', $filename, 'private');

        // Update pegawai record
        $pegawai->update(['foto' => $path]);

        return redirect()->back()->with('success', 'Foto profil berhasil diperbarui');
    }
}
```

```php
<?php
// app/Http/Requests/User/UpdatePhotoRequest.php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UpdatePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                File::types(['jpg', 'jpeg', 'png'])
                    ->max(2 * 1024), // 2MB max
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'File foto wajib diunggah',
            'photo.file' => 'File harus berupa gambar',
            'photo.mimes' => 'Format foto harus JPG atau PNG',
            'photo.max' => 'Ukuran foto maksimal 2MB',
        ];
    }
}
```

### 6. Security Headers Middleware

```php
<?php
// app/Http/Middleware/SecurityHeaders.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');
        
        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        
        // XSS Protection
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        
        // Referrer Policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        
        // Content Security Policy (adjust as needed)
        $response->headers->set('Content-Security-Policy', 
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'; " .
            "style-src 'self' 'unsafe-inline'; " .
            "img-src 'self' data: blob:; " .
            "font-src 'self'; " .
            "connect-src 'self';"
        );

        return $response;
    }
}
```

Register in `app/Http/Kernel.php`:
```php
protected $middleware = [
    // ...
    \App\Http\Middleware\SecurityHeaders::class,
];
```

---

## Package Recommendations

### Required Packages

| Package | Version | Purpose |
|---------|---------|---------|
| `laravel/framework` | ^12.0 | Core framework |
| `inertiajs/inertia-laravel` | ^2.0 | Server-side Inertia adapter |
| `tightenco/ziggy` | ^2.0 | Named routes in JavaScript |
| `endroid/qr-code` | ^6.0 | QR code generation |
| `barryvdh/laravel-dompdf` | ^3.0 | PDF generation |
| `maatwebsite/excel` | ^3.1 | Excel/CSV export |
| `spatie/laravel-permission` | ^6.0 | Role-based permissions |
| `spatie/laravel-activitylog` | ^4.0 | Activity logging |
| `laravel/sanctum` | ^4.0 | API authentication (optional) |

### Development Packages

| Package | Version | Purpose |
|---------|---------|---------|
| `laravel/pint` | ^1.0 | Code formatting |
| `laravel/sail` | ^1.0 | Docker development |
| `spatie/laravel-ignition` | ^2.0 | Error page |
| `mockery/mockery` | ^1.0 | Mocking |
| `phpunit/phpunit` | ^11.0 | Testing |

### Frontend Packages

| Package | Version | Purpose |
|---------|---------|---------|
| `@inertiajs/react` | ^2.0 | Inertia React adapter |
| `@zxing/browser` | ^0.1.5 | QR code scanning |
| `axios` | ^1.7 | HTTP client |
| `react` | ^18.0 | UI library |
| `react-dom` | ^18.0 | DOM renderer |
| `typescript` | ^5.0 | Type checking |
| `lucide-react` | ^0.4 | Icons |
| `tailwindcss` | ^3.4 | Styling |
| `@headlessui/react` | ^2.0 | UI components |

---

## Code Examples

### Inertia Page Component (React + TypeScript)

```typescript
// resources/js/Pages/Attendance/Index.tsx
import { Head, usePage, router } from '@inertiajs/react';
import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import QRScanner from '@/Components/QR/QRScanner';
import { PageProps, Attendance, PaginatedData } from '@/Types';
import { toast } from 'sonner';

interface AttendancePageProps extends PageProps {
    attendances: PaginatedData<Attendance>;
    filters: {
        search?: string;
        date_from?: string;
        date_to?: string;
        status?: string;
    };
    stats: {
        total_hadir: number;
        total_terlambat: number;
        total_izin: number;
        total_alpha: number;
    };
}

export default function AttendanceIndex() {
    const { attendances, filters, stats, auth } = usePage<AttendancePageProps>().props;
    
    const [showScanner, setShowScanner] = useState(false);
    const [isProcessing, setIsProcessing] = useState(false);

    const handleQRScan = async (decodedText: string) => {
        if (isProcessing) return;
        
        setIsProcessing(true);
        
        try {
            const response = await router.post('/attendance/scan', {
                qr_data: decodedText,
                location: 'PA_PNJM_MAIN',
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Absensi berhasil dicatat');
                    setShowScanner(false);
                },
                onError: (errors) => {
                    toast.error(errors.qr_data || 'Gagal memproses QR code');
                },
            });
        } finally {
            setIsProcessing(false);
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={{
                title: 'Manajemen Kehadiran',
                subtitle: 'Pengelolaan data kehadiran pegawai'
            }}
        >
            <Head title="Kehadiran" />

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <StatCard
                    title="Total Hadir"
                    value={stats.total_hadir}
                    icon="Users"
                    color="green"
                />
                <StatCard
                    title="Terlambat"
                    value={stats.total_terlambat}
                    icon="Clock"
                    color="yellow"
                />
                <StatCard
                    title="Izin/Cuti"
                    value={stats.total_izin}
                    icon="FileText"
                    color="blue"
                />
                <StatCard
                    title="Alpha"
                    value={stats.total_alpha}
                    icon="XCircle"
                    color="red"
                />
            </div>

            {/* Actions */}
            <div className="bg-white rounded-lg shadow p-4 mb-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => setShowScanner(true)}
                            className="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition"
                        >
                            <QrCodeIcon className="w-5 h-5 mr-2" />
                            Scan QR
                        </button>
                        
                        <button
                            onClick={() => router.get('/attendance/create')}
                            className="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition"
                        >
                            <PlusIcon className="w-5 h-5 mr-2" />
                            Manual Entry
                        </button>
                    </div>

                    <div className="flex items-center gap-2">
                        <ExportDropdown />
                    </div>
                </div>
            </div>

            {/* QR Scanner Modal */}
            {showScanner && (
                <QRScanner
                    onScan={handleQRScan}
                    onClose={() => setShowScanner(false)}
                    isProcessing={isProcessing}
                />
            )}

            {/* Attendance Table */}
            <AttendanceTable
                attendances={attendances}
                filters={filters}
                onFilterChange={(newFilters) => {
                    router.get('/attendance', newFilters, {
                        preserveState: true,
                        preserveScroll: true,
                    });
                }}
            />
        </AuthenticatedLayout>
    );
}
```

### Form Request Validation

```php
<?php
// app/Http/Requests/Attendance/StoreAttendanceRequest.php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Check if user can create attendance
        return $this->user()->can('create', Attendance::class);
    }

    public function rules(): array
    {
        return [
            'pegawai_id' => [
                'required',
                'integer',
                Rule::exists('pegawai', 'id')->where('is_active', true),
            ],
            'type' => [
                'required',
                'string',
                Rule::in(['check_in', 'check_out', 'event']),
            ],
            'check_in_at' => [
                'required_if:type,check_in,event',
                'nullable',
                'date',
                'before_or_equal:now',
            ],
            'check_out_at' => [
                'nullable',
                'date',
                'after:check_in_at',
            ],
            'status' => [
                'required',
                'string',
                Rule::enum(AttendanceStatus::class),
            ],
            'location' => [
                'nullable',
                'string',
                'max:100',
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'pegawai_id.required' => 'Pegawai wajib dipilih',
            'pegawai_id.exists' => 'Pegawai tidak ditemukan atau tidak aktif',
            'check_in_at.required_if' => 'Waktu check in wajib diisi',
            'check_in_at.before_or_equal' => 'Waktu check in tidak boleh di masa depan',
            'check_out_at.after' => 'Waktu check out harus setelah check in',
            'latitude.between' => 'Latitude tidak valid',
            'longitude.between' => 'Longitude tidak valid',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Clean up input data
        $this->merge([
            'notes' => $this->input('notes') ? strip_tags($this->input('notes')) : null,
        ]);
    }
}
```

---

## Summary

This technical recommendations document provides a comprehensive guide for building SIKADIS with:

1. **Modern Architecture**: Laravel 12 + Inertia.js + React TypeScript
2. **QR Code System**: Secure payload with expiration and validation
3. **Flexible Attendance**: Daily + Event-based attendance tracking
4. **Export Capabilities**: PDF and Excel export for reporting
5. **Queue System**: Background job processing for exports and notifications
6. **Security**: Authentication, CSRF, SQL injection prevention, XSS protection

### Next Steps for Implementation

1. Set up Laravel 12 project with Inertia.js
2. Run migrations for users, pegawai, attendances, events
3. Implement QR Code service and scanner component
4. Build attendance management pages
5. Add export functionality with queue processing
6. Implement comprehensive security measures
7. Test thoroughly and deploy

---

*Document Version: 1.0*
*Last Updated: March 16, 2026*
