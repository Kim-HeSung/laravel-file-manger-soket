<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\FileRecord;
use App\Repositories\Contracts\FileRecordRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FileRecordRepository implements FileRecordRepositoryInterface
{
    public function search(array $criteria, int $perPage = 15): LengthAwarePaginator
    {
        $query = FileRecord::query()->where('is_deleted', 0);

        if (!empty($criteria['keyword'])) {
            $query->where('file_name', 'like', '%' . addcslashes($criteria['keyword'], '%_\\') . '%');
        }

        if (!empty($criteria['date_from'])) {
            $query->whereDate('created_at', '>=', $criteria['date_from']);
        }

        if (!empty($criteria['date_to'])) {
            $query->whereDate('created_at', '<=', $criteria['date_to']);
        }

        return $query->orderByDesc('no')->paginate($perPage)->withQueryString();
    }

    public function findActiveById(int $no): ?FileRecord
    {
        return FileRecord::where('no', $no)->where('is_deleted', 0)->first();
    }

    public function create(array $attributes): FileRecord
    {
        return FileRecord::create($attributes);
    }

    public function update(FileRecord $fileRecord, array $attributes): bool
    {
        return $fileRecord->update($attributes);
    }

    public function softDelete(FileRecord $fileRecord, int $userId): bool
    {
        return $fileRecord->update([
            'is_deleted' => 1,
            'updated_by' => $userId,
        ]);
    }
}