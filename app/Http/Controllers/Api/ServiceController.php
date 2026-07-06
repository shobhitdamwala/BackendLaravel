<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::query();

        if ($request->has('store_id')) {
            $query->whereHas('stores', function ($q) use ($request) {
                $q->where('stores.id', $request->store_id);
            });
        }

        $services = $query->get();
        return response()->json(['success' => true, 'data' => $services]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('manage-services') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:services,name',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5',
            'price' => 'required|numeric|min:0',
            'status' => 'nullable|string|in:active,inactive',
            'stores' => 'nullable|array',
            'stores.*' => 'exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $service = Service::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'duration_minutes' => $request->duration_minutes,
            'price' => $request->price,
            'status' => $request->status ?? 'active',
        ]);

        if ($request->has('stores')) {
            $service->stores()->sync($request->stores);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service created successfully',
            'data' => $service->load('stores')
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $service = Service::with('stores')->find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $service]);
    }

    public function update(Request $request, $id)
    {
        if (!$request->user()->hasPermission('manage-services') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:services,name,' . $id,
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:5',
            'price' => 'required|numeric|min:0',
            'status' => 'required|string|in:active,inactive',
            'stores' => 'nullable|array',
            'stores.*' => 'exists:stores,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $service->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'duration_minutes' => $request->duration_minutes,
            'price' => $request->price,
            'status' => $request->status,
        ]);

        if ($request->has('stores')) {
            $service->stores()->sync($request->stores);
        }

        return response()->json([
            'success' => true,
            'message' => 'Service updated successfully',
            'data' => $service->load('stores')
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user()->hasPermission('manage-services') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found'], 404);
        }

        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service deleted successfully'
        ]);
    }
}
