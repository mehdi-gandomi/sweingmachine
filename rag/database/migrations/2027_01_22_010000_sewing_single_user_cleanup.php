<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single-customer sewing panel cleanup for existing installs.
 *
 * The first install inherited a default organization and bot named
 * «دادبان». Rename the organization to the sewing guide and remove
 * that empty default bot only when the sewing bot already exists in
 * the same organization and the old bot has no sources, conversations
 * or other attached data. The sewing bot and its sources are never
 * touched. If there is no sewing bot yet, the old bot is renamed
 * instead of deleted. Team invitations are cleared: this panel is
 * single-user, with admin and human-support access only.
 * Idempotent: running it again changes nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('team_invitations')) {
            DB::table('team_invitations')->delete();
        }

        if (! Schema::hasTable('organizations') || ! Schema::hasTable('legal_settings')) {
            return;
        }

        $org = DB::table('organizations')->where('slug', 'dadban')->first();
        if ($org) {
            $taken = DB::table('organizations')->where('slug', 'sewing-guide')
                ->where('id', '!=', $org->id)->exists();
            DB::table('organizations')->where('id', $org->id)->update([
                'name' => 'راهنمای چرخ خیاطی',
                'slug' => $taken ? $org->slug : 'sewing-guide',
                'updated_at' => now(),
            ]);
        }

        $oldBots = DB::table('legal_settings')->where('name', 'دادبان')->get();
        foreach ($oldBots as $old) {
            $sewingExists = DB::table('legal_settings')
                ->where('organization_id', $old->organization_id)
                ->where('name', 'راهنمای چرخ خیاطی')->exists();

            if (! $sewingExists) {
                DB::table('legal_settings')->where('id', $old->id)->update([
                    'name' => 'راهنمای چرخ خیاطی',
                    'dadras' => false,
                    'updated_at' => now(),
                ]);
                continue;
            }

            $attached = 0;
            foreach (['legal_sources', 'consultations', 'usage_events', 'mcp_servers',
                'knowledge_tutorials', 'knowledge_articles', 'knowledge_qas', 'catalog_items'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'bot_id')) {
                    $attached += DB::table($table)->where('bot_id', $old->id)->count();
                }
            }

            if ($attached === 0) {
                DB::table('legal_settings')->where('id', $old->id)->delete();
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: brand cleanup is not reversible and must
        // never resurrect the old default bot or team invitations.
    }
};
