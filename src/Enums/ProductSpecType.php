<?php

namespace Wsmallnews\Product\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Wsmallnews\Product\Models\Spec;
use Wsmallnews\Support\Enums\Traits\EnumHelper;

enum ProductSpecType: string implements HasColor, HasIcon, HasLabel
{
    use EnumHelper;

    case Single = 'single';

    case Multiple = 'multiple';

    case MainMultiple = 'main_multiple';

    case Unit = 'unit';

    // ========================= 类型策略 =========================
    // 每种规格类型在表单与保存中的差异集中在这里回答，调用方只读策略、不做类型分支。

    /** 是否使用规格项编辑器（否则是平铺字段的单规格）。 */
    public function usesSpecEditor(): bool
    {
        return $this !== self::Single;
    }

    /** 锁定的规格名（多单位固定为「单位」），null 表示规格名可自由填写。 */
    public function lockedSpecName(): ?string
    {
        return $this === self::Unit ? Spec::UNIT_NAME : null;
    }

    /** 主规格项（specs）最多几组，null = 不限。 */
    public function maxMainSpecs(): ?int
    {
        return $this === self::Multiple ? null : 1;
    }

    /** 是否有附加规格项（只扩展组合，规格值不携带变体属性）。 */
    public function hasExtraSpecs(): bool
    {
        return $this === self::MainMultiple;
    }

    /** 主规格值是否携带变体属性（此时规格组合的属性列只读）。 */
    public function mainValuesCarryAttributes(): bool
    {
        return $this === self::MainMultiple;
    }

    /** 规格组合是否带库存换算比例列，并把规格值名写入 stock_unit。 */
    public function usesStockConvert(): bool
    {
        return $this === self::Unit;
    }

    public function getLabel(): string | Htmlable | null
    {
        return match ($this) {
            self::Single => '单规格',
            self::Multiple => '多规格',
            self::MainMultiple => '主多规格',
            self::Unit => '多单位',
        };
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Single => 'gray',
            self::Multiple => 'warning',
            self::MainMultiple => 'info',
            self::Unit => 'success',
        };
    }

    public function getIcon(): string | BackedEnum | Htmlable | null
    {
        return match ($this) {
            self::Single => Heroicon::Bars2,
            self::Multiple => Heroicon::Bars3,
            self::MainMultiple => Heroicon::Bars4,
            self::Unit => Heroicon::Bars3BottomLeft,
        };
    }
}
