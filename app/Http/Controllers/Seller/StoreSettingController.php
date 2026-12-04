<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var Store|null $store */
        $store = $request->attributes->get('activeStore');
        $isOperator = (bool) $request->attributes->get('isStoreOperator', false);

        return view('seller.settings', compact('store', 'isOperator'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Store|null $store */
        $store = $request->attributes->get('activeStore');
        $isOperator = (bool) $request->attributes->get('isStoreOperator', false);

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'craftsman_bio' => ['nullable', 'string', 'max:2000'],
            'hamlet_address' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];

        if (! $isOperator) {
            $rules['bank_name'] = ['nullable', 'string', 'max:50'];
            $rules['bank_account_number'] = ['nullable', 'string', 'max:50'];
            $rules['bank_account_holder'] = ['nullable', 'string', 'max:120'];
        }

        $validated = $request->validate($rules);

        $logoUrl = $store?->logo_url;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('stores/logos', 'public');
            $logoUrl = 'storage/' . $path;
        }

        if (! $store) {
            Store::create([
                'owner_user_id' => $request->user()->id,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . strtolower(Str::random(4)),
                'craftsman_bio' => $validated['craftsman_bio'] ?? null,
                'hamlet_address' => $validated['hamlet_address'],
                'logo_url' => $logoUrl,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_account_holder' => $validated['bank_account_holder'] ?? null,
                'status' => 'pending',
            ]);

            return redirect()->route('seller.settings.edit')
                ->with('success', 'Pengajuan lapak berhasil dikirim! Menunggu verifikasi Admin BUMDes.');
        }

        $updateData = [
            'name' => $validated['name'],
            'craftsman_bio' => $validated['craftsman_bio'] ?? null,
            'hamlet_address' => $validated['hamlet_address'],
            'logo_url' => $logoUrl,
        ];

        // Keamanan: Operator pendamping dilarang mengubah rekening bank pencairan dana
        if (! $isOperator) {
            $updateData['bank_name'] = $validated['bank_name'] ?? null;
            $updateData['bank_account_number'] = $validated['bank_account_number'] ?? null;
            $updateData['bank_account_holder'] = $validated['bank_account_holder'] ?? null;
        }

        $store->update($updateData);

        return back()->with('success', 'Pengaturan lapak berhasil disimpan.');
    }
}
