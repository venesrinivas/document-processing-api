<?php

namespace App\Exception;

class DocumentException extends \Exception
{
    public static function invalidFile(string $message = ''): self
    {
        return new self("Invalid file: {$message}");
    }

    public static function uploadFailed(string $message = ''): self
    {
        return new self("Upload failed: {$message}");
    }

    public static function processingFailed(string $message = ''): self
    {
        return new self("Processing failed: {$message}");
    }

    public static function notFound(int $id): self
    {
        return new self("Document with ID {$id} not found");
    }
}
