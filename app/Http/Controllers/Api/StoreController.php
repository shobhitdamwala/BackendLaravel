<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('manage-stores') && !$request->user()->isSuperAdmin()) {
            // If they are store admins, they can only view their own store
            if ($request->user()->role->slug === 'store-admin' || $request->user()->role->slug === 'doctor-employee') {
                $stores = Store::where('id', $request->user()->store_id)->get();
                return response()->json(['success' => true, 'data' => $stores]);
            }
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $query = Store::query();

        if ($request->has('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        $stores = $query->with('company')->get();
        return response()->json(['success' => true, 'data' => $stores]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('manage-stores') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'company_id' => 'required|exists:companies,id',
            'name' => 'required|string|max:255|unique:stores,name',
            'country' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $store = Store::create([
            'company_id' => $request->company_id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'country' => $request->country,
            'city' => $request->city,
            'address' => $request->address,
            'phone' => $request->phone,
            'email' => $request->email,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Store created successfully',
            'data' => $store
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $store = Store::with('company')->find($id);

        if (!$store) {
            return response()->json(['success' => false, 'message' => 'Store not found'], 404);
        }

        // Access check
        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-stores')) {
            if ($request->user()->store_id != $id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        return response()->json(['success' => true, 'data' => $store]);
    }

    public function update(Request $request, $id)
    {
        $store = Store::find($id);

        if (!$store) {
            return response()->json(['success' => false, 'message' => 'Store not found'], 404);
        }

        // Access check
        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-stores')) {
            if ($request->user()->store_id != $id || $request->user()->role->slug !== 'store-admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:stores,name,' . $id,
            'country' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'status' => 'required|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $store->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'country' => $request->country,
            'city' => $request->city,
            'address' => $request->address,
            'phone' => $request->phone,
            'email' => $request->email,
            'status' => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Store updated successfully',
            'data' => $store
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-stores')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $store = Store::find($id);

        if (!$store) {
            return response()->json(['success' => false, 'message' => 'Store not found'], 404);
        }

        $store->delete();

        return response()->json([
            'success' => true,
            'message' => 'Store deleted successfully'
        ]);
    }
}
