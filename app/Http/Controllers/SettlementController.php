<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;

class SettlementController
{
    /**
     * 结算列表
     */
    public function index(Request $request): array
    {
        // TODO: 实现结算列表逻辑
        return success([
            'data' => [],
            'total' => 0,
        ]);
    }

    /**
     * 结算详情
     */
    public function show(Request $request, int $id): array
    {
        // TODO: 实现结算详情逻辑
        return success([]);
    }

    /**
     * 确认结算
     */
    public function confirm(Request $request, int $id): array
    {
        // TODO: 实现确认结算逻辑
        return success('结算确认成功');
    }
}
