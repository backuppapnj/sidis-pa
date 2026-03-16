<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAttendance;
use Illuminate\Support\Str;

/**
 * Event Service for SIKADIS
 *
 * Handles event management operations:
 * - Event lifecycle (create, publish, start, complete, cancel)
 * - Event attendance tracking
 * - QR code integration for events
 * - Event statistics and reporting
 *
 * SPBE Compliance: Perpres 95/2018
 * Classification: TERBATAS - Event management data
 */
class EventService
{
    /**
     * Create a new event.
     *
     * @param array $data
     * @return Event
     */
    public function createEvent(array $data): Event
    {
        // Generate unique event code
        $data['kode_event'] = $data['kode_event'] ?? $this->generateEventCode();
        $data['status'] = $data['status'] ?? 'draft';
        $data['qr_code_enabled'] = $data['qr_code_enabled'] ?? true;
        $data['qr_code_type'] = $data['qr_code_type'] ?? 'rotating';
        $data['qr_code_refresh_interval'] = $data['qr_code_refresh_interval'] ?? 30;

        return Event::create($data);
    }

    /**
     * Publish a draft event.
     *
     * @param Event $event
     * @return Event
     * @throws \Exception
     */
    public function publishEvent(Event $event): Event
    {
        if ($event->status !== 'draft') {
            throw new \Exception('Hanya event dengan status draft yang dapat dipublish.');
        }

        $event->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return $event->fresh();
    }

    /**
     * Start a published event.
     *
     * @param Event $event
     * @return Event
     * @throws \Exception
     */
    public function startEvent(Event $event): Event
    {
        if ($event->status !== 'published') {
            throw new \Exception('Hanya event dengan status published yang dapat dimulai.');
        }

        $event->update([
            'status' => 'ongoing',
            'started_at' => now(),
        ]);

        return $event->fresh();
    }

    /**
     * Complete an ongoing event.
     *
     * @param Event $event
     * @return Event
     * @throws \Exception
     */
    public function completeEvent(Event $event): Event
    {
        if ($event->status !== 'ongoing') {
            throw new \Exception('Hanya event dengan status ongoing yang dapat diselesaikan.');
        }

        $event->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return $event->fresh();
    }

    /**
     * Cancel an event.
     *
     * @param Event $event
     * @param string|null $reason
     * @return Event
     * @throws \Exception
     */
    public function cancelEvent(Event $event, ?string $reason = null): Event
    {
        if (!in_array($event->status, ['draft', 'published', 'ongoing'])) {
            throw new \Exception('Event tidak dapat dibatalkan.');
        }

        $event->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);

        return $event->fresh();
    }

    /**
     * Get upcoming events for a unit kerja.
     *
     * @param int $unitKerjaId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUpcomingEvents(int $unitKerjaId)
    {
        return Event::where('unit_kerja_id', $unitKerjaId)
            ->where('status', 'published')
            ->where('tanggal_mulai', '>', today())
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->get();
    }

    /**
     * Get today's events for a unit kerja.
     *
     * @param int $unitKerjaId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTodayEvents(int $unitKerjaId)
    {
        return Event::where('unit_kerja_id', $unitKerjaId)
            ->where('status', 'published')
            ->where('tanggal_mulai', today())
            ->orderBy('waktu_mulai')
            ->get();
    }

    /**
     * Record attendance for an event.
     *
     * @param Event $event
     * @param array $data
     * @return EventAttendance
     * @throws \Exception
     */
    public function recordAttendance(Event $event, array $data): EventAttendance
    {
        // Check for duplicate attendance
        $existing = EventAttendance::where('event_id', $event->id)
            ->where('pegawai_id', $data['pegawai_id'])
            ->first();

        if ($existing) {
            throw new \Exception('Pegawai sudah tercatat hadir di event ini.');
        }

        $data['event_id'] = $event->id;
        $data['created_by'] = $data['created_by'] ?? 'system';

        return EventAttendance::create($data);
    }

    /**
     * Get attendance statistics for an event.
     *
     * @param Event $event
     * @return array
     */
    public function getEventStats(Event $event): array
    {
        $attendances = EventAttendance::where('event_id', $event->id)->get();

        $presentCount = $attendances->where('kehadiran', 'hadir')->count();
        $lateCount = $attendances->where('kehadiran', 'terlambat')->count();
        $absentCount = $attendances->where('kehadiran', 'alfa')->count();
        $excusedCount = $attendances->where('kehadiran', 'izin')->count();
        $sickCount = $attendances->where('kehadiran', 'sakit')->count();

        $totalAttendees = $attendances->count();
        $expectedParticipants = $event->expected_participants ?? $totalAttendees;

        // Calculate attendance rate (present + late) / expected
        $attendanceRate = $expectedParticipants > 0
            ? round((($presentCount + $lateCount) / $expectedParticipants) * 100, 2)
            : 0;

        return [
            'total_attendees' => $totalAttendees,
            'expected_participants' => $expectedParticipants,
            'present_count' => $presentCount,
            'late_count' => $lateCount,
            'absent_count' => $absentCount,
            'excused_count' => $excusedCount,
            'sick_count' => $sickCount,
            'attendance_rate' => $attendanceRate,
        ];
    }

    /**
     * Generate a unique event code.
     *
     * @return string
     */
    protected function generateEventCode(): string
    {
        $prefix = 'EVT';
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(4));

        $code = "{$prefix}-{$date}-{$random}";

        // Ensure uniqueness
        while (Event::where('kode_event', $code)->exists()) {
            $random = strtoupper(Str::random(4));
            $code = "{$prefix}-{$date}-{$random}";
        }

        return $code;
    }

    /**
     * Get events by status.
     *
     * @param int $unitKerjaId
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEventsByStatus(int $unitKerjaId, string $status)
    {
        return Event::where('unit_kerja_id', $unitKerjaId)
            ->where('status', $status)
            ->orderBy('tanggal_mulai', 'desc')
            ->get();
    }

    /**
     * Get event attendance list.
     *
     * @param Event $event
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEventAttendance(Event $event)
    {
        return EventAttendance::where('event_id', $event->id)
            ->with(['pegawai', 'user'])
            ->orderBy('check_in_at')
            ->get();
    }

    /**
     * Update event details.
     *
     * @param Event $event
     * @param array $data
     * @return Event
     * @throws \Exception
     */
    public function updateEvent(Event $event, array $data): Event
    {
        // Only allow updates for draft events
        if ($event->status !== 'draft') {
            throw new \Exception('Hanya event dengan status draft yang dapat diubah.');
        }

        $event->update($data);

        return $event->fresh();
    }
}
