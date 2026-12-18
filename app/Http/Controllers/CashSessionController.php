<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Payment;
use App\Services\BranchContext;
use App\Services\CashSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private CashSessionService $cashSessionService,
    ) {}

    public function index(): View
    {
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        $openSession = CashSession::query()
            ->where('branch_id', $branchId)
            ->where('kasir_id', auth()->id())
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        $history = CashSession::query()
            ->where('branch_id', $branchId)
            ->where('kasir_id', auth()->id())
            ->where('status', CashSession::STATUS_CLOSED)
            ->orderByDesc('closed_at')
            ->limit(20)
            ->get();

        return view('cash-sessions.index', compact('openSession', 'history'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        abort_unless($branchId, 400, 'Cabang aktif tidak ditemukan.');

        $data = $request->validate([
            'opening_balance' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $session = $this->cashSessionService->openSession(
                $branchId,
                (int) $request->user()->id,
                (int) $data['opening_balance'],
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return redirect()->route('cash-sessions.index')
            ->with('success', 'Sesi kas dibuka. Kas awal Rp '
                .number_format($session->opening_balance, 0, ',', '.').'.');
    }

    public function closeForm(CashSession $session): View|RedirectResponse
    {
        $this->guardSession($session);

        if ($session->status !== CashSession::STATUS_OPEN) {
            return redirect()->route('cash-sessions.index')->with('error', 'Sesi ini sudah ditutup.');
        }

        $cashIn = (int) $session->payments()
            ->where('status', Payment::STATUS_SUCCESS)
            ->sum('amount');

        return view('cash-sessions.close', [
            'session' => $session,
            'cashIn' => $cashIn,
            'expected' => (int) $session->opening_balance + $cashIn,
        ]);
    }

    public function close(Request $request, CashSession $session): RedirectResponse
    {
        $this->guardSession($session);

        $data = $request->validate([
            'actual_balance' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $closedSession = $this->cashSessionService->closeSession(
                $session,
                (int) $data['actual_balance'],
                $data['notes'] ?? null,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        $differenceText = match (true) {
            $closedSession->difference_amount === 0 => 'cocok',
            $closedSession->difference_amount > 0 => 'lebih Rp '.number_format($closedSession->difference_amount, 0, ',', '.'),
            default => 'kurang Rp '.number_format(abs($closedSession->difference_amount), 0, ',', '.'),
        };

        return redirect()->route('cash-sessions.index')
            ->with('success', 'Sesi kas ditutup. Selisih: '.$differenceText.'.');
    }

    private function guardSession(CashSession $session): void
    {
        abort_unless($this->branchContext->userCanAccess($session->branch_id), 403);
        abort_unless($session->kasir_id === auth()->id(), 403, 'Sesi kas milik kasir lain.');
    }
}
