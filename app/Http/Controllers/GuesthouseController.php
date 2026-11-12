<?php

namespace App\Http\Controllers;

use App\Models\GuesthouseDocument;
use App\Models\GuesthouseProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GuesthouseController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Dashboard', [
            'profile' => GuesthouseProfile::where('user_id', $request->user()->id)->first()?->details,
            'documents' => GuesthouseDocument::where('user_id', $request->user()->id)->latest()->get(),
        ]);
    }

    public function profile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255', 'address' => 'nullable|string|max:1000',
            'vat_number' => 'nullable|string|max:255', 'vat_rate' => 'required|numeric|min:0|max:100',
            'currency' => 'required|string|max:10', 'terms' => 'nullable|string|max:5000',
            'payment_details' => 'nullable|string|max:2000',
            'website' => 'nullable|url|max:2048', 'privacy_policy' => 'nullable|url|max:2048',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'rooms' => 'array', 'rooms.*.name' => 'required|string|max:255', 'rooms.*.price' => 'required|numeric|min:0|max:9999999',
            'services' => 'array', 'services.*.name' => 'required|string|max:255', 'services.*.price' => 'required|numeric|min:0|max:9999999',
        ]);
        $existing = GuesthouseProfile::where('user_id', $request->user()->id)->first();
        unset($data['logo']);
        $data['rooms'] ??= [];
        $data['services'] ??= [];
        $data['logo_path'] = $existing?->details['logo_path'] ?? null;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('guesthouse-logos', 'public');
            if ($path === false) {
                return back()->withErrors(['logo' => 'The logo could not be saved. Please try again.']);
            }
            $data['logo_path'] = $path;
        }
        GuesthouseProfile::updateOrCreate(['user_id' => $request->user()->id], ['details' => $data]);

        return back();
    }

    public function store(Request $request)
    {
        $data = $this->validateDocument($request);
        $profile = GuesthouseProfile::where('user_id', $request->user()->id)->first()?->details;
        if (! $profile) {
            return back()->withErrors(['profile' => 'Please save your guesthouse information first.']);
        }
        $data = $this->calculateDocument($data, $profile);
        GuesthouseDocument::create(['user_id' => $request->user()->id, 'type' => $data['type'], 'guest_name' => $data['guest_name'], 'total' => $data['subtotal'] + $data['tax'], 'details' => $data]);

        return back();
    }

    public function update(Request $request, GuesthouseDocument $document)
    {
        abort_unless($document->user_id === $request->user()->id && $document->type === 'invoice', 404);
        $data = $this->validateDocument($request);
        if ($data['type'] !== 'invoice') {
            return back()->withErrors(['type' => 'An invoice cannot be changed to another document type.']);
        }
        $data = $this->calculateDocument($data, $document->details['profile']);
        $document->update(['guest_name' => $data['guest_name'], 'total' => $data['subtotal'] + $data['tax'], 'details' => $data]);

        return back();
    }

    private function validateDocument(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:receipt,invoice,quotation', 'guest_name' => 'required|string|max:255',
            'guest_email' => 'nullable|email|max:255', 'guest_phone' => 'nullable|string|max:255',
            'guest_address' => 'nullable|string|max:1000', 'guest_vat_number' => 'nullable|string|max:255',
            'check_in' => 'nullable|date', 'check_out' => 'nullable|date|after_or_equal:check_in',
            'description' => 'nullable|string|max:5000', 'status' => 'required|in:Paid,Unpaid,Draft',
            'include_payment_details' => 'required|boolean',
            'items' => 'required|array|min:1', 'items.*.name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01|max:99999', 'items.*.price' => 'required|numeric|min:0|max:9999999',
        ]);
    }

    private function calculateDocument(array $data, array $profile): array
    {
        $subtotal = collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['price']);
        $data['profile'] = $profile;
        $data['subtotal'] = round($subtotal, 2);
        $data['tax'] = round($subtotal * ($profile['vat_rate'] ?? 0) / 100, 2);
        return $data;
    }
}
