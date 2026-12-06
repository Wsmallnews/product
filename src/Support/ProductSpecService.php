<?php

namespace Wsmallnews\Product\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Money\Money;
use Wsmallnews\Product\Enums\ProductSpecType;
use Wsmallnews\Product\Enums\VariantStatus;
use Wsmallnews\Product\Models\Product;

/**
 * 产品规格 / 变体读写服务。
 *
 * 表单 state 契约（与 ProductSpecForm / SpecMatrix 对应）：
 * - specs: [uuid => ['id' => int|null, 'name' => '颜色', 'children' => [uuid => ['id' => int|null, 'name' => '红', 'image' => ..., ...variant 属性（主多规格的主规格值）]]]]
 * - extra_specs: 附加规格项（仅主多规格，结构与 specs 相同但规格值不带属性）
 * - variants: [uuid => ['id' => int|null, 'spec_ids' => [1, 2], 'spec_names' => ['红', 'M'], 'product_spec_text' => '红,M', ...variant 属性]]
 * - variant: 单规格平铺字段（variant.price / stock / product_sn / weight）
 *
 * 保存采用按数据库 id 的 diff 同步（规则见 tasks/产品模块/规格逻辑优化.md）：
 * 编辑时表单 state 携带记录 id，改名 / 重排 / 改属性均原地更新以保留记录；
 * 仅删除的记录与维度变化后的变体组合会被删除重建。
 *
 * 规格值与组合的对账一律按规格值记录 id（创建态无 id 时按「所在规格组 + 组内名称」
 * 对位，分组规则与 SpecMatrix::groups 一致），不按名称全局索引 —— 不同规格组
 * 允许出现同名规格值。
 */
class ProductSpecService
{
    /**
     * 表单中规格相关、不属于 sn_products 表的 state 键。
     */
    public const FORM_STATE_KEYS = ['specs', 'extra_specs', 'variants', 'variant'];

    /**
     * 保存产品的规格树与变体（按数据库 id 做 diff，尽量保留原记录），并同步主表价格。
     *
     * 匹配规则：
     * - 规格项 / 规格值：state 携带 id 且库中存在 → 原地 UPDATE；无 id → 新增；库中缺失 → 删除
     * - 变体：以其包含的全部规格值 id 集合为指纹匹配；命中 UPDATE，未命中新建，失配删除
     * - 主多规格：组合属性以主规格（第一组）规格值上的设置为准
     *
     * @param  array<string, mixed>  $data  表单 state（含规格相关键）
     * @param  string|null  $baseCurrency  基准币种（主体所属站点的默认货币）；null 用上下文默认
     */
    public static function save(Product $product, array $data, ?string $baseCurrency = null): void
    {
        $specType = static::typeOf($product);

        DB::transaction(function () use ($product, $data, $specType, $baseCurrency): void {
            $synced = static::diffSyncSpecs($product, $data, $specType);

            static::diffSyncVariants($product, $data, $specType, $synced, $baseCurrency);

            // 同步主表价格 = 最低变体价格（站点默认货币下的 Money），划线价取该变体的
            $cheapest = $product->variants()->reorder()->orderBy('price')->first();

            $product->forceFill([
                'price' => $cheapest === null ? sn_money()->fromMinor(0, $baseCurrency) : $cheapest->price,
                'original_price' => $cheapest?->original_price,
            ])->saveQuietly();
        });
    }

