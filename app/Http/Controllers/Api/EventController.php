<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Services\EventService;
use App\Services\QRCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Event Controller for SIKADIS API
 *
 * Handles event management operations:
 * - CRUD operations for events
 * - Event lifecycle (publish, start, complete, cancel)
 * - Event attendance via QR code
 *
 * SPBE Compliance: Perpres 95/2018
 * Classification: TERBATAS - Event management data
 */
class EventController extends Controller
{
    protected EventService $eventService;
    protected QRCodeService $qrCodeService;

    public function __construct(
        EventService $eventService,
        QRCodeService $qrCodeService
    ) {
        $this->eventService = $eventService;
        $this->qrCodeService = $qrCodeService;
    }

    /**
     * List events for user's unit kerja.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'data' => [],
            ]);
        }

        $query = Event::where('unit_kerja_id', $pegawai->unit_kerja_id)
            ->with(['creator']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter upcoming events
        if ($request->input('filter') === 'upcoming') {
            $query->where('tanggal_mulai', '>', today());
        }

        // Filter today's events
        if ($request->input('filter') === 'today') {
            $query->where('tanggal_mulai', today());
        }

        $events = $query->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->paginate($request->input('per_page', 15));

        return response()->json($events);
    }

    /**
     * Show event details.
     */
    public function show(Request $request, Event $event): JsonResponse
    {
        $event->load(['creator', 'unitKerja']);

        $data = [
            'id' => $event->id,
            'kode_event' => $event->kode_event,
            'nama_event' => $event->nama_event,
            'deskripsi' => $event->deskripsi,
            'tipe_event' => $event->tipe_event,
            'status' => $event->status,
            'tanggal_mulai' => $event->tanggal_mulai->format('Y-m-d'),
            'tanggal_selesai' => $event->tanggal_selesai?->format('Y-m-d'),
            'waktu_mulai' => $event->waktu_mulai,
            'waktu_selesai' => $event->waktu_selesai,
            'lokasi' => $event->lokasi,
            'qr_code_enabled' => $event->qr_code_enabled,
            'created_by' => $event->creator?->name,
            'unit_kerja' => $event->unitKerja?->nama_unit_kerja,
        ];

        // Include stats for completed events
        if ($event->status === 'completed') {
            $data['stats'] = $this->eventService->getEventStats($event);
        }

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * Create a new event.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_event' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tipe_event' => ['required', 'in:apel_senin,apel_jumat,briefing,rapat,dinas_luar,pelatihan,workshop,seminar,lainnya'],
            'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'waktu_mulai' => ['required', 'date_format:H:i:s'],
            'waktu_selesai' => ['nullable', 'date_format:H:i:s', 'after:waktu_mulai'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'expected_participants' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        try {
            $event = $this->eventService->createEvent(array_merge($validated, [
                'created_by' => $user->id,
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil dibuat',
                'data' => $event,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update an event.
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        // Only allow updates for draft events
        if ($event->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya event dengan status draft yang dapat diubah.',
            ], 400);
        }

        $validated = $request->validate([
            'nama_event' => ['sometimes', 'required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'tipe_event' => ['sometimes', 'required', 'in:apel_senin,apel_jumat,briefing,rapat,dinas_luar,pelatihan,workshop,seminar,lainnya'],
            'unit_kerja_id' => ['sometimes', 'required', 'exists:unit_kerja,id'],
            'tanggal_mulai' => ['sometimes', 'required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'waktu_mulai' => ['sometimes', 'required', 'date_format:H:i:s'],
            'waktu_selesai' => ['nullable', 'date_format:H:i:s', 'after:waktu_mulai'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'expected_participants' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $event = $this->eventService->updateEvent($event, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil diperbarui',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Publish a draft event.
     */
    public function publish(Request $request, Event $event): JsonResponse
    {
        try {
            $event = $this->eventService->publishEvent($event);

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil dipublish',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Start a published event.
     */
    public function start(Request $request, Event $event): JsonResponse
    {
        try {
            $event = $this->eventService->startEvent($event);

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil dimulai',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Complete an ongoing event.
     */
    public function complete(Request $request, Event $event): JsonResponse
    {
        try {
            $event = $this->eventService->completeEvent($event);

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil diselesaikan',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cancel an event.
     */
    public function cancel(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $event = $this->eventService->cancelEvent($event, $validated['reason']);

            return response()->json([
                'success' => true,
                'message' => 'Event berhasil dibatalkan',
                'data' => $event,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Record event attendance via QR code.
     */
    public function attend(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'method' => ['required', 'in:qr_code,manual,mobile'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $user = $request->user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Data pegawai tidak ditemukan.',
            ], 400);
        }

        // Validate QR token
        if (!$this->qrCodeService->validateToken($event, $validated['token'])) {
            return response()->json([
                'success' => false,
                'message' => 'QR code tidak valid atau sudah kedaluwarsa.',
            ], 400);
        }

        try {
            $attendance = $this->eventService->recordAttendance($event, [
                'pegawai_id' => $pegawai->id,
                'user_id' => $user->id,
                'kehadiran' => 'hadir',
                'check_in_at' => now(),
                'check_in_method' => $validated['method'],
                'check_in_latitude' => $validated['latitude'] ?? null,
                'check_in_longitude' => $validated['longitude'] ?? null,
                'check_in_qr_token' => $validated['token'],
                'check_in_ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Kehadiran berhasil dicatat',
                'data' => $attendance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get event attendance list.
     */
    public function attendance(Request $request, Event $event): JsonResponse
    {
        $attendances = EventAttendance::where('event_id', $event->id)
            ->with(['pegawai', 'user'])
            ->orderBy('check_in_at')
            ->paginate($request->input('per_page', 50));

        return response()->json($attendances);
    }

    /**
     * Get event statistics.
     */
    public function stats(Event $event): JsonResponse
    {
        $stats = $this->eventService->getEventStats($event);

        return response()->json([
            'data' => $stats,
        ]);
    }
}
