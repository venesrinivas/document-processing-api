<?php

namespace App\MessageHandler;

use App\Message\ProcessDocumentMessage;
use App\Repository\DocumentRepository;
use App\Service\DocumentProcessor;

class ProcessDocumentHandler
{
    public function __construct(
        private DocumentRepository $documentRepository,
        private DocumentProcessor $documentProcessor,
    ) {}

    public function __invoke(ProcessDocumentMessage $message): void
    {
        $logFile = $_SERVER['DOCUMENT_ROOT'] . '/../var/log/handler.log';
        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] HANDLER: Processing document ' . $message->getDocumentId() . PHP_EOL, FILE_APPEND);

        $document = $this->documentRepository->find($message->getDocumentId());
        if (!$document) {
            file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] HANDLER: Document not found' . PHP_EOL, FILE_APPEND);
            throw new \Exception("Document not found");
        }

        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] HANDLER: Found document, calling processor' . PHP_EOL, FILE_APPEND);
        $this->documentProcessor->process($document);
        $this->documentRepository->save($document);

        file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] HANDLER: Document processed, status: ' . $document->getStatus() . PHP_EOL, FILE_APPEND);
    }
}
