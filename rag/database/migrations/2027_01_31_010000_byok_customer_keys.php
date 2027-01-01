<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BYOK: customer-owned provider keys, additive and idempotent.
        if (! Schema::hasColumn('ai_services', 'organization_id')) {
            Schema::table('ai_services', function (Blueprint $t) {
                $t->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
                $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
                $t->string('purpose')->default('any');
                $t->string('key_owner')->default('platform');
                $t->boolean('fallback_to_platform')->default(false);
                $t->timestamp('last_tested_at')->nullable();
                $t->boolean('last_test_ok')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep customer keys; removing columns would destroy credentials.
    }
};
