<?php

return [

    'global_default' => [
        'navigation_group' => '产品管理',
    ],

    'product_status' => [
        'up' => '上架中',
        'down' => '下架',
        'hidden' => '隐藏',
        'draft' => '草稿',
    ],

    'variant_status' => [
        'up' => '上架中',
        'down' => '下架',
    ],

    'extra_type' => [
        'single' => '单选',
        'multiple' => '多选',
    ],

    'extra_status' => [
        'up' => '上架',
        'down' => '下架',
    ],

    'product_resource' => [
        'model_label' => '产品',
        'plural_model_label' => '产品',
        'navigation_label' => '产品管理',
        'tabs' => [
            'all' => '全部',
        ],
        'table' => [
            'status' => '状态',
            'search_placeholder' => '搜索产品标题',
            'created_at' => '创建时间',
            'updated_at' => '更新时间',
            'categories' => '商品分类',
            'price' => '售价',
            'original_price' => '原价',
        ],
        'filter' => [
            'status' => '状态',
            'spec_type' => '规格类型',
            'price_range' => '价格区间',
            'price_start' => '最低价',
            'price_end' => '最高价',
        ],
        'form' => [
            'order_column' => '排序',
        ],
    ],

    'currency_pricing' => [
        'product_model_label' => '商品多币种定价',
        'product_plural_model_label' => '商品多币种定价',
        'extra_model_label' => '附加项多币种定价',
        'extra_plural_model_label' => '附加项多币种定价',
    ],

    'extra_resource' => [
        'model_label' => '附加项',
        'plural_model_label' => '附加项库',
        'navigation_label' => '附加项库',
    ],

    'category_page' => [
        'title' => '商品分类',
        'navigation_label' => '商品分类',
    ],

    'extra_form' => [
        'name' => '附加项名称',
        'description' => '描述',
        'type' => '选择类型',
        'is_require' => '必选',
        'is_require_helper' => '开启后买家必须选择至少一项',
        'is_num' => '按数量计价',
        'is_num_helper' => '开启后买家可选数量（如小料 ×2）',
        'options_section' => '选项',
        'option_name' => '选项名称',
        'option_price' => '加价',
        'option_price_helper' => '选此项时在商品价格上追加的金额；留空或 0 = 不加价',
        'option_status' => '状态',
        'sold_out_until' => '售罄至',
        'sold_out_until_helper' => '售罄至该时间点，到点自动恢复；留空为在售',
        'sold_out_today_action' => '一键售罄至当天结束',
        'limit_min_num' => '起购数量',
        'limit_max_num' => '最多数量',
        'limit_min_num_helper' => '单次购买此项的最少数量；留空 = 不限',
        'limit_max_num_helper' => '单次购买此项的最多数量；留空 = 不限',
        'add_option' => '添加选项',
    ],

    'extra_table' => [
        'name' => '名称',
        'description' => '描述',
        'type' => '选择类型',
        'is_require' => '必选',
        'is_num' => '数量计价',
        'children_count' => '选项数',
        'status' => '状态',
        'order_column' => '排序',
        'created_at' => '创建时间',
        'updated_at' => '更新时间',
        'search_placeholder' => '搜索附加项名称',
    ],

    'product_form' => [
        'section_base' => '基础信息',
        'section_gallery' => '产品图集',
        'section_scheduled' => '定时任务',
        'section_stock_info' => '库存信息',
        'section_spec' => '规格信息',
        'section_params' => '参数信息',
        'section_detail' => '产品详情',
        'group_stock' => '规格库存',
        'categories' => '商品分类',
        'categories_placeholder' => '请选择商品分类',
        'categories_empty' => '暂无可选分类，请先在「商品分类」中维护',
        'extras_section' => '附加项',
        'extra_option' => '附加项选项',
        'extra_group' => '所属附加项',
        'extra_price' => '加价',
        'extra_is_default' => '默认选中',
        'extra_price_override' => '覆盖价',
        'extra_price_override_helper' => '填写则此商品固定价格，留空跟随库价（库里改价即同步）',
        'extra_add' => '添加附加项',
        'extra_add_group' => '添加附加项组',
        'extra_add_option' => '添加选项',
        'extra_option_count' => ':count 个选项',
        'extra_options' => '组内选项',
    ],

    'spec_form' => [
        'spec_type' => '规格类型',
        'single_fieldset' => '规格信息',
        'specs_label' => '规格项',
        'main_specs_label' => '主规格项',
        'main_specs_hint' => '主规格的规格值上设置的属性，将应用到所有含该规格值的组合',
        'extra_specs_label' => '附加规格项',
        'add_spec' => '添加规格项',
        'set_main_spec' => '设置主规格',
        'add_extra_spec' => '添加附加规格项',
        'spec_name' => '规格名',
        'spec_name_placeholder' => '如：颜色、尺码',
        'spec_values' => '规格值',
        'spec_value_placeholder' => '如：红色',
        'spec_value_count' => ':count 个规格值',
        'add_spec_value' => '添加规格值',
        'variants' => '规格组合',
        'variants_hint' => '规格组合由上方规格项自动生成',
        'variants_main_hint' => '组合属性由主规格的规格值统一设置，此处不可修改',
        'convert_num_helper' => '1 该单位 = ? :unit',
        'columns' => [
            'name' => '名称',
            'image' => '图片',
            'price' => '价格',
            'stock' => '库存',
            'product_sn' => '货号',
            'weight' => '重量(KG)',
            'stock_convert_num' => '换算比例',
            'spec' => '规格',
        ],
    ],

    'components' => [
        'products_empty_heading' => '暂无产品',
        'products_empty_description' => '产品上架后将在此展示',
        'select_spec_first' => '请先选择规格',
        'current_spec' => '当前规格',
        'product_num' => '数量',
        'buy_now' => '立即购买',
        'product_params' => '参数信息',
        'product_content' => '图文详情',
        'selected' => '已选',
        'please_select' => '请选择规格',
        'spec_mode_list' => '列表形态',
        'spec_mode_grid' => '大图形态',
        'remaining_stock' => '仅剩 :num 件',
        'extra_single' => '单选',
        'extra_multi' => '可多份',
        'extra_sold_out' => '已售罄',
        'extras_total' => '附加项合计',
    ],

    'pipes' => [
        'variant_not_found' => '商品规格不存在或已下架',
        'empty_items' => '请选择要购买的商品',
        'stock_not_enough' => '商品库存不足：:title',
        'extra_required' => '请选择:name',
        'extra_sold_out' => ':name 已售罄',
        'extra_multiple_not_allowed' => ':name 只能选择一项',
        'extra_num_min' => ':name 至少购买 :min 份',
        'extra_num_max' => ':name 最多购买 :max 份',
        'extra_not_selectable' => '附加项不可用或已下架',
    ],

    // 订单展示字段集（fee 行的 label_key/desc_key 存键，渲染侧 __() 求值）
    'order_fields' => [
        'original_product_amount' => '商品原价总价',
        'product_amount' => '商品总价',
        'original_extra_amount' => '附加项原价总价',
        'extra_amount' => '附加项总价',
        'relate_original_amount' => '商品原价总价',
        'relate_amount' => '商品总价',
        'desc_items' => '共 :num 件商品',
    ],

];

