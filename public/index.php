<?php

// Load Composer autoloader
require_once dirname(__DIR__).'/vendor/autoload.php';

// Set environment variables
$_ENV['APP_ENV'] = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'dev';
$_ENV['APP_DEBUG'] = $_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? true;

// Load environment variables from .env.local
$dotenv = dirname(__DIR__) . '/.env.local';
if (file_exists($dotenv)) {
    $lines = file($dotenv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Initialize Twig
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$loader = new FilesystemLoader(dirname(__DIR__) . '/templates');
$twig = new Environment($loader, [
    'debug' => $_ENV['APP_DEBUG'] ?? true,
    'cache' => dirname(__DIR__) . '/var/cache',
]);

// Add debug extension
if ($_ENV['APP_DEBUG'] ?? false) {
    $twig->addExtension(new \Twig\Extension\DebugExtension());
}

// Routes
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove the base path from request URI if needed
$basePath = '/upwork/document-processing-api/public';
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}
if (empty($path)) {
    $path = '/';
}

// Static files - serve directly
if ($path !== '/' && preg_match('#\.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$#', $path)) {
    return false;
}

// Mock data for demonstration
$uploadsDir = dirname(__DIR__) . '/uploads';
$documentsFile = $uploadsDir . '/documents.json';

// Ensure uploads directory exists
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

// Load documents from file
$mockDocuments = [];
if (file_exists($documentsFile)) {
    $jsonData = json_decode(file_get_contents($documentsFile), true);
    if ($jsonData) {
        foreach ($jsonData as $docData) {
            $doc = (object)[
                'id' => $docData['id'],
                'filename' => $docData['filename'],
                'originalName' => $docData['originalName'],
                'mimeType' => $docData['mimeType'],
                'fileSize' => $docData['fileSize'],
                'status' => $docData['status'],
                'uploadedAt' => new DateTime($docData['uploadedAt']),
                'processedAt' => $docData['processedAt'] ? new DateTime($docData['processedAt']) : null,
                'errorMessage' => $docData['errorMessage'],
                'processingStartedAt' => $docData['processingStartedAt'] ? new DateTime($docData['processingStartedAt']) : null,
            ];
            $mockDocuments[] = $doc;
        }
    }
}

// Function to save documents to file
function saveDocuments(&$docs, $filepath) {
    $data = array_map(function($doc) {
        return [
            'id' => $doc->id,
            'filename' => $doc->filename,
            'originalName' => $doc->originalName,
            'mimeType' => $doc->mimeType,
            'fileSize' => $doc->fileSize,
            'status' => $doc->status,
            'uploadedAt' => $doc->uploadedAt->format(DateTime::ATOM),
            'processedAt' => $doc->processedAt?->format(DateTime::ATOM),
            'errorMessage' => $doc->errorMessage,
            'processingStartedAt' => $doc->processingStartedAt?->format(DateTime::ATOM),
        ];
    }, $docs);
    file_put_contents($filepath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Route: Dashboard
if ($path === '/' || $path === '/documents') {
    $query = $_GET['query'] ?? '';
    $status = $_GET['status'] ?? '';

    // Filter documents based on query
    $documents = $mockDocuments;
    if ($status) {
        $documents = array_filter($documents, fn($doc) => $doc->status === $status);
    }
    if ($query) {
        $documents = array_filter($documents, fn($doc) =>
            stripos($doc->filename, $query) !== false ||
            stripos($doc->originalName, $query) !== false
        );
    }
    $documents = array_values($documents);

    echo $twig->render('document/list.html.twig', [
        'documents' => $documents,
        'query' => $query,
        'status' => $status,
        'page' => 1,
        'limit' => 20,
    ]);
    exit;
}

// Route: View Document
if (preg_match('#^/documents/(\d+)$#', $path, $matches)) {
    $documentId = (int)$matches[1];
    $document = null;

    foreach ($mockDocuments as $doc) {
        if ($doc->id === $documentId) {
            $document = $doc;
            break;
        }
    }

    if (!$document) {
        http_response_code(404);
        echo $twig->render('document/view.html.twig', [
            'document' => null,
            'error' => 'Document not found'
        ]);
        exit;
    }

    echo $twig->render('document/view.html.twig', [
        'document' => $document,
    ]);
    exit;
}

// Route: Upload Document (API)
if ($path === '/api/documents/upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(['error' => 'No file provided']);
        exit;
    }

    $file = $_FILES['file'];
    $uploadDir = dirname(__DIR__) . '/uploads';

    // Validate file
    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
    if (!in_array($file['type'], $allowedMimes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid file type. Allowed: PDF, JPG, PNG']);
        exit;
    }

    if ($file['size'] > 52428800) { // 50MB
        http_response_code(400);
        echo json_encode(['error' => 'File too large. Max 50MB']);
        exit;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'Upload error: ' . $file['error']]);
        exit;
    }

    // Create uploads directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename
    $filename = uniqid('doc_') . '_' . basename($file['name']);
    $filepath = $uploadDir . '/' . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save file']);
        exit;
    }

    // Add to mock documents
    $newDoc = (object)[
        'id' => count($mockDocuments) + 1,
        'filename' => $filename,
        'originalName' => $file['name'],
        'mimeType' => $file['type'],
        'fileSize' => $file['size'],
        'status' => 'uploaded',
        'uploadedAt' => new DateTime(),
        'processedAt' => null,
        'errorMessage' => null,
        'processingStartedAt' => null,
    ];
    $mockDocuments[] = $newDoc;

    // Save to file
    saveDocuments($mockDocuments, $documentsFile);

    http_response_code(201);
    echo json_encode([
        'id' => $newDoc->id,
        'filename' => $newDoc->filename,
        'originalName' => $newDoc->originalName,
        'mimeType' => $newDoc->mimeType,
        'fileSize' => $newDoc->fileSize,
        'status' => $newDoc->status,
        'uploadedAt' => $newDoc->uploadedAt->format(DateTime::ATOM),
    ]);
    exit;
}

