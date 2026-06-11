<?php

namespace App\Controller\Api;

use App\DTO\Request\UploadDocumentRequest;
use App\DTO\Request\SearchDocumentRequest;
use App\Service\DocumentService;
use App\Service\FileStorageService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/documents', name: 'api_documents_')]
class DocumentController extends AbstractController
{
    public function __construct(
        private DocumentService $documentService,
        private FileStorageService $fileStorageService,
    ) {}

    // ==================== WEB ROUTES ====================

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        file_put_contents('php://stderr', 'LIST METHOD CALLED' . PHP_EOL);

        $query = $request->query->get('query', '');
        $status = $request->query->get('status', '');
        $page = (int)($request->query->get('page') ?? 1);
        $limit = (int)($request->query->get('limit') ?? 20);

        $documents = $this->documentService->searchDocuments($query, $status, $page, $limit);

        return $this->render('document/list.html.twig', [
            'documents' => $documents,
            'query' => $query,
            'status' => $status,
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    #[Route('/{id<\d+>}/download', name: 'file_download', methods: ['GET'])]
    public function download(int $id): BinaryFileResponse|Response
    {
        try {
            $document = $this->documentService->getDocument($id);
            $filePath = $this->fileStorageService->retrieve($document->getFilename());

            return $this->file($filePath, $document->getOriginalName(), ResponseHeaderBag::DISPOSITION_INLINE);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('File not found');
        }
    }

    #[Route('/{id<\d+>}', name: 'view', methods: ['GET'])]
    public function view(int $id): Response
    {
        try {
            $document = $this->documentService->getDocument($id);
            return $this->render('document/view.html.twig', [
                'document' => $document,
            ]);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('Document not found');
        }
    }

    // ==================== API ROUTES ====================

    #[Route('/upload', name: 'api_upload', methods: ['POST'])]
    public function uploadApi(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (!$file) {
            return $this->json(['error' => 'No file provided'], 400);
        }

        $response = $this->documentService->uploadDocument(
            $file->getClientOriginalName(),
            $file->getClientOriginalName(),
            $file->getMimeType(),
            $file->getSize(),
            $file->getRealPath(),
        );

        return $this->json($response->toArray(), 201);
    }

    #[Route('/{id}', name: 'api_get', methods: ['GET'])]
    public function getApi(int $id): JsonResponse
    {
        try {
            $response = $this->documentService->getDocument($id);
            return $this->json($response->toArray());
        } catch (\Exception $e) {
            return $this->json(['error' => 'Document not found'], 404);
        }
    }

    #[Route('', name: 'api_search', methods: ['GET'])]
    public function searchApi(Request $request): JsonResponse
    {
        $searchRequest = new SearchDocumentRequest(
            query: $request->query->get('query') ?? '',
            status: $request->query->get('status'),
            page: (int)($request->query->get('page') ?? 1),
            limit: (int)($request->query->get('limit') ?? 20),
        );

        $documents = $this->documentService->searchDocuments(
            $searchRequest->getQuery(),
            $searchRequest->getStatus(),
            $searchRequest->getPage(),
            $searchRequest->getLimit(),
        );

        return $this->json([
            'documents' => array_map(fn($doc) => $doc->toArray(), $documents),
            'total' => count($documents),
        ]);
    }

    #[Route('/{id}/process', name: 'api_process', methods: ['POST'])]
    public function processApi(int $id): JsonResponse
    {
        file_put_contents('php://stderr', 'PROCESS METHOD CALLED FOR ID: ' . $id . PHP_EOL);

        try {
            file_put_contents('php://stderr', 'CALLING queueForProcessing' . PHP_EOL);
            $this->documentService->queueForProcessing($id);
            file_put_contents('php://stderr', 'queueForProcessing RETURNED' . PHP_EOL);
            return $this->json(['status' => 'queued'], 202);
        } catch (\Exception $e) {
            file_put_contents('php://stderr', 'EXCEPTION: ' . $e->getMessage() . PHP_EOL);
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/{id}', name: 'api_delete', methods: ['DELETE'])]
    public function deleteApi(int $id): JsonResponse
    {
        try {
            // TODO: Implement delete functionality
            return $this->json(['status' => 'deleted'], 200);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }
}
