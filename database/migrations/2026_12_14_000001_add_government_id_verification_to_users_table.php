<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('government_id_type', 40)->nullable()->after('address');
            $table->string('government_id_path')->nullable()->after('government_id_type');
            $table->string('government_id_status', 20)->default('not_submitted')->after('government_id_path')->index();
            $table->text('government_id_rejection_reason')->nullable()->after('government_id_status');
            $table->timestamp('government_id_reviewed_at')->nullable()->after('government_id_rejection_reason');
            $table->unsignedBigInteger('government_id_reviewed_by')->nullable()->after('government_id_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'government_id_type', 'government_id_path', 'government_id_status',
                'government_id_rejection_reason', 'government_id_reviewed_at', 'government_id_reviewed_by',
            ]);
        });
    }
};
