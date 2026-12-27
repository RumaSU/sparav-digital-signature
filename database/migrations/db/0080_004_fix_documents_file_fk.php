<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('documents_file') || !Schema::hasTable('files_documents')) {
            return;
        }

        foreach (Schema::getForeignKeys('documents_file') as $fk) {
            $columns = $fk['columns'] ?? [];
            if (in_array('id_file_document', $columns, true) && ($fk['referenced_table'] ?? null) !== 'files_documents') {
                Schema::table('documents_file', function (Blueprint $table) use ($fk) {
                    $table->dropForeign($fk['name']);
                });
                break;
            }
        }

        $alreadyCorrect = false;
        foreach (Schema::getForeignKeys('documents_file') as $fk) {
            $columns = $fk['columns'] ?? [];
            if (in_array('id_file_document', $columns, true) && ($fk['referenced_table'] ?? null) === 'files_documents') {
                $alreadyCorrect = true;
                break;
            }
        }

        if (!$alreadyCorrect) {
            Schema::table('documents_file', function (Blueprint $table) {
                $table->foreign('id_file_document', 'fk_docfile_file')
                    ->references('id_file_document')->on('files_documents')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('documents_file')) {
            return;
        }

        Schema::table('documents_file', function (Blueprint $table) {
            $table->dropForeign('fk_docfile_file');
        });
    }
};