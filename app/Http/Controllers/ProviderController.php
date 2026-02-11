<?php

namespace Modules\OnDemandMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Tag, Image};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction, IfAction};
use Modules\OnDemand\Models\Provider;

class ProviderController extends CrudController
{
    protected function getModelClass(): string
    {
        return Provider::class;
    }

    protected function getResourceName(): string
    {
        return '技师';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的技师
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('is_available')) {
            $query->where('is_available', $request->input('is_available'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'phone' => 'required|string|max:20',
            'gender' => 'nullable|in:male,female',
            'avatar' => 'nullable|string',
            'introduction' => 'nullable|string',
            'certificates' => 'nullable|array',
            'work_areas' => 'nullable|array',
            'experience_years' => 'nullable|integer|min:0',
            'status' => 'nullable|in:pending,approved,rejected,suspended',
            'is_available' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function prepareStoreData(array $validated): array
    {
        $validated['merchant_id'] = request()->user()->merchant_id;
        return $validated;
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['gender_text'] = $item->gender_text;
        $data['status_text'] = $item->status_text;
        return $data;
    }

    protected function listUi(): array
    {
        $schema = CrudPage::make('技师管理')
            ->apiPrefix('/api/ondemand-merchant/providers')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'avatar', 'title' => '头像', 'width' => 80, 'slot' => [
                    Image::make()->props([
                        'src' => '{{ slotData.row.avatar }}',
                        'width' => 50,
                        'height' => 50,
                        'object-fit' => 'cover',
                    ]),
                ]],
                ['key' => 'name', 'title' => '姓名', 'width' => 120],
                ['key' => 'phone', 'title' => '手机号', 'width' => 120],
                ['key' => 'gender_text', 'title' => '性别', 'width' => 80],
                ['key' => 'experience_years', 'title' => '经验(年)', 'width' => 100],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.status === "approved" ? "success" : (slotData.row.status === "pending" ? "warning" : "error") }}',
                    ])->children(['{{ slotData.row.status_text }}']),
                ]],
                ['key' => 'is_available', 'title' => '可接单', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.is_available ? "success" : "default" }}',
                    ])->children(['{{ slotData.row.is_available ? "是" : "否" }}']),
                ]],
                ['key' => 'order_count', 'title' => '订单数', 'width' => 100],
                ['key' => 'rating', 'title' => '评分', 'width' => 100],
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
                                FetchAction::make('/api/ondemand-merchant/providers/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '姓名/手机号', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '待审核', 'value' => 'pending'],
                        ['label' => '已认证', 'value' => 'approved'],
                        ['label' => '已拒绝', 'value' => 'rejected'],
                        ['label' => '已暂停', 'value' => 'suspended'],
                    ],
                ])],
                ['可接单', 'is_available', Select::make()->props([
                    'placeholder' => '全部',
                    'clearable' => true,
                    'options' => [
                        ['label' => '是', 'value' => 1],
                        ['label' => '否', 'value' => 0],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['status' => 'approved', 'is_available' => true]),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增技师'),
            ])
            ->modal('form', '{{ editingId ? "编辑技师" : "新增技师" }}', [
                OptForm::make('formData')
                    ->fields([
                        ['姓名', 'name', Input::make()->props(['placeholder' => '请输入姓名'])],
                        ['手机号', 'phone', Input::make()->props(['placeholder' => '请输入手机号'])],
                        ['性别', 'gender', Select::make()->props([
                            'options' => [
                                ['label' => '男', 'value' => 'male'],
                                ['label' => '女', 'value' => 'female'],
                            ],
                        ])],
                        ['经验年限', 'experience_years', Input::make()->props(['type' => 'number', 'placeholder' => '请输入经验年限'])],
                        ['简介', 'introduction', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入简介'])],
                        ['状态', 'status', Select::make()->props([
                            'options' => [
                                ['label' => '待审核', 'value' => 'pending'],
                                ['label' => '已认证', 'value' => 'approved'],
                                ['label' => '已拒绝', 'value' => 'rejected'],
                                ['label' => '已暂停', 'value' => 'suspended'],
                            ],
                        ])],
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
                            FetchAction::make('/api/ondemand-merchant/providers/{{ editingId }}')
                                ->put()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['更新成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ])
                        ->else([
                            FetchAction::make('/api/ondemand-merchant/providers')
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
