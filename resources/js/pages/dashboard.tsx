import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { CarFront, CircleDollarSign, Download, LogOut, MapPin, Plus, Search, TicketCheck } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

interface TicketRow {
    id: number;
    driver_name: string;
    vehicle_plate: string;
    zone_name: string;
    slot_number: string | number;
    entry_time: string;
    total_fee: number | string | null;
    status: string;
}

export default function Dashboard() {
    const { tickets = [] } = usePage<{ tickets?: TicketRow[] }>().props;
    const [search, setSearch] = useState('');
    const [processingTicketId, setProcessingTicketId] = useState<number | null>(null);
    const query = search.trim().toLowerCase();
    const filteredTickets = tickets.filter((ticket) =>
        [ticket.driver_name, ticket.vehicle_plate, ticket.zone_name, String(ticket.slot_number), ticket.status].some((value) =>
            value.toLowerCase().includes(query),
        ),
    );
    const activeCount = tickets.filter((ticket) => ticket.status === 'active').length;
    const zoneCount = new Set(tickets.map((ticket) => ticket.zone_name).filter((zone) => zone !== 'Unassigned')).size;
    const totalFees = tickets.reduce((total, ticket) => total + Number(ticket.total_fee ?? 0), 0);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <p className="text-muted-foreground text-xs font-semibold tracking-[0.14em]">PARKING OPERATIONS</p>
                        <h1 className="text-2xl font-semibold tracking-tight">Dashboard</h1>
                        <p className="text-muted-foreground text-sm">A live view of tickets and activity across your parking facility.</p>
                    </div>
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Button asChild variant="outline">
                            <a href="/parking/reports/export">
                                <Download />
                                Generate report
                            </a>
                        </Button>
                        <Button asChild>
                            <a href="/parking">
                                <Plus />
                                Create ticket
                            </a>
                        </Button>
                    </div>
                </header>

                <section aria-label="Parking summary" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Tickets on record</CardTitle>
                            <TicketCheck className="text-muted-foreground size-4" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-semibold tabular-nums">{tickets.length}</p>
                            <p className="text-muted-foreground mt-1 text-xs">All recorded parking sessions</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Active vehicles</CardTitle>
                            <CarFront className="size-4 text-emerald-600" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-semibold tabular-nums">{activeCount}</p>
                            <p className="text-muted-foreground mt-1 text-xs">Currently parked</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Zones in use</CardTitle>
                            <MapPin className="size-4 text-sky-700" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-semibold tabular-nums">{zoneCount}</p>
                            <p className="text-muted-foreground mt-1 text-xs">Zones with ticket activity</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Fees recorded</CardTitle>
                            <CircleDollarSign className="size-4 text-amber-700" />
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-semibold tabular-nums">₱{totalFees.toFixed(2)}</p>
                            <p className="text-muted-foreground mt-1 text-xs">Total fees across these tickets</p>
                        </CardContent>
                    </Card>
                </section>

                <Card className="overflow-hidden">
                    <CardHeader className="gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <CardTitle className="text-lg">Parking tickets</CardTitle>
                            <CardDescription>Search and review the latest parking sessions.</CardDescription>
                        </div>
                        <div className="relative w-full sm:max-w-xs">
                            <Search className="text-muted-foreground pointer-events-none absolute top-2.5 left-3 size-4" />
                            <Input
                                aria-label="Search parking tickets"
                                className="pl-9"
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Search driver, plate, zone..."
                                value={search}
                            />
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[850px] text-left text-sm">
                                <thead className="bg-muted/40 text-muted-foreground border-y text-xs font-medium">
                                    <tr>
                                        <th className="px-6 py-3">Driver</th>
                                        <th className="px-6 py-3">Vehicle plate</th>
                                        <th className="px-6 py-3">Zone</th>
                                        <th className="px-6 py-3">Slot</th>
                                        <th className="px-6 py-3">Entry time</th>
                                        <th className="px-6 py-3 text-right">Fee</th>
                                        <th className="px-6 py-3">Status</th>
                                        <th className="px-6 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {filteredTickets.length > 0 ? (
                                        filteredTickets.map((ticket) => (
                                            <tr key={ticket.id} className="hover:bg-muted/30 transition-colors">
                                                <td className="px-6 py-4 font-medium">{ticket.driver_name}</td>
                                                <td className="px-6 py-4 font-mono text-xs">{ticket.vehicle_plate}</td>
                                                <td className="px-6 py-4">{ticket.zone_name}</td>
                                                <td className="px-6 py-4">{ticket.slot_number}</td>
                                                <td className="text-muted-foreground px-6 py-4">{ticket.entry_time}</td>
                                                <td className="px-6 py-4 text-right tabular-nums">₱{Number(ticket.total_fee ?? 0).toFixed(2)}</td>
                                                <td className="px-6 py-4">
                                                    <Badge variant={ticket.status === 'active' ? 'default' : 'secondary'}>{ticket.status}</Badge>
                                                </td>
                                                <td className="px-6 py-4 text-right">
                                                    {ticket.status === 'active' ? (
                                                        <Button
                                                            disabled={processingTicketId === ticket.id}
                                                            onClick={() => {
                                                                setProcessingTicketId(ticket.id);
                                                                router.post(
                                                                    `/parking/${ticket.id}/checkout`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                        onFinish: () => setProcessingTicketId(null),
                                                                    },
                                                                );
                                                            }}
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <LogOut />
                                                            {processingTicketId === ticket.id ? 'Checking out' : 'Check out'}
                                                        </Button>
                                                    ) : (
                                                        <span className="text-muted-foreground">Complete</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan={8} className="px-6 py-14 text-center">
                                                <div className="mx-auto flex max-w-sm flex-col items-center gap-3">
                                                    <div className="bg-muted rounded-full p-3">
                                                        <TicketCheck className="text-muted-foreground size-5" />
                                                    </div>
                                                    <div className="space-y-1">
                                                        <p className="font-medium">{query ? 'No matching tickets' : 'No parking tickets yet'}</p>
                                                        <p className="text-muted-foreground text-sm">
                                                            {query
                                                                ? 'Try another driver, plate, or zone.'
                                                                : 'Create a ticket to start tracking parking activity.'}
                                                        </p>
                                                    </div>
                                                    {!query && (
                                                        <Button asChild size="sm" variant="outline">
                                                            <a href="/parking">Create first ticket</a>
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="text-muted-foreground border-t px-6 py-3 text-xs">
                            Showing {filteredTickets.length} of {tickets.length} tickets
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
