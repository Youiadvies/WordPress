<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $jaar = $request->get('jaar', date('Y'));

        $omzet = $user->invoices()
            ->whereYear('factuurdatum', $jaar)
            ->whereIn('status', ['betaald', 'verzonden'])
            ->sum('totaal');

        $onbetaald = $user->invoices()
            ->where('status', 'verzonden')
            ->sum('totaal');

        $uitgaven = $user->transactions()
            ->where('type', 'uitgave')
            ->whereYear('datum', $jaar)
            ->sum('bedrag');

        $btwTeOntvangen = $user->invoices()
            ->whereYear('factuurdatum', $jaar)
            ->whereIn('status', ['betaald', 'verzonden'])
            ->sum('btw_bedrag');

        $btwTeBetalen = $user->transactions()
            ->where('type', 'uitgave')
            ->whereYear('datum', $jaar)
            ->sum('btw_bedrag');

        $recenteFacturen = $user->invoices()
            ->with('contact')
            ->orderByDesc('factuurdatum')
            ->limit(5)
            ->get();

        $recenteTransacties = $user->transactions()
            ->with('contact')
            ->orderByDesc('datum')
            ->limit(5)
            ->get();

        $maandelijkseOmzet = $user->invoices()
            ->whereYear('factuurdatum', $jaar)
            ->selectRaw('strftime("%m", factuurdatum) as maand, SUM(totaal) as totaal')
            ->whereIn('status', ['betaald', 'verzonden'])
            ->groupByRaw('strftime("%m", factuurdatum)')
            ->pluck('totaal', 'maand');

        return response()->json([
            'omzet' => $omzet,
            'onbetaald' => $onbetaald,
            'uitgaven' => $uitgaven,
            'winst' => $omzet - $uitgaven,
            'btw_saldo' => $btwTeOntvangen - $btwTeBetalen,
            'recente_facturen' => $recenteFacturen,
            'recente_transacties' => $recenteTransacties,
            'maandelijkse_omzet' => $maandelijkseOmzet,
        ]);
    }
}
