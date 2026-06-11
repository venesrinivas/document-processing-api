# Database Migrations

Database migrations for the Document Processing API.

## Files

- `Version20260503000000.php` - Doctrine migration for documents table (recommended)
- `mysql_documents_table.sql` - Raw MySQL/MariaDB SQL
- `postgresql_documents_table.sql` - Raw PostgreSQL SQL

## Using Doctrine Migrations (Recommended)

If you're using Symfony with Doctrine ORM:

```bash
# Run all pending migrations
php bin/console doctrine:migrations:migrate

# Create a new migration
php bin/console make:migration

# Revert last migration
php bin/console doctrine:migrations:execute --down Version20260503000000
```

## Using Raw SQL

If you prefer raw SQL, run the appropriate file for your database:

**MySQL/MariaDB:**
```bash
mysql -u username -p database_name < mysql_documents_table.sql
```

**PostgreSQL:**
```bash
psql -U username database_name < postgresql_documents_table.sql
```

## Table Schema

The `documents` table includes:

| Field | Type | Notes |
|-------|------|-------|
| id | INT | Primary key, auto-increment |
| filename | VARCHAR(255) | System filename |
| original_name | VARCHAR(255) | Original uploaded filename |
| mime_type | VARCHAR(100) | MIME type (pdf, jpg, etc) |
| file_size | INT | File size in bytes |
| file_path | VARCHAR(500) | Path to stored file |
| status | VARCHAR(50) | pending, processing, completed, failed |
| uploaded_at | DATETIME | Upload timestamp |
| processed_at | DATETIME | Processing completion timestamp |
| error_message | TEXT | Error details if failed |
| created_at | DATETIME | Record creation timestamp |
| updated_at | DATETIME | Record update timestamp |

## Indexes

- `idx_status` - For filtering by status
- `idx_uploaded_at` - For sorting by upload date
- `idx_processed_at` - For finding processed documents
