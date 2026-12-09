import { DataTableFeatures } from "@/components/data-table/features";
import { Checkbox } from "@/components/ui/checkbox";
import { createColumnHelper } from "@tanstack/react-table";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Button } from "@/components/ui/button";
import { ArrowUpDown, MoreHorizontal, PencilIcon, Trash2Icon } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";
import { StockAdjustmentItem } from "@/types/stock-adjustment-item";

const columnHelper = createColumnHelper<DataTableFeatures, StockAdjustmentItem>();

type columnProps = {
  onEdit: (item: StockAdjustmentItem) => void;
  onDelete: (item: StockAdjustmentItem) => void;
  canAdmin: boolean;
};

const sortableHeader = (label: string) =>
  ({ column }: { column: any }) => (
    <Button variant="ghost" className="-ml-3" onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
      {label}
      <ArrowUpDown className="ml-2 h-4 w-4" />
    </Button>
  );

export const columns = ({ onEdit, onDelete, canAdmin }: columnProps) =>
  columnHelper.columns([
    columnHelper.display({
      id: "select",
      header: ({ table }) => (
        <Checkbox
          checked={table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && "indeterminate")}
          onCheckedChange={(value) => table.toggleAllPageRowsSelected(!!value)}
          aria-label="Select all"
        />
      ),
      cell: ({ row }) => (
        <Checkbox
          checked={row.getIsSelected()}
          onCheckedChange={(value) => row.toggleSelected(!!value)}
          aria-label="Select row"
        />
      ),
      enableSorting: false,
      enableHiding: false,
    }),
    columnHelper.accessor((row) => row.stock_out_item?.stock_out?.widrawal_slip_number ?? "", {
      id: "widrawal_slip_number",
      header: sortableHeader("Withdrawal Slip No."),
    }),
    columnHelper.accessor("product_code", { header: sortableHeader("Product Code") }),
    columnHelper.accessor((row) => row.stock_in_item?.stock_in?.transaction_number ?? "", {
      id: "stock_in_transaction",
      header: sortableHeader("Replaced from (Ts no.)"),
    }),
    columnHelper.accessor("tagging", {
      header: sortableHeader("Tagging"),
      cell: ({ getValue }) => getValue() || "—",
    }),
    columnHelper.accessor("rack_number", {
      header: sortableHeader("Rack Number"),
      cell: ({ getValue }) => getValue() || "—",
    }),
    columnHelper.accessor("expiration", {
      header: sortableHeader("Expiration"),
      cell: ({ row }) => formatDate(row.original.expiration),
    }),
    columnHelper.accessor("box_adjustment", {
      header: sortableHeader("Box Adjustment"),
      cell: ({ getValue }) => <span className="tabular-nums">{Number(getValue()).toLocaleString("en-US")}</span>,
    }),
    columnHelper.accessor("status", {
      header: sortableHeader("Status"),
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
      filterFn: (row, columnId, filterValue) => !filterValue || row.getValue(columnId) === filterValue,
    }),
    ...(canAdmin ? [
      columnHelper.display({
        id: "actions",
        cell: ({ row }) => {
          const item = row.original;
          return (
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" className="h-8 w-8 p-0">
                  <span className="sr-only">Open menu</span>
                  <MoreHorizontal className="h-4 w-4" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuLabel className="text-muted-foreground">Actions</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem onClick={() => onEdit(item)}>
                  <PencilIcon /> Edit
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => onDelete(item)}>
                  <Trash2Icon /> Delete
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          );
        },
      }),
    ] : []),
  ]);