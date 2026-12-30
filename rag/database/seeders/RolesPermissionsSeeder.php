<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ready roles for the sewing panel, managed by Filament Shield.
 * Run after installing bezhansalleh/filament-shield and migrating:
 *   php artisan db:seed --class=RolesPermissionsSeeder
 * Idempotent. No team invitation: the admin creates users and
 * assigns one of these roles.
 */
class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $pages = ['BotHome', 'Playground', 'KnowledgeManagement', 'ArticlesManagement',
            'TutorialsManagement', 'InboxManagement', 'ChannelsManagement', 'EmbedManagement',
            'LlmManagement', 'McpManagement', 'VoiceManagement', 'UsageReport',
            'ReportsManagement', 'QueueManagement', 'ErrorLogManagement', 'UsersManagement'];
        $resources = ['LegalSetting', 'AiService', 'Role', 'User'];

        $permissions = [];
        foreach ($pages as $page) {
            $permissions[] = 'View:'.$page;
        }
        foreach ($resources as $resource) {
            foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $affix) {
                $permissions[] = $affix.':'.$resource;
            }
        }
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $support = ['View:BotHome', 'View:InboxManagement', 'View:Playground', 'View:ReportsManagement'];
        $editor = ['View:BotHome', 'View:KnowledgeManagement', 'View:ArticlesManagement',
            'View:TutorialsManagement', 'View:Playground',
            'ViewAny:LegalSetting', 'View:LegalSetting', 'Update:LegalSetting'];
        $viewer = ['View:BotHome', 'View:ArticlesManagement', 'View:TutorialsManagement', 'View:ReportsManagement'];

        Role::findOrCreate('admin', 'web')->syncPermissions($permissions);
        Role::findOrCreate('support', 'web')->syncPermissions($support);
        Role::findOrCreate('content_editor', 'web')->syncPermissions($editor);
        Role::findOrCreate('viewer', 'web')->syncPermissions($viewer);
    }
}
