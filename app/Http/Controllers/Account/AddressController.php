<?php

namespace App\Http\Controllers\Account;

use App\Models\Address;
use Illuminate\Http\Request;

class AddressController
{
    public function index(Request $request)
    {
        return view('store.account.addresses', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
            'governorates' => config('store.governorates'),
            'meta' => ['title' => __('account.addresses').' — '.setting('site.name')],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();

        if ($user->addresses()->count() === 0) {
            $data['is_default'] = true;
        }

        if (! empty($data['is_default'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create($data);

        return back()->with('success', __('account.address_saved'));
    }

    public function update(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $data = $this->validated($request);

        if (! empty($data['is_default'])) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address->update($data);

        return back()->with('success', __('account.address_saved'));
    }

    public function destroy(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $address->delete();

        return back()->with('success', __('account.address_removed'));
    }

    public function makeDefault(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', __('account.address_default'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'governorate' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'line1' => ['required', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    protected function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }
}
