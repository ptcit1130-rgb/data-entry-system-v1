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
import { columns } from "@/pages/stock-in-item-history/column";
import { StockInHistory } from "@/types/stock-in-history";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import { index } from "@/routes/stock-in-histories";
import { formatDate } from "@/lib/format-date";
import { show as showItemHistory } from "@/routes/stock-in-item-histories";

type Props = { 
    stock_in_history: StockInHistory 
};

export default function Page({ stock_in_history }: Props) {
    const [sorting, setSorting]                   = useState<SortingState>([]);
    const [columnFilters, setColumnFilters]       = useState<ColumnFiltersState>([]);
    const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection]         = useState({});

    const tableColumns = columns({
        onView: (item) => router.visit(showItemHistory.url(item.uuid)),
    });

    const table = useTable({
        features,
        data: stock_in_history.stock_in_item_histories ?? [],
        columns: tableColumns,
        onSortingChange: setSorting,
        onColumnFiltersChange: setColumnFilters,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        state: { sorting, columnFilters, columnVisibility, rowSelection },
    });

    return (
        <>
            <Head title="Stock in item history" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "Stock in histories", href: index() },
                    ]}
                />
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Stock in item history
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {stock_in_history.event} on{" "}
                        {formatDate(stock_in_history.created_at)}
                        {stock_in_history.user && (
                            <> by {stock_in_history.user.name}</>
                        )}
                    </p>
                </div>
                <div className="flex items-center justify-between gap-5">
                    <Input
                        placeholder="Filter product code..."
                        className="max-w-sm"
                        value={(table.getColumn("product_code")?.getFilterValue() as string) ?? ""}
                        onChange={(e) => table.getColumn("product_code")?.setFilterValue(e.target.value)}
                    />
                    <DataTableViewOptions table={table} />
                </div>
                <DataTable table={table} />
            </div>
        </>
    );
}
