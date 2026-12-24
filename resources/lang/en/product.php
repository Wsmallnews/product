<?php

return [

    'global_default' => [
        'navigation_group' => 'Product Management',
    ],

    'product_status' => [
        'up' => 'On Sale',
        'down' => 'Off Sale',
        'hidden' => 'Hidden',
        'draft' => 'Draft',
    ],

    'variant_status' => [
        'up' => 'On Sale',
        'down' => 'Off Sale',
    ],

    'extra_type' => [
        'single' => 'Single Choice',
        'multiple' => 'Multiple Choice',
    ],

    'extra_status' => [
        'up' => 'On Sale',
        'down' => 'Off Sale',
    ],

    'product_resource' => [
        'model_label' => 'Product',
        'plural_model_label' => 'Products',
        'navigation_label' => 'Product Management',
        'tabs' => [
            'all' => 'All',
        ],
        'table' => [
            'status' => 'Status',
            'search_placeholder' => 'Search product titles',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'categories' => 'Categories',
            'price' => 'Price',
            'original_price' => 'Original Price',
        ],
        'filter' => [
            'status' => 'Status',
            'spec_type' => 'Spec Type',
            'price_range' => 'Price Range',
            'price_start' => 'Min Price',
            'price_end' => 'Max Price',
        ],
        'form' => [
            'order_column' => 'Sort Order',
        ],
    ],

    'currency_pricing' => [
        'product_model_label' => 'Product currency pricing',
        'product_plural_model_label' => 'Product currency pricing',
        'extra_model_label' => 'Extra currency pricing',
        'extra_plural_model_label' => 'Extra currency pricing',
    ],

    'extra_resource' => [
        'model_label' => 'Extra',
        'plural_model_label' => 'Extras',
        'navigation_label' => 'Extras Library',
    ],

    'category_page' => [
        'title' => 'Product Categories',
        'navigation_label' => 'Product Categories',
    ],

    'extra_form' => [
        'name' => 'Extra Name',
        'description' => 'Description',
        'type' => 'Choice Type',
        'is_require' => 'Required',
        'is_require_helper' => 'Buyers must pick at least one option',
        'is_num' => 'Priced by Quantity',
        'is_num_helper' => 'Buyers can choose a quantity (e.g. topping x2)',
        'options_section' => 'Options',
        'option_name' => 'Option Name',
        'option_price' => 'Extra Price',
        'option_price_helper' => 'Amount added to the product price when this option is selected; empty or 0 = no markup',
        'option_status' => 'Status',
        'sold_out_until' => 'Sold Out Until',
        'sold_out_until_helper' => 'Sold out until this time, auto-recovers when reached; empty = on sale',
        'sold_out_today_action' => 'Sold out until end of today',
        'limit_min_num' => 'Min Quantity',
        'limit_max_num' => 'Max Quantity',
        'limit_min_num_helper' => 'Minimum quantity per purchase of this option; empty = unlimited',
        'limit_max_num_helper' => 'Maximum quantity per purchase of this option; empty = unlimited',
        'add_option' => 'Add Option',
    ],

    'extra_table' => [
        'name' => 'Name',
        'description' => 'Description',
        'type' => 'Choice Type',
        'is_require' => 'Required',
        'is_num' => 'By Quantity',
        'children_count' => 'Options',
        'status' => 'Status',
        'order_column' => 'Sort Order',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'search_placeholder' => 'Search extra names',
    ],

    'product_form' => [
        'section_base' => 'Basics',
        'section_gallery' => 'Product Images',
        'section_scheduled' => 'Scheduled Tasks',
        'section_stock_info' => 'Stock',
        'section_spec' => 'Specifications',
        'section_params' => 'Parameters',
        'section_detail' => 'Product Details',
        'group_stock' => 'Specifications & Stock',
        'categories' => 'Categories',
        'categories_placeholder' => 'Select categories',
        'categories_empty' => 'No categories yet. Add some under Product Categories first.',
        'extras_section' => 'Extras',
        'extra_option' => 'Extra Option',
        'extra_group' => 'Extra Group',
        'extra_price' => 'Extra Price',
        'extra_is_default' => 'Selected by Default',
        'extra_price_override' => 'Price Override',
        'extra_price_override_helper' => 'Set = fixed price for this product; empty = follow library price (library changes sync)',
        'extra_add' => 'Add Extra',
        'extra_add_group' => 'Add Extra Group',
        'extra_add_option' => 'Add Option',
        'extra_option_count' => ':count option(s)',
        'extra_options' => 'Options',
    ],

    'spec_form' => [
        'spec_type' => 'Spec Type',
        'single_fieldset' => 'Specifications',
        'specs_label' => 'Specs',
        'main_specs_label' => 'Main Spec',
        'main_specs_hint' => 'Attributes set on a main spec value apply to every combination containing it',
        'extra_specs_label' => 'Additional Specs',
        'add_spec' => 'Add Spec',
        'set_main_spec' => 'Set Main Spec',
        'add_extra_spec' => 'Add Additional Spec',
        'spec_name' => 'Spec Name',
        'spec_name_placeholder' => 'e.g. Color, Size',
        'spec_values' => 'Spec Values',
        'spec_value_placeholder' => 'e.g. Red',
        'spec_value_count' => ':count value(s)',
        'add_spec_value' => 'Add Spec Value',
        'variants' => 'Combinations',
        'variants_hint' => 'Combinations are generated from the specs above',
        'variants_main_hint' => 'Combination attributes are set on the main spec values and cannot be edited here',
        'convert_num_helper' => '1 :unit = ? base unit',
        'columns' => [
            'name' => 'Name',
            'image' => 'Image',
            'price' => 'Price',
            'stock' => 'Stock',
            'product_sn' => 'SKU',
            'weight' => 'Weight (KG)',
            'stock_convert_num' => 'Conversion Ratio',
            'spec' => 'Spec',
        ],
    ],

    'components' => [
        'products_empty_heading' => 'No products yet',
        'products_empty_description' => 'Products will appear here once they are on sale.',
        'select_spec_first' => 'Please select a specification first.',
        'current_spec' => 'Current specification',
        'product_num' => 'Quantity',
        'buy_now' => 'Buy Now',
        'product_params' => 'Parameters',
        'product_content' => 'Details',
        'selected' => 'Selected',
        'please_select' => 'Select options',
        'spec_mode_list' => 'List view',
        'spec_mode_grid' => 'Grid view',
        'remaining_stock' => 'Only :num left',
        'extra_single' => 'Single',
        'extra_multi' => 'Multiple',
        'extra_sold_out' => 'Sold Out',
        'extras_total' => 'Extras Total',
    ],

    'pipes' => [
        'variant_not_found' => 'Product variant not found or unavailable.',
        'empty_items' => 'Please select products to purchase.',
        'stock_not_enough' => 'Insufficient stock: :title',
        'extra_required' => 'Please select :name',
        'extra_sold_out' => ':name is sold out',
        'extra_multiple_not_allowed' => 'Only one option can be selected for :name',
        'extra_num_min' => 'Minimum quantity for :name is :min',
        'extra_num_max' => 'Maximum quantity for :name is :max',
        'extra_not_selectable' => 'Extra is unavailable or off sale',
    ],

    // Order display fields (keys stored in fee label_key/desc_key, resolved via __() at render)
    'order_fields' => [
        'original_product_amount' => 'Original product total',
        'product_amount' => 'Product total',
        'original_extra_amount' => 'Original extras total',
        'extra_amount' => 'Extras total',
        'relate_original_amount' => 'Original product total',
        'relate_amount' => 'Product total',
        'desc_items' => ':num item(s) in total',
    ],

];

