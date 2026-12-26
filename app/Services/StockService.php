<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductColor;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock levels for the Stock page, the dashboard alerts and the Products list: every size, plus every color that has its own stock.
 * A color left blank sells from the sizes, so it never gets a row of its own: the size row names it, and its units count once.
 */
class StockService
{
    public function threshold(): int
    {
        return (int) config('storefront.low_stock_threshold');
    }

    /** Stock page: sizes and colors in one list, lowest first. $filter is all, low or out. */
    public function paginate(string $filter, string $q): LengthAwarePaginator
    {
        $sizes = ProductVariant::query();
        $colors = $this->colorsWithOwnStock();

        if ($filter !== 'all') {
            $this->sellingSizes($sizes);
            $range = $filter === 'out' ? [0, 0] : [1, $this->threshold()];
            $sizes->whereBetween('stock', $range);
            $colors->whereBetween('stock_qty', $range);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $sizes->where(fn ($w) => $w->where('sku', 'like', $like)
                ->orWhereHas('product', fn ($p) => $p->where('title', 'like', $like))
                ->orWhereHas('product.colors', fn ($c) => $c->whereNull('stock_qty')->where('name', 'like', $like)));
            $colors->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhereHas('product', fn ($p) => $p->where(fn ($x) => $x->where('title', 'like', $like)->orWhere('sku', 'like', $like))));
        }

        $page = $this->merge($sizes, $colors)->paginate(config('admin.per_page'))->withQueryString();

        return $page->setCollection($this->rows($page->getCollection()));
    }

    /**
     * Dashboard: sizes and colors shoppers can see that are low or sold out.
     *
     * @return array{count:int, rows:Collection}
     */
    public function alerts(int $limit): array
    {
        $sizes = $this->sellingSizes(ProductVariant::query())->where('is_active', true)->where('stock', '<=', $this->threshold())
            ->whereHas('product', fn ($p) => $p->where('is_active', true));
        $colors = $this->colorsWithOwnStock()->where('stock_qty', '<=', $this->threshold())
            ->whereHas('product', fn ($p) => $p->where('is_active', true)->whereHas('variants', fn ($v) => $v->where('is_active', true)));

        $merged = $this->merge($sizes, $colors);

        return ['count' => (clone $merged)->count(), 'rows' => $this->rows($merged->limit($limit)->get())];
    }

    /** Products list: adds the sums that setTotal() needs. */
    public function withSums(Builder $products): Builder
    {
        return $products->withSum('variants as stock_total', 'stock')
            ->withSum(['variants as active_stock' => fn ($v) => $v->where('is_active', true)], 'stock')
            ->withSum('colors as color_stock', 'stock_qty')
            ->withCount(['colors as shared_colors_count' => fn ($c) => $c->whereNull('stock_qty')]);
    }

    /** Colors with their own stock count for themselves; size stock is added only while another color still sells from it. */
    public function setTotal(Product $product): void
    {
        if ($product->color_stock === null) {
            return;   // no color has its own stock: the size total stands
        }

        $colors = (int) $product->color_stock;
        $sizes = $product->shared_colors_count > 0 ? (int) $product->active_stock : null;

        $product->stock_total = $colors + (int) $sizes;
        $product->stock_hint = $sizes === null ? "by\u{A0}color" : "sizes\u{A0}{$sizes}, colors\u{A0}{$colors}";
    }

    /** Locked writes, so a quick edit cannot interleave with a concurrent checkout decrement. */
    public function setSize(ProductVariant $variant, int $stock): void
    {
        DB::transaction(function () use ($variant, $stock) {
            ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail()->update(['stock' => $stock]);
        });
    }

    /** False when the color has meanwhile been switched to the sizes' stock: a number here would silently switch it back. */
    public function setColor(ProductColor $color, int $stock): bool
    {
        return DB::transaction(function () use ($color, $stock) {
            $locked = ProductColor::query()->whereKey($color->id)->lockForUpdate()->firstOrFail();

            return $locked->has_own_stock && $locked->update(['stock_qty' => $stock]);
        });
    }

    private function colorsWithOwnStock(): Builder
    {
        return ProductColor::query()->whereNotNull('stock_qty');
    }

    /** Leaves out sizes nothing is sold from, i.e. every color of the product has its own stock. */
    private function sellingSizes(Builder $sizes): Builder
    {
        return $sizes->whereHas('product', fn ($p) => $p->where(fn ($w) => $w->whereDoesntHave('colors')
            ->orWhereHas('colors', fn ($c) => $c->whereNull('stock_qty'))));
    }

    /** One sorted list of keys: {id, stock, is_color}. */
    private function merge(Builder $sizes, Builder $colors): QueryBuilder
    {
        return $sizes->select('id', 'stock')->selectRaw('0 as is_color')->toBase()
            ->unionAll($colors->select('id', 'stock_qty as stock')->selectRaw('1 as is_color')->toBase())
            ->orderBy('stock')->orderBy('is_color')->orderBy('id');
    }

    /** Loads the listed sizes and colors and gives both the same shape for the views. */
    private function rows(Collection $keys): Collection
    {
        [$colorKeys, $sizeKeys] = $keys->partition(fn ($key) => (bool) $key->is_color);

        $sizes = ProductVariant::query()->with(['product:id,title,sku,is_active', 'product.colors:id,product_id,name,stock_qty'])
            ->findMany($sizeKeys->pluck('id'))->keyBy('id');
        $colors = ProductColor::query()->with('product:id,title,sku,is_active')
            ->findMany($colorKeys->pluck('id'))->keyBy('id');

        return $keys->map(fn ($key) => $key->is_color ? $this->colorRow($colors->get($key->id)) : $this->sizeRow($sizes->get($key->id)))
            ->filter()->values();
    }

    private function sizeRow(?ProductVariant $variant): ?object
    {
        if (! $variant) {
            return null;
        }

        $colors = $variant->product->colors;
        $shared = $colors->reject->has_own_stock->pluck('name');
        $more = $shared->count() - 3;

        return (object) [
            'title' => $variant->product->title,
            'is_visible' => $variant->product->is_active,
            'hex' => null,
            'label' => ucfirst($variant->stitch_type).' · '.$variant->size,
            'is_off' => ! $variant->is_active,
            'note' => match (true) {
                $colors->isEmpty() => null,
                $shared->isEmpty() => 'Not used: every color has its own stock',
                default => 'Shared by '.$shared->take(3)->implode(', ').($more > 0 ? " +{$more} more" : ''),
            },
            'sku' => $variant->sku,
            'field_label' => "Stock for {$variant->sku}",
            'stock' => $variant->stock,
            'in_use' => $colors->isEmpty() || $shared->isNotEmpty(),
            'url' => route('admin.stock.update', $variant),
            'bag' => 'stock-'.$variant->id,
        ];
    }

    private function colorRow(?ProductColor $color): ?object
    {
        return $color ? (object) [
            'title' => $color->product->title,
            'is_visible' => $color->product->is_active,
            'hex' => $color->hex_code,
            'label' => $color->name,
            'is_off' => false,
            'note' => 'Color · all sizes',
            'sku' => $color->product->sku,
            'field_label' => "Stock for {$color->product->title} in {$color->name}",
            'stock' => $color->stock_qty,
            'in_use' => true,
            'url' => route('admin.stock.colors.update', $color),
            'bag' => 'stock-color-'.$color->id,
        ] : null;
    }
}
