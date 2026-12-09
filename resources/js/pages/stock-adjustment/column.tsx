import { DataTableFeatures } from "@/components/data-table/features";
import { Checkbox } from "@/components/ui/checkbox";
import { StockAdjustment } from "@/types/stock-adjustemt";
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
import { ArrowUpDown, EyeIcon, MoreHorizontal, PencilIcon, Trash2Icon } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, StockAdjustment>();

type columnProps = {
  onEdit  : (stockAdjustment: StockAdjustment) => void;
  onDelete: (stockAdjustment: StockAdjustment) => void;
  onView  : (stockAdjustment: StockAdjustment) => void;
  canAdmin: boolean;
}

const sortableHeader = (label: string) =>
  ({ column }: { column: any }) => (
    <Button variant="ghost" className="-ml-3" onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
      {label}
      <ArrowUpDown className="ml-2 h-4 w-4" />
    </Button>
  );

export const columns = ({ onEdit, onDelete, onView, canAdmin }: columnProps) =>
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
    columnHelper.accessor("transaction_number", {
      header: sortableHeader("Transaction Number (Ts no.)"),
    }),
    columnHelper.accessor("widrawal_slip", {
      header: sortableHeader("Widrawal Slip"),
    }),
    columnHelper.accessor("date", {
      header: sortableHeader("Date"),
      cell: ({ row }) => formatDate(row.original.date),
    }),
    columnHelper.accessor("remarks", {
      header: sortableHeader("Remarks"),
      cell: ({ row }) => row.original.remarks ?? "—",
    }),
    columnHelper.accessor("status", {
      header: sortableHeader("Status"),
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
      /** exact match instead of the default "includesString" */
      filterFn: (row, columnId, filterValue) => !filterValue || row.getValue(columnId) === filterValue,
    }),
    ...(canAdmin ? [
      columnHelper.display({
        id: "actions",
        cell: ({ row }) => {
          const stockAdjustment = row.original;

          return (
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="ghost" className="h-8 w-8 p-0">
                  <span className="sr-only">Open menu</span>
                  <MoreHorizontal className="h-4 w-4" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end">
                <DropdownMenuLabel className="text-muted-foreground">
                  Actions
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem onClick={() => onEdit(stockAdjustment)}>
                  <PencilIcon /> Edit
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => onView(stockAdjustment)}>
                  <EyeIcon /> View
                </DropdownMenuItem>
                <DropdownMenuItem onClick={() => onDelete(stockAdjustment)}>
                  <Trash2Icon /> Delete
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          );
        },
      }),
    ] : []),
  ]);