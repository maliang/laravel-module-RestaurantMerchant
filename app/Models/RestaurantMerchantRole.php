<?php

namespace Modules\RestaurantMerchant\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantMerchantRole extends Model
{
    /**
     * 表名
     */
    protected $table = 'restaurant_merchant_roles';

    /**
     * 可批量赋值的属性
     */
    protected $fillable = [
        'merchant_id',
        'name',
        'display_name',
        'permissions',
    ];

    /**
     * 属性类型转换
     */
    protected $casts = [
        'permissions' => 'array',
    ];

    /**
     * 序列化日期格式
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * 关联商户
     */
    public function merchant()
    {
        return $this->belongsTo(config('restaurantmerchant.models.merchant', \Modules\Commerce\Models\Merchant::class), 'merchant_id');
    }

    /**
     * 关联用户
     */
    public function users()
    {
        return $this->belongsToMany(
            RestaurantMerchantUser::class,
            'restaurant_merchant_user_roles',
            'role_id',
            'user_id'
        );
    }

    /**
     * 检查是否有指定权限
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions ?? [];
        return in_array($permission, $permissions);
    }

    /**
     * 添加权限
     */
    public function givePermissionTo(string $permission): self
    {
        $permissions = $this->permissions ?? [];
        if (!in_array($permission, $permissions)) {
            $permissions[] = $permission;
            $this->permissions = $permissions;
            $this->save();
        }

        return $this;
    }

    /**
     * 移除权限
     */
    public function revokePermissionTo(string $permission): self
    {
        $permissions = $this->permissions ?? [];
        $permissions = array_filter($permissions, fn($p) => $p !== $permission);
        $this->permissions = array_values($permissions);
        $this->save();

        return $this;
    }

    /**
     * 同步权限
     */
    public function syncPermissions(array $permissions): self
    {
        $this->permissions = $permissions;
        $this->save();

        return $this;
    }
}
