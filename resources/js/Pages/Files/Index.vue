<script setup>
import { reactive, ref, onMounted, onUnmounted } from 'vue';
import { router, Link, Head } from '@inertiajs/vue3';

const props = defineProps({
    files: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ keyword: '', date_from: '', date_to: '' }),
    },
});

// 検索条件のリアクティブステート
const form = reactive({
    keyword: props.filters.keyword || '',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
});

// 検索実行
const search = () => {
    router.get('/files', form, {
        preserveState: true,
        replace: true,
    });
};

// 検索リセット
const reset = () => {
    form.keyword = '';
    form.date_from = '';
    form.date_to = '';
    router.get('/files');
};

// バイト数表示フォーマット
const formatSize = (bytes) => {
    if (!bytes || bytes === 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return (bytes / Math.pow(1024, i)).toFixed(2) + ' ' + units[i];
};

// 日時フォーマット (YYYY-MM-DD HH:mm)
const formatDate = (dateString) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString('ja-JP', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// 通知用ステート
const alertMessage = ref(null);
let alertTimeoutId = null;

onMounted(() => {
    // チャンネルの購読開始
    window.Echo.channel('file-management-channel')
        .listen('.file.updated', (event) => {
            const actionText = {
                registered: '登録',
                updated: '更新',
                deleted: '削除',
            }[event.action] || '変更';

            // 1. 他環境からの更新をアラート通知
            alertMessage.value = `【${event.senderEnv}】ファイル「${event.fileName}」が${actionText}されました。`;

            // 2. 一覧ページのリストを自動更新（画面全体を再読み込みせず、ファイルデータのみ最新化）
            router.reload({
                only: ['files'],
                preserveScroll: true,
            });

            if (alertTimeoutId !== null) {
                clearTimeout(alertTimeoutId);
            }

            alertTimeoutId = setTimeout(() => {
                alertMessage.value = null;
                alertTimeoutId = null;
            }, 3000);

            // // 5秒後にアラートを消去
            // setTimeout(() => {
            //     alertMessage.value = null;
            // }, 5000);
        });
});

onUnmounted(() => {
    if (alertTimeoutId !== null) {
        clearTimeout(alertTimeoutId);
    }
    // コンポーネント破棄時に購読解除
    window.Echo.leaveChannel('file-management-channel');
});
</script>

<template>
    <Head title="ファイル一覧" />

    <div class="container">
        <!-- リアルタイム同期アラートバー -->
        <div v-if="alertMessage" class="socket-alert">
            🔔 {{ alertMessage }}
        </div>

        <!-- ヘッダーエリア -->
        <header class="header">
            <h1>ファイル管理一覧</h1>
            <Link href="/files/create" class="btn btn-primary">+ 新規ファイル登録</Link>
        </header>

        <!-- 画面上部：検索エリア -->
        <section class="card search-box">
            <form @submit.prevent="search" class="search-form">
                <div class="form-group">
                    <label for="keyword">ファイル名（部分一致）</label>
                    <input
                        id="keyword"
                        v-model="form.keyword"
                        type="text"
                        placeholder="ファイル名を入力..."
                    />
                </div>

                <div class="form-group date-range">
                    <label>登録日時範囲</label>
                    <div class="date-inputs">
                        <input v-model="form.date_from" type="date" />
                        <span>～</span>
                        <input v-model="form.date_to" type="date" />
                    </div>
                </div>

                <div class="search-actions">
                    <button type="submit" class="btn btn-search">検索</button>
                    <button type="button" @click="reset" class="btn btn-reset">リセット</button>
                </div>
            </form>
        </section>

        <!-- 画面下部：一覧テーブルエリア -->
        <section class="card table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">No</th>
                        <th>ファイル名</th>
                        <th style="width: 130px;">サイズ</th>
                        <th style="width: 170px;">登録日時</th>
                        <th style="width: 170px;">更新日時</th>
                        <th style="width: 100px; text-align: center;">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in files.data" :key="item.no">
                        <td>{{ item.no }}</td>
                        <td class="font-bold">{{ item.file_name }}</td>
                        <td>{{ formatSize(item.file_size) }}</td>
                        <td>{{ formatDate(item.created_at) }}</td>
                        <td>{{ formatDate(item.updated_at) }}</td>
                        <td style="text-align: center;">
                            <Link :href="`/files/${item.no}/edit`" class="btn btn-edit">更新</Link>
                        </td>
                    </tr>
                    <tr v-if="files.data.length === 0">
                        <td colspan="6" class="no-data">
                            登録されたファイルが存在しないか、条件に一致しません。
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- ページネーションリンク -->
            <div v-if="files.links && files.links.length > 3" class="pagination">
                <Component
                    :is="link.url ? Link : 'span'"
                    v-for="(link, index) in files.links"
                    :key="index"
                    :href="link.url"
                    v-html="link.label"
                    class="page-link"
                    :class="{ active: link.active, disabled: !link.url }"
                />
            </div>
        </section>
    </div>
</template>

<style scoped>
.container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 0 20px;
    font-family: 'Helvetica Neue', Arial, sans-serif;
    color: #333;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}
.header h1 {
    font-size: 24px;
    font-weight: 700;
}
.card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    padding: 20px;
    margin-bottom: 24px;
}
.search-form {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 16px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-group label {
    font-size: 13px;
    font-weight: 600;
    color: #4a5568;
}
.form-group input {
    height: 38px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}
.date-inputs {
    display: flex;
    align-items: center;
    gap: 8px;
}
.search-actions {
    display: flex;
    gap: 8px;
}
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    padding: 0 16px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: none;
}
.btn-primary { background-color: #2563eb; color: #fff; }
.btn-search { background-color: #0f172a; color: #fff; }
.btn-reset { background-color: #e2e8f0; color: #475569; }
.btn-edit {
    background-color: #f1f5f9;
    color: #0f172a;
    border: 1px solid #cbd5e1;
    padding: 0 12px;
    height: 30px;
    font-size: 12px;
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}
.data-table th, .data-table td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 14px;
}
.data-table th {
    background-color: #f8fafc;
    color: #64748b;
    font-weight: 600;
}
.font-bold { font-weight: 600; }
.no-data {
    text-align: center;
    padding: 30px;
    color: #94a3b8;
}
.pagination {
    display: flex;
    justify-content: center;
    gap: 4px;
    margin-top: 20px;
}
.page-link {
    padding: 6px 12px;
    font-size: 13px;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    color: #475569;
    text-decoration: none;
}
.page-link.active {
    background-color: #2563eb;
    color: #fff;
    border-color: #2563eb;
}
.page-link.disabled {
    color: #cbd5e1;
    pointer-events: none;
}
/* アラート用スタイル */
.socket-alert {
    background-color: #dbeafe;
    border: 1px solid #93c5fd;
    color: #1e40af;
    padding: 12px 16px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-weight: 600;
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>