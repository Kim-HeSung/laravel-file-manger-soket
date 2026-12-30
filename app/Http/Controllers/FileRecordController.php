<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SearchFileRecordRequest;
use App\Http\Requests\StoreFileRecordRequest;
use App\Http\Requests\UpdateFileRecordRequest;
use App\Repositories\Contracts\FileRecordRepositoryInterface;
use App\Services\FileRecordService;
use App\Events\FileListUpdatedEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class FileRecordController extends Controller
{
    public function __construct(
        private readonly FileRecordRepositoryInterface $repository,
        private readonly FileRecordService $service
    ) {}

    /**
     * 一覧画面表示（Index.vue）
     */
    public function index(SearchFileRecordRequest $request): Response
    {
        $criteria = $request->validated();

        return Inertia::render('Files/Index', [
            'files' => $this->repository->search($criteria),
            'filters' => $criteria,
        ]);
    }

    /**
     * 新規登録画面表示（Form.vue）
     */
    public function create(): Response
    {
        return Inertia::render('Files/Form', [
            'file' => null,
            'isEdit' => false,
        ]);
    }

    /**
     * 新規ファイル登録処理
     */
    public function store(StoreFileRecordRequest $request): RedirectResponse
    {
        $record = $this->service->registerFile(
            fileName: $request->input('file_name'),
            file: $request->file('uploaded_file'),
            userId: Auth::id()
        );

        // イベント発火
        broadcast(new FileListUpdatedEvent('registered', $record->file_name, config('app.env_name', 'A_PC')))->toOthers();

        return redirect()->route('files.index')->with('success', 'ファイルを登録しました。');
    }

    /**
     * 更新・削除画面表示（Form.vue）
     */
    public function edit(int $no): Response
    {
        $file = $this->repository->findActiveById($no);
        abort_if(!$file, 404, '対象のファイルが見つかりません。');

        return Inertia::render('Files/Form', [
            'file' => $file,
            'isEdit' => true,
        ]);
    }

    /**
     * ファイル更新処理
     */
    public function update(UpdateFileRecordRequest $request, int $no): RedirectResponse
    {
        $file = $this->repository->findActiveById($no);
        abort_if(!$file, 404, '対象のファイルが見つかりません。');

        $this->service->updateFile(
            record: $file,
            fileName: $request->input('file_name'),
            newFile: $request->file('uploaded_file'),
            userId: Auth::id()
        );

        // イベント発火
        broadcast(new FileListUpdatedEvent('updated', $request->input('file_name'), config('app.env_name', 'A_PC')))->toOthers();

        return redirect()->route('files.index')->with('success', 'ファイルを更新しました。');
    }

    /**
     * ファイル削除処理（論理削除）
     */
    public function destroy(int $no): RedirectResponse
    {
        $file = $this->repository->findActiveById($no);
        abort_if(!$file, 404, '対象のファイルが見つかりません。');

        $this->service->deleteFile($file, (int)Auth::id());

        // イベント発火
        broadcast(new FileListUpdatedEvent('deleted', $file->file_name, config('app.env_name', 'A_PC')))->toOthers();

        return redirect()->route('files.index')->with('success', 'ファイルを削除しました。');
    }
}