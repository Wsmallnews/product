<?php

declare(strict_types=1);

namespace Wsmallnews\Product\Support;

use Wsmallnews\Product\Exceptions\ProductException;

/**
 * Utility class for Product package configuration and helpers.
 */
class Utils
{
    /**
     * Get configuration value.
     *
     * @param  string|null  $name  Configuration key (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getConfig(?string $name = null, mixed $default = null): mixed
    {
        $config = config('sn-product');

        return $name ? (data_get($config, $name) ?? $default) : $config;
    }

    /**
     * 获取表单布局配置
     */
    public static function getFormLayout(?string $name = null): array
    {
        if (blank($name)) {
            return static::getConfig('form_layout', []);
        }

        return static::getConfig("form_layout.$name", null);
    }

    /**
     * Get model class by name.
     *
     * @param  string  $name  Model name (e.g., 'product', 'sku')
     * @param  bool  $shouldException  Whether to throw exception if not found
     *
     * @throws ProductException
     */
    public static function getModel(string $name, bool $shouldException = true): ?string
    {
        $model = self::getConfig('models')[$name] ?? null;

        if (blank($model) && $shouldException) {
            throw new ProductException("Model {$name} not found.");
        }

        return $model;
    }

    /**
     * Get Product model class.
     *
     * @return string Models\Product
     */
    public static function getProductModel(): string
    {
        return self::getModel('product');
    }

    /**
     * Get Spec model class.
     *
     * @return string Models\Spec
     */
    public static function getSpecModel(): string
    {
        return self::getModel('spec');
    }

    /**
     * Get Variant model class.
     *
     * @return string Models\Variant
     */
    public static function getVariantModel(): string
    {
        return self::getModel('variant');
    }

    /**
     * Get Extra model class.
     *
     * @return string Models\Extra
     */
    public static function getExtraModel(): string
    {
        return self::getModel('extra');
    }

    /**
     * Get ExtraItem model class.
     *
     * @return string Models\ExtraItem
     */
    public static function getExtraItemModel(): string
    {
        return self::getModel('extra_item');
    }

    /**
     * Get file directory path with optional type and date.
     *
     * @param  string|null  $type  Directory type
     */
    public static function getFileDirectory(?string $type = null): string
    {
        return self::getConfig('file_directory', 'sn/product/') . ($type ? $type . '/' : '') . date('Ymd');
    }
}
