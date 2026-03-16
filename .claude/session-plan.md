# Session Plan: SIKADIS MVP Implementation

**Created:** 2026-03-17
**Intent Contract:** See `.claude/session-intent.md`
**Approach:** Test-Driven Development (TDD)

---

## 📊 Phase Weights

```
DISCOVER ██████ 10%  (Architecture verified, requirements clear)
DEFINE   ██████ 10%  (Scope locked from gap analysis)
DEVELOP  ████████████████████████ 55%  (Main implementation)
DELIVER  ██████████████ 25%  (Testing, validation, docs)
```

---

## 🎯 What You'll End Up With

**Full MVP SIKADIS dengan fitur:**
1. ✅ Absensi Harian (QR Code check-in/out)
2. ✅ Absensi Kegiatan (Events management)
3. ✅ Laporan & Export (PDF/Excel)
4. ✅ Dashboard real-time
5. ✅ SPBE Compliant audit trail
6. ✅ Test coverage >80%

---

## 🏗️ Implementation Plan

### PHASE 1: Core Models (TDD) — 1-2 days

#### 1.1 Attendance Module
```
[ ] Models to Create:
    ├── Attendance.php
    └── Relationships to Pegawai, User, UnitKerja

[ ] Tests First (TDD):
    ├── Unit/Models/AttendanceTest.php
    │   ├── it_can_create_attendance_record
    │   ├── it_can_calculate_work_duration
    │   ├── it_can_determine_status_kehadiran
    │   └── it_belongs_to_pegawai_and_user
    └── Feature/Attendance/AttendanceModelTest.php

[ ] Implementation:
    ├── Create Attendance model with fillable
    ├── Add relationships
    ├── Add accessors (work_duration, is_late, etc.)
    └── Add scopes (today, thisMonth, byStatus)
```

#### 1.2 Event Module
```
[ ] Models to Create:
    ├── Event.php
    └── EventAttendance.php

[ ] Tests First (TDD):
    ├── Unit/Models/EventTest.php
    │   ├── it_can_create_event
    │   ├── it_generates_unique_kode_event
    │   ├── it_can_check_is_active
    │   └── it_has_many_event_attendances
    └── Unit/Models/EventAttendanceTest.php

[ ] Implementation:
    ├── Create Event model with fillable
    ├── Create EventAttendance model
    ├── Add relationships
    └── Add scopes (upcoming, byType, byStatus)
```

---

### PHASE 2: Services Layer (TDD) — 2-3 days

#### 2.1 QR Code Service
```
[ ] Tests First (TDD):
    └── Unit/Services/QRCodeServiceTest.php
        ├── it_generates_encrypted_qr_token
        ├── it_validates_qr_token
        ├── it_detects_expired_token
        └── it_can_refresh_qr_token

[ ] Implementation:
    ├── app/Services/QRCodeService.php
    ├── Token generation with encryption
    ├── Token validation logic
    ├── Expiration handling (30s refresh)
    └── QR image generation (SimpleQR)
```

#### 2.2 Attendance Service
```
[ ] Tests First (TDD):
    └── Unit/Services/AttendanceServiceTest.php
        ├── it_can_check_in_pegawai
        ├── it_can_check_out_pegawai
        ├── it_prevents_duplicate_check_in
        ├── it_calculates_status_kehadiran
        ├── it_records_device_and_location_info
        └── it_logs_to_audit_trail

[ ] Implementation:
    ├── app/Services/AttendanceService.php
    ├── checkIn($pegawaiId, $data)
    ├── checkOut($pegawaiId, $data)
    ├── calculateStatus($checkInTime)
    ├── validateQRToken($token)
    └── Audit logging integration
```

#### 2.3 Event Service
```
[ ] Tests First (TDD):
    └── Unit/Services/EventServiceTest.php
        ├── it_can_create_event_with_qr
        ├── it_can_record_event_attendance
        ├── it_validates_event_time_window
        ├── it_calculates_event_statistics
        └── it_can_mark_absent_employees

[ ] Implementation:
    ├── app/Services/EventService.php
    ├── createEvent($data)
    ├── generateEventQR($eventId)
    ├── recordAttendance($eventId, $pegawaiId, $data)
    ├── getEventStatistics($eventId)
    └── markAbsentEmployees($eventId)
```

