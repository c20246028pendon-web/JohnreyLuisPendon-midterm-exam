<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parking Booking System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="max-w-6xl mx-auto py-10 px-4">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold">Commercial Building Parking Booking System</h1>
                <p class="text-slate-600">Parking slot and ticket management</p>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-4 flex flex-col gap-3 rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700 sm:flex-row sm:items-center sm:justify-between">
                {{ session('success') }}
                <a href="{{ route('dashboard') }}" class="w-fit rounded bg-emerald-700 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-800">
                    Back to dashboard
                </a>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded border border-rose-200 bg-rose-50 px-4 py-3 text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-2">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="mb-4 text-xl font-semibold">Create Ticket</h2>
                <form method="POST" action="{{ route('parking.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium">Driver Name</label>
                        <input name="driver_name" class="w-full rounded border border-slate-300 px-3 py-2" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Vehicle Plate</label>
                        <input name="vehicle_plate" class="w-full rounded border border-slate-300 px-3 py-2" required>
                    </div>
                    <div>
                        <label for="slot_id" class="mb-1 block text-sm font-medium">Available parking slot</label>
                        <select id="slot_id" name="slot_id" class="w-full rounded border border-slate-300 px-3 py-2" required @disabled($slots->isEmpty())>
                            <option value="">Select an available slot</option>
                            @foreach ($slots->groupBy(fn ($slot) => $slot->parkingZone?->zone_name ?? 'Unassigned') as $floorName => $floorSlots)
                                <optgroup label="{{ $floorName }}">
                                    @foreach ($floorSlots as $slot)
                                        <option value="{{ $slot->id }}" @selected(old('slot_id') == $slot->id)>
                                            {{ $slot->slot_number }} · ₱{{ number_format($slot->parkingZone?->hourly_rate ?? 0, 2) }}/hour
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if ($slots->isEmpty())
                            <p class="mt-1 text-sm text-amber-700">No available parking slots. Run the database seeder to add the starter slots.</p>
                        @endif
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="entry_time">Entry time</label>
                        <input
                            id="entry_time"
                            type="text"
                            name="entry_time"
                            placeholder="MM/DD/YYYY HH:MM"
                            pattern="[0-9]{2}/[0-9]{2}/[0-9]{4} ([01][0-9]|2[0-3]):[0-5][0-9]"
                            maxlength="16"
                            value="{{ old('entry_time', now()->format('m/d/Y H:i')) }}"
                            title="Enter the date as MM/DD/YYYY followed by a 24-hour time such as 20:39."
                            class="w-full rounded border border-slate-300 px-3 py-2"
                            required
                        >
                    </div>
                    <button type="submit" class="rounded bg-slate-900 px-4 py-2 font-medium text-white disabled:cursor-not-allowed disabled:opacity-50" @disabled($slots->isEmpty())>Save Ticket</button>
                </form>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="mb-4 text-xl font-semibold">Current Tickets</h2>
                <div class="space-y-3">
                    @forelse ($tickets as $ticket)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-semibold">{{ $ticket->driver?->driver_name }}</p>
                                    <p class="text-sm text-slate-500">Plate: {{ $ticket->vehicle_plate }} | Slot: {{ $ticket->parkingSlot?->slot_number ?? 'N/A' }} · {{ $ticket->parkingSlot?->parkingZone?->zone_name ?? 'Unassigned' }}</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                    {{ $ticket->status }}
                                </span>
                            </div>
                            <div class="mt-3 flex items-center justify-between text-sm text-slate-600">
                                <span>Entry: {{ optional($ticket->entry_time)->format('m/d/Y H:i') }}</span>
                                <span>Fee: ₱{{ number_format($ticket->total_fee, 2) }}</span>
                            </div>
                            @if ($ticket->status === 'active')
                                <form method="POST" action="{{ route('parking.checkout', $ticket) }}" class="mt-3">
                                    @csrf
                                    <button type="submit" class="rounded bg-emerald-600 px-3 py-2 text-sm font-medium text-white">Checkout</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-500">No parking tickets found.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</body>
</html>
