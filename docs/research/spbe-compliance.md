# SPBE Compliance Research for SIKADIS
## Sistem Informasi Kedisiplinan - Pengadilan Agama Penajam

**Research Date:** March 2026
**Document Version:** 1.0

---

## 1. SPBE Overview and Legal Framework

### 1.1 Definisi SPBE (Sistem Pemerintahan Berbasis Elektronik)

SPBE adalah penyelenggaraan pemerintahan yang memanfaatkan teknologi informasi dan komunikasi untuk meningkatkan efisiensi, efektivitas, dan transparansi layanan publik.

### 1.2 Dasar Hukum Utama

| Regulasi | Tahun | Fokus Utama |
|----------|-------|-------------|
| **Perpres No. 95 Tahun 2018** | 2018 | Tata kelola SPBE, arsitektur, keamanan |
| **PermenPAN-RB No. 59 Tahun 2020** | 2020 | Evaluasi dan penilaian SPBE |
| **PermenPAN-RB No. 5 Tahun 2018** | 2018 | Pedoman penyelenggaraan SPBE |
| **UU No. 11 Tahun 2008 (ITE)** | 2008 | Informasi dan transaksi elektronik |
| **UU No. 27 Tahun 2022** | 2022 | Perlindungan data pribadi |

### 1.3 Prinsip-Prinsip SPBE (Perpres 95/2018)

| Prinsip | Deskripsi | Implikasi untuk SIKADIS |
|---------|-----------|------------------------|
| **Terpadu** | Integrasi antar sistem dan instansi | Integrasi dengan sistem kepegawaian lain |
| **Terarah** | Berbasis kebutuhan pengguna | Fokus pada kebutuhan admin dan pegawai |
| **Tercegah** | Pencegahan kesalahan dan pelanggaran | Validasi ketat, audit trail lengkap |
| **Terbuka** | Transparansi dalam penyelenggaraan | Laporan dapat diakses sesuai hak akses |
| **Terukur** | Evaluasi kinerja sistem | Metrik kedisiplinan, kehadiran |
| **Terpelihara** | Keberlanjutan sistem | Backup, maintenance schedule |

### 1.4 Tata Kelola SPBE (Bagian II Perpres 95/2018)

