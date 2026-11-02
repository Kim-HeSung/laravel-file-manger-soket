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

    // 파일 객체를 form에 반영하고 미리보기 생성하는 공통 함수
    const setFile = (file) => {
        if (!file) return;

        form.uploaded_file = file;

        // 이미지 파일인 경우 미리보기 URL 생성
        if (file.type.startsWith('image/')) {
            previewUrl.value = URL.createObjectURL(file);
        } else {
            previewUrl.value = null;
        }

        // 파일명이 아직 비어있다면 원본 파일명으로 자동 입력
        if (!form.file_name) {
            form.file_name = file.name.replace(/\.[^/.]+$/, '');
        }
    };

    // 파일 탐색기 선택 시
    const handleFileChange = (e) => {
        const file = e.target.files[0] ?? null;
        setFile(file);
    };

    // 클립보드 붙여넣기(Paste) 이벤트 처리
    const handlePaste = (e) => {
        const items = (e.clipboardData || e.originalEvent.clipboardData)?.items;
        if (!items) return;

        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const blob = items[i].getAsFile();
                if (!blob) continue;

                // 클립보드 이미지 파일 객체 생성
                const extension = blob.type.split('/')[1] || 'png';
                const timestamp = new Date().toISOString().replace(/[-:T.]/g, '').slice(0, 14);
                const pastedFile = new File([blob], `clipboard_${timestamp}.${extension}`, {
                    type: blob.type,
                });

                // DataTransfer를 사용해 실제 input[type="file"] 요소에도 동기화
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

    // 화면 전체 어디서든 붙여넣기 인식하도록 이벤트 리스너 등록
    onMounted(() => {
        window.addEventListener('paste', handlePaste);
    });

    onUnmounted(() => {
        window.removeEventListener('paste', handlePaste);
        if (previewUrl.value) {
            URL.revokeObjectURL(previewUrl.value);
        }
    });

    // 등록/수정 전송
    const submit = () => {
        if (props.isEdit) {
            form.post(`/files/${props.file.no}`, { forceFormData: true });
        } else {
            form.post('/files', { forceFormData: true });
        }
    };

    // 삭제
    const destroyFile = () => {
        if (!confirm('이 파일을 삭제하시겠습니까?')) return;
        router.delete(`/files/${props.file.no}`);
    };
</script>

<template>

    <Head :title="isEdit ? '파일 수정/삭제' : '신규 파일 등록'" />

    <div class="container">
        <div class="card">
            <header class="form-header">
                <h2>{{ isEdit ? '파일 수정/삭제' : '신규 파일 등록' }}</h2>
                <Link href="/files" class="link-back">← 목록으로 돌아가기</Link>
            </header>

            <form @submit.prevent="submit" class="form-body">
                <!-- 파일명 입력 -->
                <div class="form-group">
                    <label for="file_name">파일명 <span class="required">*</span></label>
                    <input id="file_name" v-model="form.file_name" type="text" placeholder="예: 클립보드 스크린샷"
                        :class="{ 'is-invalid': form.errors.file_name }" />
                    <p v-if="form.errors.file_name" class="error-msg">{{ form.errors.file_name }}</p>
                </div>

                <!-- 파일 선택 및 클립보드 붙여넣기 영역 -->
                <div class="form-group">
                    <label for="uploaded_file">
                        파일 첨부
                        <span v-if="!isEdit" class="required">*</span>
                        <span v-else class="optional">(변경할 경우에만 선택)</span>
                    </label>

                    <!-- 붙여넣기 안내 박스 -->
                    <div class="paste-notice">
                        💡 <strong>클립보드 이미지 지원:</strong> 화면 아무 곳에서나 <code>Ctrl + V</code> (Mac은 <code>Cmd + V</code>)를
                        누르면 캡처한 이미지가 바로 첨부됩니다.
                    </div>

                    <input ref="fileInputRef" id="uploaded_file" type="file" @change="handleFileChange"
                        :class="{ 'is-invalid': form.errors.uploaded_file }" />
                    <small class="note">※ 최대 파일 크기: 10MB</small>
                    <p v-if="form.errors.uploaded_file" class="error-msg">{{ form.errors.uploaded_file }}</p>

                    <!-- 이미지 미리보기 영역 -->
                    <div v-if="previewUrl" class="image-preview">
                        <p class="preview-title">첨부된 이미지 미리보기:</p>
                        <img :src="previewUrl" alt="Preview" />
                    </div>
                </div>

                <!-- 동작 버튼 -->
                <div class="actions">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ isEdit ? '수정하기' : '등록하기' }}
                    </button>
                    <Link href="/files" class="btn btn-secondary">취소</Link>
                </div>
            </form>

            <!-- 삭제 영역 -->
            <div v-if="isEdit" class="danger-zone">
                <div class="danger-info">
                    <h4>파일 삭제</h4>
                    <p>이 파일을 목록에서 삭제(논리 삭제)합니다.</p>
                </div>
                <button type="button" @click="destroyFile" class="btn btn-danger">
                    삭제하기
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

    .optional,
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
        cursor: pointer;
        border: none;
        text-decoration: none;
    }

    .btn-primary {
        background-color: #2563eb;
        color: #fff;
    }

    .btn-secondary {
        background-color: #e2e8f0;
        color: #475569;
    }

    .btn-danger {
        background-color: #ef4444;
        color: #fff;
    }

    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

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