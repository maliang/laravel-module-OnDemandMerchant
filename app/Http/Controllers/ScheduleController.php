<?php

namespace Modules\OnDemandMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, DatePicker, TimePicker, Button, Space, Popconfirm, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction, IfAction};
use Modules\OnDemand\Models\Schedule;
use Modules\OnDemand\Models\Provider;

class ScheduleController extends CrudController
{
    protected function getModelClass(): string
    {
        return Schedule::class;
    }

    protected function getResourceName(): string
    {
        return '排班';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的技师排班
        $merchantId = $request->user()->merchant_id;
        $query->whereHas('provider', function ($q) use ($merchantId) {
            $q->where('merchant_id', $merchantId);
        });
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('provider_id')) {
            $query->where('provider_id', $request->input('provider_id'));
        }

        if ($request->filled('date')) {
            $query->where('date', $request->input('date'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'provider_id' => 'required|exists:ondemand_providers,id',
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'is_available' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        if ($item->provider) {
            $data['provider_name'] = $item->provider->name;
        }
        return $data;
    }

    protected function listUi(): array
    {
        $merchantId = request()->user()->merchant_id;
        $providers = Provider::where('merchant_id', $merchantId)
            ->get()
            ->map(fn($p) => ['label' => $p->name, 'value' => $p->id])
            ->toArray();

        $schema = CrudPage::make('排班管理')
            ->apiPrefix('/api/ondemand-merchant/schedules')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'provider_name', 'title' => '技师', 'width' => 120],
                ['key' => 'date', 'title' => '日期', 'width' => 120],
                ['key' => 'start_time', 'title' => '开始时间', 'width' => 120],
                ['key' => 'end_time', 'title' => '结束时间', 'width' => 120],
                ['key' => 'is_available', 'title' => '可用', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.is_available ? "success" : "error" }}',
                    ])->children(['{{ slotData.row.is_available ? "是" : "否" }}']),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/ondemand-merchant/schedules/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1100)
            ->search([
                ['技师', 'provider_id', Select::make()->props([
                    'placeholder' => '全部技师',
                    'clearable' => true,
                    'options' => $providers,
                ])],
                ['日期', 'date', DatePicker::make()->props(['type' => 'date', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['is_available' => true]),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增排班'),
            ])
            ->modal('form', '{{ editingId ? "编辑排班" : "新增排班" }}', [
                OptForm::make('formData')
                    ->fields([
                        ['技师', 'provider_id', Select::make()->props(['options' => $providers, 'placeholder' => '请选择技师'])],
                        ['日期', 'date', DatePicker::make()->props(['type' => 'date'])],
                        ['开始时间', 'start_time', TimePicker::make()],
                        ['结束时间', 'end_time', TimePicker::make()],
                    ])
                    ->buttons([
                        Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                        Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
                    ]),
            ])
            ->data([
                'formData' => [],
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    IfAction::make('editingId')
                        ->then([
                            FetchAction::make('/api/ondemand-merchant/schedules/{{ editingId }}')
                                ->put()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['更新成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ])
                        ->else([
                            FetchAction::make('/api/ondemand-merchant/schedules')
                                ->post()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['创建成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ]),
                ],
            ]);

        return success($schema->build());
    }
}
