import { DataTableFeatures } from "@/components/data-table/features";
import { StockInUnpostRequest } from "@/types/stock-in-unpost-request";
import { createColumnHelper } from "@tanstack/react-table";
import { Button } from "@/components/ui/button";
import { CheckCircle2Icon, XCircleIcon } from "lucide-react";
import { StatusBadge } from "@/components/status-badge";
import { formatDate } from "@/lib/format-date";

const columnHelper = createColumnHelper<DataTableFeatures, StockInUnpostRequest>();

type columnProps = {
  onApprove: (r: StockInUnpostRequest) => void;
  onReject: (r: StockInUnpostRequest) => void;
};

export const columns = ({ onApprove, onReject }: columnProps) =>
  columnHelper.columns([
    columnHelper.accessor((r) => r.stock_in?.transaction_number, {
      id: "transaction_number",
      header: "Transaction No.",
    }),
    columnHelper.accessor("reason", { header: "Reason" }),
    columnHelper.accessor((r) => r.requester?.name ?? "—", { id: "requested_by", header: "Requested by" }),
    columnHelper.accessor((r) => r.reviewer?.name ?? "—", { id: "reviewed_by", header: "Reviewed by" }),
    columnHelper.accessor("review_note", {
      header: "Review note",
      cell: ({ row }) => {
        const note = row.original.review_note;

        return note ? (
          <span className="block max-w-xs whitespace-normal break-words text-sm" title={note}>
            {note}
          </span>
        ) : (
          <span className="text-muted-foreground">—</span>
        );
      },
    }),
    columnHelper.accessor("reviewed_at", {
      header: "Reviewed at",
      cell: ({ row }) => (row.original.reviewed_at ? formatDate(row.original.reviewed_at) : "—"),
    }),
    columnHelper.accessor("status", {
      header: "Status",
      cell: ({ row }) => <StatusBadge status={row.original.status} />,
      filterFn: (row, id, v) => !v || row.getValue(id) === v,
    }),
    columnHelper.display({
      id: "actions",
      cell: ({ row }) => {
        const r = row.original;
        if (r.status !== "Pending") return null;

        return (
          <div className="flex gap-2">
            <Button size="sm" onClick={() => onApprove(r)}>
              <CheckCircle2Icon /> Accept
            </Button>
            <Button size="sm" variant="outline" onClick={() => onReject(r)}>
              <XCircleIcon /> Reject
            </Button>
          </div>
        );
      },
    }),
  ]);