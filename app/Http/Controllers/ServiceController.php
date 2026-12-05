<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = Service::query()
            ->with('category')
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($builder) => $builder
                ->where('name', 'like', '%'.$request->string('q').'%')
                ->orWhere('code', 'like', '%'.$request->string('q').'%')))
            ->orderBy('name')->paginate(20)->withQueryString();
        $categories = ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('services.index', compact('services', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('services.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Service::create($this->validated($request));

        return redirect()->route('services.index')->with('success', 'Layanan dibuat.');
    }

    /**
     * Display the specified resource.
     */
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Service $service)
    {
        $categories = ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('services.edit', compact('service', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request, $service));

        return redirect()->route('services.index')->with('success', 'Layanan diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return back()->with('success', 'Layanan dihapus beserta harga cabangnya.');
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('services', 'code')->ignore($service?->id)],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', Rule::in(Service::UNITS)],
            'base_price' => ['required', 'integer', 'min:0'],
            'minimum_quantity' => ['required', 'numeric', 'min:0'],
            'quantity_step' => ['required', 'numeric', 'gt:0'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