#### 2.4 Report Service
```
[ ] Tests First (TDD):
    └── Unit/Services/ReportServiceTest.php
        ├── it_generates_daily_attendance_report
        ├── it_generates_monthly_summary
        ├── it_exports_to_pdf
        ├── it_exports_to_excel
        └── it_filters_by_date_range

[ ] Implementation:
    ├── app/Services/ReportService.php
    ├── getDailyReport($date)
    ├── getMonthlySummary($month, $year)
    ├── exportToPdf($data, $template)
    ├── exportToExcel($data, $template)
    └── getLateArrivals($period)
```

---

### PHASE 3: Controllers & API (TDD) — 2-3 days

#### 3.1 Attendance Controller
```
[ ] Tests First (TDD):
    └── Feature/Attendance/AttendanceControllerTest.php
        ├── it_can_scan_qr_and_check_in
        ├── it_can_check_out
        ├── it_can_get_today_attendance
        ├── it_can_get_attendance_history
        ├── it_allows_admin_to_correct_attendance
        └── unauthenticated_user_cannot_access

[ ] Implementation:
    ├── app/Http/Controllers/Api/AttendanceController.php
    │   ├── POST /api/attendance/check-in
    │   ├── POST /api/attendance/check-out
    │   ├── GET /api/attendance/today
    │   ├── GET /api/attendance/history
    │   └── POST /api/attendance/{id}/correct
    └── Form Requests for validation
```

#### 3.2 Event Controller
```
[ ] Tests First (TDD):
    └── Feature/Event/EventControllerTest.php
        ├── it_can_list_events
        ├── it_can_create_event
        ├── it_can_scan_event_qr
        ├── it_can_get_event_attendance
        └── admin_can_manage_events

[ ] Implementation:
    ├── app/Http/Controllers/Api/EventController.php
    │   ├── GET /api/events
    │   ├── POST /api/events
    │   ├── GET /api/events/{id}
    │   ├── POST /api/events/{id}/scan
    │   └── GET /api/events/{id}/attendance
    └── EventAttendanceController.php
```

#### 3.3 Report Controller
```
[ ] Tests First (TDD):
    └── Feature/Report/ReportControllerTest.php
        ├── it_can_generate_daily_report
        ├── it_can_generate_monthly_report
        ├── it_can_export_pdf
        ├── it_can_export_excel
        └── only_admin_can_access_reports

[ ] Implementation:
    ├── app/Http/Controllers/Api/ReportController.php
    │   ├── GET /api/reports/daily
    │   ├── GET /api/reports/monthly
    │   ├── GET /api/reports/export/pdf
    │   └── GET /api/reports/export/excel
    └── Export classes (Laravel Excel)
```

#### 3.4 Dashboard Controller
```
[ ] Tests First (TDD):
    └── Feature/Dashboard/DashboardControllerTest.php
        ├── it_returns_attendance_statistics
        ├── it_returns_today_attendance_list
        ├── it_returns_upcoming_events
        └── it_returns_quick_actions_data

[ ] Implementation:
    ├── app/Http/Controllers/Api/DashboardController.php
    │   ├── GET /api/dashboard/stats
    │   ├── GET /api/dashboard/today
    │   └── GET /api/dashboard/events
    └── Enhance existing dashboard
```

---

### PHASE 4: Frontend Pages — 2-3 days

#### 4.1 Attendance Pages
```
[ ] Pages to Create:
    ├── resources/js/pages/attendance/
    │   ├── scan.tsx          # QR Scanner page
    │   ├── history.tsx       # Riwayat kehadiran
    │   └── correction.tsx    # Koreksi absensi (admin)

[ ] Components:
    ├── QRScanner.tsx         # Camera QR scanner
    ├── AttendanceCard.tsx    # Status card
    ├── AttendanceHistory.tsx # History table
    └── AttendanceFilters.tsx # Date/status filters
```

#### 4.2 Event Pages
```
[ ] Pages to Create:
    ├── resources/js/pages/events/
    │   ├── index.tsx         # Event list
    │   ├── create.tsx        # Create event (admin)
    │   ├── [id].tsx          # Event detail
    │   └── scan.tsx          # Event QR scanner

[ ] Components:
    ├── EventCard.tsx
    ├── EventForm.tsx
    ├── EventQRDisplay.tsx
    └── EventAttendanceTable.tsx
```

#### 4.3 Report Pages
```
[ ] Pages to Create:
    ├── resources/js/pages/reports/
    │   ├── index.tsx         # Report dashboard
    │   ├── daily.tsx         # Daily report
    │   ├── monthly.tsx       # Monthly summary
    │   └── annual.tsx        # Annual report

[ ] Components:
    ├── ReportFilters.tsx
    ├── ReportTable.tsx
    ├── ExportButtons.tsx
    └── ReportChart.tsx
```

