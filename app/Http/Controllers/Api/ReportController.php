<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function dashboard(Request $request)
    {
        $query = Appointment::query();

        // Staff scope: non-admins can only see their own store's report metrics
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

        // Fetch counts
        $appointments = $query->get();

        $total = $appointments->count();
        $completed = $appointments->where('status', 'completed')->count();
        $pending = $appointments->where('status', 'pending')->count();
        $cancelled = $appointments->where('status', 'cancelled')->count();
        $noShow = $appointments->where('status', 'no-show')->count();

        // Add additional insights (e.g. appointments by service type, and appointments by doctor)
        $byService = $appointments->groupBy('service.name')->map(function ($group) {
            return $group->count();
        });

        $byDoctor = $appointments->groupBy('employee.name')->map(function ($group) {
            return $group->count();
        });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total' => $total,
                    'completed' => $completed,
                    'pending' => $pending,
                    'cancelled' => $cancelled,
                    'no_show' => $noShow,
                ],
                'by_service' => $byService,
                'by_doctor' => $byDoctor,
            ]
        ]);
    }
}
