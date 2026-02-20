<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {

            $table->string('title');
            $table->text('description')->nullable();

            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->integer('file_size');

            $table->foreignId('category_id')->constrained();
            $table->foreignId('department_id')->constrained();

            $table->foreignId('uploaded_by')
                  ->nullable()
                  ->constrained('users');

            $table->enum('access_level', ['public', 'private', 'department']);

            $table->integer('download_count')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {

            $table->dropForeign(['category_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['uploaded_by']);

            $table->dropColumn([
                'title',
                'description',
                'file_name',
                'file_path',
                'file_type',
                'file_size',
                'category_id',
                'department_id',
                'uploaded_by',
                'access_level',
                'download_count'
            ]);
        });
    }
};