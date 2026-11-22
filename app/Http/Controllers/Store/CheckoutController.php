<?php

namespace App\Http\Controllers\Store;

use App\Models\Order;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payments\PaymentManager;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController
{
    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
        protected OrderService $orders,
        protected PaymentManager $payments,
    ) {}

    public function index()
    {
        $cart = $this->carts->current();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('warning', __('checkout.empty_cart'));
        }

        $methods = $this->payments->methods();

        if (empty($methods)) {
            return redirect()->route('cart.index')->with('warning', __('checkout.no_payment_methods'));
        }

        $summary = $this->pricing->summary($cart, $cart->coupon_code, session('shipping_governorate'));

        return view('store.checkout', [
            'cart' => $cart,
            'summary' => $summary,
            'methods' => $methods,
            'addresses' => auth()->check() ? auth()->user()->addresses()->orderByDesc('is_default')->get() : collect(),
            'governorates' => config('store.governorates'),
            'zones' => ShippingZone::with('rates')->where('is_active', true)->get(),
            'meta' => ['title' => __('checkout.title').' — '.setting('site.name'), 'robots' => 'noindex'],
        ]);
    }

    public function store(Request $request)
    {
        if (! setting('orders.guest_checkout', true) && ! auth()->check()) {
            return redirect()->route('login')->with('warning', __('checkout.login_required'));
        }

        $methods = collect($this->payments->methods())->pluck('key')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'governorate' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'line1' => ['required', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in($methods)],
            'shipping_method' => ['nullable', 'string', 'max:120'],
            'accept_terms' => ['accepted'],
            'save_address' => ['nullable', 'boolean'],
        ]);

        $cart = $this->carts->current();

        $shippingAddress = [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'governorate' => $data['governorate'],
            'city' => $data['city'],
            'line1' => $data['line1'],
            'line2' => $data['line2'] ?? null,
        ];

        try {
            $order = $this->orders->place([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'governorate' => $data['governorate'],
                'payment_method' => $data['payment_method'],
                'shipping_method' => $data['shipping_method'] ?? null,
                'shipping_address' => $shippingAddress,
                'billing_address' => $shippingAddress,
                'notes' => $data['notes'] ?? null,
            ], $cart);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        session()->put('successful_order', $order->number);

        $this->carts->forget();

        if ($request->boolean('save_address') && auth()->check()) {
            $user = auth()->user();
            $user->addresses()->update(['is_default' => false]);
            $user->addresses()->create($shippingAddress + [
                'label' => 'Checkout',
                'is_default' => true,
            ]);
        }

        $gateway = $this->payments->gateway($data['payment_method']);
        $redirect = $gateway?->charge($order);

        if ($redirect) {
            return redirect()->away($redirect);
        }

        return redirect()->route('checkout.success', $order->number)
            ->with('success', __('checkout.placed'));
    }

    public function success(Order $order)
    {
        $allowed = session('successful_order') === $order->number
            || (auth()->check() && auth()->id() === $order->user_id)
            || (auth()->check() && auth()->user()->isStaff());

        abort_unless($allowed, 404);

        session()->put('successful_order', $order->number);

        return view('store.thank-you', [
            'order' => $order->load('items'),
            'meta' => ['title' => __('checkout.thank_you').' — '.setting('site.name'), 'robots' => 'noindex'],
        ]);
    }
}
