import { DataTableFeatures } from "@/components/data-table/features";
import { StatusBadge } from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { formatDate } from "@/lib/format-date";
import { ActivityLog } from "@/types/activity-log";
import { createColumnHelper } from "@tanstack/react-table";
import { ArrowUpDown, Eye } from "lucide-react";

const columnHelper = createColumnHelper<DataTableFeatures, ActivityLog>();

const sortable = (label: string) => ({ column }: { column: any }) => (
  <Button variant="ghost" className="-ml-3"
    onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}>
    {label}<ArrowUpDown className="ml-2 h-4 w-4" />
  </Button>
);

export const columns = ({ onView }: { onView: (a: ActivityLog) => void }) =>
  columnHelper.columns([
    columnHelper.accessor("created_at", { header: sortable("Date"), cell: ({ row }) => formatDate(row.original.created_at) }),
    columnHelper.accessor((r) => r.causer ?? "System", { id: "causer", header: sortable("User") }),
    columnHelper.accessor("log_name", { header: sortable("Module"), cell: ({ getValue }) => getValue() ?? "—" }),
    columnHelper.accessor("description", { header: sortable("Action"), cell: ({ row }) => <StatusBadge status={row.original.description} /> }),
    columnHelper.accessor((r) => r.subject_type ? `${r.subject_type} #${r.subject_id}` : "", { id: "subject", header: sortable("Subject") }),
    columnHelper.display({
      id: "actions",
      cell: ({ row }) => (
        <Button variant="ghost" size="sm" onClick={() => onView(row.original)}><Eye /> Details</Button>
      ),
    }),
  ]);