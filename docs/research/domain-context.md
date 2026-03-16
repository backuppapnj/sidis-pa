# Domain Research: SIKADIS for Pengadilan Agama Penajam

## Executive Summary

SIKADIS (Sistem Informasi Kedisiplinan) is an attendance and discipline management system being developed for Pengadilan Agama Penajam Paser Utara, located in East Kalimantan, Indonesia. This system will operate within the complex regulatory framework governing Indonesian Islamic courts (Pengadilan Agama), which fall under the jurisdiction of the Supreme Court of Indonesia (Mahkamah Agung RI).

The domain research reveals that SIKADIS must align with:
- **Regulatory Framework**: PP 53/2010 (as amended by PP 11/2017 and PP 94/2021) on PNS discipline
- **Institutional Hierarchy**: Pengadilan Agama reports to Mahkamah Agung RI through Badilag (Direktorat Jenderal Badan Peradilan Agama)
- **Existing Systems**: Integration opportunities with SIKEP (Sistem Informasi Kepegawaian) and SISMAP
- **Attendance Standards**: Perka LAN and applicable jam kerja regulations

## Regulatory Framework

### Primary Regulations

| Regulation | Title | Relevance to SIKADIS |
|------------|-------|---------------------|
| **PP 53/2010** | Peraturan Pemerintah tentang Disiplin PNS | Foundation for all discipline-related features |
| **PP 11/2017** | Perubahan atas PP 53/2010 | Updates to discipline procedures |
| **PP 94/2021** | Perubahan Kedua atas PP 53/2010 | Latest amendments on PNS discipline |
| **Perpres 45/2022** | Perubahan atas Perpres 95/2021 | ASN working hours regulations |
| **Perka LAN** | Peraturan Kepala Lembaga Administrasi Negara | Office hours and attendance standards |

### Court-Specific Regulations

| Regulation | Description |
|------------|-------------|
| **SK KMA** | Surat Keputusan Ketua Mahkamah Agung - Internal Supreme Court decisions affecting all courts |
| **SE Dirjen Badilag** | Surat Edaran Direktur Jenderal Badan Peradilan Agama - Guidance for Religious Courts |
| **Peraturan Mahkamah Agung** | General regulations for all courts under MA jurisdiction |

### Key Compliance Requirements for SIKADIS

