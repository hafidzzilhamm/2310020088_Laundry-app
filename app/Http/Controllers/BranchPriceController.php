<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BranchPriceController extends Controller
{
    public function __construct(private BranchContext $branchContext) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $branches = $this->availableBranches();
        $branchId = $request->filled('branch_id') ? $request->integer('branch_id') : $this->branchContext->id();
        abort_if($branchId === null, 404);
        $this->authorizeBranch($branchId);
        $branch = Branch::query()->findOrFail($branchId);
        $prices = BranchServicePrice::query()->with('service.category')->where('branch_id', $branchId)
            ->orderBy('service_id')->orderByDesc('effective_from')->paginate(20)->withQueryString();

        return view('branch-prices.index', compact('branches', 'branch', 'branchId', 'prices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $branches = $this->availableBranches();
        $branchId = $request->integer('branch_id') ?: $this->branchContext->id();
        if ($branchId !== null) {
            $this->authorizeBranch($branchId);
        }
        $services = Service::query()->where('is_active', true)->orderBy('name')->get();

        return view('branch-prices.create', compact('branches', 'services', 'branchId'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['effective_until'] ??= null;
        $this->authorizeBranch($data['branch_id']);
        $this->ensureNoOverlap($data);
        BranchServicePrice::create($data);

        return redirect()->route('branch-prices.index', ['branch_id' => $data['branch_id']])->with('success', 'Harga cabang dibuat.');
    }

    /**
     * Display the specified resource.
     */
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BranchServicePrice $branchPrice)
    {
        $this->authorizeBranch($branchPrice->branch_id);
        $branches = $this->availableBranches();
        $services = Service::query()->orderBy('name')->get();

        return view('branch-prices.edit', compact('branchPrice', 'branches', 'services'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BranchServicePrice $branchPrice)
    {
        $this->authorizeBranch($branchPrice->branch_id);
        $data = $this->validated($request);
        $data['effective_until'] ??= null;
        $this->authorizeBranch($data['branch_id']);
        $this->ensureNoOverlap($data, $branchPrice->id);
        $branchPrice->update($data);

        return redirect()->route('branch-prices.index', ['branch_id' => $data['branch_id']])->with('success', 'Harga cabang diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BranchServicePrice $branchPrice)
    {
        $this->authorizeBranch($branchPrice->branch_id);
        $branchId = $branchPrice->branch_id;
        $branchPrice->delete();

        return redirect()->route('branch-prices.index', ['branch_id' => $branchId])->with('success', 'Harga cabang dihapus.');
    }

    private function availableBranches()
    {
        $user = auth()->user();

        return $user->isOwner()
            ? Branch::query()->where('is_active', true)->orderBy('name')->get()
            : $user->branches()->where('is_active', true)->orderBy('name')->get();
    }

    private function authorizeBranch(int $branchId): void
    {
        abort_unless($this->branchContext->userCanAccess($branchId), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'price' => ['required', 'integer', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);
    }

    private function ensureNoOverlap(array $data, ?int $ignoreId = null): void
    {
        $query = BranchServicePrice::query()
            ->where('branch_id', $data['branch_id'])
            ->where('service_id', $data['service_id'])
            ->when($ignoreId !== null, fn ($builder) => $builder->whereKeyNot($ignoreId));

        if ($data['effective_until'] !== null) {
            $query->where('effective_from', '<=', Carbon::parse($data['effective_until']));
        }

        $query->where(function ($builder) use ($data): void {
            $builder->whereNull('effective_until')
                ->orWhere('effective_until', '>=', Carbon::parse($data['effective_from']));
        });

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'effective_from' => 'Rentang tanggal bertumpang tindih dengan harga cabang lain untuk layanan ini.',
            ]);
        }
    }
}
