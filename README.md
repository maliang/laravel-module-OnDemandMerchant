# OnDemandMerchant 按需服务商户后台模块

## 模块简介

OnDemandMerchant 是按需服务业务的商户二级后台模块，为服务商户提供独立的管理后台，用于管理技师、服务、排班、订单等业务。

### 核心功能

- **技师管理**：技师的增删改查、技能设置
- **服务管理**：服务项目的增删改查、价格设置
- **排班管理**：技师排班、时间段管理
- **订单管理**：订单查看、接单、完成
- **结算管理**：查看结算记录、确认结算
- **员工管理**：商户员工的增删改查、角色分配
- **角色管理**：商户角色的增删改查、权限分配

### 数据隔离设计

- 每个商户拥有独立的员工表（`ondemand_merchant_users`）
- 每个商户拥有独立的角色表（`ondemand_merchant_roles`）
- 权限由平台统一定义（`guard_name='ondemand-merchant'`）
- 所有业务数据通过 `merchant_id` 字段隔离

## 安装

```bash
# 完整安装
php artisan ondemandmerchant:install --force --seed

# 为指定商户创建店主账号
php artisan ondemandmerchant:install --force --merchant=1
```

## 配置

- **访问路径**：`/ondemand-merchant`
- **API 前缀**：`api/ondemand-merchant`
- **Guard 名称**：`ondemand-merchant`

### 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

#### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

#### 环境变量

| 变量名 | 说明 |
|--------|------|
| ONDEMANDMERCHANT_MERCHANT_MODEL | 自定义商户模型类 |

#### 配置示例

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

## API 列表

### 技师管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/ondemand-merchant/technicians` | 技师列表 | `ondemand.technician.list` |
| POST | `/api/ondemand-merchant/technicians` | 创建技师 | `ondemand.technician.create` |
| PUT | `/api/ondemand-merchant/technicians/{id}` | 更新技师 | `ondemand.technician.update` |
| DELETE | `/api/ondemand-merchant/technicians/{id}` | 删除技师 | `ondemand.technician.delete` |

### 服务管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/ondemand-merchant/services` | 服务列表 | `ondemand.service.list` |
| POST | `/api/ondemand-merchant/services` | 创建服务 | `ondemand.service.create` |
| PUT | `/api/ondemand-merchant/services/{id}` | 更新服务 | `ondemand.service.update` |
| DELETE | `/api/ondemand-merchant/services/{id}` | 删除服务 | `ondemand.service.delete` |

### 排班管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/ondemand-merchant/schedules` | 排班列表 | `ondemand.schedule.list` |
| POST | `/api/ondemand-merchant/schedules/batch-create` | 批量创建排班 | `ondemand.schedule.create` |
| DELETE | `/api/ondemand-merchant/schedules` | 删除排班 | `ondemand.schedule.delete` |

### 订单管理

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/ondemand-merchant/orders` | 订单列表 | `ondemand.order.list` |
| GET | `/api/ondemand-merchant/orders/{id}` | 订单详情 | `ondemand.order.show` |
| POST | `/api/ondemand-merchant/orders/{id}/accept` | 接单 | `ondemand.order.accept` |
| POST | `/api/ondemand-merchant/orders/{id}/start` | 开始服务 | `ondemand.order.start` |
| POST | `/api/ondemand-merchant/orders/{id}/complete` | 完成服务 | `ondemand.order.complete` |

## 权限列表

### 按需服务管理（ondemand）

- `ondemand.technician.list`：技师列表
- `ondemand.technician.create`：创建技师
- `ondemand.technician.update`：编辑技师
- `ondemand.technician.delete`：删除技师
- `ondemand.service.list`：服务列表
- `ondemand.service.create`：创建服务
- `ondemand.service.update`：编辑服务
- `ondemand.service.delete`：删除服务
- `ondemand.schedule.list`：排班列表
- `ondemand.schedule.create`：创建排班
- `ondemand.schedule.delete`：删除排班
- `ondemand.order.list`：订单列表
- `ondemand.order.show`：订单详情
- `ondemand.order.accept`：接单
- `ondemand.order.start`：开始服务
- `ondemand.order.complete`：完成服务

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
- 已接单 → 服务中（in_service）
- 服务中 → 已完成（completed）

## 技术支持

如有问题，请联系技术支持团队。
