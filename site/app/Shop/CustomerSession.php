<?php

namespace App\Shop;

use App\Models\Customer;

/**
 * The signed-in customer. Every order is placed by one, as on Baianati Platform: name and phone, and the account is
 * created on first sign-in. The WhatsApp code comes in a later step; until then sign-in works in local and test builds only.
 */
final class CustomerSession
{
    private const SESSION_KEY = 'customer_id';

    public static function current(): ?Customer
    {
        $id = session(self::SESSION_KEY);

        return $id ? Customer::find($id) : null;
    }

    public static function signIn(string $name, string $phone): Customer
    {
        $customer = Customer::updateOrCreate(['phone' => $phone], ['name' => $name]);
        session()->regenerate();
        session([self::SESSION_KEY => $customer->id]);

        return $customer;
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
