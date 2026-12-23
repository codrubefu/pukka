<?php

use App\Support\AppSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(AppSchema::table('users'), function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table(AppSchema::table('users'), function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
