<?php

namespace Modules\RestaurantMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Modules\RestaurantMerchant\Models\RestaurantMerchantUser;
use Modules\Commerce\Models\Merchant;

class AuthController
{
    /**
     * 前端入口
     * 读取 index.html 并注入后台配置
     */
    public function entry(): Response
    {
        $config = config('restaurantmerchant.backend', []);
        $path = $config['path'] ?? '/restaurant-merchant';
        $publicPath = ltrim($path, '/') ?: 'restaurant-merchant';
        $indexPath = public_path($publicPath . '/index.html');

        if (!file_exists($indexPath)) {
            abort(404, '前端资源未发布');
        }

        $html = file_get_contents($indexPath);

        // 构建注入的配置（只返回前端必需的公开信息）
        $entryConfig = [
            'apiPrefix' => '/' . ltrim($config['api_prefix'] ?? 'api/restaurant-merchant', '/'),
            'appTitle' => $config['app_title'] ?? '餐饮管理中心',
            'logo' => $config['logo'] ?? config('lartrix.logo'),
        ];
        $script = '<script>window.__LARTRIX_CONFIG__ = ' . json_encode($entryConfig, JSON_UNESCAPED_UNICODE) . ';</script>';

        // 注入到 <head> 中
        $html = str_replace('<head>', '<head>' . "\n    " . $script, $html);

        return response($html)->header('Content-Type', 'text/html');
    }

    /**
     * 用户登录
     */
    public function login(Request $request): array
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = RestaurantMerchantUser::where('username', $request->input('username'))->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            return error('用户名或密码错误', null, 40001);
        }

        if (!$user->status) {
            return error('账号已被禁用', null, 40003);
        }

        // 验证商户状态
        $merchant = Merchant::find($user->merchant_id);
        if (!$merchant) {
            return error('商户不存在', null, 40004);
        }

        if ($merchant->status !== 'approved') {
            $statusText = [
                'pending' => '商户审核中',
                'rejected' => '商户已被拒绝',
                'disabled' => '商户已被禁用',
            ];
            return error($statusText[$merchant->status] ?? '商户状态异常', null, 40005);
        }

        $token = $user->createToken('restaurant-merchant-token');

        return success('登录成功', [
            'token' => $token->plainTextToken,
        ]);
    }

    /**
     * 用户登出
     */
    public function logout(Request $request): array
    {
        $request->user()->currentAccessToken()->delete();
        return success('登出成功');
    }

    /**
     * 刷新 Token
     */
    public function refresh(Request $request): array
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();
        $token = $user->createToken('restaurant-merchant-token');

        return success('刷新成功', [
            'token' => $token->plainTextToken,
        ]);
    }

    /**
     * 获取当前用户信息
     */
    public function user(Request $request): array
    {
        $user = $request->user();

        return success([
            'id' => $user->id,
            'merchant_id' => $user->merchant_id,
            'username' => $user->username,
            'nickname' => $user->nickname,
            'avatar' => $user->avatar,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_owner' => $user->is_owner,
            'status' => $user->status,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getActivePermissions()->pluck('name'),
        ]);
    }

    /**
     * 获取后台配置（API 接口）
     * 注意：只返回前端必需的公开信息
     */
    public function config(): array
    {
        $config = config('restaurantmerchant.backend', []);

        return success([
            'apiPrefix' => '/' . ltrim($config['api_prefix'] ?? 'api/restaurant-merchant', '/'),
            'appTitle' => $config['app_title'] ?? '餐饮管理中心',
            'logo' => $config['logo'] ?? config('lartrix.logo'),
        ]);
    }
}
