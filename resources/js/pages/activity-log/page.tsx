import {
    useTable,
    type ColumnFiltersState,
    type ColumnVisibilityState,
    type SortingState,
} from "@tanstack/react-table";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { Head } from "@inertiajs/react";
import { useState } from "react";
import { features } from "@/components/data-table/features";
import { columns } from "@/pages/activity-log/column";
import { ActivityLog } from "@/types/activity-log";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";

type Props = { activity_logs: ActivityLog[] };

export default function Page({ activity_logs }: Props) {
    const [sorting, setSorting]                   = useState<SortingState>([]);
    const [columnFilters, setColumnFilters]       = useState<ColumnFiltersState>([]);
    const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection]         = useState({});
    const [selected, setSelected]                 = useState<ActivityLog | null>(null);

    const table = useTable({
        features,
        data: activity_logs ?? [],
        columns: columns({ onView: setSelected }),
        onSortingChange: setSorting,
        onColumnFiltersChange: setColumnFilters,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        state: { sorting, columnFilters, columnVisibility, rowSelection },
    });

    const changes = (selected?.attribute_changes ?? selected?.properties ?? {}) as {
        attributes?: Record<string, unknown>;
        old?: Record<string, unknown>;
    };
    const attributes = changes.attributes ?? {};
    const old = changes.old ?? {};
    const keys = Object.keys(attributes);
    const extra = Object.entries(selected?.properties ?? {}).filter(
        ([k]) => k !== "attributes" && k !== "old",
    );

    return (
        <>
            <Head title="Activity logs" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "Activity logs", href: "#" },
                    ]}
                />
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">Activity logs</h1>
                    <p className="text-sm text-muted-foreground">Who did what, and when.</p>
                </div>
                <div className="flex items-center justify-between gap-5">
                    <Input
                        placeholder="Filter by user..."
                        className="max-w-sm"
                        value={(table.getColumn("causer")?.getFilterValue() as string) ?? ""}
                        onChange={(e) => table.getColumn("causer")?.setFilterValue(e.target.value)}
                    />
                    <DataTableViewOptions table={table} />
                </div>
                <DataTable table={table} />
            </div>

            <Dialog open={!!selected} onOpenChange={(o) => !o && setSelected(null)}>
                <DialogContent className="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>{selected?.description}</DialogTitle>
                        <DialogDescription>
                            {selected?.causer ?? "System"} · {selected?.subject_type} #{selected?.subject_id}
                        </DialogDescription>
                    </DialogHeader>

                    {keys.length > 0 && (
                        <div className="max-h-80 overflow-auto rounded-md border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted text-left">
                                    <tr>
                                        <th className="p-2">Field</th>
                                        <th className="p-2">Old</th>
                                        <th className="p-2">New</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {keys.map((k) => (
                                        <tr key={k} className="border-t align-top">
                                            <td className="p-2 font-medium">{k}</td>
                                            <td className="p-2 break-all text-muted-foreground">
                                                {old[k] === undefined ? "—" : JSON.stringify(old[k])}
                                            </td>
                                            <td className="p-2 break-all">{JSON.stringify(attributes[k])}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {extra.length > 0 && (
                        <pre className="max-h-48 overflow-auto rounded-md bg-muted p-2 text-xs">
                            {JSON.stringify(Object.fromEntries(extra), null, 2)}
                        </pre>
                    )}

                    {keys.length === 0 && extra.length === 0 && (
                        <p className="text-sm text-muted-foreground">No details recorded.</p>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}