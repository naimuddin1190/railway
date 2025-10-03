<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TrainSchedule;
use Carbon\Carbon;

class TrainController extends Controller
{
    public function schedule(Request $request)
    {
        $cities = [
            'Dhaka','Chattogram',"Cox's Bazar",'Khulna','Sylhet','Rajshahi',
            'Comilla','Feni','Bogra','Narsingdi'
        ];

        $query = TrainSchedule::with('train');

        // From & To filter
        if ($request->filled('from') && $request->filled('to')) {
            $query->whereHas('train', function($q) use ($request) {
                $q->where('source', $request->from)
                  ->where('destination', $request->to);
            });
        }

        // Allowed dates: today + next 3 days
        $allowedDates = collect(range(0, 3))->map(function($i) {
            return Carbon::today()->addDays($i)->toDateString();
        });

        $error = null;

        if ($request->filled('date')) {
            if ($allowedDates->contains($request->date)) {
                $query->where('run_date', $request->date);
            } else {
                
                $error = '❌ No Train Available.';
                
                $query = collect(); 
            }
        } else {
            // Default: today
            $query->where('run_date', Carbon::today()->toDateString());
        }

        $schedules = $query instanceof \Illuminate\Support\Collection ? $query : $query->get();

        return view('trains.schedule', compact('schedules','cities','error'));
    }
}
