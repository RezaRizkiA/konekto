<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\ExpertBankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    /**
     * Display the expert's bank accounts.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert;

        $bankAccounts = ExpertBankAccount::where('expert_id', $expert->id)
            ->orderBy('is_primary', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($account) => [
                'id' => $account->id,
                'bank_name' => $account->bank_name,
                'account_number_masked' => $account->masked_account_number,
                'account_holder_name' => $account->account_holder_name,
                'branch' => $account->branch,
                'is_primary' => $account->is_primary,
                'is_verified' => $account->is_verified,
            ]);

        return Inertia::render('Experts/BankAccounts/Index', [
            'bankAccounts' => $bankAccounts,
        ]);
    }

    /**
     * Store a new bank account.
     */
    public function store(Request $request): RedirectResponse
    {
        $expert = $request->user()->expert;

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'account_holder_name' => ['required', 'string', 'max:100'],
            'branch' => ['nullable', 'string', 'max:100'],
        ], [
            'account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
        ]);

        // Check if this is the first account
        $isFirst = ! ExpertBankAccount::where('expert_id', $expert->id)->exists();

        ExpertBankAccount::create([
            'expert_id' => $expert->id,
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder_name' => $validated['account_holder_name'],
            'branch' => $validated['branch'] ?? null,
            'is_primary' => $isFirst,
        ]);

        return redirect()
            ->route('expert.bank-accounts.index')
            ->with('success', 'Rekening bank berhasil ditambahkan.');
    }

    /**
     * Set a bank account as primary.
     */
    public function setPrimary(Request $request, ExpertBankAccount $bankAccount): RedirectResponse
    {
        $expert = $request->user()->expert;

        // Ensure the account belongs to this expert
        if ($bankAccount->expert_id !== $expert->id) {
            abort(403);
        }

        // Unset all primary
        ExpertBankAccount::where('expert_id', $expert->id)
            ->update(['is_primary' => false]);

        // Set this as primary
        $bankAccount->update(['is_primary' => true]);

        return redirect()
            ->route('expert.bank-accounts.index')
            ->with('success', 'Rekening utama berhasil diubah.');
    }

    /**
     * Delete a bank account.
     */
    public function destroy(Request $request, ExpertBankAccount $bankAccount): RedirectResponse
    {
        $expert = $request->user()->expert;

        // Ensure the account belongs to this expert
        if ($bankAccount->expert_id !== $expert->id) {
            abort(403);
        }

        // Cannot delete primary account if there are other accounts
        if ($bankAccount->is_primary) {
            $otherAccounts = ExpertBankAccount::where('expert_id', $expert->id)
                ->where('id', '!=', $bankAccount->id)
                ->exists();

            if ($otherAccounts) {
                return redirect()
                    ->route('expert.bank-accounts.index')
                    ->with('error', 'Tidak dapat menghapus rekening utama. Ubah rekening utama terlebih dahulu.');
            }
        }

        $bankAccount->delete();

        return redirect()
            ->route('expert.bank-accounts.index')
            ->with('success', 'Rekening bank berhasil dihapus.');
    }
}
