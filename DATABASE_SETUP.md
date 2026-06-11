# Database Configuration Setup Guide

## Your Configuration

- **Hostname:** `localhost`
- **Database Name:** `document_processing`
- **Port:** 3306 (MySQL default)

## Step 1: Create .env.local File

```bash
# Copy the example file:
cp .env.local.example .env.local
```

## Step 2: Edit .env.local with Your Database Credentials

Open `.env.local` and update the `DATABASE_URL`:

### For MySQL/MariaDB (Recommended):
```
DATABASE_URL="mysql://root:your_password@localhost:3306/document_processing?serverVersion=8.0"
```

**Example (with actual values):**
```
DATABASE_URL="mysql://root:mypassword@localhost:3306/document_processing?serverVersion=8.0"
```

**Fields to customize:**
- `root` → Your MySQL username
- `mypassword` → Your MySQL password
- `localhost` → MySQL host (your hostname ✅)
- `3306` → MySQL port (default)
- `document_processing` → Your database name ✅

### For PostgreSQL (if using instead):
```
DATABASE_URL="postgresql://postgres:password@localhost:5432/document_processing?serverVersion=14&charset=utf8"
```

### For SQLite (local development):
```
DATABASE_URL="sqlite:///%kernel.project_dir%/var/app.db"
```

## Step 3: Create Your Database

### MySQL:
```bash
mysql -u root -p
```
Then run:
```sql
CREATE DATABASE document_processing;
```

### PostgreSQL:
```bash
createdb -U postgres document_processing
```

## Step 4: Run Migrations

```bash
php bin/console doctrine:migrations:migrate
```

This will:
1. Read your DATABASE_URL from .env.local
2. Connect to your database server at `localhost`
3. Access `document_processing` database
4. Create the `documents` table

## Troubleshooting

### "Access denied" error
- Check username/password in DATABASE_URL
- Verify MySQL/PostgreSQL is running on localhost

### "Unknown database" error
- Create the `document_processing` database first (Step 3)
- Check database name in DATABASE_URL

### Connection refused
- Verify you're using `localhost` (not 127.0.0.1)
- Check database server is running on port 3306
- Ensure MySQL/PostgreSQL service is active

## Security Note

⚠️ `.env.local` is gitignored - it won't be committed to Git
✅ Safe place for credentials and sensitive info
✅ Each developer can have their own `.env.local`
