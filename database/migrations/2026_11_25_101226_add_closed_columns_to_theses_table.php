<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A thesis closed by the Kaprodi so the student starts over with a new
     * title (Pedoman Akademik Pasal 72), with who closed it and why.
     */
    public function up(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('title_approved_at');
            $table->foreignId('closed_by')->nullable()->after('closed_at')->constrained('users')->nullOnDelete();
            $table->text('close_reason')->nullable()->after('closed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn(['closed_at', 'close_reason']);
        });
    }
};
