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
import { columns } from "@/pages/stock-out-item-history/column";
import { StockOutHistory } from "@/types/stock-out-history";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import { index } from "@/routes/stock-out-histories";
import { show as showItemHistory } from "@/routes/stock-out-item-histories";
import { formatDate } from "@/lib/format-date";

type Props = {
    stock_out_history: StockOutHistory;
};

export default function Page({ stock_out_history }: Props) {
    const [sorting, setSorting] = useState<SortingState>([]);
    const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
    const [columnVisibility, setColumnVisibility] =
        useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection] = useState({});

    const tableColumns = columns({
        onView: (item) => router.visit(showItemHistory.url(item.uuid)),
    });

    const table = useTable({
        features,
        data: stock_out_history.stock_out_item_histories ?? [],
        columns: tableColumns,
        onSortingChange: setSorting,
        onColumnFiltersChange: setColumnFilters,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        state: { sorting, columnFilters, columnVisibility, rowSelection },
    });

    return (
        <>
            <Head title="Stock out item history" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "Stock out histories", href: index() },
                        {
                            title:
                                stock_out_history.snapshot
                                    ?.widrawal_slip_number ?? "Details",
                            href: "#",
                        },
                    ]}
                />
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Stock out item history
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {stock_out_history.snapshot?.widrawal_slip_number} ·{" "}
                        {stock_out_history.event} on{" "}
                        {formatDate(stock_out_history.created_at)}
                        {stock_out_history.user && (
                            <> by {stock_out_history.user.name}</>
                        )}
                    </p>
                </div>
                <div className="flex items-center justify-between gap-5">
                    <Input
                        placeholder="Filter product code..."
                        className="max-w-sm"
                        value={
                            (table
                                .getColumn("product_code")
                                ?.getFilterValue() as string) ?? ""
                        }
                        onChange={(e) =>
                            table
                                .getColumn("product_code")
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
