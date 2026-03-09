<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RentRoute;
use App\Models\RentRoutePoint;
use App\Models\RentRoutePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RentRouteController extends Controller
{
    public function index(): Response
    {
        $routes = RentRoute::with(['points', 'prices'])->orderBy('name')->get();

        return Inertia::render('Admin/RentRoutes/Index', [
            'routes' => $routes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $valid = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);
        RentRoute::create($valid);

        return redirect()->route('admin.routes.index')->with('success', 'Route created.');
    }

    public function update(Request $request, RentRoute $route): RedirectResponse
    {
        $valid = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);
        $route->update($valid);

        return redirect()->back()->with('success', 'Route updated.');
    }

    public function destroy(RentRoute $route): RedirectResponse
    {
        $route->delete();

        return redirect()->route('admin.routes.index')->with('success', 'Route deleted.');
    }

    public function storePoint(Request $request, RentRoute $route): RedirectResponse
    {
        $valid = $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'label' => 'required|string|max:255',
            'type' => 'required|in:start,end',
        ]);
        $valid['rent_route_id'] = $route->id;
        $valid['sort_order'] = $route->points()->where('type', $valid['type'])->max('sort_order') + 1;
        RentRoutePoint::create($valid);

        return redirect()->back()->with('success', 'Point added.');
    }

    public function destroyPoint(RentRoute $route, RentRoutePoint $point): RedirectResponse
    {
        if ($point->rent_route_id !== $route->id) {
            abort(404);
        }
        if (Booking::where('from_point_id', $point->id)->orWhere('to_point_id', $point->id)->exists()) {
            return redirect()->back()->withErrors(['point' => 'Cannot delete point that is used in existing bookings.']);
        }
        $route->prices()->where(function ($q) use ($point) {
            $q->where('from_point_id', $point->id)->orWhere('to_point_id', $point->id);
        })->delete();
        $point->delete();

        return redirect()->back()->with('success', 'Point removed.');
    }

    public function storePrice(Request $request, RentRoute $route): RedirectResponse
    {
        $valid = $request->validate([
            'from_point_id' => 'required|exists:rent_route_points,id',
            'to_point_id' => 'required|exists:rent_route_points,id',
            'price' => 'required|numeric|min:0',
        ]);
        if ($valid['from_point_id'] === $valid['to_point_id']) {
            return redirect()->back()->withErrors(['price' => 'Start and end must be different.']);
        }
        $valid['rent_route_id'] = $route->id;
        RentRoutePrice::updateOrCreate(
            [
                'rent_route_id' => $route->id,
                'from_point_id' => $valid['from_point_id'],
                'to_point_id' => $valid['to_point_id'],
            ],
            ['price' => $valid['price']]
        );

        return redirect()->back()->with('success', 'Price set.');
    }

    public function destroyPrice(RentRoute $route, RentRoutePrice $price): RedirectResponse
    {
        if ($price->rent_route_id !== $route->id) {
            abort(404);
        }
        $price->delete();

        return redirect()->back()->with('success', 'Price removed.');
    }
}
