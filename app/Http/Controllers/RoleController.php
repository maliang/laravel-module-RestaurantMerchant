<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Button, Space, Popconfirm, Transfer};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction, IfAction};
use Modules\RestaurantMerchant\Models\RestaurantMerchantRole;
use Spatie\Permission\Models\Permission;

class RoleController extends CrudController
{
    protected function getModelClass(): string
    {
        return RestaurantMerchantRole::class;
    }

    protected function getResourceName(): string
    {
        return '角色';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的角色
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('display_name', 'like', "%{$keyword}%");
            });
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'display_name' => 'nullable|string|max:100',
            'permissions' => 'nullable|array',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function prepareStoreData(array $validated): array
    {
        $validated['merchant_id'] = request()->user()->merchant_id;
        return $validated;
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['permission_count'] = count($item->permissions ?? []);
        return $data;
    }

    protected function listUi(): array
    {
        // 获取平台预定义权限
        $permissions = Permission::where('guard_name', 'restaurant-merchant')
            ->get()
            ->map(fn($p) => ['label' => $p->name, 'value' => $p->name])
            ->toArray();

        $schema = CrudPage::make('角色管理')
            ->apiPrefix('/api/restaurant-merchant/roles')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '角色标识', 'width' => 150],
                ['key' => 'display_name', 'title' => '显示名称', 'width' => 150],
                ['key' => 'permission_count', 'title' => '权限数量', 'width' => 100],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/restaurant-merchant/roles/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(900)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '角色名称', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['permissions' => []]),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增角色'),
            ])
            ->modal('form', '{{ editingId ? "编辑角色" : "新增角色" }}', [
                OptForm::make('formData')
                    ->fields([
                        ['角色标识', 'name', Input::make()->props(['placeholder' => '如: manager'])],
                        ['显示名称', 'display_name', Input::make()->props(['placeholder' => '如: 管理员'])],
                        ['权限', 'permissions', Transfer::make()->props([
                            'options' => $permissions,
                            'source-filterable' => true,
                            'target-filterable' => true,
                        ])],
                    ])
                    ->buttons([
                        Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                        Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
                    ]),
            ])
            ->data([
                'formData' => [],
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    IfAction::make('editingId')
                        ->then([
                            FetchAction::make('/api/restaurant-merchant/roles/{{ editingId }}')
                                ->put()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['更新成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ])
                        ->else([
                            FetchAction::make('/api/restaurant-merchant/roles')
                                ->post()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['创建成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ]),
                ],
            ]);

        return success($schema->build());
    }
}
