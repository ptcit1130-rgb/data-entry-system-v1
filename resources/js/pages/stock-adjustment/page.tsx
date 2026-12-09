import {
  useTable,
  type ColumnFiltersState,
  type ColumnVisibilityState,
  type SortingState,
} from "@tanstack/react-table";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { Head, Form, router } from "@inertiajs/react";
import { dashboard } from "@/routes";
import { index as stockAdjustmentIndex, store, update, destroy, download } from "@/routes/stock-adjustments";
import { Button } from "@/components/ui/button";
import { PlusCircleIcon, SaveIcon } from "lucide-react";
import { useState } from "react";
import { features } from "@/components/data-table/features";
import { columns } from "@/pages/stock-adjustment/column";
import { StockAdjustment } from "@/types/stock-adjustemt";
import { Input } from "@/components/ui/input";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { DataTable } from "@/components/data-table/data-table";
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle
} from "@/components/ui/dialog";
import { Field, FieldGroup } from "@/components/ui/field";
import { Label } from "@/components/ui/label";
import InputError from "@/components/input-error";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue
} from "@/components/ui/select";
import { Calendar } from "@/components/ui/calendar";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle
} from "@/components/ui/alert-dialog";
import { show } from "@/routes/stock-adjustments";
import { ExportDialog } from "@/components/export-dialog";

type Props = {
  stock_adjustments: StockAdjustment[];
  can: {
    adminRole: boolean;
  };
};

/** Local yyyy-MM-dd (avoids the timezone shift that toISOString() causes) */
const toYmd = (date?: Date): string => {
  if (!date) return "";
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
};

/** Parse yyyy-MM-dd (or an ISO string) as a LOCAL date */
const parseYmd = (value?: string | null): Date | undefined => {
  if (!value) return undefined;
  const [y, m, d] = value.slice(0, 10).split("-").map(Number);
  if (!y || !m || !d) return undefined;
  return new Date(y, m - 1, d);
};

