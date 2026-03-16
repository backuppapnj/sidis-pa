# Project Specification: SIKADIS
## Sistem Informasi Kedisiplinan - Pengadilan Agama Penajam

**Version:** 1.0
**Date:** March 2026
**Status:** MVP Implementation Ready

---

## 1. Executive Summary

### 1.1 Project Overview
SIKADIS (Sistem Informasi Kedisiplinan) adalah sistem manajemen absensi dan kedisiplinan pegawai untuk Pengadilan Agama Penajam Paser Utara. Sistem ini menggantikan proses manual dengan solusi digital yang terintegrasi, aman, dan compliant dengan regulasi SPBE.

### 1.2 MVP Scope
**Included in MVP:**
- Manajemen Pegawai (master data)
- Absensi Harian dengan QR Code
- Absensi Kegiatan Kantor (Apel Senin/Jumat, Briefing, Rapat)
- Dashboard & Laporan dasar
- Export PDF, Excel, DOCX
- Role: Admin dan Pegawai

**Excluded (Future Phases):**
- Penilaian kedisiplinan oleh atasan
- Integrasi dengan SIKEP/SISMAP
- Notifikasi WhatsApp/Email
- Mobile app native

### 1.3 Tech Stack
- **Backend:** Laravel 12 (PHP 8.3)
- **Frontend:** Inertia.js + React + TypeScript
- **Database:** SQLite (Development), MySQL 8 (Production)
- **QR Library:** Simple QR Code (Laravel)
- **Export:** Laravel Excel, DOMPDF, Laravel Word
- **Auth:** Laravel Breeze (modified)

---

## 2. Functional Requirements

### 2.1 Module: Manajemen Pegawai

#### 2.1.1 Master Data Pegawai
| Field | Type | Required | Validation |
|-------|------|----------|------------|
| NIP | string(18) | Yes | 18 digits, unique |
| nama_lengkap | string(100) | Yes | min 3 chars |
| gelar_depan | string(20) | No | - |
| gelar_belakang | string(20) | No | - |
| jabatan_id | foreign key | Yes | from master jabatan |
| pangkat_golongan_id | foreign key | Yes | from master pangkat |
| unit_kerja_id | foreign key | Yes | from master unit kerja |
| email | string(100) | Yes | valid email, .go.id preferred |
| no_hp | string(13) | Yes | 08 followed by 8-11 digits |
| status_pegawai | enum | Yes | aktif/non-aktif |
| tmt_cpns | date | Yes | valid date |
| tmt_pns | date | Yes | valid date |
| alamat | text | No | - |

#### 2.1.2 User Account
- Auto-create user account on pegawai creation
- Default role: 'pegawai'
- Password: generated and sent to email
- Login using NIP or email

### 2.2 Module: Absensi Harian

#### 2.2.1 QR Code Generation
- Generate unique QR code for each attendance session
- QR content: encrypted JSON with timestamp, type, location
- Auto-refresh QR every 30 seconds (optional security)
- Display QR on dashboard for scanning

#### 2.2.2 Check-in Process
1. Pegawai opens scanner on mobile
2. Scans QR code displayed on kiosk/admin dashboard
3. System validates:
   - QR code validity (not expired)
   - Pegawai status (active)
   - Check-in time (not duplicate)
4. Records attendance with:
   - timestamp (Asia/Jakarta)
   - type (check-in/check-out)
   - location (if GPS enabled)
   - device info

#### 2.2.3 Check-out Process
- Similar to check-in
- Must have prior check-in on same day
- Calculate working hours

#### 2.2.4 Attendance Status Logic
```
On Time: check-in <= 08:00
Late: 08:00 < check-in <= 08:30
Very Late: check-in > 08:30
Early Leave: check-out < 16:00
Normal: 16:00 <= check-out <= 16:30
Overtime: check-out > 16:30
```

### 2.3 Module: Absensi Kegiatan Kantor

#### 2.3.1 Event Types
| Type | Code | Schedule | Duration |
|------|------|----------|----------|
| Apel Senin Pagi | APEL_SENIN | Monday 07:30-08:30 | 60 min |
| Apel Jumat Sore | APEL_JUMAT | Friday 15:30-16:30 | 60 min |
| Briefing | BRIEFING | As scheduled | varies |
| Rapat | RAPAT | As scheduled | varies |
| Dinas Luar | DINAS_LUAR | As approved | varies |

#### 2.3.2 Event Creation (Admin)
- Create event with details
- Select required attendees (by unit or individual)
- Generate event-specific QR code
- Set check-in window (e.g., 30 min before start)

#### 2.3.3 Event Attendance
- Attendees scan event QR code
- System validates against required list
- Records check-in/check-out
- Mark as present/absent based on check-in

### 2.4 Module: Dashboard & Laporan

#### 2.4.1 Dashboard Pegawai
- Today's attendance status
- Monthly attendance statistics
- Upcoming events
- Quick QR scan button

#### 2.4.2 Dashboard Admin
- Real-time attendance overview
- Today's statistics (present, late, absent)
- Active events
- Quick actions

#### 2.4.3 Reports
| Report | Description | Format |
|--------|-------------|--------|
| Daily Attendance | All employees per day | PDF, Excel |
| Monthly Summary | Per employee monthly | PDF, Excel |
| Late Arrivals | List of late employees | PDF, Excel |
| Event Attendance | Per event | PDF, Excel |
| Annual Report | Full year summary | PDF, DOCX |

---

## 3. Non-Functional Requirements

### 3.1 Performance
- Page load time: < 3 seconds
- QR scan response: < 1 second
- Concurrent users: minimum 100
- Database query: < 200ms

### 3.2 Security
- HTTPS/TLS 1.3 required
- Password encryption: bcrypt
- Session timeout: 30 minutes
- Account lockout: 5 failed attempts
- SQL injection prevention
- XSS protection
- CSRF tokens

### 3.3 Compliance
- WCAG 2.1 AA accessibility
- SPBE compliance (Perpres 95/2018)
- UU PDP (Data Protection)
- Audit trail for all actions
- Data retention: 5+ years

### 3.4 Reliability
- 99.9% uptime during working hours
- Automated daily backups
- Error logging and monitoring
- Graceful error handling

---

## 4. Database Schema Overview

### 4.1 Core Tables
- users
- pegawai
- jabatan
- pangkat_golongan
- unit_kerja
- attendance
- events
- event_attendance
- audit_logs

### 4.2 Master Data Tables
- roles
- permissions
- role_user
- permission_role

### 4.3 Configuration Tables
- settings
- work_hours
- holidays

---

## 5. Implementation Phases

### Phase 1: MVP (Current)
- Core attendance with QR
- Basic dashboard
- Master data management
- Export functionality

### Phase 2: Enhanced Features
- Penilaian kedisiplinan
- Advanced reporting
- Email notifications
- Mobile app

### Phase 3: Integration
- SIKEP integration
- SISMAP integration
- SP4N-LAPOR
- SSO integration

---

## 6. Appendices

### Appendix A: Glossary
### Appendix B: Reference Documents
### Appendix C: Approval Signatures
