<?php

namespace Modules\OnDemandMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Tag};
use Lartrix\Schema\Components\Business\CrudPage;

class SettlementController
{
    /**
     * 结算列表
     */
    public function index(Request $request): array
    {
        $actionType = $request->input('action_type', 'list');

        if ($actionType === 'list_ui') {
            return $this->listUi();
        }

        // TODO: 实现结算逻辑，需要 Commerce 模块的 Settlement 模型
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
        return success('确认成功');
    }

    /**
     * 列表页面 Schema
     */
    protected function listUi(): array
    {
        $schema = CrudPage::make('结算管理')
            ->apiPrefix('/api/ondemand-merchant/settlements')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'settlement_no', 'title' => '结算单号', 'width' => 180],
                ['key' => 'period', 'title' => '结算周期', 'width' => 200],
                ['key' => 'order_count', 'title' => '订单数', 'width' => 100],
                ['key' => 'total_amount', 'title' => '总金额', 'width' => 120],
                ['key' => 'commission_amount', 'title' => '佣金', 'width' => 120],
                ['key' => 'settlement_amount', 'title' => '结算金额', 'width' => 120],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.status === "paid" ? "success" : (slotData.row.status === "pending" ? "warning" : "info") }}',
                    ])->children(['{{ slotData.row.status === "paid" ? "已结算" : (slotData.row.status === "pending" ? "待结算" : "处理中") }}']),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
            ])
            ->scrollX(1300)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '结算单号', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '待结算', 'value' => 'pending'],
                        ['label' => '处理中', 'value' => 'processing'],
                        ['label' => '已结算', 'value' => 'paid'],
                    ],
                ])],
            ])
            ->toolbarLeft([]);

        return success($schema->build());
    }
}
