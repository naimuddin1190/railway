<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your Train Ticket</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 650px;
            margin: 30px auto;
            background-color: #ffffff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #0066cc;
            text-align: center;
            margin-bottom: 10px;
        }
        p {
            font-size: 15px;
            line-height: 1.6;
        }
        .details {
            background-color: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            border: 1px solid #e0e0e0;
        }
        .details strong {
            color: #444;
        }
        .btn {
            display: inline-block;
            background-color: #0066cc;
            color: #ffffff !important;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            margin-top: 20px;
            font-weight: bold;
        }
        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 13px;
            color: #777;
        }
        .highlight {
            color: #0066cc;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>🚆 Railway Management System</h2>

        <p>Dear <strong>{{ $booking->name }}</strong>,</p>
        <p>Thank you for booking your journey with us! Your train ticket has been successfully confirmed. Below are your booking details:</p>

        @php
            $per_ticket_price = 200;
            $total_price = $booking->passengers * $per_ticket_price;
        @endphp

        <div class="details">
            <p><strong>PNR:</strong> {{ $booking->pnr }}</p>
            <p><strong>Train:</strong> {{ $booking->schedule->train->name ?? 'N/A' }}</p>
            <p><strong>Departure Time:</strong> {{ $booking->schedule->departure_time ?? 'N/A' }}</p>
            <p><strong>Class:</strong> {{ $booking->class }}</p>
            <p><strong>Passengers:</strong> {{ $booking->passengers }}</p>
            <p><strong>Seats:</strong> {{ implode(', ', $booking->selected_seats ?? []) }}</p>
            <p><strong>Fare (Per Ticket):</strong> ৳{{ number_format($per_ticket_price, 2) }}</p>
            <p><strong>Total Fare:</strong> ৳{{ number_format($total_price, 2) }}</p>
        </div>

        <p>You can also download your ticket from the button below:</p>

        <div style="text-align:center;">
            <a href="{{ url('/download-ticket/'.$booking->pnr) }}" class="btn">⬇️ Download Ticket (PDF)</a>
        </div>

        <p class="footer">
            This ticket is auto-generated. Please carry a valid photo ID during your journey.<br>
            Thank you for choosing <span class="highlight">Railway Management System</span>! 🚄
        </p>
    </div>
</body>
</html>
