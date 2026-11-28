import {
  useTable,
  type ColumnFiltersState,
  type ColumnVisibilityState,
  type SortingState,
} from "@tanstack/react-table";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { Head, router } from "@inertiajs/react";
import { useState } from "react";
import { features } from "@/components/data-table/features";
import { columns } from "@/pages/stock-in-unpost-request/column";
import { StockInUnpostRequest } from "@/types/stock-in-unpost-request";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import { approve, reject } from "@/routes/stock-in-unpost-requests";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import InputError from "@/components/input-error";
import {
  AlertDialog, AlertDialogCancel, AlertDialogContent, AlertDialogDescription,
  AlertDialogFooter, AlertDialogHeader, AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
  Dialog, DialogClose, DialogContent, DialogDescription,
  DialogFooter, DialogHeader, DialogTitle,
} from "@/components/ui/dialog";
import { CheckCircle2Icon, XCircleIcon } from "lucide-react";

type Props = {
  stock_in_unpost_request: StockInUnpostRequest[];
}

export default function Page({ stock_in_unpost_request }: Props) {
  const [sorting, setSorting] = useState<SortingState>([]);
  const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
  const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
  const [rowSelection, setRowSelection] = useState({});

  const [approveTarget, setApproveTarget] = useState<StockInUnpostRequest | null>(null);
  const [rejectTarget, setRejectTarget] = useState<StockInUnpostRequest | null>(null);
  const [note, setNote] = useState("");
  const [noteError, setNoteError] = useState<string>();
  const [busy, setBusy] = useState(false);

  const tableColumns = columns({
    onApprove: setApproveTarget,
    onReject: (r) => { setNote(""); setNoteError(undefined); setRejectTarget(r); },
  });

  const confirmApprove = () => approveTarget && router.patch(approve.url(approveTarget.id), {}, {
    preserveScroll: true,
    onStart: () => setBusy(true),
    onSuccess: () => setApproveTarget(null),
    onFinish: () => setBusy(false),
  });

  const confirmReject = () => {
    if (!rejectTarget) return;
    if (!note.trim()) return setNoteError("Please provide a reason for rejecting.");
    router.patch(reject.url(rejectTarget.id), { review_note: note }, {
      preserveScroll: true,
      onStart: () => setBusy(true),
      onSuccess: () => setRejectTarget(null),
      onError: (e) => setNoteError(e.review_note),
      onFinish: () => setBusy(false),
    });
  };

  const table = useTable({
    features,
    data: stock_in_unpost_request,
    columns: tableColumns,
    onSortingChange: setSorting,
    onColumnFiltersChange: setColumnFilters,
    onColumnVisibilityChange: setColumnVisibility,
    onRowSelectionChange: setRowSelection,
    state: { sorting, columnFilters, columnVisibility, rowSelection },
  });

  return (
    <>
      <Head title="Stock in unpost requests" />
      <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <Breadcrumbs
          breadcrumbs={[
            { title: "Dashboard", href: dashboard() },
            { title: "Stock in", href: "#" },
          ]}
        />
        <div>
          <div className="space-y-1">
            <h1 className="text-2xl font-semibold tracking-tight">
              List of Stock in unpost requests
            </h1>
            <p className="text-sm text-muted-foreground">
              Manage stock in unpost request records.
            </p>
          </div>
          <div className="flex items-center justify-between py-4 gap-5">
            <Input placeholder="Filter product transaction number..." className="max-w-sm"
              value={(table.getColumn("transaction_number")?.getFilterValue() as string) ?? ""}
              onChange={(e) => {
                table.getColumn("transaction_number")?.setFilterValue(e.target.value);
              }}
            />
            <DataTableViewOptions table={table} />
          </div>
          <DataTable table={table} />
        </div>
      </div>

      {/* Accept */}
      <AlertDialog open={!!approveTarget} onOpenChange={(v) => !v && setApproveTarget(null)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Accept this unpost request?</AlertDialogTitle>
            <AlertDialogDescription>
              <strong>{approveTarget?.stock_in?.transaction_number}</strong> will go back to{" "}
              <strong>Post</strong> and become editable again.
            </AlertDialogDescription>

            <div className="w-full rounded-md border p-2 text-left text-sm text-foreground break-words">
              <span className="text-muted-foreground">Reason: </span>
              {approveTarget?.reason}
            </div>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel disabled={busy}>Cancel</AlertDialogCancel>
            <Button onClick={confirmApprove} disabled={busy}>
              <CheckCircle2Icon /> Yes, accept
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>

      {/* Reject */}
      <Dialog open={!!rejectTarget} onOpenChange={(v) => !v && setRejectTarget(null)}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>Reject unpost request</DialogTitle>
            <DialogDescription>
              <strong>{rejectTarget?.stock_in?.transaction_number}</strong> will stay posted.
              Requester's reason: {rejectTarget?.reason}
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-2">
            <Label htmlFor="review_note" required>Reason for rejecting</Label>
            <Textarea
              id="review_note"
              rows={4}
              maxLength={500}
              value={note}
              onChange={(e) => { setNote(e.target.value); setNoteError(undefined); }}
            />
            <InputError message={noteError} />
          </div>
          <DialogFooter>
            <DialogClose asChild>
              <Button type="button" variant="outline" disabled={busy}>Cancel</Button>
            </DialogClose>
            <Button variant="destructive" onClick={confirmReject} disabled={busy}>
              <XCircleIcon /> Reject
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
};
