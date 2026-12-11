<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoice_requests', fn (Blueprint $table) => $table->json('software_snapshot')->nullable());
    }
    public function down(): void
    {
        Schema::table('invoice_requests', fn (Blueprint $table) => $table->dropColumn('software_snapshot'));
    }
};
