@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <h3>Booking for: {{ $schedule->train->name }} ({{ $schedule->run_date->format('Y-m-d') }})</h3>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form id="bookingForm" action="{{ route('booking.store') }}" method="post">
        @csrf
        <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
        <input type="hidden" name="payment_method" id="payment_method">
        <input type="hidden" name="total_price" id="total_price">
        <input type="hidden" name="journey_date" value="{{ $schedule->run_date->format('Y-m-d') }}">
        <input type="hidden" name="selected_seats" id="selected_seats">

        <div class="d-flex gap-4">
            <!-- Left side: Inputs + extra passengers -->
            <div class="flex-fill">
                <div class="mb-3">
                    <label>Main Passenger Name</label>
                    <input name="name" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Main Passenger Phone</label>
                    <input name="phone" class="form-control" required>
                </div>

                <!-- NEW EMAIL INPUT -->
                <div class="mb-3">
                    <label>Main Passenger Email</label>
                    <input name="email" type="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Class</label>
                    <select name="class" id="classSelect" class="form-select" required>
                        <option value="">Select Class</option>
                        <option value="AC">AC</option>
                        <option value="Berth">Berth</option>
                        <option value="Shovon">Shovon</option>
                        <option value="Shovon Chair">Shovon Chair</option>
                        <option value="First Class">First Class</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Passengers</label>
                    <input type="number" id="passengers" name="passengers" value="1" class="form-control" min="1" max="5" required>
                    <small class="text-muted">Maximum 5 passengers per booking.</small>
                </div>

                <div id="extraPassengers"></div>

                <div class="mb-3 mt-2">
                    <label>Total Price:</label>
                    <input type="text" id="priceDisplay" class="form-control" value="0 Taka" readonly>
                </div>

                <button type="button" class="btn btn-success mt-2" data-bs-toggle="modal" data-bs-target="#paymentModal">Confirm Booking</button>
                <a href="{{ url()->previous() }}" class="btn btn-danger mt-2">Cancel</a>
            </div>

            <!-- Right side: Seat selection -->
            <div class="flex-fill">
                <label>Select Seats:</label>
                <div class="d-flex gap-3">
                    <div id="seatContainerLeft" class="train-coach flex-fill"></div>
                    <div id="seatContainerRight" class="train-coach flex-fill"></div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content p-3">
      <div class="modal-header">
        <h5 class="modal-title">Select Payment Method</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex flex-wrap gap-3">
          <div class="payment-card" data-method="bKash">
            <img src="{{ asset('images/payment/bkash.png') }}" alt="bKash" class="payment-logo">
            <span>bKash</span>
          </div>
          <div class="payment-card" data-method="Nagad">
            <img src="{{ asset('images/payment/nagad.png') }}" alt="Nagad" class="payment-logo">
            <span>Nagad</span>
          </div>
          <div class="payment-card" data-method="Rocket">
            <img src="{{ asset('images/payment/rocket.png') }}" alt="Rocket" class="payment-logo">
            <span>Rocket</span>
          </div>
          <div class="payment-card" data-method="Upay">
            <img src="{{ asset('images/payment/upay.png') }}" alt="Upay" class="payment-logo">
            <span>Upay</span>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="confirmPayment" class="btn btn-primary">Proceed</button>
      </div>
    </div>
  </div>
</div>

