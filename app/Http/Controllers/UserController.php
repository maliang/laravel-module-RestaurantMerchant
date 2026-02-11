<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction, IfAction};
use Modules\RestaurantMerchant\Models\RestaurantMerchantUser;
use Modules\RestaurantMerchant\Models\RestaurantMerchantRole;

class UserController extends CrudController
{
    protected function getModelClass(): string
    {
        return RestaurantMerchantUser::class;
    }

    protected function getResourceName(): string
    {
        return '员工';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的员工
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->orWhere('nickname', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'username' => 'required|string|max:50',
            'password' => 'required|string|min:6',
            'nickname' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'status' => 'boolean',
            'role_ids' => 'nullable|array',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'username' => 'required|string|max:50',
            'password' => 'nullable|string|min:6',
            'nickname' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'status' => 'boolean',
            'role_ids' => 'nullable|array',
        ];
    }

    protected function prepareStoreData(array $validated): array
    {
        $validated['merchant_id'] = request()->user()->merchant_id;
        $validated['password'] = Hash::make($validated['password']);
        unset($validated['role_ids']);
        return $validated;
    }

    protected function prepareUpdateData(array $validated): array
    {
        if (isset($validated['password']) && $validated['password']) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }
        unset($validated['role_ids']);
        return $validated;
    }

    protected function afterStore(mixed $model, array $validated): void
    {
        if (isset($validated['role_ids']) && is_array($validated['role_ids'])) {
            $model->syncRoles($validated['role_ids']);
        }
    }

    protected function afterUpdate(mixed $model, array $validated): void
    {
        if (isset($validated['role_ids']) && is_array($validated['role_ids'])) {
            $model->syncRoles($validated['role_ids']);
        }
    }

    protected function beforeDelete(mixed $model): void
    {
        // 不能删除店主
        if ($model->is_owner) {
            throw new \Exception('不能删除店主账号');
        }

        // 只有店主或有权限的员工才能删除
        $currentUser = request()->user();
        if (!$currentUser->is_owner && !$currentUser->hasPermission('system.user.delete')) {
            throw new \Exception('无权删除员工');
        }
    }

    protected function listUi(): array
    {
        $merchantId = request()->user()->merchant_id;
        $roles = RestaurantMerchantRole::where('merchant_id', $merchantId)
            ->get()
            ->map(fn($r) => ['label' => $r->display_name ?: $r->name, 'value' => $r->id])
            ->toArray();

        $schema = CrudPage::make('员工管理')
            ->apiPrefix('/api/restaurant-merchant/users')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'username', 'title' => '用户名', 'width' => 120],
                ['key' => 'nickname', 'title' => '昵称', 'width' => 120],
                ['key' => 'phone', 'title' => '手机号', 'width' => 120],
                ['key' => 'email', 'title' => '邮箱', 'width' => 180],
                ['key' => 'is_owner', 'title' => '店主', 'width' => 80, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.is_owner ? "warning" : "default" }}',
                    ])->children(['{{ slotData.row.is_owner ? "是" : "否" }}']),
                ]],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.status }}'])
                        ->on('update:value',
                            FetchAction::make('/api/restaurant-merchant/users/{{ slotData.row.id }}')
                                ->put()
                                ->body(['action_type' => 'status', 'status' => '{{ $event }}'])
                                ->then([CallAction::make('$message.success', ['状态更新成功']), CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->if('!slotData.row.is_owner')
                            ->on('positive-click',
                                FetchAction::make('/api/restaurant-merchant/users/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '用户名/昵称/手机号', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '启用', 'value' => 1],
                        ['label' => '禁用', 'value' => 0],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['status' => true]),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增员工'),
            ])
            ->modal('form', '{{ editingId ? "编辑员工" : "新增员工" }}', [
                OptForm::make('formData')
                    ->fields([
                        ['用户名', 'username', Input::make()->props(['placeholder' => '请输入用户名'])],
                        ['密码', 'password', Input::make()->props(['type' => 'password', 'placeholder' => '{{ editingId ? "留空则不修改" : "请输入密码" }}'])],
                        ['昵称', 'nickname', Input::make()->props(['placeholder' => '请输入昵称'])],
                        ['手机号', 'phone', Input::make()->props(['placeholder' => '请输入手机号'])],
                        ['邮箱', 'email', Input::make()->props(['placeholder' => '请输入邮箱'])],
                        ['角色', 'role_ids', Select::make()->props(['multiple' => true, 'options' => $roles, 'placeholder' => '请选择角色'])],
                        ['状态', 'status', SwitchC::make(), true],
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
                            FetchAction::make('/api/restaurant-merchant/users/{{ editingId }}')
                                ->put()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['更新成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ])
                        ->else([
                            FetchAction::make('/api/restaurant-merchant/users')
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
