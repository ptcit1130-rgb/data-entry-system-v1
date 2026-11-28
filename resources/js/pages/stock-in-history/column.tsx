import { DataTableFeatures } from "@/components/data-table/features";
import { Checkbox } from "@/components/ui/checkbox";
import { StockInHistory } from "@/types/stock-in-history";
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
import {
    ArrowUpDown,
    Eye,
    MoreHorizontal,
} from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, StockInHistory>();

type columnProps = {
  onView: (stockInHistory: StockInHistory) => void;
}

export const columns = ({ onView }: columnProps) => columnHelper.columns([
    columnHelper.display({
        id: "select",
        header: ({ table }) => (
            <Checkbox
                checked={
                    table.getIsAllPageRowsSelected() ||
                    (table.getIsSomePageRowsSelected() && "indeterminate")
                }
                onCheckedChange={(value) =>
                    table.toggleAllPageRowsSelected(!!value)
                }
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
    columnHelper.accessor((row) => row.stock_in.transaction_number ?? "", {
        id: "transaction_number",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Transaction Number (Ts no.)
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
    }),
    columnHelper.accessor((row) => row.stock_in.source ?? "", {
        id: "source",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Source
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
    }),
    columnHelper.accessor((row) => row.stock_in.transaction_type_in ?? "", {
        id: "transaction_type_in",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Transaction Type In
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
    }),
    columnHelper.accessor((row) => row.stock_in.recieved ?? "", {
        id: "recieved",
        header: ({ column }) => (
        <Button variant="ghost" className="-ml-3" onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
            Received
            <ArrowUpDown className="ml-2 h-4 w-4" />
        </Button>
        ),
        cell: ({ row }) => formatDate(row.original.stock_in.recieved),
    }),
    columnHelper.accessor((row) => row.stock_in.status ?? "", {
        id: "status",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Status
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
        cell: ({ row }) => (
            <StatusBadge status={row.original.stock_in.status} />
        ),
        /** exact match instead of the default "includesString" */
        filterFn: (row, columnId, filterValue) =>
            !filterValue || row.getValue(columnId) === filterValue,
    }),
    columnHelper.accessor((row) => row.stock_in.remarks ?? "", {
        id: "remarks",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Remarks
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
        cell: ({ row }) => (
            <StatusBadge status={row.original.stock_in.remarks} />
        ),
        /** exact match instead of the default "includesString" */
        filterFn: (row, columnId, filterValue) =>
            !filterValue || row.getValue(columnId) === filterValue,
    }),
    columnHelper.accessor((row) => row.stock_in.commit ?? "", {
        id: "commit",
        header: ({ column }) => {
            return (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Commit
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            );
        },
        cell: ({ row }) => (
            <StatusBadge status={row.original.stock_in.commit} />
        ),
        /** exact match instead of the default "includesString" */
        filterFn: (row, columnId, filterValue) =>
            !filterValue || row.getValue(columnId) === filterValue,
    }),
    columnHelper.accessor("event", {
        header: "Event",
        cell: ({ row }) => <StatusBadge status={row.original.event} />,
    }),
    columnHelper.accessor("created_at", {
        header: "Date",
        cell: ({ row }) => formatDate(row.original.created_at),
    }),
    columnHelper.display({
        id: "actions",
        cell: ({ row }) => {
            const stockInHistory = row.original;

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
                        <DropdownMenuItem onClick={() => onView(stockInHistory)}>
                            <Eye /> Preview
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            );
        },
    }),
]);
