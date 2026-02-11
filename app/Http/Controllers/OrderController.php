<?php

namespace Modules\OnDemandMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Tag};
use Lartrix\Schema\Components\Business\CrudPage;
use Lartrix\Schema\Actions\{CallAction, FetchAction};
use Modules\OnDemand\Models\Order;
use Modules\OnDemand\Models\Provider;

class OrderController extends CrudController
{
    protected function getModelClass(): string
    {
        return Order::class;
    }

    protected function getResourceName(): string
    {
        return '订单';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的订单
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('order_no', 'like', "%{$keyword}%")
                    ->orWhere('contact_name', 'like', "%{$keyword}%")
                    ->orWhere('contact_phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->input('provider_id'));
        }
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['status_text'] = $item->status_text;
        $data['mode_text'] = $item->mode_text;
        if ($item->provider) {
            $data['provider_name'] = $item->provider->name;
        }
        if ($item->user) {
            $data['user_name'] = $item->user->nickname ?? $item->user->username;
        }
        return $data;
    }

    /**
     * 接单
     */
    public function accept(Request $request, int $id): array
    {
        $order = Order::findOrFail($id);

        if ($order->merchant_id !== $request->user()->merchant_id) {
            return error('无权操作此订单');
        }

        if (!$order->canAccept()) {
            return error('订单状态不允许接单');
        }

        $order->accept();

        return success('接单成功');
    }

    /**
     * 分配技师
     */
    public function assign(Request $request, int $id): array
    {
        $request->validate([
            'provider_id' => 'required|exists:ondemand_providers,id',
        ]);

        $order = Order::findOrFail($id);

        if ($order->merchant_id !== $request->user()->merchant_id) {
            return error('无权操作此订单');
        }

        // 验证技师属于当前商户
        $provider = Provider::where('id', $request->input('provider_id'))
            ->where('merchant_id', $request->user()->merchant_id)
            ->firstOrFail();

        $order->assignProvider($provider->id);

        return success('分配成功');
    }

    /**
     * 完成订单
     */
    public function complete(Request $request, int $id): array
    {
        $order = Order::findOrFail($id);

        if ($order->merchant_id !== $request->user()->merchant_id) {
            return error('无权操作此订单');
        }

        if (!$order->canComplete()) {
            return error('订单状态不允许完成');
        }

        $order->complete();

        return success('订单已完成');
    }

    protected function listUi(): array
    {
        $merchantId = request()->user()->merchant_id;
        $providers = Provider::where('merchant_id', $merchantId)
            ->get()
            ->map(fn($p) => ['label' => $p->name, 'value' => $p->id])
            ->toArray();

        $schema = CrudPage::make('订单管理')
            ->apiPrefix('/api/ondemand-merchant/orders')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'order_no', 'title' => '订单号', 'width' => 180],
                ['key' => 'user_name', 'title' => '用户', 'width' => 120],
                ['key' => 'item_name', 'title' => '服务项目', 'width' => 150],
                ['key' => 'provider_name', 'title' => '技师', 'width' => 120],
                ['key' => 'mode_text', 'title' => '服务模式', 'width' => 120],
                ['key' => 'paid_amount', 'title' => '实付金额', 'width' => 100],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.status === "completed" ? "success" : (slotData.row.status === "cancelled" ? "error" : "warning") }}',
                    ])->children(['{{ slotData.row.status_text }}']),
                ]],
                ['key' => 'scheduled_at', 'title' => '预约时间', 'width' => 180],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->type('primary')
                            ->if('slotData.row.status === "paid" || slotData.row.status === "assigned"')
                            ->on('click',
                                FetchAction::make('/api/ondemand-merchant/orders/{{ slotData.row.id }}/accept')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['接单成功']), CallAction::make('loadData')])
                            )
                            ->text('接单'),
                        Button::make()->size('small')->type('success')
                            ->if('slotData.row.status === "ongoing"')
                            ->on('click',
                                FetchAction::make('/api/ondemand-merchant/orders/{{ slotData.row.id }}/complete')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['订单已完成']), CallAction::make('loadData')])
                            )
                            ->text('完成'),
                    ]),
                ]],
            ])
            ->scrollX(1600)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '订单号/联系人/手机号', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '待支付', 'value' => 'pending'],
                        ['label' => '已支付', 'value' => 'paid'],
                        ['label' => '已派单', 'value' => 'assigned'],
                        ['label' => '已接单', 'value' => 'accepted'],
                        ['label' => '服务中', 'value' => 'ongoing'],
                        ['label' => '已完成', 'value' => 'completed'],
                        ['label' => '已取消', 'value' => 'cancelled'],
                    ],
                ])],
                ['技师', 'provider_id', Select::make()->props([
                    'placeholder' => '全部技师',
                    'clearable' => true,
                    'options' => $providers,
                ])],
            ])
            ->toolbarLeft([]);

        return success($schema->build());
    }
}
