import { DataTableFeatures } from "@/components/data-table/features";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { User } from "@/types/user";
import { createColumnHelper } from "@tanstack/react-table";
import {
    ArrowUpDown,
    MoreHorizontal,
    PencilIcon,
    Trash2Icon,
} from "lucide-react";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, User>();

type columnProps = {
    onEdit: (user: User) => void;
    onDelete: (user: User) => void;
};

export const columns = ({ onEdit, onDelete }: columnProps) =>
    columnHelper.columns([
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
        columnHelper.accessor("name", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Name
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => getValue() || "—",
        }),
        columnHelper.accessor("email", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    email
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => getValue() || "—",
        }),
        columnHelper.accessor("role", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Role <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => (
                <span className="capitalize">{getValue() ?? "—"}</span>
            ),
        }),
        columnHelper.accessor((row) => row.tenant_branch?.name ?? "", {
            id: "tenant_branch",
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Tenant Branch <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => getValue() || "—",
        }),
        columnHelper.accessor(
            (row) => row.tenant_branch?.complete_address ?? "",
            {
                id: "address",
                header: ({ column }) => (
                    <Button
                        variant="ghost"
                        className="-ml-3"
                        onClick={() =>
                            column.toggleSorting(column.getIsSorted() === "asc")
                        }
                    >
                        Address <ArrowUpDown className="ml-2 h-4 w-4" />
                    </Button>
                ),
                cell: ({ getValue }) => getValue() || "—",
            },
        ),
        columnHelper.accessor("email_verified_at", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Email Verified At
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => {
                const value = getValue();
                return value ? formatDate(value) : "—";
            },
        }),
        columnHelper.accessor("created_at", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Created At
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => {
                const value = getValue();
                return value ? formatDate(value) : "—";
            },
        }),
        columnHelper.accessor("updated_at", {
            header: ({ column }) => (
                <Button
                    variant="ghost"
                    className="-ml-3"
                    onClick={() =>
                        column.toggleSorting(column.getIsSorted() === "asc")
                    }
                >
                    Updated At
                    <ArrowUpDown className="ml-2 h-4 w-4" />
                </Button>
            ),
            cell: ({ getValue }) => {
                const value = getValue();
                return value ? formatDate(value) : "—";
            },
        }),
        columnHelper.display({
            id: "actions",
            cell: ({ row }) => {
                const branch = row.original;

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
                            <DropdownMenuItem onClick={() => onEdit(branch)}>
                                <PencilIcon /> Edit
                            </DropdownMenuItem>
                            <DropdownMenuItem onClick={() => onDelete(branch)}>
                                <Trash2Icon /> Delete
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                );
            },
        }),
    ]);
