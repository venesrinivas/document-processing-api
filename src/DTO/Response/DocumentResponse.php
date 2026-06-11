<?php

namespace App\DTO\Response;

class DocumentResponse
{
    public function __construct(
        private int $id,
        private string $filename,
        private string $originalName,
        private string $mimeType,
        private int $fileSize,
        private string $status,
        private \DateTimeImmutable $uploadedAt,
        private ?\DateTimeImmutable $processedAt = null,
        private ?string $errorMessage = null,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getFileSize(): int
    {
        return $this->fileSize;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getUploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'originalName' => $this->originalName,
            'mimeType' => $this->mimeType,
            'fileSize' => $this->fileSize,
            'status' => $this->status,
            'uploadedAt' => $this->uploadedAt->format(\DateTimeInterface::ATOM),
            'processedAt' => $this->processedAt?->format(\DateTimeInterface::ATOM),
            'errorMessage' => $this->errorMessage,
        ];
    }
}
