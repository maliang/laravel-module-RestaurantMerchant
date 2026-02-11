<?php

namespace Modules\RestaurantMerchant\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\RestaurantMerchant\Console\InstallCommand;

class RestaurantMerchantServiceProvider extends ServiceProvider
{
    /**
     * 模块名称
     */
    protected string $moduleName = 'RestaurantMerchant';

    /**
     * 模块名称（小写）
     */
    protected string $moduleNameLower = 'restaurantmerchant';

    /**
     * 注册服务
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            module_path($this->moduleName, 'config/config.php'),
            $this->moduleNameLower
        );
    }

    /**
     * 启动服务
     */
    public function boot(): void
    {
        $this->registerConfig();
        $this->registerCommands();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
    }

    /**
     * 注册配置
     */
    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
    }

    /**
     * 注册命令
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    /**
     * 获取服务提供者提供的服务
     */
    public function provides(): array
    {
        return [];
    }
}