<style>
.train-coach { display: flex; flex-direction: column; gap: 12px; }
.seat-row { display: flex; justify-content: start; gap: 8px; }
.seat { width: 50px; height: 50px; border: 2px solid #ccc; border-radius: 6px; text-align: center; line-height: 46px; font-weight: bold; cursor: pointer; transition: 0.2s; }
.seat.available:hover { border-color: #0d6efd; background-color: #d1e7ff; }
.seat.selected { background-color: #198754; color: white; border-color: #198754; }
.seat.unavailable { background-color: #6c757d; color: white; cursor: not-allowed; }

.payment-card { border: 2px solid #ddd; border-radius: 10px; padding: 10px; text-align: center; cursor: pointer; width: 100px; transition: 0.3s; }
.payment-card:hover { border-color: #0d6efd; background-color: #f0f8ff; }
.payment-card.selected { border-color: #0d6efd; background-color: #e7f1ff; }
.payment-logo { width: 50px; height: 50px; margin-bottom: 5px; }

.extra-passenger { border: 1px dashed #ccc; padding: 10px; margin-bottom: 10px; border-radius: 8px; }
</style>

<script>
const ticketPrice = 200;
const passengersInput = document.getElementById('passengers');
const priceDisplay = document.getElementById('priceDisplay');
const totalPriceHidden = document.getElementById('total_price');
const selectedSeatsInput = document.getElementById('selected_seats');
const extraPassengersDiv = document.getElementById('extraPassengers');
const seatContainerLeft = document.getElementById('seatContainerLeft');
const seatContainerRight = document.getElementById('seatContainerRight');

const maxSeats = 100;
const seatsPerRow = 4;
const rows = Math.ceil(maxSeats / seatsPerRow);
const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');
let seatLayout = [];

for (let i = 0; i < rows; i++) {
    const rowLetter = letters[i];
    let rowSeats = [];
    for (let j = 1; j <= seatsPerRow; j++) {
        rowSeats.push(rowLetter + j);
    }
    seatLayout.push(rowSeats);
}

let bookedSeats = []; // Later fetched from server if needed
let selectedSeats = [];

// Render seats into left/right columns
function renderSeats() {
    seatContainerLeft.innerHTML = '';
    seatContainerRight.innerHTML = '';
    seatLayout.forEach((row, idx) => {
        const rowDiv = document.createElement('div');
        rowDiv.classList.add('seat-row');
        row.forEach(seat => {
            const div = document.createElement('div');
            div.classList.add('seat');
            if (bookedSeats.includes(seat)) div.classList.add('unavailable');
            else div.classList.add('available');
            div.textContent = seat;
            div.dataset.seat = seat;
            rowDiv.appendChild(div);
        });
        if (idx < Math.ceil(seatLayout.length / 2)) seatContainerLeft.appendChild(rowDiv);
        else seatContainerRight.appendChild(rowDiv);
    });
}
renderSeats();

// Seat click
function handleSeatClick(e) {
    if (!e.target.classList.contains('seat') || e.target.classList.contains('unavailable')) return;
    const seatId = e.target.dataset.seat;
    const passengerCount = parseInt(passengersInput.value) || 1;

    if (selectedSeats.includes(seatId)) {
        selectedSeats = selectedSeats.filter(s => s !== seatId);
        e.target.classList.remove('selected');
    } else {
        if (selectedSeats.length >= passengerCount) {
            alert("Select seats equal to passenger number.");
            return;
        }
        selectedSeats.push(seatId);
        e.target.classList.add('selected');
    }
    selectedSeatsInput.value = selectedSeats.join(',');
}

seatContainerLeft.addEventListener('click', handleSeatClick);
seatContainerRight.addEventListener('click', handleSeatClick);

// Update price + extra passengers
function updateBooking() {
    let count = parseInt(passengersInput.value) || 1;
    if (count > 5) { alert("Maximum 5 passengers allowed."); passengersInput.value = count = 5; }

    priceDisplay.value = count * ticketPrice + " Taka";
    totalPriceHidden.value = count * ticketPrice;

    // Extra passengers
    extraPassengersDiv.innerHTML = '';
    if (count > 1) {
        for (let i = 2; i <= count; i++) {
            const html = `<div class="extra-passenger">
                <label>Passenger ${i} Name</label>
                <input type="text" name="passenger_names[]" class="form-control" required>
                <label class="mt-2">Passenger ${i} Phone</label>
                <input type="text" name="passenger_phones[]" class="form-control" required>
                <label class="mt-2">Passenger ${i} Email</label>
                <input type="email" name="passenger_emails[]" class="form-control" required>
            </div>`;
            extraPassengersDiv.insertAdjacentHTML('beforeend', html);
        }
    }

    // Adjust selected seats if over passenger count
    if (selectedSeats.length > count) {
        selectedSeats = selectedSeats.slice(0, count);
        selectedSeatsInput.value = selectedSeats.join(',');
        document.querySelectorAll('.seat.selected').forEach(s => s.classList.remove('selected'));
        selectedSeats.forEach(seat => {
            const div = document.querySelector(`.seat[data-seat="${seat}"]`);
            if (div) div.classList.add('selected');
        });
    }
}

passengersInput.addEventListener('input', updateBooking);
updateBooking();

// Payment selection
document.querySelectorAll('.payment-card').forEach(card => {
    card.addEventListener('click', function () {
        document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('payment_method').value = this.getAttribute('data-method');
    });
});

// Confirm booking
document.getElementById('confirmPayment').addEventListener('click', () => {
    const form = document.getElementById('bookingForm');
    if (!form.name.value || !form.phone.value || !form.email.value || !form.class.value || !passengersInput.value) {
        alert("Please fill all main details including email.");
        return;
    }
    if (!document.getElementById('payment_method').value) {
        alert("Select a payment method.");
        return;
    }
    if (selectedSeats.length != parseInt(passengersInput.value)) {
        alert("Please select seats equal to number of passengers.");
        return;
    }

    // Check extra passenger info
    const extraNames = form.querySelectorAll('input[name="passenger_names[]"]');
    const extraPhones = form.querySelectorAll('input[name="passenger_phones[]"]');
    const extraEmails = form.querySelectorAll('input[name="passenger_emails[]"]');
    for (let i = 0; i < extraNames.length; i++) {
        if (!extraNames[i].value || !extraPhones[i].value || !extraEmails[i].value) {
            alert("Fill all extra passenger details including email.");
            return;
        }
    }

    form.submit();
});

</script>
@endsection
