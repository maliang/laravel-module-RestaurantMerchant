# RestaurantMerchant 模块 - Claude 开发指令

## 工作流偏好

### 1. 开发前准备

**必须先读取的文件**：
- `module.json`：了解模块基本信息
- `AGENTS.md`：了解模块架构和规范
- `routes/api.php`：了解现有 API 路由

### 2. 数据隔离检查

**每次修改 Controller 时必须检查**：

```php
// ✅ 正确：在 applyFilters 中添加商户过滤
protected function applyFilters(Builder $query, Request $request): void
{
    $query->where('merchant_id', $request->user()->merchant_id);
}
```

## 特定约束

### 1. 不要自动提交代码

- ❌ 不要在没有用户明确要求的情况下运行 `git` 命令
- ✅ 完成代码修改后，询问用户是否需要提交

### 2. 不要破坏数据隔离

**必须遵守的规则**：
- 所有查询必须包含 `merchant_id` 过滤
- 所有创建操作必须自动设置 `merchant_id`

## 常用命令

```bash
# 安装模块
php artisan restaurantmerchant:install --force --seed

# 运行测试
php artisan test tests/Feature/RestaurantMerchant/

# 查看路由
php artisan route:list --path=restaurant-merchant
```

## 业务逻辑注意事项

### 1. 订单状态流转

```php
// 接单：pending → accepted
public function accept(int $id)
{
    $order = Order::findOrFail($id);
    
    if ($order->status !== 'pending') {
        throw new BusinessException('只能接待待接单的订单');
    }
    
    $order->update(['status' => 'accepted']);
}

// 备餐完成：accepted → ready
public function ready(int $id)
{
    $order = Order::findOrFail($id);
    
    if ($order->status !== 'accepted') {
        throw new BusinessException('只能为已接单的订单标记备餐完成');
    }
    
    $order->update(['status' => 'ready']);
}
```

### 2. 菜品库存检查

```php
// 创建订单时检查菜品库存
foreach ($items as $item) {
    $dish = Dish::findOrFail($item['dish_id']);
    
    if ($dish->stock < $item['quantity']) {
        throw new BusinessException("菜品 {$dish->name} 库存不足");
    }
}
```

## 安全检查清单

- [ ] 所有 Controller 都实现了 `applyFilters()` 数据隔离
- [ ] 所有创建操作都自动设置 `merchant_id`
- [ ] 订单状态流转逻辑正确
- [ ] 菜品库存检查逻辑正确
- [ ] API 路由都使用了认证中间件

## 常见错误及解决方案

### 1. 订单状态流转错误

**错误**：允许从任意状态跳转到任意状态

**解决**：严格按照状态机流转
```php
$allowedTransitions = [
    'pending' => ['accepted', 'cancelled'],
    'accepted' => ['ready', 'cancelled'],
    'ready' => ['completed'],
];
```

### 2. 菜品库存超售

**错误**：没有检查库存就创建订单

**解决**：使用数据库锁确保库存一致性
```php
DB::transaction(function () use ($dishId, $quantity) {
    $dish = Dish::where('id', $dishId)->lockForUpdate()->first();
    
    if ($dish->stock < $quantity) {
        throw new BusinessException('库存不足');
    }
    
    $dish->decrement('stock', $quantity);
});
```

## 总结

遵循以上指令可以确保：
- 代码质量高、可维护性强
- 数据隔离安全、无泄露风险
- 业务逻辑正确、无状态错误
