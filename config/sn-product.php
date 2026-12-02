<?php

use Wsmallnews\Product\Enums\FormLayout;
use Wsmallnews\Product\Models;
use Wsmallnews\Support\Enums\ContentType;

return [
    /**
     * Form layout configuration
     *
     * 'layout'  => Which layout to use: 'plain', 'tabs', 'wizard'
     * 'plain'   => Plain layout options (Section wrapping)
     * 'tabs'    => Tabs layout options
     * 'wizard'  => Wizard layout options
     */
    'form_layout' => [
        'layout' => FormLayout::Wizard->value,

        // Plain layout options
        'plain' => [
            'collapsible' => true,  // Section 是否可折叠
        ],

        // Tabs layout options
        'tabs' => [
            'scrollable' => false,        // 是否可滚动 (Disabling scrollable tabs)
            'vertical' => false,          // 是否垂直布局 (Using vertical tabs)
            'active_tab' => 1,            // 默认激活的 tab
            'persist_tab' => 'tab',       // URL 中持久化 tab 参数，设为 null 禁用
        ],

        // Wizard layout options
        'wizard' => [
            'skippable' => true,          // 是否允许跳过步骤
            'start_on_step' => 1,         // 起始步骤
            'persist_step' => 'step',     // URL 中持久化 step 参数，设为 null 禁用
            'hidden_header' => false,     // 是否隐藏头部
        ],
    ],

    /**
     * Custom models
     */
    'models' => [
        'product' => Models\Product::class,
        'spec' => Models\Spec::class,
        'variant' => Models\Variant::class,
        'extra' => Models\Extra::class,
        'extra_item' => Models\ExtraItem::class,
        'unit_repository' => Models\UnitRepository::class,
    ],

    /**
     * Panel register
     *
     * 本包组件消费 scope：引入必须声明 scopeable（默认 [pluginId, 0]，子 scope 用 scope_suffix）。
     *
     * 资源清单（默认注释，解开即注册；本项目由 shop 原生直构注入，见 AdminPanelProvider）。
     */

    /**
     * File base directory (only used by filament default upload component (Forms\Components\FileUpload))
     */
    'file_directory' => 'sn/product/',

    /**
     * 内容表单配置（FormComponents::contentTypeGroup）
     * types: 允许的内容类型；default_type: 默认内容类型
     */
    'contents' => [
        'product' => [
            'types' => null,
            'default_type' => ContentType::Richtext,
        ],
    ],
];
