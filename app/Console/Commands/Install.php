<?php

namespace Modules\RestaurantMerchant\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\RestaurantMerchant\Models\RestaurantMerchantUser;
use Modules\Commerce\Models\Merchant;
use Spatie\Permission\Models\Permission;

class Install extends Command
{
    protected $signature = 'restaurantmerchant:install
                            {--force : 强制执行，跳过确认}
                            {--seed : 运行 Seeder 初始化预置数据}
                            {--merchant= : 指定商户ID创建店主账号}';

    protected $description = '安装 RestaurantMerchant 餐饮商户后台模块';

    protected string $guard = 'restaurant-merchant';

    public function handle(): int
    {
        $this->info('Installing RestaurantMerchant module...');
        $this->line('');

        // 1. 检查依赖
        $this->info('Step 1: Checking dependencies...');
        if (!$this->checkDependencies()) {
            return self::FAILURE;
        }
        $this->line('  Dependencies OK.');

        // 2. 配置 auth.php
        $this->info('Step 2: Configuring auth.php...');
        $this->configureAuth();

        // 3. 运行迁移
        $this->info('Step 3: Running migrations...');
        Artisan::call('migrate', [
            '--path' => 'Modules/RestaurantMerchant/database/migrations',
            '--force' => $this->option('force'),
        ]);
        $this->line(Artisan::output());

        // 4. 发布配置文件
        $this->info('Step 4: Publishing config...');
        Artisan::call('vendor:publish', [
            '--tag' => 'restaurantmerchant-config',
            '--force' => $this->option('force'),
        ]);
        $this->line('  Config published.');

        // 5. 创建权限
        $this->info('Step 5: Creating permissions...');
        $this->createPermissions();

        // 6. 创建菜单
        $this->info('Step 6: Creating menus...');
        $this->createMenus();

        // 7. 发布前端资源
        $this->info('Step 7: Publishing assets...');
        $this->publishAssets();

        // 8. 运行 Seeder（可选）
        if ($this->option('seed')) {
            $this->info('Step 8: Seeding initial data...');
            Artisan::call('db:seed', [
                '--class' => 'Modules\\RestaurantMerchant\\Database\\Seeders\\RestaurantMerchantSeeder',
                '--force' => $this->option('force'),
            ]);
            $this->line('  Seeded.');
        }

        // 9. 创建测试商户和店主（可选）
        $merchantId = $this->option('merchant');
        if ($merchantId || (!$this->option('force') && $this->confirm('Create test merchant and owner account?', false))) {
            $this->info('Step 9: Creating merchant and owner...');
            $this->createMerchantAndOwner($merchantId);
        }

        $this->line('');
        $this->info('RestaurantMerchant module installed successfully!');
        $this->line('');
        $this->table(['Item', 'Value'], [
            ['Access Path', '/restaurant-merchant'],
            ['API Prefix', 'api/restaurant-merchant'],
            ['Guard', $this->guard],
            ['Permissions', Permission::where('guard_name', $this->guard)->count()],
        ]);

        return self::SUCCESS;
    }

    protected function checkDependencies(): bool
    {
        if (!Schema::hasTable('commerce_merchants')) {
            $this->error('  Commerce module not installed. Run: php artisan commerce:install');
            return false;
        }

        if (!Schema::hasTable('permissions')) {
            $this->error('  Spatie Permission not installed. Run: php artisan migrate');
            return false;
        }

        if (!Schema::hasTable('admin_menus')) {
            $this->error('  Lartrix not installed. Run: php artisan lartrix:install');
            return false;
        }

        return true;
    }

