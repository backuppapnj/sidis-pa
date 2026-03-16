# Session Intent Contract

**Created:** 2026-03-17
**Project:** SIKADIS - Sistem Informasi Kedisiplinan
**Mode:** Dev Work (TDD)

---

## Job Statement

Implementasi lengkap fitur-fitur yang belum terimplementasi pada SIKADIS berdasarkan gap analysis, mencakup:
- Module Absensi Harian dengan QR Code
- Module Absensi Kegiatan (Events)
- Module Laporan & Export
- Dashboard Enhancement

## Success Criteria

1. ✅ **Working Code** - Semua fitur berfungsi dengan benar
2. ✅ **Tested** - Unit tests dan feature tests dengan coverage >80%
3. ✅ **SPBE Compliant** - Audit trail, soft deletes, data classification
4. ✅ **Production Ready** - Siap deploy dengan dokumentasi

## Boundaries

### In Scope (MVP)
- Attendance model, service, controller, API
- Event & EventAttendance models, service, controller, API
- QR Code generation and validation
- Report generation (PDF, Excel)
- Dashboard widgets (real-time stats)
- Frontend pages (React/Inertia)

### Out of Scope (Future Phases)
- Mobile app native
- WhatsApp notifications
- SIKEP/SISMAP integration
- Penilaian kedisiplinan by atasan

## Constraints

- **Architecture:** Must fit existing Laravel + Inertia + React stack
- **SPBE:** Must maintain Perpres 95/2018 compliance
- **Quality:** TDD approach - tests first, then implementation
- **Timeline:** Flexible - prioritize quality over speed

## Knowledge Level
- Well-informed - Already have gap analysis, know exactly what to build

## Clarity Level
- Fully specified - Database migrations exist, requirements documented

## Risk Assessment
- **Medium Risk:** Complex QR code logic with refresh/expiration
- **Low Risk:** Standard CRUD operations for reports
- **Mitigation:** TDD approach ensures each component tested before integration
