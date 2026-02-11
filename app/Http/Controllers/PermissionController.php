<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Lartrix\Schema\Components\NaiveUI\{Input, Tag};
use Lartrix\Schema\Components\Business\CrudPage;
use Spatie\Permission\Models\Permission;

class PermissionController
{
    /**
     * 权限列表（只读）
     */
    public function index(Request $request): array
    {
        $actionType = $request->input('action_type', 'list');

        if ($actionType === 'list_ui') {
            return $this->listUi();
        }

        // 获取平台预定义权限
        $query = Permission::where('guard_name', 'restaurant-merchant');

        // 搜索
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('name', 'like', "%{$keyword}%");
        }

        $permissions = $query->orderBy('name')->get();

        return success([
            'data' => $permissions->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'guard_name' => $permission->guard_name,
                    'created_at' => $permission->created_at->format('Y-m-d H:i:s'),
                ];
            }),
        ]);
    }

    /**
     * 列表页面 Schema
     */
    protected function listUi(): array
    {
        $schema = CrudPage::make('权限管理')
            ->apiPrefix('/api/restaurant-merchant/permissions')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '权限标识', 'width' => 300],
                ['key' => 'guard_name', 'title' => 'Guard', 'width' => 150, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children(['{{ slotData.row.guard_name }}']),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
            ])
            ->scrollX(800)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '权限标识', 'clearable' => true])],
            ])
            ->toolbarLeft([])
            ->pagination(false);

        return success($schema->build());
    }
}
