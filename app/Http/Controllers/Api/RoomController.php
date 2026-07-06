<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('manage-rooms') && !$request->user()->isSuperAdmin()) {
            // Store staff can view rooms at their store
            if ($request->user()->store_id) {
                $rooms = Room::where('store_id', $request->user()->store_id)->get();
                return response()->json(['success' => true, 'data' => $rooms]);
            }
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $query = Room::query();

        if ($request->has('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        $rooms = $query->with('store')->get();
        return response()->json(['success' => true, 'data' => $rooms]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('manage-rooms') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Store Admins can only add rooms to their own store
        if (!$request->user()->isSuperAdmin() && $request->user()->role->slug === 'store-admin' && $request->user()->store_id != $request->store_id) {
            return response()->json(['success' => false, 'message' => 'Cannot add room to a different store'], 403);
        }

        $room = Room::create($request->only(['store_id', 'name', 'type', 'status']));

        return response()->json([
            'success' => true,
            'message' => 'Room created successfully',
            'data' => $room
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $room = Room::with('store')->find($id);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-rooms')) {
            if ($request->user()->store_id != $room->store_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        return response()->json(['success' => true, 'data' => $room]);
    }

    public function update(Request $request, $id)
    {
        $room = Room::find($id);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-rooms')) {
            if ($request->user()->store_id != $room->store_id || $request->user()->role->slug !== 'store-admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
            'status' => 'required|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $room->update($request->only(['name', 'type', 'status']));

        return response()->json([
            'success' => true,
            'message' => 'Room updated successfully',
            'data' => $room
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $room = Room::find($id);

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-rooms')) {
            if ($request->user()->store_id != $room->store_id || $request->user()->role->slug !== 'store-admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $room->delete();

        return response()->json([
            'success' => true,
            'message' => 'Room deleted successfully'
        ]);
    }
}
