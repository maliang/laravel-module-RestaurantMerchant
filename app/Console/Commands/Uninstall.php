<?php

namespace Modules\RestaurantMerchant\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Uninstall extends Command
{
    protected $signature = 'restaurantmerchant:uninstall {--force : 强制执行}';
    protected $description = '卸载 RestaurantMerchant 模块';

    protected string $guard = 'restaurant-merchant';

    protected array $tables = [
        'restaurant_merchant_user_roles',
        'restaurant_merchant_roles',
        'restaurant_merchant_users',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling RestaurantMerchant module...');
        $this->line('');

        if (!$this->option('force') && !$this->confirm('This will delete all restaurant merchant data, permissions, menus and assets. Continue?')) {
            return self::SUCCESS;
        }

        // 1. 删除数据库表
        $this->info('Step 1: Dropping tables...');
        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();

        // 3. 删除菜单
        $this->info('Step 3: Removing menus...');
        $this->removeMenus();

        // 4. 删除前端资源
        $this->info('Step 4: Removing assets...');
        $this->removeAssets();

        $this->line('');
        $this->warn('Note: You may need to manually remove guard and provider from config/auth.php');

        $this->line('');
        $this->info('RestaurantMerchant module uninstalled successfully!');
        return self::SUCCESS;
    }

    protected function removePermissions(): void
    {
        $count = Permission::where('guard_name', $this->guard)->delete();
        $this->line("  Removed {$count} permissions.");

        $roleCount = Role::where('guard_name', $this->guard)->delete();
        $this->line("  Removed {$roleCount} roles.");
    }

    protected function removeMenus(): void
    {
        $menuModel = config('lartrix.models.menu', \Lartrix\Models\Menu::class);

        if (!Schema::hasTable('admin_menus')) {
            $this->line('  Menu table not found, skipping.');
            return;
        }

        $count = $menuModel::where('guard_name', $this->guard)->delete();
        $this->line("  Removed {$count} menus.");
    }

    protected function removeAssets(): void
    {
        $targetPath = public_path('restaurant-merchant');

        if (is_dir($targetPath)) {
            File::deleteDirectory($targetPath);
            $this->line('  Removed public/restaurant-merchant/');
        } else {
            $this->line('  Assets directory not found, skipping.');
        }
    }
}
