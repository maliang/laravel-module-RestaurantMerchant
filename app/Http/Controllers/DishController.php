<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Modules\Restaurant\Models\Dish;
use Modules\Restaurant\Models\Restaurant;

class DishController extends CrudController
{
    protected function getModelClass(): string
    {
        return Dish::class;
    }

    protected function getResourceName(): string
    {
        return '菜品';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户餐厅的菜品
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
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->input('is_active'));
        }

        if ($request->filled('is_recommend')) {
            $query->where('is_recommend', $request->input('is_recommend'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'category_id' => 'nullable|integer|exists:restaurant_dish_categories,id',
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'cover' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'specs' => 'nullable|array',
            'attributes' => 'nullable|array',
            'stock' => 'nullable|integer|min:0',
            'sort' => 'nullable|integer',
            'is_active' => 'boolean',
            'is_recommend' => 'boolean',
            'is_new' => 'boolean',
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
