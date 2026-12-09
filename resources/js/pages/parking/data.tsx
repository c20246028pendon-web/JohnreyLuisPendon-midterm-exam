import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { Check, Plus, Search } from 'lucide-react';
import { useState } from 'react';

interface DataColumn {
    key: string;
    label: string;
}

interface DataRow {
    id: number;
    [key: string]: string | number;
}

interface ParkingDataProps {
    title: string;
    description: string;
    columns: DataColumn[];
    rows: DataRow[];
    action?: { label: string; href: string } | null;
    paymentActions?: boolean;
    reservationActions?: boolean;
    [key: string]: unknown;
}

export default function ParkingData() {
    const page = usePage<ParkingDataProps>();
    const { title, description, columns, rows, action, paymentActions, reservationActions } = page.props;
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();
    const filteredRows = rows.filter((row) => Object.values(row).some((value) => String(value).toLowerCase().includes(query)));
    const columnWidth = `${100 / (columns.length + (paymentActions || reservationActions ? 1 : 0))}%`;
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title, href: page.url },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <p className="text-muted-foreground text-xs font-semibold tracking-[0.14em]">PARKING OPERATIONS</p>
                        <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                        <p className="text-muted-foreground text-sm">{description}</p>
                    </div>
                    {action && (
                        <Button asChild>
                            <a href={action.href}>
                                <Plus />
                                {action.label}
                            </a>
                        </Button>
                    )}
                </header>

                <Card className="overflow-hidden">
                    <CardHeader className="gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1">
                            <CardTitle className="text-lg">{title}</CardTitle>
                            <CardDescription>
                                Showing {filteredRows.length} of {rows.length} records.
                            </CardDescription>
                        </div>
                        <div className="relative w-full sm:max-w-xs">
                            <Search className="text-muted-foreground pointer-events-none absolute top-2.5 left-3 size-4" />
                            <Input
                                aria-label={`Search ${title.toLowerCase()}`}
                                className="pl-9"
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Search records..."
                                value={search}
                            />
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full table-fixed text-left text-xs md:text-sm">
                                <thead className="bg-muted/40 text-muted-foreground border-y text-xs font-medium">
                                    <tr>
                                        {columns.map((column) => (
                                            <th key={column.key} className="px-2 py-3 break-words md:px-3" style={{ width: columnWidth }}>
                                                {column.label}
                                            </th>
                                        ))}
                                        {paymentActions && (
                                            <th className="px-2 py-3 text-right md:px-3" style={{ width: columnWidth }}>
                                                Action
                                            </th>
                                        )}
                                        {reservationActions && (
                                            <th className="px-2 py-3 text-right md:px-3" style={{ width: columnWidth }}>
                                                Action
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {filteredRows.length ? (
                                        filteredRows.map((row) => (
                                            <tr key={row.id} className="hover:bg-muted/30 transition-colors">
                                                {columns.map((column) => {
                                                    const value = String(row[column.key] ?? 'Not provided');
                                                    const isStatus = column.key === 'status' || column.key === 'payment_status';

                                                    return (
                                                        <td key={column.key} className="px-2 py-3 break-words md:px-3" style={{ width: columnWidth }}>
                                                            {isStatus ? (
                                                                <Badge
                                                                    variant={
                                                                        ['active', 'available', 'paid'].includes(value.toLowerCase())
                                                                            ? 'default'
                                                                            : 'secondary'
                                                                    }
                                                                >
                                                                    {value}
                                                                </Badge>
                                                            ) : (
                                                                value
                                                            )}
                                                        </td>
                                                    );
                                                })}
                                                {paymentActions && (
                                                    <td className="px-2 py-3 text-right md:px-3" style={{ width: columnWidth }}>
                                                        {String(row.payment_status).toLowerCase() === 'paid' ? (
                                                            <span className="inline-flex items-center gap-1 text-sm text-emerald-700">
                                                                <Check className="size-4" />
                                                                Recorded
                                                            </span>
                                                        ) : (
                                                            <RecordPaymentAction paymentId={row.id} amount={String(row.amount)} />
                                                        )}
                                                    </td>
                                                )}
                                                {reservationActions && (
                                                    <td className="px-6 py-4 text-right">
                                                        {String(row.status).toLowerCase() === 'confirmed' ? (
                                                            <Button
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/parking/reservations/${row.id}/cancel`,
                                                                        {},
                                                                        { preserveScroll: true },
                                                                    )
                                                                }
                                                                size="sm"
                                                                variant="outline"
                                                            >
                                                                Cancel
                                                            </Button>
                                                        ) : (
                                                            <span className="text-muted-foreground">No action</span>
                                                        )}
                                                    </td>
                                                )}
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td
                                                colSpan={columns.length + (paymentActions || reservationActions ? 1 : 0)}
                                                className="text-muted-foreground px-6 py-14 text-center"
                                            >
                                                {query ? 'No matching records.' : `No ${title.toLowerCase()} records yet.`}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

function RecordPaymentAction({ paymentId, amount }: { paymentId: number; amount: string }) {
    const [method, setMethod] = useState('cash');
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    function recordPayment() {
        setProcessing(true);
        router.post(
            `/parking/payments/${paymentId}/record`,
            { payment_method: method },
            {
                preserveScroll: true,
                onSuccess: () => setOpen(false),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    Record payment
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Confirm payment received</DialogTitle>
                    <DialogDescription>
                        Record the {amount} payment after it has been collected. This does not charge a wallet or bank account.
                    </DialogDescription>
                </DialogHeader>
                <div className="space-y-2">
                    <label className="text-sm font-medium" htmlFor={`payment-method-${paymentId}`}>
                        Payment method
                    </label>
                    <Select value={method} onValueChange={setMethod}>
                        <SelectTrigger id={`payment-method-${paymentId}`}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="cash">Cash</SelectItem>
                            <SelectItem value="gcash">GCash</SelectItem>
                            <SelectItem value="bank_transfer">Bank transfer</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <DialogFooter>
                    <Button disabled={processing} onClick={recordPayment}>
                        {processing ? 'Recording...' : 'Confirm payment'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
