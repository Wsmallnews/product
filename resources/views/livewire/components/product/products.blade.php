@php
    use Filament\Support\Icons\Heroicon;
    use function Filament\Support\generate_href_html;
@endphp

{{-- 产品卡片网格：行式列表型的分页容器（class 透传 @container，网格列数按容器宽度自适应） --}}
<x-sn-support::paginators.container :page-type="$pageType" :page-info="$pageInfo" :paginator-link="$paginatorLink" :page-name="$pageName" class="@container">
    @php
        $url = fn ($product) => $this->getDetailUrl($product);
    @endphp

    @if ($products->isEmpty())
        <x-sn-support::empty :contained="$contained" :icon="Heroicon::OutlinedShoppingBag" heading="{{ __('sn-product::product.components.products_empty_heading') }}" description="{{ __('sn-product::product.components.products_empty_description') }}" />
    @else
        {{-- 网格卡片型容器模式（规范参考）：子项商品卡自带卡片外观，容器按 $contained 条件穿卡片皮 + 内边距 --}}
        <div @class([
            'w-full grid grid-cols-1 @2xl:grid-cols-2 @3xl:grid-cols-3 @5xl:grid-cols-4 @6xl:grid-cols-5 @7xl:grid-cols-6 sn-gap',
            'sn-container sn-padded' => $contained,
        ])>
            @foreach ($products as $product)
                @php
                    $detailUrl = $url($product);
                @endphp
                <div class="sn-container group flex flex-col rounded-md overflow-hidden sn-hover">
                    @if ($detailUrl)
                        <a {{ generate_href_html($detailUrl) }} class="w-full flex flex-col grow">
                    @else
                        <div class="w-full flex flex-col grow">
                    @endif

                    <div class="w-full relative pb-[100%] sn-media-bg">
                        @if ($product->mainImageUrl())
                            <img src="{{ $product->mainImageUrl() }}" class="size-full object-cover absolute sn-motion-scale" alt="{{ $product->title }}" loading="lazy" />
                        @else
                            <div class="sn-image-placeholder absolute inset-0">
                                <x-filament::icon :icon="Heroicon::OutlinedPhoto" class="w-10 h-10" aria-hidden="true" />
                            </div>
                        @endif
                    </div>

                    <div class="w-full flex flex-col grow p-2.5 gap-1">
                        <div class="sn-h4-text line-clamp-2">
                            {{ $product->title }}
                        </div>

                        @if (filled($product->subtitle))
                            <div class="sn-descript-text line-clamp-1">
                                {{ $product->subtitle }}
                            </div>
                        @endif

                        <div class="mt-auto pt-1.5">
                            <x-sn-support::amount :amount="$displayPrices[$product->id] ?? null" amount-size="text-xl" />
                        </div>
                    </div>

                    @if ($detailUrl)
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-sn-support::paginators.container>
