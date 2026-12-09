import { DataTableFeatures } from "@/components/data-table/features";
import { Checkbox } from "@/components/ui/checkbox";
import { createColumnHelper } from "@tanstack/react-table";
import { Button } from "@/components/ui/button";
import { ArrowUpDown } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";
import { StockBadOrder } from "@/types/stock-bad-order";

const columnHelper = createColumnHelper<DataTableFeatures, StockBadOrder>();

const sortableHeader = (label: string) =>
  ({ column }: { column: any }) => (
    <Button variant="ghost" className="-ml-3" onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
      {label}
      <ArrowUpDown className="ml-2 h-4 w-4" />
    </Button>
  );

export const columns = () =>
  columnHelper.columns([
    columnHelper.display({
      id: "select",
      header: ({ table }) => (
        <Checkbox
          checked={table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && "indeterminate")}
          onCheckedChange={(v) => table.toggleAllPageRowsSelected(!!v)}
          aria-label="Select all"
        />
      ),
      cell: ({ row }) => (
        <Checkbox checked={row.getIsSelected()} onCheckedChange={(v) => row.toggleSelected(!!v)} aria-label="Select row" />
      ),
      enableSorting: false,
      enableHiding: false,
    }),
    columnHelper.accessor((row) => row.stock_adjustment_item?.stock_adjustment?.transaction_number ?? "", {
      id: "transaction_number",
      header: sortableHeader("Adjustment (Ts no.)"),
    }),
    columnHelper.accessor((row) => row.stock_adjustment_item?.stock_adjustment?.widrawal_slip ?? "", {
      id: "widrawal_slip",
      header: sortableHeader("Withdrawal Slip"),
    }),
    columnHelper.accessor("product_code", { header: sortableHeader("Product Code") }),
    columnHelper.accessor("expiration", {
      header: sortableHeader("Expiration"),
      cell: ({ row }) => formatDate(row.original.expiration),
    }),
    columnHelper.accessor("box_damaged", {
      header: sortableHeader("Box Damaged"),
      cell: ({ getValue }) => <span className="tabular-nums">{Number(getValue()).toLocaleString("en-US")}</span>,
    }),
    columnHelper.accessor("status", {
      header: sortableHeader("Status"),
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
      filterFn: (row, columnId, filterValue) => !filterValue || row.getValue(columnId) === filterValue,
    }),
  ]);