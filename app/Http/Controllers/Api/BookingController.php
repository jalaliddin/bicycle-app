<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RentRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rent_route_id' => 'required|exists:rent_routes,id',
            'from_point_id' => 'required|exists:rent_route_points,id',
            'to_point_id' => 'required|exists:rent_route_points,id',
            'quantity' => 'required|integer|min:1|max:20',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
            'customer_phone' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $route = RentRoute::findOrFail($data['rent_route_id']);
        $price = $route->prices()
            ->where('from_point_id', $data['from_point_id'])
            ->where('to_point_id', $data['to_point_id'])
            ->first();

        if (! $price) {
            return response()->json(['errors' => ['route' => ['Selected route combination is not available.']]], 422);
        }

        $quantity = (int) $data['quantity'];
        $data['total_price'] = $price->price * $quantity;
        $data['status'] = 'pending';
        $booking = Booking::create($data);

        return response()->json([
            'message' => 'Booking submitted successfully.',
            'booking_id' => $booking->id,
        ], 201);
    }
}
