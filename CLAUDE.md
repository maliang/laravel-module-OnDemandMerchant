# OnDemandMerchant 模块 - Claude 开发指令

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

### 2. 不要破坏数据隔离

**必须遵守的规则**：
- 所有查询必须包含 `merchant_id` 过滤
- 所有创建操作必须自动设置 `merchant_id`

## 常用命令

```bash
# 安装模块
php artisan ondemandmerchant:install --force --seed

# 运行测试
php artisan test tests/Feature/OnDemandMerchant/

# 查看路由
php artisan route:list --path=ondemand-merchant
```

## 业务逻辑注意事项

### 1. 排班管理

```php
// 批量创建排班
public function batchCreate(Request $request)
{
    $validated = $request->validate([
        'technician_id' => 'required|exists:technicians,id',
        'date_range' => 'required|array|size:2',
        'time_slots' => 'required|array',
    ]);
    
    $schedules = [];
    $startDate = Carbon::parse($validated['date_range'][0]);
    $endDate = Carbon::parse($validated['date_range'][1]);
    
    for ($date = $startDate; $date->lte($endDate); $date->addDay()) {
        foreach ($validated['time_slots'] as $slot) {
            $schedules[] = [
                'merchant_id' => $request->user()->merchant_id,
                'technician_id' => $validated['technician_id'],
                'date' => $date->format('Y-m-d'),
                'start_time' => $slot['start'],
                'end_time' => $slot['end'],
            ];
        }
    }
    
    Schedule::insert($schedules);
}
```

### 2. 订单状态流转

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

// 开始服务：accepted → in_service
public function start(int $id)
{
    $order = Order::findOrFail($id);
    
    if ($order->status !== 'accepted') {
        throw new BusinessException('只能为已接单的订单开始服务');
    }
    
    $order->update(['status' => 'in_service', 'started_at' => now()]);
}
```

## 安全检查清单

- [ ] 所有 Controller 都实现了 `applyFilters()` 数据隔离
- [ ] 所有创建操作都自动设置 `merchant_id`
- [ ] 订单状态流转逻辑正确
- [ ] 排班时间冲突检查
- [ ] API 路由都使用了认证中间件

## 常见错误及解决方案

### 1. 排班时间冲突

**错误**：没有检查时间冲突就创建排班

**解决**：创建前检查是否有冲突
```php
$hasConflict = Schedule::where('technician_id', $technicianId)
    ->where('date', $date)
    ->where(function ($q) use ($startTime, $endTime) {
        $q->whereBetween('start_time', [$startTime, $endTime])
          ->orWhereBetween('end_time', [$startTime, $endTime]);
    })
    ->exists();
    
if ($hasConflict) {
    throw new BusinessException('该时间段已有排班');
}
```

### 2. 订单状态流转错误

**错误**：允许从任意状态跳转到任意状态

**解决**：严格按照状态机流转
```php
$allowedTransitions = [
    'pending' => ['accepted', 'cancelled'],
    'accepted' => ['in_service', 'cancelled'],
    'in_service' => ['completed'],
];
```

## 总结

遵循以上指令可以确保：
- 代码质量高、可维护性强
- 数据隔离安全、无泄露风险
- 业务逻辑正确、无状态错误
- 排班管理准确、无时间冲突
