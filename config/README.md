# Configuration Directory Guide

This directory contains all Symfony application configuration files.

## Directory Structure

```
config/
├── packages/                 # Environment-specific configurations
│   ├── framework.yaml       # Symfony framework setup
│   ├── routing.yaml         # Routing configuration
│   ├── twig.yaml            # Template engine setup
│   ├── app.yaml             # Application-specific settings
│   ├── dev/                 # Development environment configs
│   ├── prod/                # Production environment configs
│   └── test/                # Test environment configs
├── routes.yaml              # Application routes
├── services.yaml            # Service definitions & dependency injection
└── README.md                # This file
```

## Configuration Files

### `routes.yaml`
Defines all application routes:
- Web routes for HTML/Twig templates
- API routes for JSON responses
- Route parameters and requirements

**Key Routes:**
```
GET  /documents              → app_document_list (web)
GET  /documents/{id}         → app_document_view (web)
POST /api/documents/upload   → api_documents_upload
GET  /api/documents          → api_documents_search
GET  /api/documents/{id}     → api_documents_get
POST /api/documents/{id}/process → api_documents_process
DELETE /api/documents/{id}   → api_documents_delete
```

### `services.yaml`
Configures dependency injection and services:
- Service registrations
- Constructor argument bindings
- Event subscriber tags
- Message handler definitions

### `packages/framework.yaml`
Core Symfony framework configuration:
- HTTP method override
- Session handling
- Form configuration
- CSRF protection
- Doctrine ORM configuration

### `packages/routing.yaml`
Routing system configuration:
- Route matching rules
- UTF-8 support
- HTTP client defaults

### `packages/twig.yaml`
Twig template engine configuration:
- Template paths
- Debug mode
- Global variables
- Environment-specific settings

### `packages/app.yaml`
Application-specific settings:
- Upload directory path
- Max file size (50MB)
- Allowed MIME types
- Session timeout
- Database URL

## Environment Configurations

### Development (`APP_ENV=dev`)
- Debug mode: ON
- Template caching: OFF
- Twig strict variables: ON
- Monolog debug level: DEBUG

### Production (`APP_ENV=prod`)
- Debug mode: OFF
- Template caching: ON
- Twig strict variables: OFF
- Monolog debug level: CRITICAL
- Longer session timeout: 2 hours

### Test (`APP_ENV=test`)
- Use mock file session storage
- Mock HTTP client
- In-memory database (optional)

## Environment Variables

Required variables in `.env.local`:

```bash
APP_ENV=dev                                              # dev, prod, or test
APP_DEBUG=true                                           # true or false
APP_SECRET=your-super-secret-key-change-in-production

DATABASE_URL="mysql://root:password@localhost:3306/document_processing?serverVersion=8.0"

UPLOAD_DIR=uploads                                       # Directory for file uploads
```

## Customization

### Adding a New Route

Edit `config/routes.yaml`:

```yaml
new_route_name:
  path: /new-path/{id}
  controller: App\Controller\YourController::action
  methods: [GET, POST]
  requirements:
    id: '\d+'
```

### Registering a New Service

Edit `config/services.yaml`:

```yaml
App\YourService:
  arguments:
    $dependency: '@App\SomeDependency'
  tags:
    - { name: 'tag_name', priority: 10 }
```

### Changing Upload Limits

Edit `config/packages/app.yaml`:

```yaml
parameters:
  app.max_file_size: 104857600  # 100MB
  app.allowed_mime_types:
    - 'application/pdf'
    - 'image/jpeg'
    - 'image/png'
    - 'application/msword'
```

### Modifying Twig Settings

Edit `config/packages/twig.yaml`:

```yaml
twig:
  debug: true
  strict_variables: true
  autoescape: 'html'
```

## Hot to Debug Configuration

View merged configuration:

```bash
php bin/console config:dump-reference framework
php bin/console config:dump-reference twig
php bin/console debug:config app
```

View registered services:

```bash
php bin/console debug:container
php bin/console debug:container --tags
```

View all routes:

```bash
php bin/console debug:router
php bin/console debug:router document_list
```

## Best Practices

1. **Use environment variables** for sensitive data (.env.local is gitignored)
2. **Use parameters** for configurable values that change per environment
3. **Use services** for reusable logic and dependency injection
4. **Keep configs DRY** - Don't repeat same config across files
5. **Use tags** for grouping related services (event subscribers, message handlers)
6. **Document custom parameters** - Add comments explaining non-obvious configs

## Security Considerations

- ✅ `.env.local` contains secrets and is gitignored
- ✅ Database credentials in DATABASE_URL only
- ✅ APP_SECRET changed in production
- ✅ Session cookies are httponly and secure
- ✅ CSRF protection enabled by default
- ✅ File upload restrictions in place

## Common Issues

### Routes not found
- Verify route name in routes.yaml
- Check controller class and method exist
- Ensure method visibility is public
- Run `php bin/console debug:router`

### Services not injecting
- Check service is registered in services.yaml
- Verify parameter names match constructor
- Check for circular dependencies
- Run `php bin/console debug:container`

### Templates not found
- Verify template path in twig.yaml
- Check file exists in templates/ directory
- Ensure .twig extension is correct
- Check for typos in render() call

### File upload fails
- Check uploads/ directory exists
- Verify file size < max_file_size
- Check MIME type in allowed list
- Ensure web server has write permissions
