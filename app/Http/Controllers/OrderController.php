<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Modules\Restaurant\Models\Order;

class OrderController extends CrudController
{
    protected function getModelClass(): string
    {
        return Order::class;
    }

    protected function getResourceName(): string
    {
        return '订单';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的订单
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                    ->orWhere('contact_name', 'like', "%{$keyword}%")
                    ->orWhere('contact_phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('date_start')) {
            $query->where('created_at', '>=', $request->input('date_start'));
        }

        if ($request->filled('date_end')) {
            $query->where('created_at', '<=', $request->input('date_end') . ' 23:59:59');
        }
    }

    protected function getStoreRules(): array
    {
        // 订单一般由用户创建，商户后台不创建订单
        return [];
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'status' => 'nullable|string|in:pending,accepted,preparing,ready,delivering,completed,cancelled',
            'remark' => 'nullable|string',
        ];
    }

    /**
     * 接单
     */
    public function accept(Request $request, int $id): array
    {
        $order = Order::where('merchant_id', $request->user()->merchant_id)
            ->findOrFail($id);

        if ($order->status !== 'pending') {
            return error('订单状态不正确', null, 400);
        }

        $order->update([
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        return success($order, '接单成功');
    }

    /**
     * 备餐完成
     */
    public function ready(Request $request, int $id): array
    {
        $order = Order::where('merchant_id', $request->user()->merchant_id)
            ->findOrFail($id);

        if (!in_array($order->status, ['accepted', 'preparing'])) {
            return error('订单状态不正确', null, 400);
        }

        $order->update([
            'status' => 'ready',
            'ready_at' => now(),
        ]);

        return success($order, '备餐完成');
    }

    /**
     * 完成订单
     */
    public function complete(Request $request, int $id): array
    {
        $order = Order::where('merchant_id', $request->user()->merchant_id)
            ->findOrFail($id);

        if (!in_array($order->status, ['ready', 'delivering'])) {
            return error('订单状态不正确', null, 400);
        }

        $order->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return success($order, '订单完成');
    }
}
