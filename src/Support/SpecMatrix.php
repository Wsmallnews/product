<?php

namespace Wsmallnews\Product\Support;

use Illuminate\Support\Str;
use Wsmallnews\Product\Enums\ProductSpecType;

/**
 * 规格组合矩阵：规格项 → 规格组合的纯算法，不触库、不依赖 Livewire。
 *
 * 表单 state 契约（与 ProductSpecForm / ProductSpecService 对应）：
 * - 规格项：[key => ['id' => int|null, 'name' => '颜色', 'children' => [key => ['id' => int|null, 'name' => '红', 'image' => ..., ...]]]]
 *   （specs + extra_specs 合并后传入，主多规格的主规格在前）
 * - 规格组合：[uuid => ['id' => int|null, 'spec_ids' => [1, 2], 'spec_names' => ['红', 'M'], 'product_spec_text' => '红,M', ...变体属性]]
 *
 * 共同规则：
 * - 规格项任一变化后按笛卡尔积重建组合；没有有效规格值的规格项不参与
 * - 组合指纹 = 排序后的规格值 id（创建态无 id 时退化为名称），命中指纹的组合保留
 *   已填的值、记录 id 与 repeater item key
 * - 主多规格的组合属性取自主规格（第一组）规格值上的设置，不保留旧值
 * - 组合图与其他变体属性同规则：主多规格取主规格值上的图（表单里只读），其他类型
 *   保留组合上用户自己传的图；不落兜底图（展示层按「组合图 ?? 规格值图 ?? 主图」推导）
 */
class SpecMatrix
{
    /**
     * 有效规格组：至少含一个名称非空的规格值，组内同名规格值只保留第一个。
     *
     * 外层 key 保留规格项在 state 中的下标，保存时据此把规格值对回所属规格项。
     *
     * @param  array<int|string, mixed>  $specsState
     * @return array<int|string, array<int, array<string, mixed>>>
     */
    public static function groups(array $specsState): array
    {
        $groups = [];

        foreach ($specsState as $index => $spec) {
            $children = [];
            $seen = [];

            foreach ((array) ($spec['children'] ?? []) as $child) {
                $name = trim((string) ($child['name'] ?? ''));

                if ($name === '' || in_array($name, $seen, true)) {
                    continue;
                }

                $seen[] = $name;
                $children[] = (array) $child;
            }

            if ($children !== []) {
                $groups[$index] = $children;
            }
        }

        return $groups;
    }

    /**
     * 按笛卡尔积重建规格组合，并以组合指纹保留已填的值。
     *
     * @param  array<int|string, mixed>  $specsState  规格项 state（specs + extra_specs 已合并，主规格在前）
     * @param  array<string, mixed>  $currentVariants  当前 variants repeater state
     * @param  ProductSpecType|string|null  $specType  规格类型（枚举或其值）
     * @return array<string, mixed> 新的 variants repeater state
     */
    public static function computeVariants(array $specsState, array $currentVariants, mixed $specType = null): array
    {
        $mainValuesCarryAttributes = static::resolveType($specType)?->mainValuesCarryAttributes() ?? false;

        $groups = array_values(static::groups($specsState));

        // 笛卡尔积：每个组合 = 各规格组中取一个规格值；
        // 主多规格时记录主规格（第一组）规格值作为组合属性来源
        $combos = $groups === [] ? [] : [[]];

        foreach ($groups as $groupIndex => $children) {
            $next = [];

            foreach ($combos as $combo) {
                foreach ($children as $child) {
                    $next[] = [...$combo, [
                        'id' => filled($child['id'] ?? null) ? (int) $child['id'] : null,
                        'name' => (string) $child['name'],
                        'source' => ($mainValuesCarryAttributes && $groupIndex === 0) ? $child : null,
                    ]];
                }
            }

            $combos = $next;
        }

        // 以指纹索引当前组合，命中者保留 item key —— item key 稳定是 Livewire DOM diff
        // 正确移动行 / 复用行内输入的前提，仅有新组合使用新 uuid
        $existing = collect($currentVariants)->mapWithKeys(fn (array $item, int | string $key): array => [
            static::variantKey(
                (array) ($item['spec_ids'] ?? []),
                (array) ($item['spec_names'] ?? []),
            ) => ['key' => (string) $key, 'item' => $item],
        ]);

        $variants = [];

        foreach ($combos as $combo) {
            $ids = array_map(fn (array $item): ?int => $item['id'], $combo);
            $names = array_map(fn (array $item): string => $item['name'], $combo);
            $key = static::variantKey($ids, $names);

            // 主多规格：属性来源 = 主规格值；其他类型：保留旧值
            $source = null;

            foreach ($combo as $part) {
                if ($part['source'] !== null) {
                    $source = $part['source'];

                    break;
                }
            }

            $hit = $existing->get($key);
            $old = $mainValuesCarryAttributes ? [] : (array) ($hit['item'] ?? []);
            $from = $mainValuesCarryAttributes ? (array) $source : $old;

            $variants[$hit['key'] ?? (string) Str::uuid()] = [
                'id' => $hit['item']['id'] ?? null,
                'spec_ids' => $ids,
                'spec_names' => $names,
                'product_spec_text' => implode(',', $names),
                'image' => $from['image'] ?? null,
                'product_sn' => $from['product_sn'] ?? null,
                'price' => $from['price'] ?? null,
                'stock' => $from['stock'] ?? 0,
                'weight' => $from['weight'] ?? 0,
                'stock_convert_num' => $from['stock_convert_num'] ?? 1,
            ];
        }

        return $variants;
    }

    /**
     * 组合指纹：排序后的规格值 id（优先）或名称兜底。
     *
     * 指纹不依赖 repeater item key（repeater 在 hydrate / dehydrate 时会重写 key）。
     *
     * @param  array<int, int|null>  $ids
     * @param  array<int, string>  $names
     */
    public static function variantKey(array $ids, array $names): string
    {
        $parts = [];

        foreach ($names as $index => $name) {
            $id = $ids[$index] ?? null;
            $parts[] = filled($id) ? "i:{$id}" : 'n:' . trim((string) $name);
        }

        sort($parts);

        return implode('|', $parts);
    }

    /**
     * 表单 state 可能是枚举实例或字符串值，统一收敛到枚举；非法值返回 null。
     */
    public static function resolveType(mixed $value): ?ProductSpecType
    {
        if ($value instanceof ProductSpecType) {
            return $value;
        }

        return blank($value) ? null : ProductSpecType::tryFrom((string) $value);
    }
}
