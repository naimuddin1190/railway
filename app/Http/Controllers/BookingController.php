<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\TrainSchedule;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketMail;

class BookingController extends Controller
{
    // Show booking form
    public function create(TrainSchedule $schedule)
    {
        return view('booking.create', compact('schedule'));
    }

    // Store booking
    public function store(Request $request)
    {
        $data = $request->validate([
            'schedule_id' => 'required|exists:train_schedules,id',
            'name' => 'required|string',
            'phone' => 'required|string',
            'email' => 'required|email', // ✅ added email validation
            'class' => 'required|string',
            'passengers' => 'required|integer|min:1|max:5',
            'selected_seats' => 'required|string',
        ]);

        $schedule = TrainSchedule::with('train')->findOrFail($data['schedule_id']);

        // Map user-selected class to actual database seat column
        $classColumnMap = [
            'AC' => 'seats_ac',
            'Berth' => 'seats_sleeper',
            'Shovon' => 'seats_general',
            'Shovon Chair' => 'seats_general',
            'First Class' => 'seats_ac',
        ];

        $selectedClass = $data['class'];
        $class_column = $classColumnMap[$selectedClass] ?? 'seats_ac';

        // Seat availability check
        if ($schedule->$class_column < $data['passengers']) {
            return back()->with('error', '❌ Not enough seats available in ' . $selectedClass . ' class.');
        }

        DB::transaction(function () use ($data, $schedule, &$booking, $selectedClass, $class_column, $request) {
            $schedule->decrement($class_column, $data['passengers']);

            // Extra passengers
            $extra_passengers = [];
            $names = $request->input('passenger_names', []);
            $phones = $request->input('passenger_phones', []);
            for ($i = 0; $i < count($names); $i++) {
                $extra_passengers[] = ['name' => $names[$i], 'phone' => $phones[$i]];
            }

            // Create Booking
            $booking = Booking::create([
                'pnr' => strtoupper(uniqid('PNR')),
                'schedule_id' => $data['schedule_id'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'], // ✅ add email in booking table
                'class' => $selectedClass,
                'passengers' => $data['passengers'],
                'status' => 'confirmed',
                'extra_passengers' => $extra_passengers,
                'selected_seats' => explode(',', $data['selected_seats']),
            ]);

            $ticketPrice = $schedule->train->class_rates[$selectedClass] ?? 200;
            Ticket::create([
                'booking_id' => $booking->id,
                'passenger_name' => $data['name'],
                'class' => $selectedClass,
                'quantity' => $data['passengers'],
                'total_price' => $data['passengers'] * $ticketPrice,
            ]);
        });

        // Generate PDF
        $pdf = PDF::loadView('booking.ticket_pdf', [
            'booking' => $booking,
            'ticket' => $booking->ticket
        ]);

        // ✅ Send ticket via email
        Mail::to($data['email'])->send(new TicketMail($booking, $pdf));

        // Redirect to ticket page
        return redirect()->route('booking.ticket', $booking->pnr)
                         ->with('success', '✅ Booking successful! Ticket sent to your email.');
    }

    // Show ticket by PNR
    public function ticket($pnr)
    {
        $booking = Booking::with('schedule.train', 'ticket')->where('pnr', $pnr)->firstOrFail();
        return view('booking.ticket', compact('booking'));
    }

    // Download ticket PDF
    public function downloadTicket($pnr)
    {
        $booking = Booking::with('schedule.train', 'ticket')->where('pnr', $pnr)->firstOrFail();
        $ticket = $booking->ticket;

        $pdf = PDF::loadView('booking.ticket_pdf', compact('booking', 'ticket'));
        return $pdf->download('ticket_' . $booking->pnr . '.pdf');
    }
}
