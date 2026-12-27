<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('files_signatures') && Schema::hasColumn('files_signatures', 'hash_row')) {
            Schema::table('files_signatures', function (Blueprint $table) {
                $table->dropColumn('hash_row');
            });
        }

        if (Schema::hasTable('files_signatures') && Schema::hasColumn('files_signatures', 'hash_type')) {
            Schema::table('files_signatures', function (Blueprint $table) {
                $table->dropColumn('hash_type');
            });
        }
    }

    public function down(): void
    {
        //
    }
};