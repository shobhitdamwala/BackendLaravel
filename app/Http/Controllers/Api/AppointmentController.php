<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Room;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['customer', 'store', 'room', 'service', 'employee']);

        // Staff scope: non-admins can only see their own store's appointments
        if (!$request->user()->isSuperAdmin() && !$request->user()->hasPermission('manage-companies')) {
            if ($request->user()->store_id) {
                $query->where('store_id', $request->user()->store_id);
            }
        }

        // Apply filters
        if ($request->has('store_id')) {
            $query->where('store_id', $request->store_id);
        }

        if ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Sort by date and start_time
        $appointments = $query->orderBy('date')->orderBy('start_time')->get();

        return response()->json(['success' => true, 'data' => $appointments]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // Customer details - either customer_id or registration info
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required_without:customer_id|string|max:255',
            'customer_email' => 'required_without:customer_id|email',
            'customer_phone' => 'required_without:customer_id|string|max:20',
            
            // Appointment details
            'store_id' => 'required|exists:stores,id',
            'room_id' => 'required|exists:rooms,id',
            'service_id' => 'required|exists:services,id',
            'employee_id' => 'required|exists:users,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // 1. Resolve Customer (create if new)
        $customerId = $request->customer_id;
        if (!$customerId) {
            $customer = Customer::where('email', $request->customer_email)->first();
            if (!$customer) {
                $customer = Customer::create([
                    'name' => $request->customer_name,
                    'email' => $request->customer_email,
                    'phone' => $request->customer_phone,
                    'status' => 'active',
                ]);
            }
            $customerId = $customer->id;
        }

        // 2. Load and validate relations
        $store = Store::find($request->store_id);
        $doctor = User::find($request->employee_id);
        
        // Validate doctor belongs to the store
        if ($doctor->store_id != $store->id) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor does not work at the specified store'
            ], 422);
        }

        // Validate service is offered at the store
        if (!$store->services()->where('services.id', $request->service_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'The selected service is not offered at this store'
            ], 422);
        }

        // Validate doctor is capable of performing this service
        if (!$doctor->services()->where('services.id', $request->service_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor does not perform this service'
            ], 422);
        }

        // 3. Compute duration and end time
        $service = $store->services()->where('services.id', $request->service_id)->first();
        $startTime = Carbon::createFromFormat('H:i', $request->start_time);
        $endTime = (clone $startTime)->addMinutes($service->duration_minutes);
        
        $startTimeStr = $startTime->format('H:i:s');
        $endTimeStr = $endTime->format('H:i:s');

        // 4. Validate Room Overlap Conflicts
        $roomConflict = Appointment::where('room_id', $request->room_id)
            ->whereDate('date', $request->date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTimeStr, $endTimeStr) {
                $query->where(function ($q) use ($startTimeStr, $endTimeStr) {
                    $q->where('start_time', '<', $endTimeStr)
                      ->where('end_time', '>', $startTimeStr);
                });
            })->exists();

        if ($roomConflict) {
            return response()->json([
                'success' => false,
                'message' => 'The selected room is already booked for this time slot.'
            ], 409);
        }

        // 5. Validate Doctor Overlap Conflicts
        $doctorConflict = Appointment::where('employee_id', $request->employee_id)
            ->whereDate('date', $request->date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTimeStr, $endTimeStr) {
                $query->where(function ($q) use ($startTimeStr, $endTimeStr) {
                    $q->where('start_time', '<', $endTimeStr)
                      ->where('end_time', '>', $startTimeStr);
                });
            })->exists();

        if ($doctorConflict) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor is already booked for this time slot.'
            ], 409);
        }

        // 6. Create Appointment
        $appointment = Appointment::create([
            'customer_id' => $customerId,
            'store_id' => $request->store_id,
            'room_id' => $request->room_id,
            'service_id' => $request->service_id,
            'employee_id' => $request->employee_id,
            'date' => $request->date,
            'start_time' => $startTimeStr,
            'end_time' => $endTimeStr,
            'status' => 'pending',
            'notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Appointment booked successfully',
            'data' => $appointment->load(['customer', 'store', 'room', 'service', 'employee'])
        ], 201);
    }

    public function show($id)
    {
        $appointment = Appointment::with(['customer', 'store', 'room', 'service', 'employee'])->find($id);

        if (!$appointment) {
            return response()->json(['success' => false, 'message' => 'Appointment not found'], 404);
        }

        return response()->json(['success' => true, 'data' => $appointment]);
    }

    public function update(Request $request, $id)
    {
        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json(['success' => false, 'message' => 'Appointment not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'room_id' => 'required|exists:rooms,id',
            'employee_id' => 'required|exists:users,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Validate doctor belongs to the store
        $doctor = User::find($request->employee_id);
        if ($doctor->store_id != $appointment->store_id) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor does not work at this store'
            ], 422);
        }

        // Validate doctor capability
        if (!$doctor->services()->where('services.id', $appointment->service_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor does not perform this service'
            ], 422);
        }

        // Compute end time based on original service duration
        $service = $appointment->service;
        $startTime = Carbon::createFromFormat('H:i', $request->start_time);
        $endTime = (clone $startTime)->addMinutes($service->duration_minutes);
        
        $startTimeStr = $startTime->format('H:i:s');
        $endTimeStr = $endTime->format('H:i:s');

        // Validate Room overlap (excluding current appointment)
        $roomConflict = Appointment::where('room_id', $request->room_id)
            ->where('id', '!=', $id)
            ->whereDate('date', $request->date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTimeStr, $endTimeStr) {
                $query->where(function ($q) use ($startTimeStr, $endTimeStr) {
                    $q->where('start_time', '<', $endTimeStr)
                      ->where('end_time', '>', $startTimeStr);
                });
            })->exists();

        if ($roomConflict) {
            return response()->json([
                'success' => false,
                'message' => 'The selected room is already booked for this time slot.'
            ], 409);
        }

        // Validate Doctor overlap (excluding current appointment)
        $doctorConflict = Appointment::where('employee_id', $request->employee_id)
            ->where('id', '!=', $id)
            ->whereDate('date', $request->date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTimeStr, $endTimeStr) {
                $query->where(function ($q) use ($startTimeStr, $endTimeStr) {
                    $q->where('start_time', '<', $endTimeStr)
                      ->where('end_time', '>', $startTimeStr);
                });
            })->exists();

        if ($doctorConflict) {
            return response()->json([
                'success' => false,
                'message' => 'The selected doctor is already booked for this time slot.'
            ], 409);
        }

        $appointment->update([
            'room_id' => $request->room_id,
            'employee_id' => $request->employee_id,
            'date' => $request->date,
            'start_time' => $startTimeStr,
            'end_time' => $endTimeStr,
            'notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Appointment updated successfully',
            'data' => $appointment->load(['customer', 'store', 'room', 'service', 'employee'])
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json(['success' => false, 'message' => 'Appointment not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:pending,completed,cancelled,no-show',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $appointment->update([
            'status' => $request->status
        ]);

        return response()->json([
            'success' => true,
            'message' => "Appointment status updated to {$request->status}",
            'data' => $appointment->load(['customer', 'store', 'room', 'service', 'employee'])
        ]);
    }
}