```
┌─────────────────────────────────────────────────────────────────┐
│                    TATA KELOLA SPBE                             │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐          │
│  │ Penetapan    │  │ Pelaksanaan  │  │ Pengevaluasi-│          │
│  │ Kebijakan    │─▶│ Kebijakan    │─▶│ an           │          │
│  │              │  │              │  │              │          │
│  └──────────────┘  └──────────────┘  └──────────────┘          │
│                                                                 │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐          │
│  │ Pengendali-  │  │ Peningkatan  │  │ Peningkatan  │          │
│  │ an           │  │ Kapasitas    │  │ Pelayanan    │          │
│  │              │  │              │  │ Publik       │          │
│  └──────────────┘  └──────────────┘  └──────────────┘          │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## 2. Data Classification Guidelines for SIKADIS

### 2.1 Kerangka Klasifikasi Data Perpres 95/2018

| Klasifikasi | Karakteristik | Contoh untuk SIKADIS |
|-------------|---------------|----------------------|
| **PUBLIK** | Dapat diakses publik, transparansi | Statistik kehadiran (tanpa identitas), kebijakan umum |
| **INTERNAL** | Untuk pegawai instansi | Laporan kehadiran departemen, statistik internal |
| **TERBATAS** | Data sensitif, akses terbatas | Data kehadiran individu, riwayat keterlambatan, evaluasi kinerja |
| **RAHASIA** | Data sangat sensitif, proteksi maksimal | Data cuti sakit (kesehatan), investigasi disiplin, data integrasi dengan sistem penggajian |

### 2.2 Data Classification Matrix for SIKADIS

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                    DATA CLASSIFICATION MATRIX - SIKADIS                       │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  DATA ELEMENT          │ CLASS      │ ACCESS LEVEL        │ ENCRYPTION     │
│  ──────────────────────┼────────────┼─────────────────────┼────────────────│
│  Nama Pegawai         │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  NIP/Nomor Pegawai    │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  Jabatan/Unit Kerja   │ INTERNAL   │ Auth required       │ Transit        │
│  Check-in/out Time    │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  Status Kehadiran     │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  Keterlambatan Data   │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  Cuti/Sakit Records   │ RAHASIA    │ Strict need-to-know │ Transit+Rest   │
│  Evaluasi Kinerja     │ TERBATAS   │ Auth + Role-based   │ Transit+Rest   │
│  Alasan Ketidakhadiran│ RAHASIA    │ Strict need-to-know │ Transit+Rest   │
│  Statistik Agregat    │ PUBLIK/INT │ No auth / Auth      │ None           │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 2.3 PII (Personally Identifiable Information) in SIKADIS

| PII Element | Classification | Protection Required |
|-------------|----------------|---------------------|
| Full Name | TERBATAS | Encryption, access control |
| Employee ID (NIP) | TERBATAS | Encryption, access control |
| Position/Job Title | INTERNAL | Access control |
| Work Location | INTERNAL | Access control |
| Attendance Patterns | TERBATAS | Encryption, access control |
| Performance Metrics | TERBATAS | Encryption, access control |
| Health-related Absences | RAHASIA | Encryption, strict access control |

---

## 3. Mandatory Audit Trail Requirements

### 3.1 Actions That MUST Be Logged

| Category | Actions | Priority |
|----------|---------|----------|
| **Authentication** | Login, Logout, Failed Login, Password Change, Session Timeout | CRITICAL |
| **Authorization** | Permission Changes, Role Assignments, Access Denials | CRITICAL |
| **CRUD Operations** | Create, Read, Update, Delete on all records | HIGH |
| **Data Export** | CSV/PDF Exports, Bulk Downloads, Reports | HIGH |
| **Admin Actions** | System Configuration, User Management, Data Purge | CRITICAL |
| **Attendance Operations** | Check-in/out, Correction Requests, Approval/Denial | HIGH |
| **Workflow Actions** | Approvals, Rejections, Delegations | HIGH |

### 3.2 Required Audit Log Fields

```sql
-- Standard Audit Log Table Structure
CREATE TABLE audit_logs (
    id                  BIGINT PRIMARY KEY AUTO_INCREMENT,

    -- Timestamp Information
    created_at          DATETIME(6) NOT NULL,      -- When action occurred
    updated_at          DATETIME(6),              -- For record modifications

    -- User Information
    user_id             VARCHAR(50),               -- User who performed action
    user_name           VARCHAR(100),              -- Denormalized for audit
    user_role           VARCHAR(50),               -- Role at time of action

    -- Action Information
    action_type         VARCHAR(50) NOT NULL,      -- CREATE, READ, UPDATE, DELETE, LOGIN, etc.
    action_description  TEXT,                      -- Human-readable description

    -- Resource Information
    resource_type       VARCHAR(50) NOT NULL,      -- Table/Entity name
    resource_id         VARCHAR(100),              -- Primary key of affected record
    resource_name       VARCHAR(255),              -- Human-readable identifier

    -- Change Tracking
    old_values          JSON,                      -- Previous state (for UPDATE/DELETE)
    new_values          JSON,                      -- New state (for CREATE/UPDATE)
    changed_fields      JSON,                      -- Array of field names that changed

    -- Network/Location Information
    ip_address          VARCHAR(45),               -- IPv4 or IPv6
    user_agent          TEXT,                      -- Browser/client info
    session_id          VARCHAR(100),              -- Session identifier

    -- Integrity/Tamper Protection
    log_hash            VARCHAR(64),               -- SHA-256 hash of record
    previous_log_hash   VARCHAR(64),               -- Hash chain for integrity
    signature           TEXT,                      -- Digital signature (if applicable)

    -- Classification
    data_classification VARCHAR(20),               -- PUBLIK, INTERNAL, TERBATAS, RAHASIA
    compliance_flags    JSON,                      -- Array of applicable regulations

    -- Additional Metadata
    application_version VARCHAR(20),               -- App version at time of log
    source_system       VARCHAR(50),               -- Microservice/component name
    correlation_id      VARCHAR(100),              -- For distributed tracing

    -- Retention
    retention_until     DATE,                    -- When log can be purged
    archived_at         DATETIME,                  -- When moved to archive

    INDEX idx_user_id (user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_resource (resource_type, resource_id),
    INDEX idx_created_at (created_at),
    INDEX idx_ip_address (ip_address),
    INDEX idx_data_classification (data_classification)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3.3 Audit Log Retention Requirements

| Regulation | Minimum Retention | Notes |
|------------|-------------------|-------|
| **SPBE (Perpres 95/2018)** | 5 years | For audit and accountability |
| **UU No. 11/2008 (ITE)** | 10 years | For legal evidence |
| **Internal Audit** | 7 years | Recommended for government |
| **Financial/HR Records** | 10 years | For performance and payroll |

### 3.4 Tamper-Proof Requirements

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                    TAMPER-PROOF AUDIT LOG ARCHITECTURE                      │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌───────────────────────────────────────────────────────────────────┐     │
│  │                    IMMUTABILITY LAYERS                               │     │
│  ├───────────────────────────────────────────────────────────────────┤     │
│  │                                                                    │     │
│  │  1. WRITE-ONCE STORAGE                                             │     │
│  │     ├─ WORM (Write Once Read Many) storage devices                 │     │
│  │     ├─ Append-only database tables                                 │     │
│  │     └─ Immutable ledger technologies                               │     │
│  │                                                                    │     │
│  │  2. CRYPTOGRAPHIC INTEGRITY                                        │     │
│  │     ├─ SHA-256 hashing for each log entry                          │     │
│  │     ├─ Hash chaining: current_hash includes previous_hash        │     │
│  │     ├─ Periodic Merkel tree root signatures                        │     │
│  │     └─ HMAC with secret key for authentication                   │     │
│  │                                                                    │     │
│  │  3. DISTRIBUTED VERIFICATION                                      │     │
│  │     ├─ Log replication across multiple servers                     │     │
│  │     ├─ Separate log server from application server                 │     │
│  │     ├─ Offline backup verification                                 │     │
│  │     └─ Third-party audit verification                             │     │
│  │                                                                    │     │
│  └───────────────────────────────────────────────────────────────────┘     │
│                                                                             │
│  ┌───────────────────────────────────────────────────────────────────┐     │
│  │                    DETECTION MECHANISMS                            │     │
│  ├───────────────────────────────────────────────────────────────────┤     │
│  │                                                                    │     │
│  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐             │     │
│  │  │ Real-time   │  │ Periodic    │  │ Anomaly     │             │     │
│  │  │ Hash        │  │ Audit       │  │ Detection   │             │     │
│  │  │ Verification│  │ Reports     │  │ Alerts      │             │     │
│  │  └─────────────┘  └─────────────┘  └─────────────┘             │     │
│  │                                                                    │     │
│  └───────────────────────────────────────────────────────────────────┘     │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Security Requirements Checklist

### 4.1 ISO 27001 / SNI ISO/IEC 27001:2022 Control Mapping

| Domain | Control | Requirement | Implementation for SIKADIS |
|--------|---------|-------------|---------------------------|
| **A.5** | A.5.1 | Information security policies | Security policy document for SIKADIS |
| **A.6** | A.6.1 | Organization of information security | Role-based access control (RBAC) |
| | A.6.2 | Mobile devices and teleworking | Remote access policies for mobile users |
| **A.7** | A.7.1 | Prior to employment | Background checks for admins |
| | A.7.2 | During employment | Security awareness training |
| | A.7.3 | Termination/change of employment | Immediate access revocation |
| **A.8** | A.8.1 | User endpoint devices | Device security requirements |
| | A.8.2 | Privileged access rights | Admin access restrictions |
| | A.8.3 | Information access restriction | Need-to-know access control |
| | A.8.4 | Access to source code | Version control, code review |
| | A.8.5 | Secure authentication | MFA, strong passwords |
| | A.8.6 | Capacity management | System performance monitoring |
| | A.8.7 | Protection against malware | Antivirus, endpoint protection |
| | A.8.8 | Management of technical vulnerabilities | Patch management |
| | A.8.9 | Configuration management | Secure baseline configs |
| | A.8.10 | Deletion of information | Secure data deletion |
| | A.8.11 | Data masking | PII protection in non-prod |
| | A.8.12 | Data leakage prevention | DLP controls |
| | A.8.13 | Information backup | Regular backups, testing |
| | A.8.14 | Redundancy of information | High availability design |
| | A.8.15 | Logging | Comprehensive audit logs |
| | A.8.16 | Monitoring activities | Real-time monitoring |
| | A.8.17 | Clock synchronization | NTP configuration |
| | A.8.18 | Use of privileged utility programs | Restricted admin tools |
| | A.8.19 | Installation of software | Whitelisting approach |
| | A.8.20 | Networks security | Network segmentation |
| | A.8.21 | Security of network services | Service hardening |
| | A.8.22 | Segregation of networks | VLANs, DMZs |
| | A.8.23 | Web filtering | Content filtering |
| | A.8.24 | Use of cryptography | Encryption requirements |
| | A.8.25 | Secure development life cycle | SDLC security |
| | A.8.26 | Application security requirements | Secure coding standards |
| | A.8.27 | Secure system architecture | Security by design |
| | A.8.28 | Secure coding | Code review, testing |
| | A.8.29 | Development/test/production | Environment separation |
| | A.8.30 | Outsourced development | Third-party security |
| | A.8.31 | Separation of development | Access controls |
| | A.8.32 | Change management | Controlled changes |
| | A.8.33 | Test information | Test data protection |
| | A.8.34 | Protection of information | Handling procedures |
| | A.8.35 | Authentication information | Password policies |
| | A.8.36 | Capacity management | Resource planning |
| | A.8.37 | Acceptance criteria | Security testing |

### 4.2 BSSN Security Requirements

| Kategori | Requirement | Implementation |
|----------|-------------|----------------|
| **Keamanan Data** | Enkripsi data sensitif | AES-256 untuk data at rest, TLS 1.3 untuk transit |
| **Autentikasi** | MFA untuk akses admin | TOTP/SMS untuk administrator |
| **Akses** | Principle of least privilege | Role-based access control |
| **Monitoring** | Real-time threat detection | SIEM integration, anomaly detection |
| **Incident Response** | Pelaporan ke BSSN dalam 24 jam | Incident response plan, contact procedures |

### 4.3 Security Checklist for SIKADIS

#### Authentication & Access Control
- [ ] Implement strong password policy (min 12 chars, complexity)
- [ ] Enable Multi-Factor Authentication (MFA) for admin users
- [ ] Implement account lockout after failed attempts
- [ ] Session timeout after 30 minutes inactivity
- [ ] Role-based access control (RBAC) implementation
- [ ] Regular access review and recertification

#### Data Protection
- [ ] Encryption at rest (AES-256)
- [ ] Encryption in transit (TLS 1.3)
- [ ] Database field-level encryption for PII
- [ ] Data masking for non-production environments
- [ ] Secure key management

#### Audit & Logging
- [ ] Comprehensive audit trail (all CRUD operations)
- [ ] Tamper-proof log storage
- [ ] Log integrity verification (hash chaining)
- [ ] Centralized log management
- [ ] Log retention policy (minimum 5 years)
- [ ] Real-time log monitoring

#### Application Security
- [ ] Input validation and sanitization
- [ ] Protection against SQL injection
- [ ] Protection against XSS attacks
- [ ] CSRF protection
- [ ] Secure file upload handling
- [ ] Security headers (CSP, HSTS, X-Frame-Options)
- [ ] Regular security testing

---

## 5. Compliance Mapping (Perpres 95/2018 → Implementation)

| Perpres 95/2018 Requirement | SIKADIS Implementation | Status |
|---------------------------|----------------------|--------|
| **Pasal 4: Terintegrasi** | API integration with SIMPEG, SISKEP | Planned |
| **Pasal 4: Berkualitas** | Input validation, data quality checks | Required |
| **Pasal 4: Aman** | Encryption, access control, audit logs | Required |
| **Pasal 4: Akuntable** | Complete audit trail, reporting | Required |
| **Pasal 4: Terukur** | KPI dashboards, performance metrics | Planned |
| **Pasal 5: Manajemen Risiko** | Risk assessment, mitigation plans | Required |
| **Pasal 6: Keamanan Informasi** | ISO 27001 controls implementation | Required |
| **Pasal 7: Interoperabilitas** | Standard data formats, APIs | Planned |
| **Pasal 8: Aksesibilitas** | Web-based, mobile-friendly | Implemented |
| **Pasal 9: Penggunaan Data** | Data classification, privacy protection | Required |

---

## 6. Recommendations for SIKADIS Implementation

### 6.1 Immediate Actions (High Priority)

| # | Action | Owner | Timeline |
|---|--------|-------|----------|
| 1 | Implement comprehensive audit logging system | Dev Team | Sprint 1 |
| 2 | Enable database encryption at rest | Infrastructure | Sprint 1 |
| 3 | Implement RBAC with least privilege | Dev Team | Sprint 2 |
| 4 | Configure TLS 1.3 for all communications | Infrastructure | Sprint 1 |
| 5 | Create data classification framework | Compliance | Sprint 2 |
| 6 | Implement tamper-proof log storage | Dev Team | Sprint 3 |

### 6.2 Short-term Actions (1-3 Months)

| # | Action | Purpose |
|---|--------|---------|
| 1 | Implement MFA for all admin users | Strengthen authentication |
| 2 | Deploy SIEM for log monitoring | Real-time threat detection |
| 3 | Conduct security assessment | Identify vulnerabilities |
| 4 | Create incident response plan | Prepare for security incidents |
| 5 | Implement API security framework | Secure integrations |
| 6 | Develop backup and DR procedures | Business continuity |

### 6.3 Long-term Actions (3-6 Months)

| # | Action | Purpose |
|---|--------|---------|
| 1 | ISO 27001 certification preparation | Formal security certification |
| 2 | Integration with national SPBE framework | Government compliance |
| 3 | Implementation of AI/ML for anomaly detection | Advanced security monitoring |
| 4 | Zero-trust architecture implementation | Modern security model |
| 5 | Regular penetration testing | Continuous security validation |

### 6.4 SPBE Maturity Level Target

**Target: Level 4 - Integrated and Managed**

| Level | Description | SIKADIS Target |
|-------|-------------|----------------|
| 1 | Initial/Ad-hoc | Baseline |
| 2 | Repeatable | Basic processes |
| 3 | Defined | Documented standards |
| **4** | **Integrated & Managed** | **SIKADIS Target** |
| 5 | Optimizing | Continuous improvement |

---

## Appendix A: Regulatory References

### A.1 Perpres No. 95 Tahun 2018 - Key Articles

| Pasal | Topik | Summary |
|-------|-------|---------|
| 4 | Prinsip SPBE | Terpadu, Berkualitas, Aman, Akuntable, Terukur |
| 5 | Manajemen Risiko | Penetapan, pengendalian, evaluasi, pelaporan risiko |
| 6 | Keamanan Informasi | Kerahasiaan, keandalan, ketersediaan informasi |
| 7 | Interoperabilitas | Komunikasi dan pertukaran data antar sistem |
| 8 | Aksesibilitas | Kemudahan penggunaan bagi semua kalangan |
| 9 | Penggunaan Data | Pengumpulan, penggunaan, dan penyebaran data |

### A.2 PermenPAN-RB No. 59 Tahun 2020 - Evaluation Domains

| Domain | Weight | Key Indicators |
|--------|--------|----------------|
| Kebijakan SPBE | 10% | Keberadaan, perencanaan, penetapan |
| Tata Kelola SPBE | 20% | Penetapan, pelaksanaan, pengevaluasian |
| Manajemen SPBE | 30% | Risiko, keamanan, investasi, layanan |
| Layanan SPBE | 30% | Integrasi, akses, kualitas, inovasi |
| Penguatan Kapasitas | 10% | Sumber daya, budaya, kemitraan |

---

## Appendix B: Glossary

| Term | Definition |
|------|------------|
| **SPBE** | Sistem Pemerintahan Berbasis Elektronik |
| **SIKADIS** | Sistem Informasi Kedisiplinan |
| **BSSN** | Badan Siber dan Sandi Negara |
| **PII** | Personally Identifiable Information |
| **RBAC** | Role-Based Access Control |
| **MFA** | Multi-Factor Authentication |
| **SIEM** | Security Information and Event Management |
| **ISO 27001** | International Standard for Information Security Management |
| **TSL/SSL** | Transport Layer Security / Secure Sockets Layer |
| **API** | Application Programming Interface |
| **DR** | Disaster Recovery |

---

*Document prepared for SIKADIS implementation at Pengadilan Agama Penajam*
*Compliance with Perpres No. 95 Tahun 2018 and related regulations*
