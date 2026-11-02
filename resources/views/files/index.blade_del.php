<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ファイル管理 - 一覧</title>
    <style>
        body { font-family: sans-serif; margin: 24px; }
        .search-box { background: #f4f4f4; padding: 16px; margin-bottom: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background: #eaeaea; }
        .action-bar { display: flex; justify-content: space-between; align-items: center; }
    </style>
</head>
<body>

    <div class="action-bar">
        <h2>ファイル一覧</h2>
        <a href="{{ route('files.create') }}">+ 新規ファイル登録</a>
    </div>

    @if(session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif

    <!-- 検索フォーム -->
    <section class="search-box">
        <form method="GET" action="{{ route('files.index') }}">
            <label>ファイル名:
                <input type="text" name="keyword" value="{{ request('keyword') }}">
            </label>
            &nbsp;
            <label>登録日:
                <input type="date" name="date_from" value="{{ request('date_from') }}"> ～
                <input type="date" name="date_to" value="{{ request('date_to') }}">
            </label>
            &nbsp;
            <button type="submit">検索</button>
            <a href="{{ route('files.index') }}">リセット</a>
        </form>
    </section>

    <!-- 一覧テーブル -->
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>ファイル名</th>
                <th>サイズ (bytes)</th>
                <th>登録日時</th>
                <th>更新日時</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            @forelse($files as $item)
                <tr>
                    <td>{{ $item->no }}</td>
                    <td>{{ $item->file_name }}</td>
                    <td>{{ number_format($item->file_size) }} B</td>
                    <td>{{ $item->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ $item->updated_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <a href="{{ route('files.edit', $item->no) }}">更新</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">対象のファイルは見つかりませんでした。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 16px;">
        {{ $files->links() }}
    </div>

</body>
</html>