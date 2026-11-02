<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\FileRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FileRecordRepositoryInterface
{
    public function search(array $criteria, int $perPage = 15): LengthAwarePaginator;

    public function findActiveById(int $no): ?FileRecord;

    public function create(array $attributes): FileRecord;

    public function update(FileRecord $fileRecord, array $attributes): bool;

    public function softDelete(FileRecord $fileRecord, int $userId): bool;
}