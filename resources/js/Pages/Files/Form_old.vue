<script setup>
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

// Inertia Form ヘルパーの初期化
const form = useForm({
    _method: props.isEdit ? 'PUT' : 'POST',
    file_name: props.file ? props.file.file_name : '',
    uploaded_file: null,
});

// ファイル選択時のイベントハンドラ
const handleFileChange = (e) => {
    form.uploaded_file = e.target.files[0] ?? null;
};

// 登録・更新処理
const submit = () => {
    if (props.isEdit) {
        // multipart/form-data で PUT リクエストを送信するための Laravel メソッドスプーフィング
        form.post(`/files/${props.file.no}`, {
            forceFormData: true,
        });
    } else {
        form.post('/files', {
            forceFormData: true,
        });
    }
};

// 削除処理（論理削除）
const destroyFile = () => {
    if (!confirm('このファイルを削除してもよろしいですか？')) {
        return;
    }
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
                <!-- ファイル名 -->
                <div class="form-group">
                    <label for="file_name">ファイル名 <span class="required">*</span></label>
                    <input
                        id="file_name"
                        v-model="form.file_name"
                        type="text"
                        placeholder="例: プロジェクト提案資料"
                        :class="{ 'is-invalid': form.errors.file_name }"
                    />
                    <p v-if="form.errors.file_name" class="error-msg">{{ form.errors.file_name }}</p>
                </div>

                <!-- ファイル登録欄 -->
                <div class="form-group">
                    <label for="uploaded_file">
                        ファイル選択
                        <span v-if="!isEdit" class="required">*</span>
                        <span v-else class="optional">(差し替える場合のみ選択)</span>
                    </label>
                    <input
                        id="uploaded_file"
                        type="file"
                        @change="handleFileChange"
                        :class="{ 'is-invalid': form.errors.uploaded_file }"
                    />
                    <small class="note">※ 最大ファイルサイズ: 10MB</small>
                    <p v-if="form.errors.uploaded_file" class="error-msg">{{ form.errors.uploaded_file }}</p>
                </div>

                <!-- アクションボタン -->
                <div class="actions">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ isEdit ? '更新する' : '登録する' }}
                    </button>
                    <Link href="/files" class="btn btn-secondary">キャンセル</Link>
                </div>
            </form>

            <!-- 削除エリア（更新モード時のみ表示） -->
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
.required {
    color: #ef4444;
}
.optional {
    font-size: 12px;
    font-weight: normal;
    color: #64748b;
}
.note {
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
    text-decoration: none;
    cursor: pointer;
    border: none;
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