#### 4.4 Dashboard Enhancement
```
[ ] Enhance:
    ├── resources/js/pages/dashboard.tsx
    │   ├── TodayAttendanceWidget
    │   ├── MonthlyStatsWidget
    │   ├── UpcomingEventsWidget
    │   └── QuickActionsWidget
```

---

### PHASE 5: Routes & Middleware — 0.5 day

```
[ ] Routes to Add:
    ├── routes/api.php
    │   ├── /api/attendance/* (authenticated)
    │   ├── /api/events/* (authenticated)
    │   ├── /api/reports/* (admin only)
    │   └── /api/dashboard/* (authenticated)
    │
    └── routes/web.php
        ├── /attendance/* (pegawai)
        ├── /events/* (pegawai)
        └── /reports/* (admin)

[ ] Middleware:
    ├── EnsureIsPegawai.php (verify)
    ├── EnsureIsAdmin.php (verify)
    ├── CheckPermission.php (verify)
    └── LogAttendanceAction.php (new)
```

---

### PHASE 6: Integration & Validation — 1-2 days

#### 6.1 SPBE Compliance Validation
```
[ ] Audit Trail Verification:
    ├── All attendance operations logged
    ├── All event operations logged
    ├── Export operations logged
    └── Hash chain integrity verified

[ ] Data Classification:
    ├── Attendance data: TERBATAS
    ├── Event data: INTERNAL
    └── Reports: TERBATAS

[ ] Security:
    ├── CSRF protection
    ├── Input validation
    ├── SQL injection prevention
    └── XSS prevention
```

#### 6.2 Feature Tests
```
[ ] Integration Tests:
    ├── Feature/Attendance/AttendanceFlowTest.php
    ├── Feature/Event/EventFlowTest.php
    └── Feature/Report/ReportGenerationTest.php

[ ] API Tests:
    └── Feature/Api/ApiEndpointsTest.php
```

#### 6.3 Documentation
```
[ ] Update docs:
    ├── API documentation (OpenAPI/Swagger)
    ├── User manual updates
    └── Deployment checklist
```

---

## 📋 Execution Order (TDD Cycle)

For each component, follow this cycle:

```
1. 🔴 RED    → Write failing test
2. 🟢 GREEN  → Write minimum code to pass
3. 🔵 REFACTOR → Improve code quality
4. 🔁 REPEAT → Next component
```

### Recommended Execution Sequence:

```
Week 1: Foundation
├── Day 1-2: Models (Attendance, Event, EventAttendance)
├── Day 3-4: Services (QRCode, Attendance, Event)
└── Day 5: Service (Report) + start Controllers

Week 2: Implementation
├── Day 6-7: Controllers & API endpoints
├── Day 8-9: Frontend pages
└── Day 10: Integration tests & validation
```

---

## 🔧 Provider Requirements

| Provider | Status | Purpose |
|----------|--------|---------|
| 🔴 Codex CLI | Check | Code review, alternative implementations |
| 🟡 Gemini CLI | Check | Architecture validation, edge cases |
| 🔵 Claude | ✅ Available | Primary implementation |

---

## ✅ Success Criteria

1. **All tests passing** - Unit + Feature tests green
2. **Code coverage >80%** - phpunit --coverage
3. **SPBE compliance** - Audit trail complete
4. **Frontend working** - All pages functional
5. **API documented** - OpenAPI spec updated
6. **No regression** - Existing tests still pass

---

## 🚀 Execution Commands

To execute this plan:

```bash
# Full execution with all phases
/octo:embrace "SIKADIS MVP Implementation"

# Or phase by phase:
/octo:develop --phase=1  # Models only
/octo:develop --phase=2  # Services only
/octo:develop --phase=3  # Controllers only
/octo:deliver            # Validation & docs
```

---

## 📊 Progress Tracking

| Phase | Tasks | Tests | Status |
|-------|-------|-------|--------|
| 1. Models | 6 | 12 | ⬜ Not Started |
| 2. Services | 4 | 20 | ⬜ Not Started |
| 3. Controllers | 4 | 15 | ⬜ Not Started |
| 4. Frontend | 12 | - | ⬜ Not Started |
| 5. Routes | 2 | - | ⬜ Not Started |
| 6. Validation | 3 | 5 | ⬜ Not Started |

**Total Estimated Tests:** ~52
**Estimated Time:** 10-12 working days (flexible)

---

*Plan generated by Claude Octopus*
*Ready for execution with /octo:embrace*
