# Document Processing API

A document processing API built with PHP and Symfony framework for managing document uploads, storage, and asynchronous processing.

## Project Structure

```
project-root/
├── config/              # Application configuration
├── migrations/          # Database migrations
├── public/              # Public entry point
├── src/
│   ├── Controller/      # API controllers
│   ├── DTO/             # Data transfer objects
│   ├── Entity/          # Domain entities
│   ├── Repository/      # Data access layer
│   ├── Service/         # Business logic
│   ├── Message/         # Async messages
│   ├── MessageHandler/  # Message handlers
│   ├── Enum/            # Enumerations
│   ├── Exception/       # Custom exceptions
│   └── EventSubscriber/ # Event subscribers
├── uploads/             # Local file storage (gitignored except .gitkeep)
├── tests/               # Test suite
├── var/                 # Runtime files (cache, logs)
└── vendor/              # Composer dependencies
```

## Features

- **Document Upload**: RESTful API endpoints for document uploads
- **Local File Storage**: Secure file storage in `/uploads` directory
- **Document Processing**: Asynchronous document processing with message queues
- **Search**: Query documents by various criteria
- **Status Tracking**: Track document processing status
- **Error Handling**: Centralized exception handling

## Requirements

- PHP 8.1 or higher
- Composer

## Installation

1. Install dependencies:
```bash
composer install
```

2. Create environment configuration:
```bash
cp .env .env.local
```

3. Run database migrations:
```bash
php bin/console doctrine:migrations:migrate
```

## File Storage

Files are stored locally in the `/uploads` directory. This directory:
- Is created automatically by the FileStorageService
- Has proper read/write permissions (755)
- Is gitignored except for `.gitkeep` to maintain directory structure

## API Endpoints

### Upload Document
```
POST /api/documents
Content-Type: application/json

{
  "filename": "document.pdf",
  "mimeType": "application/pdf",
  "fileSize": 1024,
  "filePath": "/tmp/upload/document.pdf"
}

Response: 201 Created
```

### Get Document
```
GET /api/documents/{id}

Response: 200 OK
```

### Search Documents
```
GET /api/documents?query=&status=pending&page=1&limit=20

Response: 200 OK
```

### Process Document
```
POST /api/documents/{id}/process

Response: 202 Accepted
```

## Testing

Run the test suite:
```bash
./vendor/bin/phpunit
```

## License

This project is licensed under the MIT License.
