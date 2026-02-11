# RestaurantMerchant 餐饮商户后台模块

## 模块简介

RestaurantMerchant 是餐饮业务的商户二级后台模块，为餐饮商户提供独立的管理后台，用于管理餐厅信息、菜品、订单等业务。

### 核心功能

- **餐厅管理**：餐厅基本信息的查看和编辑
- **菜品分类**：菜品分类的增删改查
- **菜品管理**：菜品的增删改查、上下架
- **订单管理**：订单查看、接单、备餐、完成
- **结算管理**：查看结算记录、确认结算
- **员工管理**：商户员工的增删改查、角色分配
- **角色管理**：商户角色的增删改查、权限分配

### 数据隔离设计

- 每个商户拥有独立的员工表（`restaurant_merchant_users`）
- 每个商户拥有独立的角色表（`restaurant_merchant_roles`）
- 权限由平台统一定义（`guard_name='restaurant-merchant'`）
- 所有业务数据通过 `merchant_id` 字段隔离

## 安装

```bash
# 完整安装
php artisan restaurantmerchant:install --force --seed

# 为指定商户创建店主账号
php artisan restaurantmerchant:install --force --merchant=1
```

## 配置

- **访问路径**：`/restaurant-merchant`
- **API 前缀**：`api/restaurant-merchant`
- **Guard 名称**：`restaurant-merchant`

### 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

#### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

#### 环境变量

| 变量名 | 说明 |
|--------|------|
| RESTAURANTMERCHANT_MERCHANT_MODEL | 自定义商户模型类 |

#### 配置示例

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

## API 列表

### 餐厅管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/restaurant-merchant/restaurant/info` | 查看餐厅信息 | `restaurant.info.show` |
| PUT | `/api/restaurant-merchant/restaurant/info` | 更新餐厅信息 | `restaurant.info.update` |

### 菜品分类

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/restaurant-merchant/dish-categories` | 分类列表 | `restaurant.category.list` |
| POST | `/api/restaurant-merchant/dish-categories` | 创建分类 | `restaurant.category.create` |
| PUT | `/api/restaurant-merchant/dish-categories/{id}` | 更新分类 | `restaurant.category.update` |
| DELETE | `/api/restaurant-merchant/dish-categories/{id}` | 删除分类 | `restaurant.category.delete` |

### 菜品管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/restaurant-merchant/dishes` | 菜品列表 | `restaurant.dish.list` |
| POST | `/api/restaurant-merchant/dishes` | 创建菜品 | `restaurant.dish.create` |
| PUT | `/api/restaurant-merchant/dishes/{id}` | 更新菜品 | `restaurant.dish.update` |
| DELETE | `/api/restaurant-merchant/dishes/{id}` | 删除菜品 | `restaurant.dish.delete` |

### 订单管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/restaurant-merchant/orders` | 订单列表 | `restaurant.order.list` |
| GET | `/api/restaurant-merchant/orders/{id}` | 订单详情 | `restaurant.order.show` |
| POST | `/api/restaurant-merchant/orders/{id}/accept` | 接单 | `restaurant.order.accept` |
| POST | `/api/restaurant-merchant/orders/{id}/ready` | 备餐完成 | `restaurant.order.ready` |
| POST | `/api/restaurant-merchant/orders/{id}/complete` | 订单完成 | `restaurant.order.complete` |

## 权限列表

### 餐厅管理（restaurant）

- `restaurant.info.show`：查看餐厅信息
- `restaurant.info.update`：编辑餐厅信息
- `restaurant.category.list`：分类列表
- `restaurant.category.create`：创建分类
- `restaurant.category.update`：编辑分类
- `restaurant.category.delete`：删除分类
- `restaurant.dish.list`：菜品列表
- `restaurant.dish.create`：创建菜品
- `restaurant.dish.update`：编辑菜品
- `restaurant.dish.delete`：删除菜品
- `restaurant.order.list`：订单列表
- `restaurant.order.show`：订单详情
- `restaurant.order.accept`：接单
- `restaurant.order.ready`：备餐完成
- `restaurant.order.complete`：订单完成

### 财务管理（finance）

- `finance.settlement.list`：结算列表
- `finance.settlement.show`：结算详情
- `finance.settlement.confirm`：确认结算

### 系统管理（system）

- `system.menu.*`：菜单管理
- `system.role.*`：角色管理
- `system.permission.*`：权限管理
- `system.user.*`：员工管理

## 订单流程

订单状态流转：
- 待接单（pending）→ 已接单（accepted）
- 已接单 → 备餐中（preparing）
- 备餐中 → 已完成（completed）

## 技术支持

如有问题，请联系技术支持团队。
