import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CalendarPlus } from 'lucide-react';
import type { FormEvent } from 'react';

interface SlotOption {
    id: number;
    slot_number: string;
    zone_name: string;
    hourly_rate: number;
}

interface ReservationFormProps {
    slots: SlotOption[];
    defaultStart: string;
    defaultEnd: string;
    minimumStart: string;
}

export default function CreateReservation({ slots, defaultStart, defaultEnd, minimumStart }: ReservationFormProps) {
    const form = useForm({
        driver_name: '',
        vehicle_plate: '',
        parking_slot_id: '',
        starts_at: defaultStart,
        ends_at: defaultEnd,
    });
    const slotsByFloor = slots.reduce<Record<string, SlotOption[]>>((groups, slot) => {
        (groups[slot.zone_name] ??= []).push(slot);
        return groups;
    }, {});
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Reservations', href: '/parking/reservations' },
        { title: 'Reserve a slot', href: '/parking/reservations/create' },
    ];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/parking/reservations');
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Reserve a parking slot" />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex items-center gap-3">
                    <Button asChild size="icon" variant="outline" aria-label="Back to reservations">
                        <Link href="/parking/reservations">
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <div>
                        <p className="text-muted-foreground text-xs font-semibold tracking-[0.14em]">PARKING OPERATIONS</p>
                        <h1 className="text-2xl font-semibold tracking-tight">Reserve a parking slot</h1>
                    </div>
                </header>

                <Card>
                    <CardHeader>
                        <CardTitle>Reservation details</CardTitle>
                        <CardDescription>Choose an available slot and the time window you need.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {slots.length ? (
                            <form className="grid gap-5 sm:grid-cols-2" onSubmit={submit}>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium" htmlFor="driver_name">
                                        Driver name
                                    </label>
                                    <Input
                                        id="driver_name"
                                        value={form.data.driver_name}
                                        onChange={(event) => form.setData('driver_name', event.target.value)}
                                        required
                                    />
                                    {form.errors.driver_name && <p className="text-destructive text-sm">{form.errors.driver_name}</p>}
                                </div>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium" htmlFor="vehicle_plate">
                                        Vehicle plate
                                    </label>
                                    <Input
                                        id="vehicle_plate"
                                        value={form.data.vehicle_plate}
                                        onChange={(event) => form.setData('vehicle_plate', event.target.value)}
                                        required
                                    />
                                    {form.errors.vehicle_plate && <p className="text-destructive text-sm">{form.errors.vehicle_plate}</p>}
                                </div>
                                <div className="space-y-2 sm:col-span-2">
                                    <label className="text-sm font-medium" htmlFor="parking_slot_id">
                                        Available floor and slot
                                    </label>
                                    <Select value={form.data.parking_slot_id} onValueChange={(value) => form.setData('parking_slot_id', value)}>
                                        <SelectTrigger id="parking_slot_id">
                                            <SelectValue placeholder="Choose a slot" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {Object.entries(slotsByFloor).map(([floor, floorSlots]) => (
                                                <SelectGroup key={floor}>
                                                    <SelectLabel>{floor}</SelectLabel>
                                                    {floorSlots.map((slot) => (
                                                        <SelectItem key={slot.id} value={String(slot.id)}>
                                                            {slot.slot_number} · PHP {slot.hourly_rate.toFixed(2)}/hour
                                                        </SelectItem>
                                                    ))}
                                                </SelectGroup>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    {form.errors.parking_slot_id && <p className="text-destructive text-sm">{form.errors.parking_slot_id}</p>}
                                </div>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium" htmlFor="starts_at">
                                        Reservation starts
                                    </label>
                                    <Input
                                        id="starts_at"
                                        min={minimumStart}
                                        onChange={(event) => form.setData('starts_at', event.target.value)}
                                        type="datetime-local"
                                        value={form.data.starts_at}
                                        required
                                    />
                                    {form.errors.starts_at && <p className="text-destructive text-sm">{form.errors.starts_at}</p>}
                                </div>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium" htmlFor="ends_at">
                                        Reservation ends
                                    </label>
                                    <Input
                                        id="ends_at"
                                        min={form.data.starts_at}
                                        onChange={(event) => form.setData('ends_at', event.target.value)}
                                        type="datetime-local"
                                        value={form.data.ends_at}
                                        required
                                    />
                                    {form.errors.ends_at && <p className="text-destructive text-sm">{form.errors.ends_at}</p>}
                                </div>
                                <div className="flex justify-end gap-3 pt-2 sm:col-span-2">
                                    <Button asChild type="button" variant="outline">
                                        <Link href="/parking/reservations">Cancel</Link>
                                    </Button>
                                    <Button disabled={form.processing} type="submit">
                                        <CalendarPlus />
                                        {form.processing ? 'Reserving...' : 'Confirm reservation'}
                                    </Button>
                                </div>
                            </form>
                        ) : (
                            <div className="space-y-4 py-4">
                                <p className="text-muted-foreground text-sm">There are no available slots to reserve right now.</p>
                                <Button asChild variant="outline">
                                    <Link href="/parking/slots">View parking slots</Link>
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
