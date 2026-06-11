<?php

namespace App\Repository;

use App\Entity\Document;

class DocumentRepository
{
    private array $documents = [];
    private int $nextId = 1;

    public function save(Document $document): void
    {
        if ($document->getId() === null) {
            $reflection = new \ReflectionClass($document);
            $idProperty = $reflection->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue($document, $this->nextId++);
        }
        $this->documents[$document->getId()] = $document;
    }

    public function find(int $id): ?Document
    {
        return $this->documents[$id] ?? null;
    }

    public function findAll(): array
    {
        return array_values($this->documents);
    }

    public function findBy(array $criteria): array
    {
        return array_filter($this->documents, function (Document $doc) use ($criteria) {
            foreach ($criteria as $key => $value) {
                $getter = 'get' . ucfirst($key);
                if (method_exists($doc, $getter) && $doc->$getter() !== $value) {
                    return false;
                }
            }
            return true;
        });
    }

    public function remove(Document $document): void
    {
        unset($this->documents[$document->getId()]);
    }
}
