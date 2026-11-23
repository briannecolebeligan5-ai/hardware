<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAddress;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAddressController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $this->validatedAddressData($request);

        DB::transaction(function () use ($user, $validated): void {
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $isDefault = ($validated['is_default'] ?? false) || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update([
                    'is_default' => false,
                    'updated_at' => now(),
                ]);
            }

            $address = $user->addresses()->create([
                ...$validated,
                'is_default' => $isDefault,
            ]);
            $this->auditLogger->record($user, 'address.created', $address);
        });

        return back()->with('success', 'Delivery address saved.');
    }

    public function update(Request $request, UserAddress $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $this->validatedAddressData($request);
        $isDefault = $validated['is_default'] ?? false;

        DB::transaction(function () use ($user, $address, $validated, $isDefault): void {
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $address = $user->addresses()
                ->lockForUpdate()
                ->findOrFail($address->id);

            if ($isDefault) {
                $user->addresses()
                    ->whereKeyNot($address->id)
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                    ]);
            }

            $address->update([
                ...$validated,
                'is_default' => $isDefault,
            ]);
            $this->auditLogger->record(
                $user,
                'address.updated',
                $address,
                ['fields_changed' => implode(',', array_keys($validated))],
            );

            if (! $isDefault && $address->wasChanged('is_default')) {
                $replacement = $user->addresses()
                    ->whereKeyNot($address->id)
                    ->oldest('id')
                    ->first();

                $replacement?->update(['is_default' => true]);
            }
        });

        return back()->with('success', 'Delivery address updated.');
    }

    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($user, $address): void {
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $address = $user->addresses()
                ->lockForUpdate()
                ->findOrFail($address->id);
            $wasDefault = $address->is_default;
            $this->auditLogger->record($user, 'address.deleted', $address);
            $address->delete();

            if ($wasDefault) {
                $replacement = $user->addresses()->oldest('id')->first();
                $replacement?->update(['is_default' => true]);
            }
        });

        return back()->with('success', 'Delivery address removed.');
    }

    /**
     * @return array{
     *     label: string,
     *     recipient_name: string,
     *     phone: string,
     *     address_line: string,
     *     city: string,
     *     province: string,
     *     postal_code: string|null,
     *     is_default?: bool
     * }
     */
    private function validatedAddressData(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'address_line' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