    /**
     * 规格树 diff：按 id 三路匹配（更新 / 新增 / 删除）。
     *
     * @param  array<string, mixed>  $data
     * @return array{groups: array<int, array<string, Model>>, childById: array<int, Model>, mainAttributes: array<int, array<string, mixed>>}
     *                                                                                                                                         groups：规格组序号 => [规格值名称 => 子规格模型]（仅含有效规格组，顺序与组合的规格列一致）；
     *                                                                                                                                         childById：规格值记录 id => 子规格模型；
     *                                                                                                                                         mainAttributes：主规格值 id => 规格值 state（主多规格的属性源）
     */
    protected static function diffSyncSpecs(Product $product, array $data, ProductSpecType $specType): array
    {
        $specModel = Utils::getSpecModel();

        // 目标态：specs + extra_specs 合并（主多规格时主规格在前）；
        // 重排为连续下标，规格组下标才能对回所属规格项
        $allSpecs = array_values(array_merge((array) ($data['specs'] ?? []), (array) ($data['extra_specs'] ?? [])));

        // 有效规格组（组内同名规格值只保留第一个），key 为所属规格项的下标
        $validGroups = SpecMatrix::groups($allSpecs);
        $mainGroupIndex = array_key_first($validGroups);

        $existingParents = $specModel::query()
            ->where('product_id', $product->id)
            ->where('parent_id', 0)
            ->get()
            ->keyBy('id');

        $existingChildren = $specModel::query()
            ->where('product_id', $product->id)
            ->where('parent_id', '>', 0)
            ->get()
            ->keyBy('id');

        $keptParentIds = [];
        $keptChildIds = [];
        // 本次保存已被占用的记录 id：同一条 state id 出现多次（如 repeater 克隆出的项）时，
        // 后出现的按新增处理，避免两条记录指向同一行
        $claimedParentIds = [];
        $claimedChildIds = [];

        $groups = [];
        $childById = [];
        $mainAttributes = [];

        // 使用独立计数器：specs state 的 key 为 repeater uuid（字符串），
        // 不能作为 order_column / 主规格判定依据
        foreach ($allSpecs as $specIndex => $specItem) {
            $name = $specType->lockedSpecName() ?? ($specItem['name'] ?? null);

            if (blank($name)) {
                continue;
            }

            $attributes = [
                'name' => $name,
                'order_column' => $specIndex,
            ];

            $specId = (int) ($specItem['id'] ?? 0);

            if ($specId > 0 && $existingParents->has($specId) && ! in_array($specId, $claimedParentIds, true)) {
                $spec = $existingParents[$specId];
                $spec->update($attributes);
                $claimedParentIds[] = $specId;
            } else {
                $spec = $specModel::create($attributes + [
                    'team_id' => $product->team_id,
                    'product_id' => $product->id,
                    'parent_id' => 0,
                ]);
            }

            $keptParentIds[] = $spec->id;

            foreach ($validGroups[$specIndex] ?? [] as $childOrder => $child) {
                $childAttributes = [
                    'name' => trim((string) $child['name']),
                    'image' => static::normalizeImage($child['image'] ?? null),
                    'order_column' => $childOrder,
                ];

                $childId = (int) ($child['id'] ?? 0);

                if ($childId > 0 && $existingChildren->has($childId) && ! in_array($childId, $claimedChildIds, true)) {
                    $childModel = $existingChildren[$childId];
                    $childModel->update($childAttributes);
                    $claimedChildIds[] = $childId;
                } else {
                    $childModel = $specModel::create($childAttributes + [
                        'team_id' => $product->team_id,
                        'product_id' => $product->id,
                        'parent_id' => $spec->id,
                    ]);
                }

                $keptChildIds[] = $childModel->id;
                $groups[$specIndex][$childModel->name] = $childModel;
                $childById[$childModel->id] = $childModel;

                // 主多规格：主规格（第一组）的规格值携带组合属性
                if ($specType->mainValuesCarryAttributes() && $specIndex === $mainGroupIndex) {
                    $mainAttributes[$childModel->id] = $child;
                }
            }
        }

        // 库中消失的记录删除（其关联的变体由 diffSyncVariants 按指纹失配删除）
        $existingChildren->keys()->diff($keptChildIds)->each(fn ($id) => $existingChildren[$id]->delete());
        $existingParents->keys()->diff($keptParentIds)->each(fn ($id) => $existingParents[$id]->delete());

        return [
            'groups' => array_values($groups),
            'childById' => $childById,
            'mainAttributes' => $mainAttributes,
        ];
    }

