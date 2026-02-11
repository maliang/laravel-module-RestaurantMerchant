<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Modules\Restaurant\Models\DishCategory;
use Modules\Restaurant\Models\Restaurant;

class DishCategoryController extends CrudController
{
    protected function getModelClass(): string
    {
        return DishCategory::class;
    }

    protected function getResourceName(): string
    {
        return '菜品分类';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户餐厅的分类
        $restaurantId = $this->getMerchantRestaurantId($request);
        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        } else {
            // 如果没有餐厅，返回空结果
            $query->whereRaw('1 = 0');
        }
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('name', 'like', "%{$keyword}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'icon' => 'nullable|string|max:255',
            'sort' => 'nullable|integer',
            'is_active' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function prepareStoreData(array $validated): array
    {
        $restaurantId = $this->getMerchantRestaurantId(request());
        if (!$restaurantId) {
            throw new \Exception('请先创建餐厅');
        }
        $validated['restaurant_id'] = $restaurantId;
        return $validated;
    }

    protected function prepareUpdateData(array $validated): array
    {
        // 不允许修改 restaurant_id
        unset($validated['restaurant_id']);
        return $validated;
    }

    /**
     * 获取当前商户的餐厅ID
     */
    protected function getMerchantRestaurantId(Request $request): ?int
    {
        $restaurant = Restaurant::where('merchant_id', $request->user()->merchant_id)->first();
        return $restaurant?->id;
    }
}
