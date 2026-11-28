import {
    useTable,
    type ColumnFiltersState,
    type ColumnVisibilityState,
    type SortingState,
} from "@tanstack/react-table";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { Head, router } from "@inertiajs/react";
import { useState } from "react";
import { features } from "@/components/data-table/features";
import { columns } from "@/pages/stock-out-history/column";
import { StockOutHistory } from "@/types/stock-out-history";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import { show } from "@/routes/stock-out-histories";

type Props = {
    stock_out_history: StockOutHistory[];
};

export default function Page({ stock_out_history }: Props) {
    const [sorting, setSorting] = useState<SortingState>([]);
    const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
    const [columnVisibility, setColumnVisibility] =
        useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection] = useState({});

    const tableColumns = columns({
        onView: (history) => router.visit(show.url(history.uuid)),
    });

    const table = useTable({
        features,
        data: stock_out_history,
        columns: tableColumns,
        onSortingChange: setSorting,
        onColumnFiltersChange: setColumnFilters,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        state: { sorting, columnFilters, columnVisibility, rowSelection },
    });

    return (
        <>
            <Head title="Stock out histories" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "Stock out", href: "#" },
                    ]}
                />
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        List of Stock out histories
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        View only stock out history records.
                    </p>
                </div>
                <div className="flex items-center justify-between gap-5">
                    <Input
                        placeholder="Filter withdrawal slip number..."
                        className="max-w-sm"
                        value={
                            (table
                                .getColumn("widrawal_slip_number")
                                ?.getFilterValue() as string) ?? ""
                        }
                        onChange={(e) =>
                            table
                                .getColumn("widrawal_slip_number")
                                ?.setFilterValue(e.target.value)
                        }
                    />
                    <DataTableViewOptions table={table} />
                </div>
                <DataTable table={table} />
            </div>
        </>
    );
}
