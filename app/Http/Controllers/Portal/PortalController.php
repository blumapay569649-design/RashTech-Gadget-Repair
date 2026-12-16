<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Customer;

/** Base for the customer portal: everything is limited to the logged-in customer's own records. */
abstract class PortalController extends Controller
{
    protected function customer(): Customer
    {
        $user = auth()->user();

        return $user->customer ?? Customer::create([
            'user_id' => $user->id, 'last_name' => $user->last_name, 'first_name' => $user->first_name,
            'contact_number' => $user->phone ?? '', 'email' => $user->email,
        ]);
    }
}
