<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPincode;
use Illuminate\Http\Request;

class DeliveryPinApiController extends Controller
{
    public function check(Request $request)
    {
        $request->strictValidate([
            'pincode' => 'required|string|max:20',
        ]);

        $pin = trim($request->pincode);

        if (! DeliveryPincode::isServiceable($pin)) {
            return response()->json([
                'available' => false,
                'message' => 'Delivery is not available in your area.',
            ]);
        }

        // If it passes the checks
        return response()->json([
            'available' => true,
            'message' => 'Delivery is available in your area!',
        ]);
    }
}
