<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $isEdit ? 'ファイル更新・削除' : 'ファイル新規登録' }}</title>
    <style>
        body { font-family: sans-serif; margin: 24px; max-width: 600px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-weight: bold; margin-bottom: 4px; }
        input[type="text"], input[type="file"] { width: 100%; padding: 8px; box-sizing: border-box; }
        .error { color: red; font-size: 0.9em; }
        .button-group { display: flex; gap: 10px; margin-top: 20px; }
    </style>
</head>
<body>

    <h2>{{ $isEdit ? 'ファイル更新・削除' : 'ファイル新規登録' }}</h2>

    @if ($errors->any())
        <div class="error" style="margin-bottom: 16px;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('files.update', $file->no) : route('files.store') }}" enctype="multipart/form-data">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="form-group">
            <label for="file_name">ファイル名</label>
            <input type="text" id="file_name" name="file_name" value="{{ old('file_name', $file->file_name ?? '') }}" required>
        </div>

        <div class="form-group">
            <label for="uploaded_file">ファイル登録欄 {{ $isEdit ? '(差し替える場合のみ選択)' : '' }}</label>
            <input type="file" id="uploaded_file" name="uploaded_file" {{ $isEdit ? '' : 'required' }}>
            <small>※ 最大サイズ: 10MB</small>
        </div>

        <div class="button-group">
            <button type="submit">{{ $isEdit ? '更新' : '登録' }}</button>
            <a href="{{ route('files.index') }}">戻る</a>
        </div>
    </form>

    {{-- 更新画面時のみ削除ボタン（論理削除）を表示 --}}
    @if($isEdit)
        <hr style="margin: 30px 0;">
        <form method="POST" action="{{ route('files.destroy', $file->no) }}" onsubmit="return confirm('本当に削除しますか？');">
            @csrf
            @method('DELETE')
            <button type="submit" style="background-color: #dc3545; color: white; border: none; padding: 8px 16px; cursor: pointer;">
                このファイルを削除する
            </button>
        </form>
    @endif

</body>
</html>