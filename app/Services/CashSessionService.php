<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashSessionService
{
    public function requireOpenSession(int $branchId, int $kasirId): CashSession
    {
        $session = CashSession::query()
            ->where('branch_id', $branchId)
            ->where('kasir_id', $kasirId)
            ->where('status', CashSession::STATUS_OPEN)
            ->lockForUpdate()
            ->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'cash_session' => 'Buka kasir terlebih dahulu sebelum menerima pembayaran tunai.',
            ]);
        }

        return $session;
    }

    public function openSession(int $branchId, int $kasirId, int $openingBalance): CashSession
    {
        return DB::transaction(function () use ($branchId, $kasirId, $openingBalance): CashSession {
            Branch::query()->lockForUpdate()->findOrFail($branchId);

            $existingSession = CashSession::query()
                ->where('branch_id', $branchId)
                ->where('kasir_id', $kasirId)
                ->where('status', CashSession::STATUS_OPEN)
                ->exists();

            if ($existingSession) {
                throw ValidationException::withMessages([
                    'opening_balance' => 'Masih ada sesi kas terbuka. Tutup dulu sebelum membuka sesi baru.',
                ]);
            }

            return CashSession::query()->create([
                'branch_id' => $branchId,
                'kasir_id' => $kasirId,
                'opened_at' => now(),
                'opening_balance' => $openingBalance,
                'status' => CashSession::STATUS_OPEN,
            ]);
        }, attempts: 3);
    }

    public function closeSession(CashSession $session, int $actualBalance, ?string $notes = null): CashSession
    {
        return DB::transaction(function () use ($session, $actualBalance, $notes): CashSession {
            Branch::query()->lockForUpdate()->findOrFail($session->branch_id);

            $lockedSession = CashSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== CashSession::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'actual_balance' => 'Sesi kas ini sudah ditutup.',
                ]);
            }

            $cashIn = Payment::query()
                ->where('cash_session_id', $lockedSession->id)
                ->where('status', Payment::STATUS_SUCCESS)
                ->sum('amount');
            $expectedBalance = (int) $lockedSession->opening_balance + (int) $cashIn;

            $lockedSession->update([
                'closed_at' => now(),
                'expected_balance' => $expectedBalance,
                'actual_balance' => $actualBalance,
                'difference_amount' => $actualBalance - $expectedBalance,
                'status' => CashSession::STATUS_CLOSED,
                'notes' => $notes,
            ]);

            return $lockedSession->refresh();
        }, attempts: 3);
    }
}
