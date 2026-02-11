<?php

namespace Modules\OnDemandMerchant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Tag, Image};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction, IfAction};
use Modules\OnDemand\Models\Item;

class ItemController extends CrudController
{
    protected function getModelClass(): string
    {
        return Item::class;
    }

    protected function getResourceName(): string
    {
        return '服务项目';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        // 只能查看当前商户的服务项目
        $query->where('merchant_id', $request->user()->merchant_id);
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('subtitle', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->input('mode'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'subtitle' => 'nullable|string|max:200',
            'cover' => 'nullable|string',
            'description' => 'nullable|string',
            'mode' => 'required|in:onsite,remote,offline',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:20',
            'duration' => 'nullable|integer|min:0',
            'status' => 'nullable|in:draft,published,offline',
            'is_recommend' => 'boolean',
            'is_hot' => 'boolean',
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
        $data['mode_text'] = $item->mode_text;
        return $data;
    }

    protected function listUi(): array
    {
        $schema = CrudPage::make('服务项目管理')
            ->apiPrefix('/api/ondemand-merchant/items')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'cover', 'title' => '封面', 'width' => 80, 'slot' => [
                    Image::make()->props([
                        'src' => '{{ slotData.row.cover }}',
                        'width' => 50,
                        'height' => 50,
                        'object-fit' => 'cover',
                    ]),
                ]],
                ['key' => 'name', 'title' => '服务名称', 'width' => 200],
                ['key' => 'mode_text', 'title' => '服务模式', 'width' => 120],
                ['key' => 'price', 'title' => '价格', 'width' => 100],
                ['key' => 'duration', 'title' => '时长(分钟)', 'width' => 120],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => '{{ slotData.row.status === "published" ? "success" : (slotData.row.status === "draft" ? "warning" : "default") }}',
                    ])->children(['{{ slotData.row.status === "published" ? "已发布" : (slotData.row.status === "draft" ? "草稿" : "已下架") }}']),
                ]],
                ['key' => 'sales_count', 'title' => '销量', 'width' => 100],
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
                                FetchAction::make('/api/ondemand-merchant/items/{{ slotData.row.id }}')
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
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '服务名称', 'clearable' => true])],
                ['服务模式', 'mode', Select::make()->props([
                    'placeholder' => '全部模式',
                    'clearable' => true,
                    'options' => [
                        ['label' => '上门服务', 'value' => 'onsite'],
                        ['label' => '远程服务', 'value' => 'remote'],
                        ['label' => '到店服务', 'value' => 'offline'],
                    ],
                ])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => [
                        ['label' => '草稿', 'value' => 'draft'],
                        ['label' => '已发布', 'value' => 'published'],
                        ['label' => '已下架', 'value' => 'offline'],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', ['status' => 'published', 'mode' => 'onsite']),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增服务项目'),
            ])
            ->modal('form', '{{ editingId ? "编辑服务项目" : "新增服务项目" }}', [
                OptForm::make('formData')
                    ->fields([
                        ['服务名称', 'name', Input::make()->props(['placeholder' => '请输入服务名称'])],
                        ['副标题', 'subtitle', Input::make()->props(['placeholder' => '请输入副标题'])],
                        ['服务模式', 'mode', Select::make()->props([
                            'options' => [
                                ['label' => '上门服务', 'value' => 'onsite'],
                                ['label' => '远程服务', 'value' => 'remote'],
                                ['label' => '到店服务', 'value' => 'offline'],
                            ],
                        ])],
                        ['价格', 'price', Input::make()->props(['type' => 'number', 'placeholder' => '请输入价格'])],
                        ['原价', 'original_price', Input::make()->props(['type' => 'number', 'placeholder' => '请输入原价'])],
                        ['单位', 'unit', Input::make()->props(['placeholder' => '如：次、小时'])],
                        ['时长(分钟)', 'duration', Input::make()->props(['type' => 'number', 'placeholder' => '请输入服务时长'])],
                        ['描述', 'description', Input::make()->props(['type' => 'textarea', 'placeholder' => '请输入服务描述'])],
                        ['状态', 'status', Select::make()->props([
                            'options' => [
                                ['label' => '草稿', 'value' => 'draft'],
                                ['label' => '已发布', 'value' => 'published'],
                                ['label' => '已下架', 'value' => 'offline'],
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
                            FetchAction::make('/api/ondemand-merchant/items/{{ editingId }}')
                                ->put()
                                ->body('{{ formData }}')
                                ->then([
                                    CallAction::make('$message.success', ['更新成功']),
                                    SetAction::make('formVisible', false),
                                    CallAction::make('loadData'),
                                ]),
                        ])
                        ->else([
                            FetchAction::make('/api/ondemand-merchant/items')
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
