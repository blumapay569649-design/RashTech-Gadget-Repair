<?php

namespace App\Http\Controllers;

use App\Models\RepairItem;
use App\Models\RepairService;
use App\Models\ServicePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Owner only. Price and warranty per gadget model for each repair service. */
class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $sort = in_array($request->input('sort'), ['az', 'za', 'new', 'old'], true) ? $request->input('sort') : 'az';

        // Services catalog (table, 5 rows per page)
        $serviceQuery = RepairService::withCount('prices');
        if ($s = trim((string) $request->input('sq'))) {
            $serviceQuery->whereLike('service_name', "%{$s}%");
        }
        match ($sort) {
            'za' => $serviceQuery->orderByDesc('service_name'),
            'new' => $serviceQuery->orderByDesc('created_at')->orderBy('service_name'),
            'old' => $serviceQuery->orderBy('created_at')->orderBy('service_name'),
            default => $serviceQuery->orderBy('service_name'),
        };
        $serviceList = $serviceQuery->paginate(5, ['*'], 'spage')->withQueryString();

        // Model prices (table, 5 rows per page)
        $q = ServicePrice::with('service')->join('repair_services', 'repair_services.id', '=', 'service_prices.repair_service_id')
            ->select('service_prices.*');
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->whereLike('brand', "%{$s}%")->orWhereLike('model', "%{$s}%")->orWhereLike('repair_services.service_name', "%{$s}%"));
        }
        if ($request->filled('svc')) {
            $q->where('repair_service_id', $request->integer('svc'));
        }
        match ($sort) {
            'za' => $q->orderByDesc('repair_services.service_name')->orderByDesc('brand')->orderByDesc('model'),
            'new' => $q->orderByDesc('service_prices.created_at')->orderBy('brand'),
            'old' => $q->orderBy('service_prices.created_at')->orderBy('brand'),
            default => $q->orderBy('repair_services.service_name')->orderBy('brand')->orderBy('model'),
        };
        $prices = $q->paginate(5, ['*'], 'ppage')->withQueryString();

        $editing = $request->filled('edit') ? ServicePrice::with('service')->find($request->integer('edit')) : null;
        if ($editing && ! $editing->service?->is_active) {
            $editing = null; // Inactive services cannot get price edits.
        }

        return view('services.index', [
            'prices' => $prices,
            'total' => ServicePrice::count(),
            'services' => RepairService::where('is_active', true)->where('is_builtin', false)->orderBy('service_name')->get(),
            'serviceList' => $serviceList,
            'totalServices' => RepairService::count(),
            'sort' => $sort,
            'renaming' => $request->filled('rename') ? RepairService::find($request->integer('rename')) : null,
            'editing' => $editing,
        ]);
    }

    /** Owner renames a service. Past repairs and prices show the new name. */
    public function updateService(Request $request, RepairService $service): RedirectResponse
    {
        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:80', function ($attr, $value, $fail) use ($service) {
                if (RepairService::where('id', '!=', $service->id)->whereRaw('LOWER(service_name) = ?', [mb_strtolower(trim($value))])->exists()) {
                    $fail('This service already exists.');
                }
            }],
        ], ['service_name.required' => 'Enter a service name.']);

        $service->update(['service_name' => trim($data['service_name'])]);

        return redirect()->route('services.index')->with('ok', 'Service renamed to "'.$service->service_name.'".');
    }

    /** Owner deletes a service only when no repair uses it. Its model prices are deleted with it. */
    public function destroyService(RepairService $service): RedirectResponse
    {
        if (RepairItem::where('repair_service_id', $service->id)->exists()) {
            return back()->withErrors(['service' => 'This service is used by existing repairs and cannot be deleted.']);
        }

        $name = $service->service_name;
        $service->delete();

        return redirect()->route('services.index')->with('ok', 'Service "'.$name.'" and its model prices were deleted.');
    }

    /** Owner adds a new repair service by name only. It shows in the price form and the repair form at once. */
    public function storeService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:80', function ($attr, $value, $fail) {
                if (RepairService::whereRaw('LOWER(service_name) = ?', [mb_strtolower(trim($value))])->exists()) {
                    $fail('This service already exists.');
                }
            }],
        ], ['service_name.required' => 'Enter a name for the new service.']);

        $service = RepairService::create([
            'service_name' => trim($data['service_name']),
            'base_price' => 0,
            'warranty_days' => 0,
            'is_active' => true,
        ]);

        return redirect()->to(route('services.index').'#prices')->with('ok', 'Service "'.$service->service_name.'" added. Set its model prices below.');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $price = ServicePrice::create($data);
        $this->fillUnpriced($price);

        return redirect()->route('services.index')->with('ok', 'Price added for '.$price->brand.' '.$price->model.'.');
    }

    public function update(Request $request, ServicePrice $price)
    {
        $price->update($this->validated($request, $price));
        $this->fillUnpriced($price);

        return redirect()->route('services.index')->with('ok', 'Price updated.');
    }

    public function destroy(ServicePrice $price)
    {
        $price->delete();

        return back()->with('ok', 'Price deleted.');
    }

    /** Repairs that employees saved before this model had a price get it now (only unpaid ones). */
    private function fillUnpriced(ServicePrice $price): void
    {
        DB::transaction(function () use ($price) {
            $items = RepairItem::with(['repair', 'gadget'])->where('repair_service_id', $price->repair_service_id)->where('service_fee', '<=', 0)
                ->whereHas('repair', fn ($r) => $r->where('payment_status', 'unpaid'))->get()
                ->filter(fn ($i) => strcasecmp($i->gadget->brand, $price->brand) === 0 && strcasecmp($i->gadget->model, $price->model) === 0);
            foreach ($items as $item) {
                $item->update(['service_fee' => $price->price, 'warranty_days' => (int) $price->warranty_days]);
                $item->repair->recalculate();
            }
        });
    }

    private function validated(Request $request, ?ServicePrice $price = null): array
    {
        $request->merge(['price' => preg_replace('/[^0-9.]/', '', (string) $request->input('price'))]);
        $data = $request->validate([
            'repair_service_id' => ['required', Rule::exists('repair_services', 'id')->where('is_active', true)],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80', Rule::unique('service_prices')->where('repair_service_id', $request->input('repair_service_id'))->where('brand', $request->input('brand'))->ignore($price?->id)],
            'price' => ['required', 'numeric', 'min:1'],
            'warranty' => ['required', Rule::in(array_keys(RepairService::WARRANTIES))],
        ], ['model.unique' => 'This model already has a price for this service.', 'repair_service_id.exists' => 'Choose a shown service. Hidden services cannot get prices.', '*' => 'Choose a service, enter the brand and model, a price above ₱0 and a warranty.']);

        return ['repair_service_id' => $data['repair_service_id'], 'brand' => trim($data['brand']), 'model' => trim($data['model']), 'price' => $data['price'], 'warranty_days' => RepairService::WARRANTIES[$data['warranty']]];
    }
}
