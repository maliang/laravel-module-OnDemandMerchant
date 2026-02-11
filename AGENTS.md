# OnDemandMerchant 模块 - AI 代理开发指南

## 模块概述

**模块名称**：OnDemandMerchant  
**模块别名**：ondemandmerchant  
**模块描述**：按需服务商户二级后台模块  
**Guard 名称**：`ondemand-merchant`  
**业务类型**：商户后台（Merchant Backend）

### 核心职责

1. **技师管理**：商户管理技师信息和技能
2. **服务管理**：商户管理服务项目（增删改查、价格）
3. **排班管理**：商户管理技师排班
4. **订单管理**：商户处理订单（接单、开始、完成）
5. **结算管理**：商户查看和确认结算记录
6. **员工管理**：商户管理自己的员工账号
7. **角色管理**：商户定义自己的角色和权限分配
8. **数据隔离**：所有数据通过 `merchant_id` 严格隔离

### 依赖关系

**必需依赖**：
- `Lartrix`：基础框架
- `Commerce`：商户模型
- `OnDemand`：按需服务模型（`Technician`、`Service`、`Schedule`）
- `spatie/laravel-permission`：权限管理

## 数据模型

### OnDemandMerchantUser（按需服务商户员工）

**表名**：`ondemand_merchant_users`  
**Guard**：`ondemand-merchant`

### OnDemandMerchantRole（按需服务商户角色）

**表名**：`ondemand_merchant_roles`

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

**路由前缀**：`api/ondemand-merchant`  
**认证中间件**：`auth:ondemand-merchant`

### 特殊路由

- `POST /schedules/batch-create`：批量创建排班
- `POST /orders/{id}/accept`：接单
- `POST /orders/{id}/start`：开始服务
- `POST /orders/{id}/complete`：完成服务

## 权限命名规范

- **技师管理**：`ondemand.technician.list`、`ondemand.technician.create`
- **服务管理**：`ondemand.service.list`、`ondemand.service.create`
- **排班管理**：`ondemand.schedule.list`、`ondemand.schedule.create`
- **订单管理**：`ondemand.order.list`、`ondemand.order.accept`、`ondemand.order.start`
- **财务管理**：`finance.settlement.list`、`finance.settlement.confirm`
- **系统管理**：`system.user.list`、`system.role.create`

## 业务特性

### 排班管理

- 支持批量创建排班
- 支持按日期、时间段排班
- 支持技师可用时间查询

### 订单流程

订单状态流转：
- 待接单（pending）→ 已接单（accepted）
- 已接单 → 服务中（in_service）
- 服务中 → 已完成（completed）

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/ondemandmerchant.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

### 环境变量

| 变量名 | 说明 |
|--------|------|
| ONDEMANDMERCHANT_MERCHANT_MODEL | 自定义商户模型类 |

### 使用 Trait 的模型

- `OnDemandMerchantUser` - merchant() 关联可配置
- `OnDemandMerchantRole` - merchant() 关联可配置

### 配置示例

在 `.env` 文件中自定义商户模型：

```env
ONDEMANDMERCHANT_MERCHANT_MODEL=App\Models\CustomMerchant
```

或在配置文件中直接修改：

```php
// config/ondemandmerchant.php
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
