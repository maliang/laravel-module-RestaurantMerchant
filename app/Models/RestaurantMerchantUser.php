<?php

namespace Modules\RestaurantMerchant\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Permission;

class RestaurantMerchantUser extends Authenticatable
{
    use HasApiTokens, Notifiable;

    /**
     * 表名
     */
    protected $table = 'restaurant_merchant_users';

    /**
     * Guard 名称
     */
    protected $guard_name = 'restaurant-merchant';

    /**
     * 可批量赋值的属性
     */
    protected $fillable = [
        'merchant_id',
        'username',
        'password',
        'nickname',
        'email',
        'phone',
        'avatar',
        'is_owner',
        'status',
    ];

    /**
     * 隐藏属性
     */
    protected $hidden = [
        'password',
    ];

    /**
     * 属性类型转换
     */
    protected $casts = [
        'is_owner' => 'boolean',
        'status' => 'boolean',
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
     * 关联角色（自定义，不使用 Spatie）
     */
    public function roles()
    {
        return $this->belongsToMany(
            RestaurantMerchantRole::class,
            'restaurant_merchant_user_roles',
            'user_id',
            'role_id'
        );
    }

    /**
     * 获取角色名称列表
     */
    public function getRoleNames()
    {
        return $this->roles->pluck('name');
    }

    /**
     * 检查是否有指定权限
     */
    public function hasPermission(string $permission): bool
    {
        // 店主拥有所有权限
        if ($this->is_owner) {
            return true;
        }

        // 检查角色权限
        foreach ($this->roles as $role) {
            $permissions = $role->permissions ?? [];
            if (in_array($permission, $permissions)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 获取用户的有效权限列表
     */
    public function getActivePermissions()
    {
        // 店主返回所有权限
        if ($this->is_owner) {
            return Permission::where('guard_name', $this->guard_name)->get();
        }

        // 收集所有角色的权限
        $permissionNames = [];
        foreach ($this->roles as $role) {
            $permissions = $role->permissions ?? [];
            $permissionNames = array_merge($permissionNames, $permissions);
        }

        $permissionNames = array_unique($permissionNames);

        return Permission::where('guard_name', $this->guard_name)
            ->whereIn('name', $permissionNames)
            ->get();
    }

    /**
     * 分配角色
     */
    public function assignRole($role)
    {
        if (is_string($role)) {
            $role = RestaurantMerchantRole::where('merchant_id', $this->merchant_id)
                ->where('name', $role)
                ->firstOrFail();
        }

        if (!$this->roles->contains($role->id)) {
            $this->roles()->attach($role->id);
        }

        return $this;
    }

    /**
     * 移除角色
     */
    public function removeRole($role)
    {
        if (is_string($role)) {
            $role = RestaurantMerchantRole::where('merchant_id', $this->merchant_id)
                ->where('name', $role)
                ->firstOrFail();
        }

        $this->roles()->detach($role->id);

        return $this;
    }

    /**
     * 同步角色
     */
    public function syncRoles($roles)
    {
        $roleIds = [];
        foreach ($roles as $role) {
            if (is_string($role)) {
                $roleModel = RestaurantMerchantRole::where('merchant_id', $this->merchant_id)
                    ->where('name', $role)
                    ->first();
                if ($roleModel) {
                    $roleIds[] = $roleModel->id;
                }
            } elseif (is_numeric($role)) {
                $roleIds[] = $role;
            } elseif ($role instanceof RestaurantMerchantRole) {
                $roleIds[] = $role->id;
            }
        }

        $this->roles()->sync($roleIds);

        return $this;
    }
}