    /**
     * 变体 diff：以「规格值 id 集合」为指纹匹配（更新 / 新建 / 删除）。
     *
     * @param  array<string, mixed>  $data
     * @param  array{groups: array<int, array<string, Model>>, childById: array<int, Model>, mainAttributes: array<int, array<string, mixed>>}  $synced
     */
    protected static function diffSyncVariants(Product $product, array $data, ProductSpecType $specType, array $synced, ?string $baseCurrency = null): void
    {
        $variantModel = Utils::getVariantModel();

        if ($specType === ProductSpecType::Single) {
            // 单规格：唯一变体原地更新，不删除重建
            $flat = (array) ($data['variant'] ?? []);

            $attributes = [
                'product_spec_text' => null,
                'product_sn' => $flat['product_sn'] ?? null,
                'image' => null,
                'price' => static::moneyOf($flat['price'] ?? null, $baseCurrency),
                'stock' => (int) ($flat['stock'] ?? 0),
                'weight' => (float) ($flat['weight'] ?? 0),
            ];

            $variant = $product->variants()->first();

            if ($variant) {
                $variant->update($attributes);
            } else {
                $variant = $variantModel::create($attributes + [
                    'team_id' => $product->team_id,
                    'product_id' => $product->id,
                    'spec_type' => $specType,
                    'status' => VariantStatus::Up,
                ]);
            }

            // 单规格无规格关联，清掉历史 pivot（可能从其他类型切换而来）
            $variant->specs()->detach();

            // 从其他类型切换残留的多余变体：清理 pivot 后删除
            $product->variants()->whereKeyNot($variant->id)->get()
                ->each(function ($variant): void {
                    $variant->specs()->detach();
                    $variant->delete();
                });

            return;
        }

        $groups = $synced['groups'];
        $childById = $synced['childById'];
        $mainAttributes = $synced['mainAttributes'];
        $usesStockConvert = $specType->usesStockConvert();

        // 库中变体按「规格值 id 排序集合」建立指纹索引（product 预加载：变体价格经 product.currency 取币种）。
        // 指纹取自 pivot 行而非 specs 关联：规格树 diff 已先删掉失配的规格值，关联会读不到它们，
        // 而 pivot 仍保留着旧组合的规格值 id（匹配 / 专属价继承都要靠它）
        $existingVariants = $product->variants()->with('product')->get()->keyBy('id');
        $pivotSpecIds = DB::table('sn_product_spec_variants')
            ->whereIn('variant_id', $existingVariants->modelKeys())
            ->orderBy('spec_id')
            ->get()
            ->groupBy('variant_id')
            ->map(fn ($rows) => $rows->pluck('spec_id')->all());
        $fingerprints = $existingVariants->mapWithKeys(fn (Model $variant): array => [
            $variant->id => implode('|', $pivotSpecIds->get($variant->id, [])),
        ]);

        $handled = [];
        $created = [];
        $order = 0;

        foreach ((array) ($data['variants'] ?? []) as $item) {
            $names = array_values(array_filter(array_map('trim', (array) ($item['spec_names'] ?? []))));

            if (empty($names)) {
                continue;
            }

            // 组合的第 N 个规格值属于第 N 个有效规格组：优先按 state 携带的规格值 id 对回
            // 刚保存的记录（id 不随改名 / 重排变化），创建态无 id 时按「组 + 组内名称」对位
            $childIds = [];
            $stateIds = array_values((array) ($item['spec_ids'] ?? []));

            foreach ($names as $index => $name) {
                $stateId = (int) ($stateIds[$index] ?? 0);
                $childModel = ($stateId > 0 ? ($childById[$stateId] ?? null) : null)
                    ?? $groups[$index][$name]
                    ?? null;

                if ($childModel === null) {
                    continue 2; // 规格值已不存在，跳过无效组合
                }

                $childIds[] = $childModel->id;
            }

            $fingerprint = collect($childIds)->sort()->values()->implode('|');

            if (in_array($fingerprint, $handled, true)) {
                continue; // 重复组合，仅保留首个
            }

            // 主多规格：组合属性以主规格值的设置为准（组合首个规格值即主规格值）
            $source = ($mainAttributes[$childIds[0]] ?? null) ?? $item;

            $attributes = [
                // ImplodeCast：数组入库为「红,M」逗号串
                'product_spec_text' => $names,
                'product_sn' => $source['product_sn'] ?? null,
                'image' => static::normalizeImage($source['image'] ?? null),
                'price' => static::moneyOf($source['price'] ?? null, $baseCurrency),
                'stock' => (int) ($source['stock'] ?? 0),
                'weight' => (float) ($source['weight'] ?? 0),
                'stock_unit' => $usesStockConvert ? ($names[0] ?? null) : null,
                'stock_convert_num' => $usesStockConvert ? (int) ($item['stock_convert_num'] ?? 0) : 0,
                'order_column' => $order,
            ];

            $existingId = array_search($fingerprint, $fingerprints->all(), true);

            if ($existingId !== false) {
                $existingVariants[$existingId]->update($attributes);
            } else {
                $variant = $variantModel::create($attributes + [
                    'team_id' => $product->team_id,
                    'product_id' => $product->id,
                    'spec_type' => $specType,
                    'status' => VariantStatus::Up,
                ]);

                $variant->specs()->attach($childIds);
                $created[$fingerprint] = $variant;
            }

            $handled[] = $fingerprint;
            $order++;
        }

        // 库中失配的变体：清理 pivot 后删除（维度变化 / 规格值被删的组合）。
        // 新建的组合若延续了失配变体的全部规格值（如多单位切换），把它的专属价复制过去
        foreach ($existingVariants as $variant) {
            $fingerprint = $fingerprints[$variant->id];

            if (in_array($fingerprint, $handled, true)) {
                continue;
            }

            static::copyPricesToSuccessor($variant, $pivotSpecIds->get($variant->id, []), $created);

            $variant->specs()->detach();
            $variant->delete();
        }
    }