// Route: API Documents Search/List
if ($path === '/api/documents' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');

    $query = $_GET['query'] ?? '';
    $status = $_GET['status'] ?? '';
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 20);

    $documents = $mockDocuments;

    // Filter by status
    if ($status) {
        $documents = array_filter($documents, fn($doc) => $doc->status === $status);
    }

    // Filter by query
    if ($query) {
        $documents = array_filter($documents, fn($doc) =>
            stripos($doc->filename, $query) !== false ||
            stripos($doc->originalName, $query) !== false
        );
    }

    // Convert to array format
    $result = array_map(function($doc) {
        return [
            'id' => $doc->id,
            'filename' => $doc->filename,
            'originalName' => $doc->originalName,
            'mimeType' => $doc->mimeType,
            'fileSize' => $doc->fileSize,
            'status' => $doc->status,
            'uploadedAt' => $doc->uploadedAt->format(DateTime::ATOM),
            'processedAt' => $doc->processedAt?->format(DateTime::ATOM),
            'errorMessage' => $doc->errorMessage,
        ];
    }, array_values($documents));

    echo json_encode([
        'documents' => $result,
        'total' => count($result),
        'page' => $page,
        'limit' => $limit,
    ]);
    exit;
}

// Route: Get Single Document (API)
if (preg_match('#^/api/documents/(\d+)$#', $path, $matches) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');

    $documentId = (int)$matches[1];
    $document = null;

    foreach ($mockDocuments as &$doc) {
        if ($doc->id === $documentId) {
            $document = $doc;

            // Auto-complete processing after 5 seconds
            if ($document->status === 'processing' && $document->processingStartedAt) {
                $elapsed = (new DateTime())->getTimestamp() - $document->processingStartedAt->getTimestamp();
                if ($elapsed >= 5) {
                    $document->status = 'completed';
                    $document->processedAt = new DateTime();
                    saveDocuments($mockDocuments, $documentsFile);
                }
            }
            break;
        }
    }

    if (!$document) {
        http_response_code(404);
        echo json_encode(['error' => 'Document not found']);
        exit;
    }

    echo json_encode([
        'id' => $document->id,
        'filename' => $document->filename,
        'originalName' => $document->originalName,
        'mimeType' => $document->mimeType,
        'fileSize' => $document->fileSize,
        'status' => $document->status,
        'uploadedAt' => $document->uploadedAt->format(DateTime::ATOM),
        'processedAt' => $document->processedAt?->format(DateTime::ATOM),
        'errorMessage' => $document->errorMessage,
    ]);
    exit;
}

