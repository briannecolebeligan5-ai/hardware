<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'fulfillment_method' => ['required', 'in:pickup,delivery'],
            'address_id' => ['nullable', 'required_if:fulfillment_method,delivery', 'integer'],
            'pickup_phone' => ['nullable', 'required_if:fulfillment_method,pickup', 'string', 'max:40'],
        ]);

        /**
         * @var array{
         *     items: array<array-key, array{product_id: int|string, quantity: int|string}>,
         *     fulfillment_method: 'pickup'|'delivery',
         *     address_id?: int|string|null,
         *     pickup_phone?: string|null
         * } $validated
         */
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        DB::transaction(function () use ($validated, $user): void {
            $address = $validated['fulfillment_method'] === 'delivery'
                ? $user->addresses()
                    ->lockForUpdate()
                    ->find($validated['address_id'] ?? null)
                : null;

            if ($validated['fulfillment_method'] === 'delivery') {
                if ($address === null) {
                    throw ValidationException::withMessages([
                        'address_id' => 'Please select one of your saved delivery addresses.',
                    ]);
                }

                $shippingAddress = $address->formattedAddress();
                $phone = $address->phone;
            } else {
                $shippingAddress = 'Store pickup';
                $phone = $validated['pickup_phone'] ?? null;

                if (! is_string($phone)) {
                    throw ValidationException::withMessages([
                        'pickup_phone' => 'A contact phone number is required for store pickup.',
                    ]);
                }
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
                'fulfillment_method' => $validated['fulfillment_method'],
                'total' => 0,
                'shipping_address' => $shippingAddress,
                'phone' => $phone,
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
                    'product_category' => $product->category,
                    'unit_price' => number_format($unitPriceInCents / 100, 2, '.', ''),
                    'quantity' => $quantity,
                    'line_total' => number_format($lineTotalInCents / 100, 2, '.', ''),
                ]);
            }

            $order->update([
                'total' => number_format($totalInCents / 100, 2, '.', ''),
            ]);

            $this->auditLogger->record($user, 'order.placed', $order, [
                'item_count' => $order->items()->count(),
                'fulfillment_method' => $order->fulfillment_method,
            ]);
        });

        return to_route('home')->with('success', 'Your order has been placed.');
    }
}
