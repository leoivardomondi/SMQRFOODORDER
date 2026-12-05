<?php

namespace App\Services;


use App\Enums\Ask;
use App\Enums\Status;
use Exception;
use App\Models\Item;
use Illuminate\Support\Str;
use App\Models\ItemVariation;
use App\Http\Requests\ItemRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\ChangeImageRequest;

class ItemService
{
    public $item;
    protected $itemFilter = [
        'name',
        'slug',
        'item_category_id',
        'branch_id',
        'price',
        'is_featured',
        'item_type',
        'tax_id',
        'status',
        'order',
        'description',
        'except'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return Item::with('media', 'category', 'tax', 'branch')->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else if ($key == "branch_id") {
                            $branchId = (int)$request;
                            if ($branchId > 0) {
                                $query->where(function ($q) use ($branchId) {
                                    $q->where('branch_id', 0)->orWhereNull('branch_id')->orWhere('branch_id', $branchId);
                                });
                            } else {
                                $query->where(function ($q) {
                                    $q->where('branch_id', 0)->orWhereNull('branch_id');
                                });
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
                    }
                }
            })->visibleToday()->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * Fetch the full menu (all matching items across all pages and weekdays),
     * eager-loading category, extras, options (variations + attributes), and addons,
     * grouped neatly by category order and item name for Excel export.
     *
     * @throws Exception
     */
    public function exportList(PaginateRequest $request)
    {
        try {
            $requests = $request->all();

            return Item::query()
                ->select('items.*')
                ->leftJoin('item_categories', 'items.item_category_id', '=', 'item_categories.id')
                ->with([
                    'category',
                    'branch',
                    'tax',
                    'extras',
                    'variations.itemAttribute',
                    'addons.addonItem',
                ])
                ->where(function ($query) use ($requests) {
                    foreach ($requests as $key => $value) {
                        if (!in_array($key, $this->itemFilter, true) || $value === null || $value === '') {
                            continue;
                        }

                        if ($key === 'except') {
                            $explodes = array_filter(explode('|', (string) $value));
                            foreach ($explodes as $explode) {
                                $query->where('items.id', '!=', $explode);
                            }
                        } elseif ($key === 'branch_id') {
                            $branchId = (int) $value;
                            if ($branchId > 0) {
                                $query->where(function ($q) use ($branchId) {
                                    $q->where('items.branch_id', 0)
                                        ->orWhereNull('items.branch_id')
                                        ->orWhere('items.branch_id', $branchId);
                                });
                            } else {
                                $query->where(function ($q) {
                                    $q->where('items.branch_id', 0)->orWhereNull('items.branch_id');
                                });
                            }
                        } elseif ($key === 'item_category_id' || $key === 'status' || $key === 'tax_id' || $key === 'item_type' || $key === 'is_featured') {
                            $query->where('items.' . $key, $value);
                        } else {
                            $query->where('items.' . $key, 'like', '%' . $value . '%');
                        }
                    }
                })
                ->orderByRaw('COALESCE(item_categories.sort, 999999) ASC')
                ->orderBy('item_categories.name', 'asc')
                ->orderBy('items.name', 'asc')
                ->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function simpleList(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return Item::with('media', 'category', 'offer', 'branch')->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else if ($key == "branch_id") {
                            $branchId = (int)$request;
                            if ($branchId > 0) {
                                $query->where(function ($q) use ($branchId) {
                                    $q->where('branch_id', 0)->orWhereNull('branch_id')->orWhere('branch_id', $branchId);
                                });
                            } else {
                                $query->where(function ($q) {
                                    $q->where('branch_id', 0)->orWhereNull('branch_id');
                                });
                            }
                        } else {
                            if ($key == "item_category_id") {
                                $query->where($key, $request);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(ItemRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $this->item = Item::create($request->validated() + ['slug' => Str::slug($request->name)]);
                if ($request->image) {
                    $this->item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $this->item->variations()->createMany(json_decode($request->variations, true));
                }
            });
            return $this->item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ItemRequest $request, Item $item): Item
    {
        try {
            DB::transaction(function () use ($request, $item) {
                $item->update($request->validated() + ['slug' => Str::slug($request->name)]);
                if ($request->image) {
                    $item->addMedia($request->image)->toMediaCollection('item');
                }
                if ($request->variations) {
                    $variationIdsArray    = [];
                    $variationDeleteArray = [];
                    $oldVariations        = $item->variations->pluck('id')->toArray();
                    foreach (json_decode($request->variations, true) as $variation) {
                        if (isset($variation['id'])) {
                            $variationIdsArray[] = $variation['id'];
                            $itemVariation       = ItemVariation::find($variation['id']);
                            $itemVariation->update($variation);
                        } else {
                            $item->variations()->create($variation);
                        }
                    }
                    foreach ($oldVariations as $oldVariation) {
                        if (!in_array($oldVariation, $variationIdsArray)) {
                            $variationDeleteArray[] = $oldVariation;
                        }
                    }
                    if (count($variationDeleteArray)) {
                        ItemVariation::whereIn('id', $variationDeleteArray)->delete();
                    }
                }
            });
            return Item::find($item->id);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Item $item)
    {
        try {
            DB::transaction(function () use ($item) {
                $item->variations()->delete();
                $item->extras()->delete();
                $item->addons()->delete();
                $item->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Item $item): Item
    {
        return $item;
    }

    /**
     * @throws Exception
     */
    public function changeImage(ChangeImageRequest $request, Item $item): Item
    {
        try {
            if ($request->image) {
                $item->clearMediaCollection('item');
                $item->addMedia($request->image)->toMediaCollection('item');
            }
            return $item;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function featuredItems()
    {
        try {
            $branchId = (int) (request('branch_id') ?: request()->header('x-branch-id') ?: 0);
            $query = Item::with('media','category','offer')->where(['is_featured' => Ask::YES, 'status' => Status::ACTIVE]);
            if ($branchId > 0) {
                $query->where(function ($q) use ($branchId) {
                    $q->where('branch_id', 0)->orWhereNull('branch_id')->orWhere('branch_id', $branchId);
                });
            } else {
                $query->where(function ($q) {
                    $q->where('branch_id', 0)->orWhereNull('branch_id');
                });
            }
            return $query->visibleToday()->inRandomOrder()->limit(8)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function mostPopularItems()
    {
        try {
            $branchId = (int) (request('branch_id') ?: request()->header('x-branch-id') ?: 0);
            $query = Item::with('media', 'category','offer')->withCount('orders')->where(['status' => Status::ACTIVE]);
            if ($branchId > 0) {
                $query->where(function ($q) use ($branchId) {
                    $q->where('branch_id', 0)->orWhereNull('branch_id')->orWhere('branch_id', $branchId);
                });
            } else {
                $query->where(function ($q) {
                    $q->where('branch_id', 0)->orWhereNull('branch_id');
                });
            }
            return $query->visibleToday()->orderBy('orders_count', 'desc')->limit(6)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function itemReport(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            return Item::with('category')->withCount('orders')->where(function ($query) use ($requests) {
                if (isset($requests['from_date'])  && isset($requests['to_date'])) {
                    $first_date = date('Y-m-d', strtotime($requests['from_date']));
                    $last_date  = date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('created_at', '>=', $first_date)->whereDate(
                        'created_at',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->itemFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }
                }
            })->orderBy('orders_count', 'desc')->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function itemDetails(Item $item)
    {
        return $item->load('media', 'category', 'tax', 'offer', 'addons', 'variations', 'extras');
    }
}
