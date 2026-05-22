<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BtwPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BtwController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periods = $request->user()->btwPeriods()
            ->orderByDesc('jaar')
            ->orderByDesc('kwartaal')
            ->get();

        return response()->json($periods);
    }

    public function berekenen(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jaar' => 'required|integer|min:2000|max:2100',
            'kwartaal' => 'required|integer|min:1|max:4',
        ]);

        $user = $request->user();
        $jaar = $validated['jaar'];
        $kwartaal = $validated['kwartaal'];
        $startMaand = ($kwartaal - 1) * 3 + 1;
        $eindMaand = $kwartaal * 3;

        $btwTeOntvangen = $user->invoices()
            ->whereYear('factuurdatum', $jaar)
            ->whereRaw('CAST(strftime("%m", factuurdatum) AS INTEGER) BETWEEN ? AND ?', [$startMaand, $eindMaand])
            ->whereIn('status', ['betaald', 'verzonden'])
            ->sum('btw_bedrag');

        $btwTeVorderen = $user->transactions()
            ->where('type', 'uitgave')
            ->whereYear('datum', $jaar)
            ->whereRaw('CAST(strftime("%m", datum) AS INTEGER) BETWEEN ? AND ?', [$startMaand, $eindMaand])
            ->sum('btw_bedrag');

        $saldo = $btwTeOntvangen - $btwTeVorderen;

        $period = BtwPeriod::updateOrCreate(
            ['user_id' => $user->id, 'jaar' => $jaar, 'kwartaal' => $kwartaal],
            [
                'btw_te_betalen' => $btwTeOntvangen,
                'btw_te_vorderen' => $btwTeVorderen,
                'saldo' => $saldo,
            ]
        );

        return response()->json($period);
    }

    public function indienen(Request $request, BtwPeriod $btwPeriod): JsonResponse
    {
        $this->authorize('update', $btwPeriod);

        $btwPeriod->update([
            'ingediend' => true,
            'ingediend_op' => now()->toDateString(),
        ]);

        return response()->json($btwPeriod);
    }
}