    protected function configureAuth(): void
    {
        $authPath = config_path('auth.php');
        if (!file_exists($authPath)) {
            $this->warn('  auth.php not found, skipping.');
            return;
        }

        $content = file_get_contents($authPath);

        if (str_contains($content, "'restaurant-merchant'") && str_contains($content, "'restaurant_merchant_users'")) {
            $this->line('  Guard already configured.');
            return;
        }

        if (!str_contains($content, "'restaurant-merchant'")) {
            $guardPattern = "/'guards'\s*=>\s*\[\s*/";
            if (preg_match($guardPattern, $content)) {
                $guardConfig = "'guards' => [\n        'restaurant-merchant' => [\n            'driver' => 'sanctum',\n            'provider' => 'restaurant_merchant_users',\n        ],\n\n        ";
                $content = preg_replace($guardPattern, $guardConfig, $content);
            }
        }

        if (!str_contains($content, "'restaurant_merchant_users'")) {
            $providerPattern = "/'providers'\s*=>\s*\[\s*/";
            if (preg_match($providerPattern, $content)) {
                $providerConfig = "'providers' => [\n        'restaurant_merchant_users' => [\n            'driver' => 'eloquent',\n            'model' => \\Modules\\RestaurantMerchant\\Models\\RestaurantMerchantUser::class,\n        ],\n\n        ";
                $content = preg_replace($providerPattern, $providerConfig, $content);
            }
        }

        file_put_contents($authPath, $content);
        $this->line('  Auth configured.');
    }

