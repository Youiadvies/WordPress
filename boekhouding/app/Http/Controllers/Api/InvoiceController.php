<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->invoices()->with('contact');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->orderByDesc('factuurdatum')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'factuurdatum' => 'required|date',
            'vervaldatum' => 'required|date|after_or_equal:factuurdatum',
            'notities' => 'nullable|string',
            'voettekst' => 'nullable|string',
            'regels' => 'required|array|min:1',
            'regels.*.omschrijving' => 'required|string',
            'regels.*.aantal' => 'required|numeric|min:0.01',
            'regels.*.eenheidsprijs' => 'required|numeric',
            'regels.*.btw_tarief' => 'required|in:0,9,21',
        ]);

        $factuurnummer = $this->genereerFactuurnummer($request->user()->id);

        $invoice = $request->user()->invoices()->create([
            'contact_id' => $validated['contact_id'],
            'factuurnummer' => $factuurnummer,
            'status' => 'concept',
            'factuurdatum' => $validated['factuurdatum'],
            'vervaldatum' => $validated['vervaldatum'],
            'notities' => $validated['notities'] ?? null,
            'voettekst' => $validated['voettekst'] ?? null,
            'subtotaal' => 0,
            'btw_bedrag' => 0,
            'totaal' => 0,
        ]);

        foreach ($validated['regels'] as $i => $regel) {
            $berekend = InvoiceLine::bereken(
                (float) $regel['aantal'],
                (float) $regel['eenheidsprijs'],
                (int) $regel['btw_tarief']
            );

            $invoice->lines()->create([
                'omschrijving' => $regel['omschrijving'],
                'aantal' => $regel['aantal'],
                'eenheidsprijs' => $regel['eenheidsprijs'],
                'btw_tarief' => $regel['btw_tarief'],
                'btw_bedrag' => $berekend['btw_bedrag'],
                'totaal' => $berekend['totaal'],
                'volgorde' => $i,
            ]);
        }

        $invoice->load('lines');
        $invoice->herbereken();

        return response()->json($invoice->load('contact', 'lines'), 201);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);
        return response()->json($invoice->load('contact', 'lines'));
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('update', $invoice);

        $validated = $request->validate([
            'status' => 'sometimes|in:concept,verzonden,betaald,verlopen,geannuleerd',
            'factuurdatum' => 'sometimes|date',
            'vervaldatum' => 'sometimes|date',
            'notities' => 'nullable|string',
            'voettekst' => 'nullable|string',
            'betaaldatum' => 'nullable|date',
            'regels' => 'sometimes|array|min:1',
            'regels.*.omschrijving' => 'required_with:regels|string',
            'regels.*.aantal' => 'required_with:regels|numeric|min:0.01',
            'regels.*.eenheidsprijs' => 'required_with:regels|numeric',
            'regels.*.btw_tarief' => 'required_with:regels|in:0,9,21',
        ]);

        $invoice->update(array_diff_key($validated, ['regels' => null]));

        if (isset($validated['regels'])) {
            $invoice->lines()->delete();
            foreach ($validated['regels'] as $i => $regel) {
                $berekend = InvoiceLine::bereken(
                    (float) $regel['aantal'],
                    (float) $regel['eenheidsprijs'],
                    (int) $regel['btw_tarief']
                );
                $invoice->lines()->create([
                    'omschrijving' => $regel['omschrijving'],
                    'aantal' => $regel['aantal'],
                    'eenheidsprijs' => $regel['eenheidsprijs'],
                    'btw_tarief' => $regel['btw_tarief'],
                    'btw_bedrag' => $berekend['btw_bedrag'],
                    'totaal' => $berekend['totaal'],
                    'volgorde' => $i,
                ]);
            }
            $invoice->load('lines');
            $invoice->herbereken();
        }

        return response()->json($invoice->fresh()->load('contact', 'lines'));
    }

    public function destroy(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);
        $invoice->delete();
        return response()->json(null, 204);
    }

    private function genereerFactuurnummer(int $userId): string
    {
        $jaar = date('Y');
        $count = Invoice::withTrashed()
            ->where('user_id', $userId)
            ->whereYear('created_at', $jaar)
            ->count() + 1;
        return $jaar . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
