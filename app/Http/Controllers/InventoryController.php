<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAllocation;
use App\Models\AssetMaintenance;
use App\Models\Employee;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\StockAdjustment;
use App\Models\StockIssue;
use App\Models\Student;
use App\Models\Vendor;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class InventoryController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $items = InventoryItem::query()->with('category')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('search'), fn ($q, $v) => $q->where(function ($s) use ($v) {
                $s->where('name', 'like', "%{$v}%")->orWhere('sku', 'like', "%{$v}%");
            }))
            ->when($request->input('low_stock'), fn ($q) => $q->whereColumn('stock_qty', '<=', 'reorder_level'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('inventory.index', ['items' => $items, 'school' => $school,
            'categories' => $school ? InventoryCategory::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'lowStock' => $school ? InventoryService::lowStock($school->id) : collect()]);
    }

    public function itemStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'sku' => 'required|string|max:100',
            'inventory_category_id' => 'nullable|exists:inventory_categories,id', 'unit' => 'nullable|string|max:20',
            'stock_qty' => 'required|numeric|min:0', 'reorder_level' => 'required|numeric|min:0',
            'unit_price_paise' => 'nullable|integer|min:0', 'location' => 'nullable|string|max:255']);
        $v['school_id'] = $school->id;
        $v['unit'] = $v['unit'] ?? 'pcs';
        $v['unit_price_paise'] = $v['unit_price_paise'] ?? 0;
        InventoryItem::create($v);

        return back()->with('success', 'Inventory item added.');
    }

    public function categoryStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:50']);
        $v['school_id'] = $school->id;
        InventoryCategory::create($v);

        return back()->with('success', 'Inventory category added.');
    }

    public function itemShow(InventoryItem $item)
    {
        $this->ensureSchoolScope($item);

        return view('inventory.item-show', ['item' => $item->load(['category']),
            'adjustments' => StockAdjustment::where('inventory_item_id', $item->id)->latest()->limit(15)->get(),
            'issues' => StockIssue::where('inventory_item_id', $item->id)->latest()->limit(15)->get()]);
    }

    public function adjust(Request $request, InventoryItem $item)
    {
        $this->ensureSchoolScope($item);
        $v = $request->validate(['type' => 'required|in:increase,decrease', 'quantity' => 'required|numeric|min:0.01', 'reason' => 'required|string|max:500']);
        try {
            InventoryService::adjust($item, $v['type'], (float) $v['quantity'], $v['reason'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Stock adjusted.');
    }

    public function issueStore(Request $request, InventoryItem $item)
    {
        $this->ensureSchoolScope($item);
        $v = $request->validate(['issued_to_type' => 'required|in:student,employee,department', 'issued_to_id' => 'nullable|string',
            'issued_to_name' => 'nullable|string|max:255', 'quantity' => 'required|numeric|min:0.01']);
        try {
            InventoryService::issue($item, $v['issued_to_type'], $v['issued_to_id'] ?? null, $v['issued_to_name'] ?? null, (float) $v['quantity']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Stock issued.');
    }

    public function issueReturn(Request $request, StockIssue $issue)
    {
        $this->ensureSchoolScope($issue->item);
        try {
            InventoryService::returnIssue($issue);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Issued stock returned.');
    }

    // --- Vendors ---
    public function vendors(Request $request)
    {
        $school = $this->school($request);
        $vendors = Vendor::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('inventory.vendors', ['vendors' => $vendors, 'school' => $school]);
    }

    public function vendorStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'contact_person' => 'nullable|string',
            'phone' => 'nullable|string|max:20', 'email' => 'nullable|email', 'address' => 'nullable|string', 'gstin' => 'nullable|string|max:20']);
        $v['school_id'] = $school->id;
        Vendor::create($v);

        return back()->with('success', 'Vendor added.');
    }

    // --- Purchase requests / orders ---
    public function purchaseRequests(Request $request)
    {
        $school = $this->school($request);
        $requests = PurchaseRequest::query()->with('item')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('inventory.purchase-requests', ['requests' => $requests, 'school' => $school,
            'items' => $school ? InventoryItem::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function purchaseRequestStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['inventory_item_id' => 'required|exists:inventory_items,id', 'quantity' => 'required|numeric|min:0.01', 'reason' => 'nullable|string']);
        PurchaseRequest::create(array_merge($v, ['school_id' => $school->id, 'requested_by' => $request->user()->id]));

        return back()->with('success', 'Purchase request raised.');
    }

    public function purchaseRequestReview(Request $request, PurchaseRequest $pr)
    {
        $this->ensureSchoolScope($pr);
        $v = $request->validate(['status' => 'required|in:approved,rejected']);
        $pr->update(['status' => $v['status'], 'reviewed_by' => $request->user()->id]);

        return back()->with('success', 'Purchase request '.$v['status'].'.');
    }

    public function purchaseOrders(Request $request)
    {
        $school = $this->school($request);
        $orders = PurchaseOrder::query()->with(['vendor', 'items.item'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('order_date')->paginate(15)->withQueryString();

        return view('inventory.purchase-orders', ['orders' => $orders, 'school' => $school,
            'vendors' => $school ? Vendor::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'items' => $school ? InventoryItem::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function purchaseOrderStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['vendor_id' => 'required|exists:vendors,id', 'order_date' => 'required|date',
            'expected_date' => 'nullable|date', 'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price_paise' => 'required|integer|min:0']);
        $count = PurchaseOrder::where('school_id', $school->id)->count() + 1;
        $total = 0;
        foreach ($v['items'] as $line) {
            $total += (int) $line['quantity'] * (int) $line['unit_price_paise'];
        }
        $order = PurchaseOrder::create(['school_id' => $school->id, 'vendor_id' => $v['vendor_id'],
            'po_number' => 'PO-'.now()->format('Y').'-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT),
            'order_date' => $v['order_date'], 'expected_date' => $v['expected_date'] ?? null, 'status' => 'draft', 'total_paise' => $total]);
        foreach ($v['items'] as $line) {
            $order->items()->create($line);
        }

        return back()->with('success', 'Purchase order '.$order->po_number.' created.');
    }

    public function purchaseOrderReceive(Request $request, PurchaseOrder $order)
    {
        $this->ensureSchoolScope($order);
        try {
            InventoryService::receivePurchaseOrder($order, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Goods received and stock updated.');
    }

    public function purchaseOrderStatus(Request $request, PurchaseOrder $order)
    {
        $this->ensureSchoolScope($order);
        $v = $request->validate(['status' => 'required|in:sent,cancelled']);
        $order->update($v);

        return back()->with('success', 'Purchase order '.$v['status'].'.');
    }

    // --- Assets ---
    public function assets(Request $request)
    {
        $school = $this->school($request);
        $assets = Asset::query()->with('allocations')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderBy('asset_tag')->paginate(15)->withQueryString();

        return view('inventory.assets', ['assets' => $assets, 'school' => $school,
            'items' => $school ? InventoryItem::where('school_id', $school->id)->orderBy('name')->get() : collect()]);
    }

    public function assetStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['asset_tag' => 'required|string|max:100', 'name' => 'required|string|max:255',
            'inventory_item_id' => 'nullable|exists:inventory_items,id', 'category' => 'nullable|string',
            'purchase_date' => 'nullable|date', 'cost_paise' => 'required|integer|min:0', 'location' => 'nullable|string']);
        $v['school_id'] = $school->id;
        Asset::create($v);

        return back()->with('success', 'Asset registered.');
    }

    public function assetAllocate(Request $request, Asset $asset)
    {
        $this->ensureSchoolScope($asset);
        $v = $request->validate(['allocated_to_type' => 'required|in:student,employee,department,classroom',
            'allocated_to_id' => 'nullable|string', 'allocated_to_name' => 'nullable|string|max:255']);
        try {
            InventoryService::allocateAsset($asset, $v['allocated_to_type'], $v['allocated_to_id'] ?? null, $v['allocated_to_name'] ?? null, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Asset allocated.');
    }

    public function assetReturn(Request $request, AssetAllocation $allocation)
    {
        $this->ensureSchoolScope($allocation->asset);
        InventoryService::returnAsset($allocation);

        return back()->with('success', 'Asset returned to the register.');
    }

    public function assetMaintenanceStore(Request $request, Asset $asset)
    {
        $this->ensureSchoolScope($asset);
        $v = $request->validate(['type' => 'required|string|max:255', 'description' => 'nullable|string',
            'cost_paise' => 'required|integer|min:0', 'maintenance_date' => 'required|date', 'next_date' => 'nullable|date']);
        $asset->maintenance()->create($v);

        return back()->with('success', 'Asset maintenance recorded.');
    }
}
