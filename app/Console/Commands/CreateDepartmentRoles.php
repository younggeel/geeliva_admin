<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateDepartmentRoles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'roles:departments {--dry-run : List what would be created without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates the staff department roles defined in config/departments.php';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $groups = config('departments.groups');
        $departments = config('departments.departments');

        // Validate everything before writing anything.
        foreach ($departments as $name => $grants) {
            foreach ($grants as $group => $routes) {
                if (!isset($groups[$group])) {
                    $this->error("$name: unknown permission group '$group'.");
                    return self::FAILURE;
                }
                $unknown = $routes === '*' ? [] : array_diff($routes, $groups[$group]);
                if ($unknown) {
                    $this->error("$name: '$group' has no action(s) " . implode(', ', $unknown) . '.');
                    return self::FAILURE;
                }
            }
        }

        foreach ($departments as $name => $grants) {
            if (Role::where('role_name', $name)->exists()) {
                $this->line("Skipped  $name (already exists; edit it on the Roles page)");
                continue;
            }

            $rows = [];
            foreach ($grants as $group => $routes) {
                foreach ($routes === '*' ? $groups[$group] : $routes as $route) {
                    $rows[] = ['permission' => $group, 'routes' => $route];
                }
            }

            if ($this->option('dry-run')) {
                $this->line("Would create $name: " . count($grants) . ' sections, ' . count($rows) . ' actions');
                continue;
            }

            DB::transaction(function () use ($name, $rows) {
                $role = Role::create(['role_name' => $name]);
                foreach ($rows as $row) {
                    Permission::create(['role_id' => $role->id] + $row);
                }
            });
            $this->info("Created  $name: " . count($grants) . ' sections, ' . count($rows) . ' actions');
        }

        return self::SUCCESS;
    }
}
