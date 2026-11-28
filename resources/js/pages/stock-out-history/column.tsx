import { DataTableFeatures } from "@/components/data-table/features";
import { StockOutHistory } from "@/types/stock-out-history";
import { createColumnHelper } from "@tanstack/react-table";
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem,
  DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Button } from "@/components/ui/button";
import { ArrowUpDown, Eye, MoreHorizontal } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, StockOutHistory>();

const sortable = (label: string) => ({ column }: { column: any }) => (
  <Button variant="ghost" className="-ml-3"
    onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
    {label}<ArrowUpDown className="ml-2 h-4 w-4" />
  </Button>
);

export const columns = ({ onView }: { onView: (h: StockOutHistory) => void }) =>
  columnHelper.columns([
    columnHelper.accessor((r) => r.snapshot?.widrawal_slip_number ?? "", { id: "widrawal_slip_number", header: sortable("Widrawal Slip Number") }),
    columnHelper.accessor((r) => r.snapshot?.delivery_slip_number ?? "", { id: "delivery_slip_number", header: sortable("Delivery Slip Number") }),
    columnHelper.accessor((r) => r.snapshot?.distributor ?? "", { id: "distributor", header: sortable("Distributor") }),
    columnHelper.accessor((r) => r.snapshot?.branch ?? "", { id: "branch", header: sortable("Branch"), cell: ({ getValue }) => getValue() || "—" }),
    columnHelper.accessor((r) => r.snapshot?.transaction_type_out ?? "", { id: "transaction_type_out", header: sortable("Transaction Type Out") }),
    columnHelper.accessor((r) => r.snapshot?.date_released ?? "", { id: "date_released", header: sortable("Released"), cell: ({ getValue }) => formatDate(getValue()) }),
    columnHelper.accessor("event", { header: "Event", cell: ({ row }) => <StatusBadge status={row.original.event} /> }),
    columnHelper.accessor("created_at", { header: "Date", cell: ({ row }) => formatDate(row.original.created_at) }),
    columnHelper.display({
      id: "actions",
      cell: ({ row }) => (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button variant="ghost" className="h-8 w-8 p-0">
                <MoreHorizontal className="h-4 w-4" /></Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem onClick={() => onView(row.original)}><Eye /> Preview</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      ),
    }),
  ]);