    /**
     * 把失配变体的专属价（sn_prices）复制给新建组合中包含其全部规格值的那一个（取交集最大的）。
     *
     * @param  array<int, int>  $specIds  失配变体的规格值 id（来自 pivot）
     * @param  array<string, Model>  $created  新建组合指纹 => 变体
     */
    protected static function copyPricesToSuccessor(Model $variant, array $specIds, array $created): void
    {
        if ($created === [] || $specIds === []) {
            return;
        }

        $successor = null;
        $best = 0;

        foreach ($created as $candidate) {
            $candidateIds = $candidate->specs()->pluck('spec_id')->all();
            $overlap = count(array_intersect($specIds, $candidateIds));

            if ($overlap > $best && array_diff($specIds, $candidateIds) === []) {
                $successor = $candidate;
                $best = $overlap;
            }
        }

        if ($successor === null) {
            return;
        }

        foreach ($variant->prices()->get() as $price) {
            $successor->prices()->create([
                'currency' => $price->currency,
                'field' => $price->field,
                'amount' => $price->amount,
            ]);
        }
    }

    /**
     * 将产品记录转换为表单 state（编辑回填用）。
     *
     * 所有项携带数据库 id（保存 diff 的匹配键）；排序以 order_column 为准。
     *
     * @return array<string, mixed>
     */
    public static function toFormState(Product $product): array
    {
        $specType = static::typeOf($product);
        $mainValuesCarryAttributes = $specType->mainValuesCarryAttributes();

        $state = [
            'specs' => [],
            'extra_specs' => [],
            'variants' => [],
            'variant' => [],
        ];

        $variants = $product->variants()->with(['specs', 'product'])->get();

        // 主多规格：构建 主规格值 id => 变体 映射，用于回填规格值上的属性
        $variantBySpecId = [];

        if ($mainValuesCarryAttributes) {
            foreach ($variants as $variant) {
                foreach ($variant->specs as $spec) {
                    $variantBySpecId[$spec->id] ??= $variant;
                }
            }
        }

        // 规格树 → specs repeater state
        // 主多规格：第一项（主规格）→ specs，其余 → extra_specs
        $parentSpecs = $product->parentSpecs()->get();

        foreach ($parentSpecs as $index => $spec) {
            $children = [];

            foreach ($spec->children as $child) {
                $childState = [
                    'id' => $child->id,
                    'name' => $child->name,
                    'image' => $child->image,
                ];

                // 主多规格：主规格的规格值回填变体属性
                if ($mainValuesCarryAttributes && $index === 0 && isset($variantBySpecId[$child->id])) {
                    $variant = $variantBySpecId[$child->id];

                    $childState['product_sn'] = $variant->product_sn;
                    $childState['price'] = static::toDecimal($variant->price);
                    $childState['stock'] = $variant->stock;
                    $childState['weight'] = $variant->weight;
                }

                $children[(string) Str::uuid()] = $childState;
            }

            $target = ($mainValuesCarryAttributes && $index > 0) ? 'extra_specs' : 'specs';

            $state[$target][(string) Str::uuid()] = [
                'id' => $spec->id,
                'name' => $spec->name,
                'children' => $children,
            ];
        }

        // 变体 → variants repeater state（规格值按规格组顺序排列，与表单重算的规格列顺序一致）
        $parentOrder = $parentSpecs->mapWithKeys(fn ($spec, int $index): array => [$spec->id => $index])->all();

        foreach ($variants as $variant) {
            $specs = $variant->specs->sortBy(fn ($spec): array => [$parentOrder[$spec->parent_id] ?? 0, $spec->order_column, $spec->id])->values();

            $item = [
                'id' => $variant->id,
                'spec_ids' => $specs->pluck('id')->values()->all(),
                'spec_names' => $specs->pluck('name')->values()->all(),
                // ImplodeCast 读出为数组，表单展示还原为「红,M」
                'product_spec_text' => implode(',', (array) $variant->product_spec_text),
                'image' => $variant->image,
                'product_sn' => $variant->product_sn,
                'price' => static::toDecimal($variant->price),
                'stock' => $variant->stock,
                'weight' => $variant->weight,
            ];

            if ($variant->spec_type === ProductSpecType::Unit) {
                $item['stock_convert_num'] = $variant->stock_convert_num;
            }

            $state['variants'][(string) Str::uuid()] = $item;
        }

        // 单规格：唯一变体的属性平铺到 variant.*
        if ($specType === ProductSpecType::Single) {
            $state['variant'] = static::variantToFlat($variants->first());
        }

        return $state;
    }

