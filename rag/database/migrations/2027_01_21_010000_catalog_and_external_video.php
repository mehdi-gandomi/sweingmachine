<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customer-site tutorial videos plus a real part/product catalog.
 *  Additive/idempotent: existing tutorials, sources and bots keep
 *  working; price/stock stay nullable until the shop provides them. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('knowledge_tutorials')) {
            Schema::table('knowledge_tutorials', function (Blueprint $t) {
                if (! Schema::hasColumn('knowledge_tutorials', 'external_video_url')) {
                    $t->string('external_video_url', 2000)->nullable();
                }
                if (! Schema::hasColumn('knowledge_tutorials', 'external_video_start_seconds')) {
                    $t->decimal('external_video_start_seconds', 10, 2)->nullable();
                }
            });
        }

        if (! Schema::hasTable('catalog_items')) {
            Schema::create('catalog_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('bot_id')->index();
                $t->string('kind', 20)->default('part')->index();
                $t->string('name');
                $t->string('code')->nullable()->index();
                $t->text('description')->nullable();
                $t->string('image_url', 2000)->nullable();
                $t->string('image_path')->nullable();
                $t->text('compatible_models')->nullable();
                $t->string('category')->nullable();
                $t->text('tags')->nullable();
                $t->unsignedBigInteger('price_toman')->nullable();
                $t->integer('stock')->nullable();
                $t->string('product_url', 2000)->nullable();
                $t->unsignedBigInteger('tutorial_id')->nullable()->index();
                $t->boolean('is_sample')->default(false);
                $t->boolean('active')->default(true);
                $t->timestamps();
                $t->unique(['bot_id', 'kind', 'code']);
            });
        }

        foreach (['legal_sources', 'knowledge_chunks'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'catalog_item_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('catalog_item_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void {}
};
