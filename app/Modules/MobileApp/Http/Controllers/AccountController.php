<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shopper's account in the app: profile, password, addresses and orders with
 * tracking, cancellation and the GST invoice. Ownership is checked by the server: another
 * shopper's order or address answers 404.
 */
class AccountController extends Controller
{
    /** Address fields the API accepts (POST and PUT /addresses). */
    private const ADDRESS_FIELDS = ['label', 'recipient_name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state_code', 'postal_code', 'gstin'];

    public function index(): View
    {
        return view('app.account.index', ['account' => $this->tokens->account()]);
    }

    public function profile(): View
    {
        $read = $this->read('profile', personal: true);

        return view('app.account.profile', ['account' => $read['result']->array()['account'] ?? $this->tokens->account()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $result = $this->api->put('profile', [
            'name' => (string) $request->input('name'),
            'phone' => $request->filled('phone') ? (string) $request->input('phone') : null,
        ]);

        if (! $result->ok()) {
            return $this->refused($result);
        }

        $this->tokens->updateAccount($result->array()['account'] ?? []);
        $this->cache->forget('profile', personal: true);

        return back()->with('success', $result->message);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $result = $this->api->put('profile/password', $request->only(['current_password', 'password', 'password_confirmation']));

        return $result->ok() ? back()->with('success', $result->message) : $this->refused($result, 'password');
    }

    public function addresses(): View
    {
        $read = $this->read('addresses', personal: true);

        return view('app.account.addresses', ['addresses' => $read['result']->array(), 'offline' => $read['offline']]);
    }

    public function createAddress(): View
    {
        return view('app.account.address-form', ['address' => null, 'states' => config('india.gst_states')]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $result = $this->api->post('addresses', $this->addressBody($request));

        return $this->addressSaved($request, $result->ok() ? $result->message : null) ?? $this->refused($result);
    }

    public function editAddress(string $address): View
    {
        $found = collect($this->api->get('addresses')->array())->firstWhere('id', $address);
        abort_if($found === null, 404);

        return view('app.account.address-form', ['address' => $found, 'states' => config('india.gst_states')]);
    }

    public function updateAddress(Request $request, string $address): RedirectResponse
    {
        $result = $this->api->put("addresses/{$address}", $this->addressBody($request));
        abort_if($result->notFound(), 404);

        return $this->addressSaved($request, $result->ok() ? $result->message : null) ?? $this->refused($result);
    }

    public function destroyAddress(string $address): RedirectResponse
    {
        $result = $this->api->delete("addresses/{$address}");
        $this->cache->forget('addresses', personal: true);

        return $result->ok()
            ? redirect()->route('app.addresses')->with('success', $result->message)
            : $this->refused($result);
    }

    public function orders(Request $request): View
    {
        $read = $this->read('orders', array_filter(['page' => $request->integer('page') ?: null]), personal: true);

        return view('app.account.orders', [
            'orders' => $read['result']->array(),
            'meta' => $read['result']->meta,
            'offline' => $read['offline'],
        ]);
    }

    public function order(string $order): View
    {
        $read = $this->read("orders/{$order}", personal: true);

        return view('app.account.order', ['order' => $read['result']->array(), 'offline' => $read['offline']]);
    }

    public function cancelOrder(Request $request, string $order): RedirectResponse
    {
        $result = $this->api->post("orders/{$order}/cancel", array_filter(['reason' => $request->input('reason') ?: null]));
        $this->cache->forget("orders/{$order}", personal: true);
        $this->cache->forget('orders', personal: true);

        return $result->ok() ? back()->with('success', $result->message) : $this->refused($result);
    }

    public function invoice(string $order): View|RedirectResponse
    {
        $result = $this->api->get("orders/{$order}/invoice");

        if (! $result->ok()) {
            return redirect()->route('app.orders.show', $order)->with('error', $result->message ?: $result->errorMessage());
        }

        return view('app.account.invoice', ['invoice' => $result->array(), 'order' => $order]);
    }

    /**
     * @return array<string, mixed>
     */
    private function addressBody(Request $request): array
    {
        // A default is moved by making another address the default, never switched off,
        // so only a ticked box is sent.
        return array_map(fn ($value) => $value === '' ? null : $value, $request->only(self::ADDRESS_FIELDS)) + array_filter([
            'is_default_shipping' => $request->boolean('is_default_shipping') ?: null,
            'is_default_billing' => $request->boolean('is_default_billing') ?: null,
        ]);
    }

    private function addressSaved(Request $request, ?string $message): ?RedirectResponse
    {
        if ($message === null) {
            return null;
        }

        $this->cache->forget('addresses', personal: true);
        $next = (string) $request->session()->pull('app.after_address', '');

        return redirect()->to(str_starts_with($next, url('/app')) ? $next : route('app.addresses'))->with('success', $message);
    }
}
