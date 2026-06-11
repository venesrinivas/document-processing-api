<?php

namespace App\Service;

use App\Entity\Document;

class DocumentProcessor
{
    public function process(Document $document): void
    {
        try {
            // Placeholder for document processing logic
            // - OCR processing
            // - Validation
            // - Content extraction
            // - etc.

            $document->setStatus('completed');
            $document->setProcessedAt(new \DateTimeImmutable());
        } catch (\Exception $e) {
            $document->setStatus('failed');
            $document->setErrorMessage($e->getMessage());
        }
    }

    public function validate(Document $document): bool
    {
        if ($document->getFileSize() <= 0) {
            return false;
        }

        $allowedMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        if (!in_array($document->getMimeType(), $allowedMimeTypes)) {
            return false;
        }

        return true;
    }
}
