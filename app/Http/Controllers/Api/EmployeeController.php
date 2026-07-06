<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('manage-employees') && !$request->user()->isSuperAdmin()) {
            // Employees can view staff at their own store
            if ($request->user()->store_id) {
                $query = User::where('store_id', $request->user()->store_id);
            } else {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        } else {
            $query = User::query();
        }

        // Filters
        if ($request->has('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        if ($request->has('role')) {
            $query->whereHas('role', function ($q) use ($request) {
                $q->where('slug', $request->role);
            });
        }

        if ($request->has('service_id')) {
            $query->whereHas('services', function ($q) use ($request) {
                $q->where('services.id', $request->service_id);
            });
        }

        $employees = $query->with(['role', 'store', 'services'])->get();
        return response()->json(['success' => true, 'data' => $employees]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('manage-employees') && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'role_id' => 'required|exists:roles,id',
            'store_id' => 'nullable|exists:stores,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive',
            'services' => 'nullable|array',
            'services.*' => 'exists:services,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Store Admins can only add users to their own store
        if (!$request->user()->isSuperAdmin() && $request->user()->role->slug === 'store-admin') {
            if ($request->user()->store_id != $request->store_id) {
                return response()->json(['success' => false, 'message' => 'Cannot add employee to a different store'], 403);
            }
        }

        $employee = User::create([
            'role_id' => $request->role_id,
            'store_id' => $request->store_id,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'status' => $request->status ?? 'active',
        ]);

        if ($request->has('services')) {
            $employee->services()->sync($request->services);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee created successfully',
            'data' => $employee->load(['role', 'store', 'services'])
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $employee = User::with(['role', 'store', 'services'])->find($id);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-employees')) {
            if ($request->user()->store_id != $employee->store_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        return response()->json(['success' => true, 'data' => $employee]);
    }

    public function update(Request $request, $id)
    {
        $employee = User::find($id);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-employees')) {
            if ($request->user()->store_id != $employee->store_id || $request->user()->role->slug !== 'store-admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'role_id' => 'required|exists:roles,id',
            'store_id' => 'nullable|exists:stores,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
            'services' => 'nullable|array',
            'services.*' => 'exists:services,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Store Admins can only assign users to their own store
        if (!$request->user()->isSuperAdmin() && $request->user()->role->slug === 'store-admin') {
            if ($request->user()->store_id != $request->store_id || $request->user()->store_id != $employee->store_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized store assignment changes'], 403);
            }
        }

        $data = [
            'role_id' => $request->role_id,
            'store_id' => $request->store_id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => $request->status,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $employee->update($data);

        if ($request->has('services')) {
            $employee->services()->sync($request->services);
        }

        return response()->json([
            'success' => true,
            'message' => 'Employee updated successfully',
            'data' => $employee->load(['role', 'store', 'services'])
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $employee = User::find($id);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found'], 404);
        }

        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-employees')) {
            if ($request->user()->store_id != $employee->store_id || $request->user()->role->slug !== 'store-admin') {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
        }

        if ($employee->id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Cannot delete your own account'], 400);
        }

        $employee->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee deleted successfully'
        ]);
    }
}
