<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->contacts()->withTrashed(false);

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('search')) {
            $q = $request->search;
            $query->where(function ($w) use ($q) {
                $w->where('naam', 'like', "%$q%")
                  ->orWhere('bedrijfsnaam', 'like', "%$q%")
                  ->orWhere('email', 'like', "%$q%");
            });
        }

        return response()->json($query->orderBy('naam')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:klant,leverancier,beide',
            'naam' => 'required|string|max:255',
            'bedrijfsnaam' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefoon' => 'nullable|string|max:50',
            'straat' => 'nullable|string|max:255',
            'huisnummer' => 'nullable|string|max:20',
            'postcode' => 'nullable|string|max:20',
            'stad' => 'nullable|string|max:100',
            'land' => 'nullable|string|max:100',
            'kvk_nummer' => 'nullable|string|max:50',
            'btw_nummer' => 'nullable|string|max:50',
            'iban' => 'nullable|string|max:50',
            'notities' => 'nullable|string',
        ]);

        $contact = $request->user()->contacts()->create($validated);
        return response()->json($contact, 201);
    }

    public function show(Request $request, Contact $contact): JsonResponse
    {
        $this->authorize('view', $contact);
        return response()->json($contact);
    }

    public function update(Request $request, Contact $contact): JsonResponse
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'type' => 'sometimes|in:klant,leverancier,beide',
            'naam' => 'sometimes|string|max:255',
            'bedrijfsnaam' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefoon' => 'nullable|string|max:50',
            'straat' => 'nullable|string|max:255',
            'huisnummer' => 'nullable|string|max:20',
            'postcode' => 'nullable|string|max:20',
            'stad' => 'nullable|string|max:100',
            'land' => 'nullable|string|max:100',
            'kvk_nummer' => 'nullable|string|max:50',
            'btw_nummer' => 'nullable|string|max:50',
            'iban' => 'nullable|string|max:50',
            'notities' => 'nullable|string',
        ]);

        $contact->update($validated);
        return response()->json($contact);
    }

    public function destroy(Request $request, Contact $contact): JsonResponse
    {
        $this->authorize('delete', $contact);
        $contact->delete();
        return response()->json(null, 204);
    }
}
