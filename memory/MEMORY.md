# SIKADIS Project Memory

## Project Overview
**SIKADIS** - Sistem Informasi Kedisiplinan for Pengadilan Agama Penajam Paser Utara.

### Tech Stack
- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Inertia.js + React + TypeScript
- **Database**: SQLite (Dev), MySQL 8 (Prod)
- **Queue**: Database driver
- **Auth**: Laravel Fortify with custom role-based access

## SPBE Compliance Requirements
All code must follow **Perpres 95/2018** standards:

### Data Classification
- **PUBLIK**: Statistics without identities
- **INTERNAL**: Department reports
- **TERBATAS**: Individual attendance data, PII
- **RAHASIA**: Health records, disciplinary investigations

### Required Features
1. **Soft Deletes**: All tables must have `deleted_at`
2. **Audit Trail**: Every action logged with user, timestamp, IP
3. **Encryption**: PII fields encrypted at rest
4. **Timezone**: Asia/Jakarta (UTC+8)
5. **Request ID**: X-Request-ID header on all responses

## Database Structure

### Core Tables
1. `users` - Authentication with SPBE fields
2. `roles`, `permissions` - RBAC
3. `pegawai` - Employee master data (TERBATAS)
4. `jabatan` - Position/Job titles
5. `pangkat_golongan` - Rank/Grade levels
6. `unit_kerja` - Organization units

### Attendance Tables
7. `attendance` - Daily check-in/out records
8. `events` - Special events (apel, meetings)
9. `event_attendance` - Event participation

### Audit & Config Tables
10. `audit_logs` - Comprehensive audit trail
11. `export_logs` - Export operation logs
12. `settings` - Application configuration
13. `work_hours` - Working hour definitions
14. `holidays` - National and office holidays

## Naming Conventions

### Database
- Tables: plural, snake_case (e.g., `pangkat_golongan`)
- Columns: snake_case, descriptive
- Foreign keys: `table_id` (e.g., `pegawai_id`)
- Timestamps: `created_at`, `updated_at`, `deleted_at`

### Code
- Classes: PascalCase (e.g., `PegawaiController`)
- Methods: camelCase (e.g., `getAttendance()`)
- Variables: camelCase
- Constants: UPPER_SNAKE_CASE

## Key Commands

```bash
# Development
composer dev                    # Start all dev servers
php artisan serve              # Start PHP server
npm run dev                    # Start Vite dev server

# Database
php artisan migrate:fresh --seed   # Reset DB with seeders
php artisan db:seed --class=RoleSeeder

# Code Quality
composer lint                  # Run Pint linter
composer lint:check            # Check without fixing
composer test                  # Run test suite

# Cache/Config
php artisan config:clear
php artisan cache:clear
php artisan route:clear
```

## Security Notes

- Never commit `.env` file
- Use strong password hashing (bcrypt)
- Validate all inputs
- Use prepared statements (Eloquent does this automatically)
- Log all sensitive operations
- Enforce HTTPS in production
- Set secure session cookies

## Useful Resources

- SPBE: https://spbe.go.id (Perpres 95/2018)
- Laravel 12 Docs: https://laravel.com/docs/12.x
- Inertia.js: https://inertiajs.com
- React: https://react.dev

---
*Last updated: March 2026*
*Project: SIKADIS - Pengadilan Agama Penajam*