export default function Page({ stock_adjustments, can }: Props) {
  const [sorting, setSorting] = useState<SortingState>([]);
  const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
  const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
  const [rowSelection, setRowSelection] = useState({});

  const [open, setOpen] = useState(false);
  const [isEditing, setIsEditing] = useState(false);
  const [deleteOpen, setDeleteOpen] = useState(false);

  const [openDate, setOpenDate] = useState(false);
  const [date, setDate] = useState<Date | undefined>(undefined);

  const [selectStockAdjustment, setSelectStockAdjustment] = useState<StockAdjustment | null>(null);
  const [stockAdjustmentToDelete, setStockAdjustmentToDelete] = useState<StockAdjustment | null>(null);

  const tableColumns = columns({
    onEdit: (stockAdjustment) => {
      setSelectStockAdjustment(stockAdjustment);
      setDate(parseYmd(stockAdjustment.date));
      setIsEditing(true);
      setOpen(true);
    },
    onDelete: (stockAdjustment) => {
      setStockAdjustmentToDelete(stockAdjustment);
      setDeleteOpen(true);
    },
    onView: (stockAdjustment) => {
      router.visit(show.url(stockAdjustment.uuid));
    },
    canAdmin: can.adminRole,
  });

  const table = useTable({
    features,
    data: stock_adjustments,
    columns: tableColumns,
    onSortingChange: setSorting,
    onColumnFiltersChange: setColumnFilters,
    onColumnVisibilityChange: setColumnVisibility,
    onRowSelectionChange: setRowSelection,
    state: { sorting, columnFilters, columnVisibility, rowSelection },
  });

  const deleteAction = stockAdjustmentToDelete ? destroy.form(stockAdjustmentToDelete.uuid) : null;
  const formAction = isEditing && selectStockAdjustment
    ? update.form(selectStockAdjustment.uuid)
    : store.form();

  return (
    <>
      <Head title="Stock adjustments" />
      <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <Breadcrumbs
          breadcrumbs={[
            { title: "Dashboard", href: dashboard() },
            { title: "Stock adjustments", href: stockAdjustmentIndex() },
          ]}
        />
        <div>
          <div className="space-y-1">
            <h1 className="text-2xl font-semibold tracking-tight">
              List of Stock adjustments
            </h1>
            <p className="text-sm text-muted-foreground">
              Manage your stock adjustment records.
            </p>
          </div>
          <div className="flex justify-end gap-2">
            <ExportDialog
              title="Export stock adjustments"
              href={(query) => download.url({ query })}
            />
            {can.adminRole && (
              <Button onClick={() => {
                setSelectStockAdjustment(null);
                setDate(undefined);
                setIsEditing(false);
                setOpen(true);
              }}>
                <PlusCircleIcon /> New
              </Button>
            )}
          </div>
          <div className="flex items-center justify-between py-4 gap-5">
            <Input
              placeholder="Filter transaction number..."
              className="max-w-sm"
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

      {/* Create / Edit */}
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>
              {isEditing ? "Edit stock adjustment." : "New stock adjustment."}
            </DialogTitle>
            <DialogDescription>
              {isEditing ? "Update stock adjustment information." : "Create a new stock adjustment."}
            </DialogDescription>
          </DialogHeader>
          <Form {...formAction} resetOnSuccess onSuccess={() => setOpen(false)}>
            {({ processing, errors }) => (
              <div className="space-y-4">
                <FieldGroup className="gap-4">
                  <div className="grid grid-cols-2 gap-4">
                    <Field>
                      <Label htmlFor="transaction_number" required>Transaction number</Label>
                      <Input
                        id="transaction_number"
                        name="transaction_number"
                        defaultValue={selectStockAdjustment?.transaction_number}
                      />
                      <InputError message={errors.transaction_number} />
                    </Field>

                    <Field>
                      <Label htmlFor="widrawal_slip" required>Widrawal Slip</Label>
                      <Input
                        id="widrawal_slip"
                        name="widrawal_slip"
                        defaultValue={selectStockAdjustment?.widrawal_slip}
                      />
                      <InputError message={errors.widrawal_slip} />
                    </Field>

                    <Field>
                      <Label htmlFor="date" required>Date</Label>
                      <Popover open={openDate} onOpenChange={setOpenDate}>
                        <PopoverTrigger asChild>
                          <Button
                            type="button"
                            variant="outline"
                            id="date"
                            className="w-full justify-start text-left font-normal"
                          >
                            {date ? date.toLocaleDateString() : "Select date"}
                          </Button>
                        </PopoverTrigger>
                        <PopoverContent className="w-auto overflow-hidden p-0" align="start">
                          <Calendar
                            mode="single"
                            selected={date}
                            defaultMonth={date}
                            captionLayout="dropdown"
                            startMonth={new Date(2000, 0)}
                            endMonth={new Date(2100, 11)}
                            onSelect={(d) => {
                              setDate(d);
                              setOpenDate(false);
                            }}
                          />
                        </PopoverContent>
                      </Popover>
                      <input type="hidden" name="date" value={toYmd(date)} />
                      <InputError message={errors.date} />
                    </Field>

                    <Field>
                      <Label htmlFor="remarks">Remarks</Label>
                      <Input
                        id="remarks"
                        name="remarks"
                        defaultValue={selectStockAdjustment?.remarks ?? ""}
                      />
                      <InputError message={errors.remarks} />
                    </Field>
                  </div>

                  <Field>
                    <Label htmlFor="status" required>Status</Label>
                    <Select name="status" defaultValue={selectStockAdjustment?.status}>
                      <SelectTrigger id="status" className="w-full">
                        <SelectValue placeholder="Select status" />
                      </SelectTrigger>
                      <SelectContent>
                        {["Active", "Inactive"].map((item) => (
                          <SelectItem key={item} value={item}>
                            {item}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                    <InputError message={errors.status} />
                  </Field>
                </FieldGroup>

                <DialogFooter>
                  <DialogClose asChild>
                    <Button type="button" variant="outline">Cancel</Button>
                  </DialogClose>
                  <Button type="submit" disabled={processing}>
                    <SaveIcon /> Save
                  </Button>
                </DialogFooter>
              </div>
            )}
          </Form>
        </DialogContent>
      </Dialog>

      {/* Delete confirmation */}
      <AlertDialog
        open={deleteOpen}
        onOpenChange={(v) => {
          setDeleteOpen(v);
          if (!v) setStockAdjustmentToDelete(null);
        }}
      >
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Are you absolutely sure?</AlertDialogTitle>
            <AlertDialogDescription>
              This will permanently delete stock adjustment{" "}
              <strong>{stockAdjustmentToDelete?.transaction_number}</strong>.
              This action cannot be undone.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            {deleteAction && (
              <Form
                {...deleteAction}
                onSuccess={() => {
                  setDeleteOpen(false);
                  setStockAdjustmentToDelete(null);
                }}
              >
                {({ processing }) => (
                  <Button type="submit" variant="destructive" disabled={processing}>
                    Delete
                  </Button>
                )}
              </Form>
            )}
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </>
  );
}

Page.layout = {
  breadcrumbs: [
    {
      title: "Stock adjustments",
      href: stockAdjustmentIndex(),
    },
  ],
};