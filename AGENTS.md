# RestaurantMerchant 模块 - AI 代理开发指南

## 模块概述

**模块名称**：RestaurantMerchant  
**模块别名**：restaurantmerchant  
**模块描述**：餐饮商户二级后台模块  
**Guard 名称**：`restaurant-merchant`  
**业务类型**：商户后台（Merchant Backend）

### 核心职责

1. **餐厅管理**：商户查看和编辑餐厅基本信息
2. **菜品分类**：商户管理菜品分类
3. **菜品管理**：商户管理菜品（增删改查、上下架）
4. **订单管理**：商户处理订单（接单、备餐、完成）
5. **结算管理**：商户查看和确认结算记录
6. **员工管理**：商户管理自己的员工账号
7. **角色管理**：商户定义自己的角色和权限分配
8. **数据隔离**：所有数据通过 `merchant_id` 严格隔离

### 依赖关系

**必需依赖**：
- `Lartrix`：基础框架
- `Commerce`：商户模型
- `Restaurant`：餐饮模型（`Restaurant`、`Dish`、`DishCategory`）
- `spatie/laravel-permission`：权限管理

## 数据模型

### RestaurantMerchantUser（餐饮商户员工）

**表名**：`restaurant_merchant_users`  
**Guard**：`restaurant-merchant`

**字段说明**：
- `merchant_id`：所属商户 ID
- `username`：用户名（同一商户下唯一）
- `is_owner`：是否店主
- `status`：状态

### RestaurantMerchantRole（餐饮商户角色）

**表名**：`restaurant_merchant_roles`

**字段说明**：
- `merchant_id`：所属商户 ID
- `name`：角色名称（同一商户下唯一）
- `permissions`：权限列表（JSON 数组）

## 数据隔离设计

所有 Controller 必须实现：

```php
protected function applyFilters(Builder $query, Request $request): void
{
    $query->where('merchant_id', $request->user()->merchant_id);
}

protected function prepareStoreData(array $validated): array
{
    $validated['merchant_id'] = request()->user()->merchant_id;
    return $validated;
}
```

## API 设计

**路由前缀**：`api/restaurant-merchant`  
**认证中间件**：`auth:restaurant-merchant`

### 特殊路由

- `GET /restaurant/info`：查看餐厅信息
- `PUT /restaurant/info`：更新餐厅信息
- `POST /orders/{id}/accept`：接单
- `POST /orders/{id}/ready`：备餐完成
- `POST /orders/{id}/complete`：订单完成

## 权限命名规范

- **餐厅管理**：`restaurant.info.show`、`restaurant.info.update`
- **分类管理**：`restaurant.category.list`、`restaurant.category.create`
- **菜品管理**：`restaurant.dish.list`、`restaurant.dish.create`
- **订单管理**：`restaurant.order.list`、`restaurant.order.accept`、`restaurant.order.ready`
- **财务管理**：`finance.settlement.list`、`finance.settlement.confirm`
- **系统管理**：`system.user.list`、`system.role.create`

## 业务特性

### 订单流程管理

订单状态流转：
- 待接单（pending）→ 已接单（accepted）
- 已接单 → 备餐中（preparing）
- 备餐中 → 已完成（completed）

### 菜品管理

- 支持菜品分类
- 支持菜品上下架
- 支持菜品库存管理

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/restaurantmerchant.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

### 环境变量

| 变量名 | 说明 |
|--------|------|
| RESTAURANTMERCHANT_MERCHANT_MODEL | 自定义商户模型类 |

### 使用 Trait 的模型

- `RestaurantMerchantUser` - merchant() 关联可配置
- `RestaurantMerchantRole` - merchant() 关联可配置

### 配置示例

在 `.env` 文件中自定义商户模型：

```env
RESTAURANTMERCHANT_MERCHANT_MODEL=App\Models\CustomMerchant
```

或在配置文件中直接修改：

```php
// config/restaurantmerchant.php
return [
    'models' => [
        'merchant' => App\Models\CustomMerchant::class,
    ],
];
```

## 开发检查清单

- [ ] Controller 实现 `applyFilters()` 数据隔离
- [ ] 创建数据时自动设置 `merchant_id`
- [ ] 权限命名符合规范
- [ ] 在 `Install.php` 中添加权限和菜单
- [ ] 数据库迁移包含必需索引
- [ ] 编写单元测试验证数据隔离
- [ ] 更新 README.md 文档
