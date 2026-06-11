<?php

namespace App\DTO\Request;

class UploadDocumentRequest
{
    public function __construct(
        private string $filename,
        private string $mimeType,
        private int $fileSize,
        private string $filePath,
    ) {}

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getFileSize(): int
    {
        return $this->fileSize;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }
}
