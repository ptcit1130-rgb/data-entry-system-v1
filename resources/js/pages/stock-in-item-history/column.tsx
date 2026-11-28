import { DataTableFeatures } from "@/components/data-table/features";
import { StockInItemHistory } from "@/types/stock-in-item-history";
import { createColumnHelper } from "@tanstack/react-table";
import { Button } from "@/components/ui/button";
import { ArrowUpDown } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";
import { Checkbox } from "@/components/ui/checkbox";
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem,
  DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Eye, MoreHorizontal } from "lucide-react";

type columnProps = {
  onView: (item: StockInItemHistory) => void;
};

const columnHelper = createColumnHelper<DataTableFeatures, StockInItemHistory>();

const sortable = (label: string) => ({ column }: { column: any }) => (
  <Button variant="ghost" className="-ml-3"
    onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
    {label}<ArrowUpDown className="ml-2 h-4 w-4" />
  </Button>
);

export const columns = ({ onView }: columnProps) => columnHelper.columns([
  columnHelper.accessor((r) => r.product_item?.product_code ?? "", { id: "product_code", header: sortable("Product Code") }),
  columnHelper.accessor((r) => r.product_item?.description ?? "", { id: "description", header: sortable("Description") }),
  columnHelper.accessor((r) => r.product_item?.product_category?.sku ?? "", { id: "sku", header: sortable("Sku") }),
  columnHelper.accessor("unit_of_measure", { header: sortable("Unit of Measure") }),
  columnHelper.accessor("tagging", {
    header: sortable("Tagging"),
    cell: ({ getValue }) => getValue() || <span className="text-muted-foreground">—</span>,
  }),
  columnHelper.accessor("total_boxes", {
    header: sortable("Total boxes"),
    cell: ({ getValue }) => <span className="tabular-nums">{getValue().toLocaleString("en-US")}</span>,
  }),
  columnHelper.accessor("manufactured", { header: sortable("Manufactured"), cell: ({ row }) => formatDate(row.original.manufactured) }),
  columnHelper.accessor("expiration", { header: sortable("Expiration"), cell: ({ row }) => formatDate(row.original.expiration) }),
  columnHelper.accessor("status", { header: sortable("Status"), cell: ({ row }) => <StatusBadge status={row.original.status} /> }),
  columnHelper.display({
      id: "racks",
      header: "Racks",
      cell: ({ row }) => {
        const racks = row.original.total_box_distributes ?? [];
        return racks.length
          ? <span className="text-sm">{racks.map((r) => r.rack_number).join(", ")}</span>
          : <span className="text-muted-foreground">—</span>;
      },
    }),

    columnHelper.display({
      id: "actions",
      cell: ({ row }) => (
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
            <DropdownMenuItem onClick={() => onView(row.original)}>
              <Eye /> View Rack
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      ),
    }),
]);
