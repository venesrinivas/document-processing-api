<?php

namespace App\Service;

class FileStorageService
{
    private string $storageDirectory;

    public function __construct(string $projectDir = null)
    {
        $this->storageDirectory = ($projectDir ?? __DIR__ . '/../../') . '/uploads';
        $this->ensureStorageDirectoryExists();
    }

    private function ensureStorageDirectoryExists(): void
    {
        if (!is_dir($this->storageDirectory)) {
            if (!mkdir($this->storageDirectory, 0755, true)) {
                throw new \Exception("Failed to create storage directory");
            }
        }
    }

    public function store(string $tempPath, string $filename): string
    {
        if (!file_exists($tempPath)) {
            throw new \Exception("Source file does not exist");
        }

        $finalPath = $this->storageDirectory . '/' . $filename;

        if (!copy($tempPath, $finalPath)) {
            throw new \Exception("Failed to store file");
        }

        return $finalPath;
    }

    public function retrieve(string $filename): string
    {
        $path = $this->storageDirectory . '/' . $filename;
        if (!file_exists($path)) {
            throw new \Exception("File not found: {$filename}");
        }
        return $path;
    }

    public function delete(string $filename): void
    {
        $path = $this->storageDirectory . '/' . $filename;
        if (file_exists($path) && !unlink($path)) {
            throw new \Exception("Failed to delete file");
        }
    }

    public function exists(string $filename): bool
    {
        return file_exists($this->storageDirectory . '/' . $filename);
    }

    public function getStorageDirectory(): string
    {
        return $this->storageDirectory;
    }
}
