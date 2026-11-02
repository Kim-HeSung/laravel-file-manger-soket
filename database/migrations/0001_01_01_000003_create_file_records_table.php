<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_records', function (Blueprint $table): void {
            $table->id('no');
            $table->string('file_name', 255)->comment('表示ファイル名');
            $table->string('storage_path', 500)->comment('ストレージ保存パス');
            $table->unsignedBigInteger('file_size')->comment('バイト数');
            $table->string('mime_type', 100)->nullable();
            $table->tinyInteger('is_deleted')->default(0)->index()->comment('0:有効, 1:削除');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_records');
    }
};