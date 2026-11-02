<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useForm, router, Link, Head } from '@inertiajs/vue3';

const props = defineProps({
    file: {
        type: Object,
        default: null,
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    _method: props.isEdit ? 'PUT' : 'POST',
    file_name: props.file ? props.file.file_name : '',
    uploaded_file: null,
});

const previewUrl = ref(null);
const fileInputRef = ref(null);

// ファイルオブジェクトをformに反映し、プレビューを生成する共通関数
const setFile = (file) => {
    if (!file) return;

    form.uploaded_file = file;

    // 画像ファイルの場合はプレビューURLを生成
    if (file.type.startsWith('image/')) {
        previewUrl.value = URL.createObjectURL(file);
    } else {
        previewUrl.value = null;
    }

    // ファイル名が空の場合は元のファイル名を自動入力
    if (!form.file_name) {
        form.file_name = file.name.replace(/\.[^/.]+$/, '');
    }
};

// ファイル選択時のイベントハンドラ
const handleFileChange = (e) => {
    const file = e.target.files[0] ?? null;
    setFile(file);
};

// クリップボード貼り付け（Paste）イベント処理
const handlePaste = (e) => {
    const items = (e.clipboardData || e.originalEvent.clipboardData)?.items;
    if (!items) return;

    for (let i = 0; i < items.length; i++) {
        if (items[i].type.indexOf('image') !== -1) {
            const blob = items[i].getAsFile();
            if (!blob) continue;

            // クリップボード画像からFileオブジェクトを生成
            const extension = blob.type.split('/')[1] || 'png';
            const timestamp = new Date().toISOString().replace(/[-:T.]/g, '').slice(0, 14);
            const pastedFile = new File([blob], `clipboard_${timestamp}.${extension}`, {
                type: blob.type,
            });

            // DataTransferを使用して実際のinput[type="file"]要素にも同期
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(pastedFile);
            if (fileInputRef.value) {
                fileInputRef.value.files = dataTransfer.files;
            }

            setFile(pastedFile);
            break;
        }
    }
};

// 画面全体の貼り付けイベントリスナー登録
onMounted(() => {
    window.addEventListener('paste', handlePaste);
});

onUnmounted(() => {
    window.removeEventListener('paste', handlePaste);
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});

// 登録・更新処理
const submit = () => {
    if (props.isEdit) {
        form.post(`/files/${props.file.no}`, { forceFormData: true });
    } else {
        form.post('/files', { forceFormData: true });
    }
};

// 削除処理（論理削除）
const destroyFile = () => {
    if (!confirm('このファイルを削除してもよろしいですか？')) return;
    router.delete(`/files/${props.file.no}`);
};
</script>

<template>
    <Head :title="isEdit ? 'ファイル更新・削除' : '新規ファイル登録'" />

    <div class="container">
        <div class="card">
            <header class="form-header">
                <h2>{{ isEdit ? 'ファイル更新・削除' : '新規ファイル登録' }}</h2>
                <Link href="/files" class="link-back">← 一覧に戻る</Link>
            </header>

            <form @submit.prevent="submit" class="form-body">
                <!-- ファイル名入力 -->
                <div class="form-group">
                    <label for="file_name">ファイル名 <span class="required">*</span></label>
                    <input
                        id="file_name"
                        v-model="form.file_name"
                        type="text"
                        placeholder="例: クリップボードスクリーンショット"
                        :class="{ 'is-invalid': form.errors.file_name }"
                    />
                    <p v-if="form.errors.file_name" class="error-msg">{{ form.errors.file_name }}</p>
                </div>

                <!-- ファイル選択およびクリップボード貼り付けエリア -->
                <div class="form-group">
                    <label for="uploaded_file">
                        ファイル添付
                        <span v-if="!isEdit" class="required">*</span>
                        <span v-else class="optional">(差し替える場合のみ選択)</span>
                    </label>

                    <!-- 貼り付け案内ボックス -->
                    <div class="paste-notice">
                        💡 <strong>クリップボード画像対応:</strong> 画面の任意の場所で <code>Ctrl + V</code> (Macは <code>Cmd + V</code>) を押すと、キャプチャした画像がそのまま添付されます。
                    </div>

                    <input
                        ref="fileInputRef"
                        id="uploaded_file"
                        type="file"
                        @change="handleFileChange"
                        :class="{ 'is-invalid': form.errors.uploaded_file }"
                    />
                    <small class="note">※ 最大ファイルサイズ: 10MB</small>
                    <p v-if="form.errors.uploaded_file" class="error-msg">{{ form.errors.uploaded_file }}</p>

                    <!-- 画像プレビューエリア -->
                    <div v-if="previewUrl" class="image-preview">
                        <p class="preview-title">添付画像のプレビュー:</p>
                        <img :src="previewUrl" alt="プレビュー" />
                    </div>
                </div>

                <!-- 操作ボタン -->
                <div class="actions">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ isEdit ? '更新する' : '登録する' }}
                    </button>
                    <Link href="/files" class="btn btn-secondary">キャンセル</Link>
                </div>
            </form>

            <!-- 削除エリア（更新時のみ表示） -->
            <div v-if="isEdit" class="danger-zone">
                <div class="danger-info">
                    <h4>ファイルの削除</h4>
                    <p>このファイルを一覧から削除（論理削除）します。</p>
                </div>
                <button type="button" @click="destroyFile" class="btn btn-danger">
                    削除する
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.container {
    max-width: 680px;
    margin: 40px auto;
    padding: 0 20px;
    font-family: 'Helvetica Neue', Arial, sans-serif;
    color: #333;
}
.card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    padding: 28px;
}
.form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 16px;
    margin-bottom: 24px;
}
.form-header h2 {
    font-size: 20px;
    font-weight: 700;
}
.link-back {
    font-size: 14px;
    color: #64748b;
    text-decoration: none;
}
.link-back:hover {
    text-decoration: underline;
}
.form-body {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-group label {
    font-size: 14px;
    font-weight: 600;
    color: #334155;
}
.paste-notice {
    background-color: #f0fdf4;
    border: 1px dashed #86efac;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 13px;
    color: #166534;
    margin-bottom: 4px;
}
.paste-notice code {
    background: #dcfce7;
    padding: 2px 6px;
    border-radius: 4px;
}
.form-group input[type="text"],
.form-group input[type="file"] {
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
}
.form-group input[type="file"] {
    padding: 6px;
    background: #f8fafc;
}
.form-group input.is-invalid {
    border-color: #ef4444;
}
.image-preview {
    margin-top: 10px;
    padding: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}
.preview-title {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 8px;
}
.image-preview img {
    max-width: 100%;
    max-height: 240px;
    border-radius: 4px;
    border: 1px solid #cbd5e1;
    object-fit: contain;
}
.required {
    color: #ef4444;
}
.optional, .note {
    font-size: 12px;
    color: #64748b;
}
.error-msg {
    font-size: 12px;
    color: #ef4444;
}
.actions {
    display: flex;
    gap: 12px;
    margin-top: 10px;
}
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    padding: 0 18px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
}
.btn-primary { background-color: #2563eb; color: #fff; }
.btn-secondary { background-color: #e2e8f0; color: #475569; }
.btn-danger { background-color: #ef4444; color: #fff; }
.btn:disabled { opacity: 0.6; cursor: not-allowed; }

.danger-zone {
    margin-top: 36px;
    padding-top: 24px;
    border-top: 1px dashed #cbd5e1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.danger-info h4 {
    font-size: 14px;
    font-weight: 700;
    color: #991b1b;
}
.danger-info p {
    font-size: 12px;
    color: #64748b;
}
</style>