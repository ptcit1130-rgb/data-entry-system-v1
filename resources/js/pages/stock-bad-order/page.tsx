import {
  useTable,
  type ColumnFiltersState,
  type ColumnVisibilityState,
  type SortingState,
} from "@tanstack/react-table";
import { Head } from "@inertiajs/react";
import { useState } from "react";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { index as stockBadOrderIndex } from "@/routes/stock-bad-orders";
import { Input } from "@/components/ui/input";
import { features } from "@/components/data-table/features";
import { DataTable } from "@/components/data-table/data-table";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { columns } from "@/pages/stock-bad-order/column";
import { StockBadOrder } from "@/types/stock-bad-order";

type Props = { stock_bad_orders: StockBadOrder[] };

export default function Page({ stock_bad_orders }: Props) {
  const [sorting, setSorting] = useState<SortingState>([]);
  const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
  const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
  const [rowSelection, setRowSelection] = useState({});

  const table = useTable({
    features,
    data: stock_bad_orders,
    columns: columns(),
    onSortingChange: setSorting,
    onColumnFiltersChange: setColumnFilters,
    onColumnVisibilityChange: setColumnVisibility,
    onRowSelectionChange: setRowSelection,
    state: { sorting, columnFilters, columnVisibility, rowSelection },
  });

  return (
    <>
      <Head title="Stock bad orders" />
      <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <Breadcrumbs
          breadcrumbs={[
            { title: "Dashboard", href: dashboard() },
            { title: "Bad orders", href: stockBadOrderIndex() },
          ]}
        />
        <div>
          <div className="space-y-1">
            <h1 className="text-2xl font-semibold tracking-tight">List of Stock bad orders</h1>
            <p className="text-sm text-muted-foreground">
              Damaged boxes recorded automatically from stock adjustment items.
            </p>
          </div>
          <div className="flex items-center justify-between gap-5 py-4">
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
      </div>
    </>
  );
}

Page.layout = {
  breadcrumbs: [{ title: "Bad orders", href: stockBadOrderIndex() }],
};