// Route: Process Document (API)
if (preg_match('#^/api/documents/(\d+)/process$#', $path, $matches) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $documentId = (int)$matches[1];

    foreach ($mockDocuments as &$doc) {
        if ($doc->id === $documentId) {
            $doc->status = 'processing';
            $doc->processingStartedAt = new DateTime();

            // Save to file
            saveDocuments($mockDocuments, $documentsFile);

            echo json_encode(['status' => 'queued', 'message' => 'Document queued for processing']);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Document not found']);
    exit;
}

// Route: Delete Document (API)
if (preg_match('#^/api/documents/(\d+)$#', $path, $matches) && $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    header('Content-Type: application/json');

    $documentId = (int)$matches[1];

    foreach ($mockDocuments as $key => $doc) {
        if ($doc->id === $documentId) {
            // Delete file from uploads
            @unlink($uploadsDir . '/' . $doc->filename);
            unset($mockDocuments[$key]);

            // Save to file
            saveDocuments($mockDocuments, $documentsFile);

            echo json_encode(['status' => 'deleted']);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(['error' => 'Document not found']);
    exit;
}

// Route: Welcome/Home
if ($path === '/' || $path === '') {
    echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Document Management API</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .container { max-width: 1000px; }
        .welcome-box { background: white; border-radius: 10px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
        .btn-lg { padding: 12px 30px; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="welcome-box">
            <h1 class="mb-3">🚀 Document Processing API</h1>
            <p class="lead mb-4">Welcome to the Document Management System</p>

            <div class="mb-4">
                <a href="/documents" class="btn btn-primary btn-lg me-2">
                    📋 Go to Dashboard
                </a>
                <a href="/api/documents" class="btn btn-secondary btn-lg">
                    📡 API Endpoints
                </a>
            </div>

            <div class="alert alert-success">
                <h4>✅ System Ready</h4>
                <p>Composer dependencies installed and Twig templates configured!</p>
            </div>

            <h3 class="mt-5">Available Routes:</h3>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Method</th>
                        <th>Route</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-info">GET</span></td>
                        <td>/documents</td>
                        <td>Dashboard - View all documents</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-info">GET</span></td>
                        <td>/documents/{id}</td>
                        <td>View single document</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-success">POST</span></td>
                        <td>/api/documents/upload</td>
                        <td>Upload document</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-info">GET</span></td>
                        <td>/api/documents</td>
                        <td>Search documents</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-info">GET</span></td>
                        <td>/api/documents/{id}</td>
                        <td>Get document details</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-success">POST</span></td>
                        <td>/api/documents/{id}/process</td>
                        <td>Process document</td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-danger">DELETE</span></td>
                        <td>/api/documents/{id}</td>
                        <td>Delete document</td>
                    </tr>
                </tbody>
            </table>

            <h3 class="mt-5">Features Implemented:</h3>
            <ul class="list-group">
                <li class="list-group-item">✅ Entity, DTOs, Services, Controllers</li>
                <li class="list-group-item">✅ Twig Templates (base, list, view)</li>
                <li class="list-group-item">✅ CSS & JavaScript assets</li>
                <li class="list-group-item">✅ Configuration files (routes, services)</li>
                <li class="list-group-item">✅ Database migrations</li>
                <li class="list-group-item">✅ Mock data for testing</li>
            </ul>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
HTML;
    exit;
}

// 404 for unknown routes
http_response_code(404);
echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>404 Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>404 - Not Found</h1>
        <p>The requested path <code>$path</code> was not found.</p>
        <a href="/documents" class="btn btn-primary">Go to Dashboard</a>
    </div>
</body>
</html>
HTML;