    protected function createPermissions(): void
    {
        $permissions = [
            'restaurant.info.show' => '查看餐厅信息',
            'restaurant.info.update' => '编辑餐厅信息',
            'restaurant.category.list' => '菜品分类列表',
            'restaurant.category.create' => '创建菜品分类',
            'restaurant.category.update' => '编辑菜品分类',
            'restaurant.category.delete' => '删除菜品分类',
            'restaurant.dish.list' => '菜品列表',
            'restaurant.dish.create' => '创建菜品',
            'restaurant.dish.update' => '编辑菜品',
            'restaurant.dish.delete' => '删除菜品',
            'restaurant.order.list' => '订单列表',
            'restaurant.order.show' => '订单详情',
            'restaurant.order.accept' => '接单',
            'restaurant.order.reject' => '拒单',
            'restaurant.order.complete' => '完成订单',
            'finance.settlement.list' => '结算列表',
            'finance.settlement.show' => '结算详情',
            'finance.settlement.confirm' => '确认结算',
            'system.menu.list' => '菜单列表',
            'system.menu.create' => '创建菜单',
            'system.menu.update' => '编辑菜单',
            'system.menu.delete' => '删除菜单',
            'system.role.list' => '角色列表',
            'system.role.create' => '创建角色',
            'system.role.update' => '编辑角色',
            'system.role.delete' => '删除角色',
            'system.permission.list' => '权限列表',
            'system.user.list' => '员工列表',
            'system.user.create' => '创建员工',
            'system.user.update' => '编辑员工',
            'system.user.delete' => '删除员工',
        ];

        $count = 0;
        foreach ($permissions as $name => $title) {
            $created = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => $this->guard],
                ['name' => $name, 'guard_name' => $this->guard, 'title' => $title]
            );
            if ($created->wasRecentlyCreated) {
                $count++;
            }
        }
        $this->line("  Created {$count} permissions.");
    }

    protected function createMenus(): void
    {
        $menuModel = config('lartrix.models.menu', \Lartrix\Models\Menu::class);

        $menus = [
            ['name' => 'home', 'path' => '/home', 'title' => '首页', 'icon' => 'mdi:home', 'order' => 1],
            [
                'name' => 'restaurant', 'path' => '/restaurant', 'title' => '餐厅管理', 'icon' => 'mdi:silverware-fork-knife', 'order' => 10,
                'children' => [
                    ['name' => 'restaurant_info', 'path' => '/restaurant/info', 'title' => '餐厅信息', 'icon' => 'mdi:information', 'order' => 1],
                    ['name' => 'restaurant_category', 'path' => '/restaurant/category', 'title' => '菜品分类', 'icon' => 'mdi:format-list-bulleted', 'order' => 2],
                    ['name' => 'restaurant_dish', 'path' => '/restaurant/dish', 'title' => '菜品管理', 'icon' => 'mdi:food', 'order' => 3],
                    ['name' => 'restaurant_order', 'path' => '/restaurant/order', 'title' => '订单管理', 'icon' => 'mdi:clipboard-list', 'order' => 4],
                ],
            ],
            [
                'name' => 'finance', 'path' => '/finance', 'title' => '财务管理', 'icon' => 'mdi:cash-multiple', 'order' => 20,
                'children' => [
                    ['name' => 'finance_settlement', 'path' => '/finance/settlement', 'title' => '结算管理', 'icon' => 'mdi:file-document-outline', 'order' => 1],
                ],
            ],
            [
                'name' => 'system', 'path' => '/system', 'title' => '系统管理', 'icon' => 'mdi:cog', 'order' => 99,
                'children' => [
                    ['name' => 'system_user', 'path' => '/system/user', 'title' => '员工管理', 'icon' => 'mdi:account', 'order' => 1],
                    ['name' => 'system_role', 'path' => '/system/role', 'title' => '角色管理', 'icon' => 'mdi:account-group', 'order' => 2],
                ],
            ],
        ];

        $count = 0;
        foreach ($menus as $menu) {
            $count += $this->createMenu($menuModel, $menu);
        }
        $this->line("  Created {$count} menus.");
    }

    protected function createMenu($menuModel, array $data, ?int $parentId = null): int
    {
        $children = $data['children'] ?? [];
        unset($data['children']);

        $data['parent_id'] = $parentId;
        $data['guard_name'] = $this->guard;

        $menu = $menuModel::firstOrCreate(
            ['name' => $data['name'], 'guard_name' => $this->guard],
            $data
        );

        $count = $menu->wasRecentlyCreated ? 1 : 0;

        foreach ($children as $child) {
            $count += $this->createMenu($menuModel, $child, $menu->id);
        }

        return $count;
    }

    protected function publishAssets(): void
    {
        $sourcePath = public_path('admin');
        $targetPath = public_path('restaurant-merchant');

        if (!is_dir($sourcePath)) {
            $this->warn('  Admin assets not found, skipping.');
            return;
        }

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        $this->copyDirectory($sourcePath, $targetPath);
        $this->line('  Assets published to public/restaurant-merchant/');
    }

    protected function copyDirectory(string $source, string $target): void
    {
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }

        $dir = opendir($source);
        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') continue;

            $srcPath = $source . '/' . $file;
            $dstPath = $target . '/' . $file;

            if (is_dir($srcPath)) {
                $this->copyDirectory($srcPath, $dstPath);
            } else {
                copy($srcPath, $dstPath);
            }
        }
        closedir($dir);
    }

    protected function createMerchantAndOwner(?int $merchantId = null): bool
    {
        if ($merchantId) {
            $merchant = Merchant::find($merchantId);
            if (!$merchant) {
                $this->error("  Merchant ID {$merchantId} not found.");
                return false;
            }
        } else {
            $merchant = Merchant::firstOrCreate(
                ['name' => '测试餐厅商户'],
                [
                    'contact_name' => '测试联系人',
                    'contact_phone' => '13800138000',
                    'status' => 'approved',
                    'commission_rate' => 5.00,
                    'business_types' => ['restaurant'],
                ]
            );
        }

        $existingOwner = RestaurantMerchantUser::where('merchant_id', $merchant->id)
            ->where('is_owner', true)
            ->first();

        if ($existingOwner) {
            $this->line("  Owner already exists: {$existingOwner->username}");
            return true;
        }

        $owner = RestaurantMerchantUser::create([
            'merchant_id' => $merchant->id,
            'username' => 'owner',
            'password' => Hash::make('123456'),
            'nickname' => '店主',
            'is_owner' => true,
            'status' => true,
        ]);

        $this->line("  Created merchant: {$merchant->name} (ID: {$merchant->id})");
        $this->line("  Created owner: {$owner->username} / 123456");

        return true;
    }
}
