<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FileRecord;
use App\Repositories\Contracts\FileRecordRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FileRecordService
{
    public function __construct(
        private readonly FileRecordRepositoryInterface $repository
    ) {}

    public function registerFile(string $fileName, UploadedFile $file, ?int $userId): FileRecord
    {
        return DB::transaction(function () use ($fileName, $file, $userId) {
            $path = $file->store('uploads', 'local');

            return $this->repository->create([
                'file_name' => $fileName,
                'storage_path' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getClientMimeType(),
                'is_deleted' => 0,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        });
    }

    public function updateFile(FileRecord $record, string $fileName, ?UploadedFile $newFile, ?int $userId): bool
    {
        return DB::transaction(function () use ($record, $fileName, $newFile, $userId) {
            $payload = [
                'file_name' => $fileName,
                'updated_by' => $userId,
            ];

            if ($newFile !== null) {
                // 旧ファイルをストレージから削除
                if (Storage::disk('local')->exists($record->storage_path)) {
                    Storage::disk('local')->delete($record->storage_path);
                }

                $payload['storage_path'] = $newFile->store('uploads', 'local');
                $payload['file_size'] = $newFile->getSize();
                $payload['mime_type'] = $newFile->getClientMimeType();
            }

            return $this->repository->update($record, $payload);
        });
    }

    public function deleteFile(FileRecord $record, int $userId): bool
    {
        return $this->repository->softDelete($record, $userId);
    }
}