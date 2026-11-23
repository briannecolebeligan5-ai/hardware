<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'address_id' => ['required', 'integer'],
        ]);

        /**
         * @var array{
         *     items: array<array-key, array{product_id: int|string, quantity: int|string}>,
         *     address_id: int|string
         * } $validated
         */
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($validated, $user): void {
            $address = $user->addresses()
                ->lockForUpdate()
                ->find($validated['address_id']);

            if ($address === null) {
                throw ValidationException::withMessages([
                    'address_id' => 'Please select one of your saved delivery addresses.',
                ]);
            }

            $requestedItems = collect($validated['items'])->keyBy('product_id');
            $products = Product::query()
                ->whereKey($requestedItems->keys()->all())
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $requestedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are no longer available.',
                ]);
            }

            $order = $user->orders()->create([
                'order_number' => 'ELI-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'status' => 'pending',
                'total' => 0,
                'shipping_address' => $address->formattedAddress(),
                'phone' => $address->phone,
            ]);

            $totalInCents = 0;

            foreach ($requestedItems as $productId => $item) {
                /** @var Product|null $product */
                $product = $products->get($productId);
                $quantity = (int) $item['quantity'];

                if ($product === null || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'There is not enough stock to fulfill your cart. Please review quantities.',
                    ]);
                }

                $unitPriceInCents = (int) round((float) $product->price * 100);
                $lineTotalInCents = $unitPriceInCents * $quantity;
                $totalInCents += $lineTotalInCents;

                $product->decrement('stock', $quantity);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => number_format($unitPriceInCents / 100, 2, '.', ''),
                    'quantity' => $quantity,
                    'line_total' => number_format($lineTotalInCents / 100, 2, '.', ''),
                ]);
            }

            $order->update([
                'total' => number_format($totalInCents / 100, 2, '.', ''),
            ]);
        });

        return to_route('home')->with('success', 'Your order has been placed.');
    }
}