    /**
     * 剥离表单 state 中规格相关的键（写入 sn_products 主表前调用）。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function strip(array $data): array
    {
        foreach (static::FORM_STATE_KEYS as $key) {
            unset($data[$key]);
        }

        return $data;
    }

    /**
     * 变体记录 → 平铺的共享属性数组。
     *
     * @return array<string, mixed>
     */
    protected static function variantToFlat(?object $variant): array
    {
        if (! $variant) {
            return [];
        }

        return [
            'product_sn' => $variant->product_sn,
            'price' => static::toDecimal($variant->price),
            'stock' => $variant->stock,
            'weight' => $variant->weight,
        ];
    }

    /**
     * 产品记录上的规格类型（数据库值，枚举或其值）。
     */
    protected static function typeOf(Product $product): ProductSpecType
    {
        return SpecMatrix::resolveType($product->spec_type) ?? ProductSpecType::Single;
    }

    /**
     * 上传字段归一化：FileUpload 的空 state 为数组形态，写库前转为路径字符串或 null。
     */
    protected static function normalizeImage(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        return blank($value) ? null : (string) $value;
    }

    /**
     * 表单价格值 → Money（基准币种；空值兜底 0，避免命中 NOT NULL 约束）；已是 Money 的原样返回。
     */
    protected static function moneyOf(mixed $value, ?string $baseCurrency = null): Money
    {
        if ($value instanceof Money) {
            return $value;
        }

        return blank($value)
            ? sn_money()->fromMinor(0, $baseCurrency)
            : sn_money()->fromDecimal((string) $value, $baseCurrency);
    }

    /**
     * Money → 元字符串（表单回填用）。
     */
    protected static function toDecimal(mixed $value): ?string
    {
        return $value instanceof Money ? sn_money()->decimal($value) : null;
    }
}
