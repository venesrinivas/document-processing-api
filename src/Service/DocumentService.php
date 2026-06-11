<?php

namespace App\Service;

use App\Entity\Document;
use App\Repository\DocumentRepository;
use App\DTO\Response\DocumentResponse;
use App\Message\ProcessDocumentMessage;
use Symfony\Component\Messenger\MessageBusInterface;

class DocumentService
{
    public function __construct(
        private DocumentRepository $documentRepository,
        private FileStorageService $fileStorageService,
        private DocumentProcessor $documentProcessor,
        private MessageBusInterface $messageBus,
    ) {}

    public function uploadDocument(string $filename, string $originalName, string $mimeType, int $fileSize, string $filePath): DocumentResponse
    {
        $document = new Document();
        $document->setFilename($filename);
        $document->setOriginalName($originalName);
        $document->setMimeType($mimeType);
        $document->setFileSize($fileSize);
        $document->setFilePath($filePath);
        $document->setStatus('uploaded');
        $document->setUploadedAt(new \DateTimeImmutable());

        $this->documentRepository->save($document);

        return $this->mapToResponse($document);
    }

    public function getDocument(int $id): DocumentResponse
    {
        $document = $this->documentRepository->find($id);
        if (!$document) {
            throw new \Exception("Document not found");
        }
        return $this->mapToResponse($document);
    }

    public function searchDocuments(string $query = '', ?string $status = null, int $page = 1, int $limit = 20): array
    {
        $criteria = [];
        if ($status) {
            $criteria['status'] = $status;
        }

        $documents = $this->documentRepository->findBy($criteria);
        return array_map(fn(Document $doc) => $this->mapToResponse($doc), $documents);
    }

    public function queueForProcessing(int $id): void
    {
        $logFile = $_SERVER['DOCUMENT_ROOT'] . '/../var/log/handler.log';
        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] SERVICE: queueForProcessing called for ID: ' . $id . PHP_EOL, FILE_APPEND);

        $document = $this->documentRepository->find($id);
        if (!$document) {
            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] SERVICE: Document not found' . PHP_EOL, FILE_APPEND);
            throw new \Exception("Document not found");
        }

        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] SERVICE: Setting status to processing' . PHP_EOL, FILE_APPEND);
        $document->setStatus('processing');
        $this->documentRepository->save($document);

        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] SERVICE: Dispatching ProcessDocumentMessage' . PHP_EOL, FILE_APPEND);
        $this->messageBus->dispatch(new ProcessDocumentMessage($id));
        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] SERVICE: Message dispatched' . PHP_EOL, FILE_APPEND);
    }

    private function mapToResponse(Document $document): DocumentResponse
    {
        return new DocumentResponse(
            $document->getId(),
            $document->getFilename(),
            $document->getOriginalName(),
            $document->getMimeType(),
            $document->getFileSize(),
            $document->getStatus(),
            $document->getUploadedAt(),
            $document->getProcessedAt(),
            $document->getErrorMessage(),
        );
    }
}
