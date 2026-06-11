# Twig Templates & Dashboard Guide

## Overview

We've created a complete web-based document management dashboard with Bootstrap 5 styling and interactive features.

## Created Files

### Templates
- `templates/base.html.twig` - Base layout (navbar, footer, flash messages)
- `templates/document/list.html.twig` - Dashboard showing all documents with search & upload
- `templates/document/view.html.twig` - Individual document view page

### Styles & Scripts
- `public/css/style.css` - Custom styling (responsive, animations, accessibility)
- `public/js/main.js` - Client-side JavaScript utilities

## Features

### Dashboard (List View)
**Route:** `GET /api/documents`

Features:
- 📋 Display all uploaded documents in a table
- 🔍 Search by filename
- 🔂 Filter by status (pending, processing, completed, failed)
- ⬆️ Upload button (opens modal)
- 👁️ View button for each document
- ⚙️ Process button (queues for async processing)
- 🗑️ Delete button

### Upload Modal
- File input with validation
- File type restrictions (PDF, JPG, PNG)
- Max file size: 50MB
- Progress indication
- Auto-refresh after successful upload

### Document View Page
**Route:** `GET /api/documents/{id}`

Features:
- 📊 Full document metadata (filename, size, type, status)
- 📸 File preview (images embedded, PDF embedded, others show download link)
- ⚙️ Process button
- ⬇️ Download button
- 🗑️ Delete button
- 📋 Quick stats sidebar
- ⏳ Auto-refresh status every 5 seconds

## Routes

### Web Routes (HTML)
```
GET /api/documents              # Dashboard/List view
GET /api/documents/{id}         # Individual document view
```

### API Routes (JSON)
```
POST   /api/documents/upload    # Upload document
GET    /api/documents           # Search documents (JSON)
GET    /api/documents/{id}      # Get document (JSON)
POST   /api/documents/{id}/process  # Queue for processing
DELETE /api/documents/{id}      # Delete document
```

## Template Variables

### List Template (`list.html.twig`)
```php
documents  // array of DocumentResponse objects
query      // search query string
status     // filter status
page       // current page number
limit      // items per page
```

### View Template (`view.html.twig`)
```php
document   // single DocumentResponse object with:
           // - id, filename, originalName
           // - mimeType, fileSize
           // - status, uploadedAt, processedAt
           // - errorMessage, filePath
```

## CSS Classes & Utilities

### Status Badges
```html
<span class="badge bg-warning">⏳ Pending</span>
<span class="badge bg-primary">⚙️ Processing</span>
<span class="badge bg-success">✅ Completed</span>
<span class="badge bg-danger">❌ Failed</span>
```

### Button Styles
```html
<button class="btn btn-primary">Primary Action</button>
<button class="btn btn-success">Success</button>
<button class="btn btn-danger">Delete</button>
<button class="btn btn-warning">Warning</button>
<button class="btn btn-info">Info</button>
```

### Responsive Classes
- `.table-responsive` - Responsive tables on mobile
- `.col-md-*` - Bootstrap grid columns
- Automatic mobile menu adaptation

## JavaScript Functions

Available in `public/js/main.js`:

```javascript
uploadDocument(file)              // Upload file
processDocument(documentId)       // Queue for processing
deleteDocument(documentId)        // Delete document
getDocument(documentId)           // Fetch single document
searchDocuments(query, status)    // Search documents
formatFileSize(bytes)             // Format bytes to readable size
validateFile(file)                // Validate file before upload
showNotification(message, type)   // Show alert notification
```

## Styling Features

- **Responsive Design** - Works on desktop, tablet, mobile
- **Dark Mode Ready** - Uses CSS variables for easy theming
- **Smooth Animations** - Hover effects, transitions, pulsing badges
- **Accessibility** - Proper contrast, keyboard navigation
- **Bootstrap 5** - Latest Bootstrap framework
- **Custom Theme** - Primary color: #0d6efd (Blue)

## How to Use

### 1. Start the Server
```bash
php -S localhost:8000 -t public/
```

### 2. Access Dashboard
Open browser: `http://localhost:8000/api/documents`

### 3. Upload a Document
- Click "Upload Document" button
- Select PDF, JPG, or PNG file (max 50MB)
- Click "Upload"
- Document appears in list as "pending"

### 4. View Document
- Click "View" button on any document
- See full details, metadata, and file preview
- Option to process, download, or delete

### 5. Search Documents
- Use search box to filter by filename
- Use status dropdown to filter by processing status
- Click "Search" button

## File Structure

```
project-root/
├── templates/
│   ├── base.html.twig                 # Base layout
│   └── document/
│       ├── list.html.twig             # Dashboard
│       └── view.html.twig             # View page
├── public/
│   ├── css/
│   │   └── style.css                  # Styling
│   └── js/
│       └── main.js                    # JavaScript utilities
└── uploads/
    └── *files stored here*
```

## Customization

### Change Colors
Edit `public/css/style.css` CSS variables:
```css
:root {
    --primary-color: #0d6efd;
    --success-color: #198754;
    --danger-color: #dc3545;
}
```

### Change Bootstrap Theme
Update CDN link in `base.html.twig`:
```html
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
```

### Add New Columns to Table
Edit `list.html.twig` table headers and rows

### Modify File Upload Restrictions
Edit validation in `main.js` validateFile() function

## Troubleshooting

### Templates not rendering
- Check Twig is installed: `composer show symfony/twig-bundle`
- Verify controller has `extends AbstractController`
- Check `render()` method syntax

### Images not showing in preview
- Ensure files are in `/uploads` directory
- Check file path is correct
- Verify web server has read permissions

### Upload modal not working
- Check Bootstrap JS is loaded: `bootstrap.bundle.min.js`
- Verify modal ID matches data-bs-target
- Check file input name matches form handler

### Styling not applied
- Clear browser cache (Ctrl+Shift+Delete)
- Check CSS file path is correct
- Verify Bootstrap CDN link is working
