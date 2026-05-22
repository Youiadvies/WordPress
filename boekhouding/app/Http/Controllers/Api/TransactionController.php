<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->transactions()->with('contact');

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('jaar')) {
            $query->whereYear('datum', $request->jaar);
        }
        if ($request->has('kwartaal')) {
            $query->whereRaw('CAST(strftime("%m", datum) AS INTEGER) BETWEEN ? AND ?', [
                ($request->kwartaal - 1) * 3 + 1,
                $request->kwartaal * 3,
            ]);
        }

        return response()->json($query->orderByDesc('datum')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:inkomst,uitgave',
            'omschrijving' => 'required|string|max:255',
            'categorie' => 'nullable|string|max:100',
            'bedrag' => 'required|numeric|min:0',
            'btw_tarief' => 'required|in:0,9,21',
            'datum' => 'required|date',
            'contact_id' => 'nullable|exists:contacts,id',
            'referentie' => 'nullable|string|max:100',
            'notities' => 'nullable|string',
        ]);

        $btwBedrag = round($validated['bedrag'] * ($validated['btw_tarief'] / (100 + $validated['btw_tarief'])), 2);

        $transaction = $request->user()->transactions()->create(array_merge($validated, [
            'btw_bedrag' => $btwBedrag,
        ]));

        return response()->json($transaction->load('contact'), 201);
    }

    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);
        return response()->json($transaction->load('contact'));
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('update', $transaction);

        $validated = $request->validate([
            'type' => 'sometimes|in:inkomst,uitgave',
            'omschrijving' => 'sometimes|string|max:255',
            'categorie' => 'nullable|string|max:100',
            'bedrag' => 'sometimes|numeric|min:0',
            'btw_tarief' => 'sometimes|in:0,9,21',
            'datum' => 'sometimes|date',
            'contact_id' => 'nullable|exists:contacts,id',
            'referentie' => 'nullable|string|max:100',
            'notities' => 'nullable|string',
        ]);

        if (isset($validated['bedrag']) || isset($validated['btw_tarief'])) {
            $bedrag = $validated['bedrag'] ?? $transaction->bedrag;
            $tarief = $validated['btw_tarief'] ?? $transaction->btw_tarief;
            $validated['btw_bedrag'] = round($bedrag * ($tarief / (100 + $tarief)), 2);
        }

        $transaction->update($validated);
        return response()->json($transaction->load('contact'));
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);
        $transaction->delete();
        return response()->json(null, 204);
    }
}
