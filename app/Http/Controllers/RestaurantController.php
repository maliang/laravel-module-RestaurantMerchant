<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Modules\Restaurant\Models\Restaurant;

class RestaurantController extends CrudController
{
    protected function getModelClass(): string
    {
        return Restaurant::class;
    }

    protected function getResourceName(): string
    {
        return '餐厅';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的餐厅
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }

        if ($request->filled('is_open')) {
            $query->where('is_open', $request->input('is_open'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'logo' => 'nullable|string|max:255',
            'cover' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'description' => 'nullable|string',
            'categories' => 'nullable|array',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'district' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'business_hours' => 'nullable|string|max:50',
            'delivery_fee' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'delivery_time' => 'nullable|string|max:50',
            'sort' => 'nullable|integer',
            'is_active' => 'boolean',
            'is_open' => 'boolean',
            'is_recommend' => 'boolean',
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

    protected function prepareUpdateData(array $validated): array
    {
        // 不允许修改 merchant_id
        unset($validated['merchant_id']);
        return $validated;
    }

    /**
     * 获取餐厅信息（单个商户只有一个餐厅）
     */
    public function info(Request $request): array
    {
        $restaurant = Restaurant::where('merchant_id', $request->user()->merchant_id)->first();

        if (!$restaurant) {
            return error('餐厅不存在', null, 404);
        }

        return success($restaurant);
    }

    /**
     * 更新餐厅信息
     */
    public function updateInfo(Request $request): array
    {
        $restaurant = Restaurant::where('merchant_id', $request->user()->merchant_id)->first();

        if (!$restaurant) {
            return error('餐厅不存在', null, 404);
        }

        $validated = $request->validate($this->getUpdateRules($restaurant->id));
        $data = $this->prepareUpdateData($validated);

        $restaurant->update($data);

        return success($restaurant, '更新成功');
    }
}
