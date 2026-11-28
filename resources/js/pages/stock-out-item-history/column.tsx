import { DataTableFeatures } from "@/components/data-table/features";
import { StockOutItemHistory } from "@/types/stock-out-item-history/inde";
import { createColumnHelper } from "@tanstack/react-table";
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem,
  DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Button } from "@/components/ui/button";
import { StatusBadge } from "@/components/status-badge";
import { ArrowUpDown, Eye, MoreHorizontal } from "lucide-react";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, StockOutItemHistory>();

const sortable = (label: string) => ({ column }: { column: any }) => (
  <Button variant="ghost" className="-ml-3"
    onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
    {label}<ArrowUpDown className="ml-2 h-4 w-4" />
  </Button>
);

export const columns = ({ onView }: { onView: (i: StockOutItemHistory) => void }) =>
  columnHelper.columns([
    columnHelper.accessor((r) => r.product_item?.product_code ?? "", { id: "product_code", header: sortable("Product Code") }),
    columnHelper.accessor((r) => r.product_item?.description ?? "", { id: "description", header: sortable("Description") }),
    columnHelper.accessor((r) => r.product_item?.product_category?.sku ?? "", { id: "sku", header: sortable("Sku") }),
    columnHelper.accessor("tagging", { header: sortable("Tagging"), cell: ({ getValue }) => getValue() || "—" }),
    columnHelper.accessor("total_boxes", { header: sortable("Total boxes"), cell: ({ getValue }) => <span className="tabular-nums">{getValue().toLocaleString("en-US")}</span> }),
    columnHelper.accessor("expiration", { header: sortable("Expiration"), cell: ({ getValue }) => (getValue() ? formatDate(getValue()!) : "—") }),
    columnHelper.display({
      id: "racks",
      header: "Racks released",
      cell: ({ row }) => {
        const racks = row.original.total_box_distributes ?? [];
        return racks.length
          ? <span className="text-sm">{racks.map((r) => `${r.rack_number} (${r.boxes})`).join(", ")}</span>
          : "—";
      },
    }),
    columnHelper.accessor("status", { header: sortable("Status"), cell: ({ row }) => <StatusBadge status={row.original.status} /> }),
    columnHelper.display({
      id: "actions",
      cell: ({ row }) => (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button variant="ghost" className="h-8 w-8 p-0"><MoreHorizontal className="h-4 w-4" /></Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem onClick={() => onView(row.original)}><Eye /> View Rack</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      ),
    }),
  ]);