1. **Absence Categories**: The system must track and categorize absences per PP 53/2010:
   - Sakit (Sick leave - with doctor's note)
   - Izin (Permission - with approval)
   - Cuti (Annual leave)
   - Tugas Belajar (Study assignment)
   - Alasan Penting (Important reasons - PP 53/2010 Pasal 5)

2. **Disciplinary Procedures**: PP 94/2021 mandates:
   - Light violation: Oral/written warning
   - Medium violation: Written reprimand
   - Heavy violation: Salary deduction or demotion

3. **Working Hours**: Must align with Perka LAN and applicable regulations:
   - Standard: 37.5 hours/week (flexible based on regional regulations)
   - Typical: Monday-Thursday 08:00-16:00, Friday 08:00-11:30 (with local variations)

## Business Process Context

### Organizational Structure of Pengadilan Agama

```
Mahkamah Agung RI
    └── Direktorat Jenderal Badan Peradilan Agama (Badilag)
            └── Pengadilan Agama Penajam Paser Utara
                    ├── Ketua (Chairman)
                    ├── Wakil Ketua (Vice Chairman)
                    ├── Panitera (Registrar)
                    │       └── Panitera Pengganti
                    ├── Sekretaris (Secretary)
                    │       └── Kasubbag
                    ├── Hakim (Judges)
                    └── Pelaksana (Staff)
```

### Attendance Management Workflow

#### Current State (Manual Process)
1. **Daily Attendance**: Manual sign-in/sign-out or finger print
2. **Absence Requests**: Paper forms submitted to supervisor
3. **Approval Chain**: Kasubbag → Sekretaris/Panitera → Ketua
4. **Monthly Report**: Manual compilation by Kepegawaian section
5. **Discipline Tracking**: Spreadsheet-based records

#### Future State (SIKADIS-Enabled)
1. **Digital Attendance**: Mobile/web check-in with location verification
2. **Electronic Requests**: Online submission with document attachment
3. **Automated Workflow**: Digital approval with notification/reminders
4. **Real-time Dashboard**: Live attendance and discipline metrics
5. **Integrated Reporting**: Automated SKP and discipline reports

### Key Business Processes for SIKADIS

| Process | Description | Key Actors |
|---------|-------------|------------|
| **Daily Attendance** | Record arrival/departure, calculate working hours | All employees, Admin |
| **Permission Request** | Request for absence with supporting documents | Employee, Supervisor |
| **Leave Management** | Annual leave, sick leave, maternity/paternity leave | Employee, HR |
| **Assignment Tracking** | Official travel (Dinas), study assignments | Employee, Supervisor |
| **Discipline Reporting** | Violation recording, warning letters, sanctions | Supervisor, Ketua |
| **SKP Integration** | Sasaran Kerja Pegawai (Performance targets) | Employee, Supervisor |

### Indonesian Terms and Abbreviations

| Term | Description | Usage in SIKADIS |
|------|-------------|------------------|
| **ASN** | Aparatur Sipil Negara (Civil Servant) | Employee category |
| **PNS** | Pegawai Negeri Sipil (Civil Servant) | Legacy term for ASN |
| **Tubel** | Tugas Belajar (Study Assignment) | Absence category |
| **Sakit** | Sick leave | Absence with doctor's note |
| **Izin** | Permission | Approved absence |
| **Cuti** | Annual leave | Leave days entitlement |
| **Dinas** | Official travel | Work-related travel |
| **SKP** | Sasaran Kerja Pegawai | Performance targets |
| **CKP** | Capaian Kinerja Pegawai | Performance achievement |
| **TMT** | Terhitung Mulai Tanggal | Effective date |

## Comparable Systems

### Existing Systems in the Court Ecosystem

| System | Organization | Purpose | SIKADIS Relevance |
|--------|--------------|---------|-------------------|
| **SIKEP** | Mahkamah Agung | Employee information system | Master data integration |
| **SISMAP** | Mahkamah Agung | Performance management | SKP integration |
| **e-Court** | Mahkamah Agung | Case management | Reference for UI/UX patterns |
| **SIMPEG** | Various institutions | Generic personnel management | Feature benchmarking |

### Benchmark Systems from Other Institutions

| Institution | System | Key Features | Lessons for SIKADIS |
|-------------|--------|--------------|---------------------|
| **Kemenkeu** | Sistem Absensi Online | Biometric integration, mobile app | Mobile-first approach |
| **Kemendikbud** | Sistem Kepegawaian | Leave management, SKP integration | Modular design |
| **BKN** | SICAKEP | National attendance system | Integration standards |
| **Pemprov DKI** | Online Attendance | GPS tracking, WFH support | Location verification |

### Functional Comparison Matrix

| Feature | SIKADIS (Proposed) | SIKEP | SISMAP | SICAKEP |
|---------|-------------------|-------|--------|---------|
| Daily Attendance | Yes | No | No | Yes |
| Leave Management | Yes | Partial | No | Limited |
| Permission Tracking | Yes | No | No | No |
| Discipline Records | Yes | No | No | No |
| SKP Integration | Planned | No | Yes | No |
| Mobile Access | Planned | Limited | No | Yes |
| Biometric Support | Future | No | No | Yes |
| Reporting Dashboard | Yes | Yes | Yes | Yes |

## Key Stakeholders and Roles

### Primary Stakeholders

| Stakeholder | Role | Needs from SIKADIS |
|-------------|------|-------------------|
| **Ketua Pengadilan Agama** | Court Chairman | Strategic oversight, discipline enforcement, reporting to Badilag |
| **Wakil Ketua** | Vice Chairman | Operational supervision, approval workflows |
| **Panitera** | Registrar | Administrative oversight, case-handling staff management |
| **Sekretaris** | Secretary | Administrative management, general staff supervision |
| **Kasubbag Kepegawaian** | HR Section Head | Daily HR operations, attendance tracking, reporting |
| **Hakim** | Judge | Personal attendance tracking, leave management |
| **Pelaksana** | Staff | Daily attendance, permission requests, leave applications |

### External Stakeholders

| Stakeholder | Relationship | Integration/Reporting |
|-------------|--------------|----------------------|
| **Badilag (MA)** | Direct supervisor | Monthly reports, compliance audits |
| **Kanwil Kemenkumham Kaltim** | Regional coordinator | Policy alignment |
| **BKN** | Personnel authority | Data standardization |
| **Inspektorat** | Auditor | Compliance verification |

### User Personas

#### Persona 1: Bapak Ahmad (Ketua Pengadilan)
- **Age**: 52
- **Role**: Decision maker
- **Tech comfort**: Moderate (email, basic apps)
- **Goals**: Monitor court performance, ensure compliance, manage disciplinary actions
- **Pain points**: Manual report compilation, delayed information, paper-based approvals

#### Persona 2: Ibu Sari (Kasubbag Kepegawaian)
- **Age**: 38
- **Role**: Daily operator
- **Tech comfort**: High (spreadsheets, office software)
- **Goals**: Efficient attendance tracking, accurate reporting, smooth leave management
- **Pain points**: Data entry redundancy, reconciliation issues, manual calculations

#### Persona 3: Mas Budi (Pelaksana/PNS)
- **Age**: 28
- **Role**: End user
- **Tech comfort**: High (mobile apps, social media)
- **Goals**: Easy attendance marking, quick leave requests, transparent records
- **Pain points**: Paper forms, unclear approval status, manual processes

## Recommendations for SIKADIS

### Strategic Recommendations

1. **Compliance-First Architecture**
   - Design all features to comply with PP 53/2010, PP 11/2017, and PP 94/2021
   - Implement audit trails for all discipline-related actions
   - Ensure data retention policies align with national archiving regulations

2. **Integration Roadmap**
   - **Phase 1**: Standalone SIKADIS deployment
   - **Phase 2**: SIKEP integration for master data synchronization
   - **Phase 3**: SISMAP integration for SKP alignment
   - **Phase 4**: SICAKEP/BKN integration for national reporting

3. **Mobile-First Approach**
   - Prioritize mobile app development for attendance marking
   - Implement offline-first architecture for field/outdoor staff
   - Use progressive web app (PWA) technology for cross-platform support

### Functional Recommendations

| Priority | Feature | Rationale |
|----------|---------|-----------|
| **P0** | Digital Attendance | Core functionality; replaces manual processes |
| **P0** | Leave Management | Legal requirement; high-frequency use |
| **P0** | Permission Tracking | Required for discipline compliance |
| **P1** | Dashboard & Reporting | Management visibility; Badilag reporting |
| **P1** | Mobile App | User adoption; field accessibility |
| **P1** | Discipline Records | PP 94/2021 compliance |
| **P2** | SKP Integration | Performance management alignment |
| **P2** | Biometric Integration | Security enhancement |
| **P2** | Analytics & AI | Predictive insights |

### Technical Recommendations

1. **Architecture**
   - Microservices-ready monolith (modular Laravel)
   - RESTful API for mobile/third-party integration
   - Event-driven architecture for audit logging

2. **Security**
   - Role-based access control (RBAC) aligned with court hierarchy
   - Two-factor authentication for sensitive operations
   - Data encryption at rest and in transit
   - Regular security audits per BSN (Badan Standardisasi Nasional) standards

3. **Deployment**
   - On-premises deployment (government data sovereignty)
   - Containerized deployment (Docker/Kubernetes)
   - Automated CI/CD pipeline
   - Disaster recovery and backup strategy

### Change Management Recommendations

1. **Training Program**
   - Tiered training: Admin, Operator, End-user
   - Video tutorials and documentation
   - Train-the-trainer approach

2. **Rollout Strategy**
   - Pilot with Kasubbag Kepegawaian
   - Phased rollout by division
   - Parallel operation during transition

3. **Support Structure**
   - Dedicated helpdesk during initial rollout
   - In-house champion identification
   - Regular feedback collection and iteration

---

## Sources and References

### Legal and Regulatory Sources
1. PP No. 53 Tahun 2010 tentang Disiplin PNS
2. PP No. 11 Tahun 2017 (Perubahan atas PP 53/2010)
3. PP No. 94 Tahun 2021 (Perubahan Kedua atas PP 53/2010)
4. Perpres No. 45 Tahun 2022 (Perubahan atas Perpres 95/2021 tentang ASN)
5. Perka LAN tentang Jam Kerja Kantor

### Institutional Sources
6. Mahkamah Agung RI - [mahkamahagung.go.id](https://www.mahkamahagung.go.id)
7. Direktorat Jenderal Badan Peradilan Agama (Badilag)
8. Pengadilan Agama Penajam Paser Utara

### Comparable Systems
9. SIKEP (Sistem Informasi Kepegawaian) - Mahkamah Agung
10. SISMAP (Sistem Manajemen Kepegawaian) - Mahkamah Agung
11. SICAKEP - BKN (Badan Kepegawaian Negara)
12. e-Court - Mahkamah Agung

---

*Document prepared for SIKADIS (Sistem Informasi Kedisiplinan) development*
*Pengadilan Agama Penajam Paser Utara*
*Last Updated: March 2026*
