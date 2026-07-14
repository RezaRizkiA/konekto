<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayoutController extends Controller
{
    /**
     * Display the expert's payout history.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert;

        $payouts = Payout::where('expert_id', $expert->id)
            ->with(['bankAccount:id,bank_name,account_number,account_holder_name'])
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->through(fn ($payout) => [
                'id' => $payout->id,
                'bank_name' => $payout->bankAccount?->bank_name,
                'account_masked' => $payout->bankAccount?->masked_account_number,
                'gross_amount' => $payout->gross_amount,
                'platform_fee' => $payout->platform_fee_amount,
                'net_amount' => $payout->net_amount,
                'total_transactions' => $payout->total_transactions,
                'status' => $payout->payout_status,
                'processed_at' => $payout->processed_at
                    ? Carbon::parse($payout->processed_at)->format('d M Y H:i')
                    : null,
                'created_at' => Carbon::parse($payout->created_at)->format('d M Y'),
                'receipt_url' => $payout->payout_receipt_url,
            ]);

        // Summary stats
        $stats = [
            'total_payouts' => Payout::where('expert_id', $expert->id)->completed()->count(),
            'total_earned' => Payout::where('expert_id', $expert->id)->completed()->sum('net_amount'),
            'pending_amount' => Payout::where('expert_id', $expert->id)->pending()->sum('net_amount'),
        ];

        return Inertia::render('Experts/Payouts/Index', [
            'payouts' => $payouts,
            'stats' => $stats,
        ]);
    }
}
