import {
  useTable,
  type ColumnFiltersState,
  type ColumnVisibilityState,
  type SortingState,
} from "@tanstack/react-table";
import { Head, Form } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { PlusCircleIcon, SaveIcon, Search, ReceiptText, FileSpreadsheet } from "lucide-react";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { index as stockAdjustmentIndex, itemsExport } from "@/routes/stock-adjustments";
import { store, update, destroy, available } from "@/routes/stock-adjustment-items";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Field, FieldGroup } from "@/components/ui/field";
import InputError from "@/components/input-error";
import { features } from "@/components/data-table/features";
import { DataTable } from "@/components/data-table/data-table";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { columns } from "@/pages/stock-adjustment-item/column";
import { StockAdjustment } from "@/types/stock-adjustemt";
import {
  ReplacementStock,
  StockAdjustmentItem,
  StockOutOption,
} from "@/types/stock-adjustment-item";
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { formatDate } from "@/lib/format-date";
import { cn } from "@/lib/utils";

type Props = {
  stock_adjustment: StockAdjustment;
  items: StockAdjustmentItem[];
  stock_outs: StockOutOption[];
  replacement_stocks: ReplacementStock[];
  can?: { adminRole: boolean };
};

type Availability = { total_boxes: number; transaction_number: number; tagging: string };

export default function Page({ stock_adjustment, items, stock_outs, replacement_stocks, can }: Props) {
  const canAdmin = can?.adminRole ?? true;

  const [sorting, setSorting] = useState<SortingState>([]);
  const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
  const [columnVisibility, setColumnVisibility] = useState<ColumnVisibilityState>({});
  const [rowSelection, setRowSelection] = useState({});

  const [open, setOpen] = useState(false);
  const [editItem, setEditItem] = useState<StockAdjustmentItem | null>(null);
  const [deleteItem, setDeleteItem] = useState<StockAdjustmentItem | null>(null);

  // create-dialog state
  const [wsUuid, setWsUuid] = useState("");
  const [outItemUuid, setOutItemUuid] = useState("");
  const [stockInUuid, setStockInUuid] = useState("");
  const [availability, setAvailability] = useState<Availability | null>(null);
  const [searching, setSearching] = useState(false);
  const [searchError, setSearchError] = useState<string | null>(null);
  const [boxes, setBoxes] = useState("");
  const [rackNumber, setRackNumber] = useState("");

  const stockOut = stock_outs.find((s) => s.uuid === wsUuid);
  const outItem = stockOut?.stock_out_items.find((i) => i.uuid === outItemUuid);
  const damagedProduct = outItem?.stock_in_item?.product_item;

  /** replacement batches of the SAME product (only unposted stock-ins come from the server) */
  const replacementOptions = useMemo(
    () => replacement_stocks.filter((s) => s.product_code === damagedProduct?.product_code),
    [replacement_stocks, damagedProduct],
  );

  const boxesNum = Number(boxes);
  const max = availability && outItem ? Math.min(availability.total_boxes, outItem.total_boxes) : 0;
  const boxesInvalid = !availability || !Number.isInteger(boxesNum) || boxesNum < 1 || boxesNum > max;

  const resetForm = () => {
    setWsUuid("");
    setOutItemUuid("");
    setStockInUuid("");
    setAvailability(null);
    setSearchError(null);
    setBoxes("");
  };

  const search = async () => {
    if (!stockInUuid) return;
    setSearching(true);
    setSearchError(null);
    setAvailability(null);
    try {
      const res = await fetch(available.url({ query: { stock_in_item_uuid: stockInUuid } }), {
        headers: { Accept: "application/json" },
      });
      if (!res.ok) throw new Error();
      setAvailability(await res.json());
    } catch {
      setSearchError("Unable to find this stock. It may have been posted already.");
    } finally {
      setSearching(false);
    }
  };

  const tableColumns = columns({
    onEdit: (item) => setEditItem(item),
    onDelete: (item) => setDeleteItem(item),
    canAdmin,
  });

  const table = useTable({
    features,
    data: items,
    columns: tableColumns,
    onSortingChange: setSorting,
    onColumnFiltersChange: setColumnFilters,
    onColumnVisibilityChange: setColumnVisibility,
    onRowSelectionChange: setRowSelection,
    state: { sorting, columnFilters, columnVisibility, rowSelection },
  });

  const deleteAction = deleteItem ? destroy.form(deleteItem.uuid) : null;

  const selectedReplacement = replacementOptions.find(
    (s) => s.uuid === stockInUuid
  );

  return (
    <>
      <Head title="Stock adjustment items" />
      <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
        <Breadcrumbs
          breadcrumbs={[
            { title: "Dashboard", href: dashboard() },
            { title: "Stock adjustments", href: stockAdjustmentIndex() },
            { title: "Items", href: "#" },
          ]}
        />
        <div>
          <div className="space-y-1">
            <h1 className="text-2xl font-semibold tracking-tight">List of Stock adjustment items</h1>
            <p className="text-sm text-muted-foreground">Replace damaged stock-out boxes with available stock-in boxes.</p>
          </div>
          <div className="flex items-center justify-between">
            <div className="flex gap-2">
              <ReceiptText />
              Transaction Number: <span className="text-green-500">{stock_adjustment.transaction_number}</span>
            </div>
            <div className="flex items-center gap-2">
              <Button variant="outline" asChild>
                <a href={itemsExport.url(stock_adjustment.uuid)}>
                  <FileSpreadsheet /> Export slip
                </a>
              </Button>

              {canAdmin && (
                <Button onClick={() => { resetForm(); setRackNumber(""); setOpen(true); }}>
                  <PlusCircleIcon /> New
                </Button>
              )}
            </div>
          </div>
          <div className="flex items-center justify-between gap-5 py-4">
            <Input
              placeholder="Filter withdrawal slip no..."
              className="max-w-sm"
              value={(table.getColumn("widrawal_slip_number")?.getFilterValue() as string) ?? ""}
              onChange={(e) => table.getColumn("widrawal_slip_number")?.setFilterValue(e.target.value)}
            />
            <DataTableViewOptions table={table} />
          </div>
          <DataTable table={table} />
        </div>
      </div>

      {/* Create */}
      <Dialog open={open} onOpenChange={(o) => { setOpen(o); if (!o) resetForm(); setRackNumber(""); }}>
        <DialogContent className="sm:max-w-3xl">
          <DialogHeader>
            <DialogTitle>New stock adjustment item.</DialogTitle>
            <DialogDescription>
              Pick the damaged stock from a withdrawal slip, then choose the replacement from unposted stock-in.
            </DialogDescription>
          </DialogHeader>

          <Form {...store.form()} resetOnSuccess onSuccess={() => { resetForm(); setOpen(false); setRackNumber(""); }}>
            {({ processing, errors }) => (
              <div className="space-y-4">
                <input type="hidden" name="stock_adjustment_id" value={stock_adjustment.uuid} />
                <input type="hidden" name="stock_out_item_id" value={outItemUuid} />
                <input type="hidden" name="stock_in_item_id" value={stockInUuid} />
                <input type="hidden" name="rack_number" value={rackNumber} />
                <FieldGroup className="gap-4">
                  {/* 1. Withdrawal slip */}
                  <Field>
                    <Label htmlFor="ws">Withdrawal Slip No.</Label>
                    <Select
                      value={wsUuid}
                      onValueChange={(v) => {
                        setWsUuid(v);
                        setOutItemUuid("");
                        setStockInUuid("");
                        setAvailability(null);
                        setBoxes("");
                      }}
                    >
                      <SelectTrigger id="ws" className="w-full">
                        <SelectValue placeholder="Select withdrawal slip" />
                      </SelectTrigger>
                      <SelectContent>
                        {stock_outs.map((s) => (
                          <SelectItem key={s.uuid} value={s.uuid}>{s.widrawal_slip_number}</SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                    <InputError message={errors.stock_out_item_id} />
                  </Field>

                  {/* 2. Released racks of that slip */}
                  {stockOut && (
                    <div className="max-h-56 overflow-auto rounded-md border">
                      <table className="w-full text-sm">
                        <thead className="sticky top-0 bg-muted text-xs text-muted-foreground">
                          <tr>
                            <th className="px-3 py-2 text-left">Product</th>
                            <th className="px-3 py-2 text-left">Rack</th>
                            <th className="px-3 py-2 text-left">Tagging</th>
                            <th className="px-3 py-2 text-left">Expiration</th>
                            <th className="px-3 py-2 text-right">Boxes</th>
                            <th className="px-3 py-2 text-right">Total boxes</th>
                          </tr>
                        </thead>
                        <tbody>
                          {stockOut.stock_out_items.map((it) => {
                            const racks = it.total_box_distributes?.length
                              ? it.total_box_distributes
                              : [{ rack_number: "—", tagging: "", boxes: it.total_boxes, product_code: "" }];

                            return racks.map((r, idx) => {
                              const active = it.uuid === outItemUuid;

                              return (
                                <tr
                                  key={`${it.uuid}-${idx}`}
                                  onClick={() => {
                                    setOutItemUuid(it.uuid);
                                    setStockInUuid("");
                                    setAvailability(null);
                                    setBoxes("");
                                  }}
                                  className={cn(
                                    "cursor-pointer border-t hover:bg-muted/50",
                                    active && "bg-primary/10"
                                  )}
                                >
                                  <td className="px-3 py-2">
                                    {it.stock_in_item?.product_item?.product_code}
                                  </td>
                                  <td className="px-3 py-2 font-medium">{r.rack_number}</td>
                                  <td className="px-3 py-2">{r.tagging || "—"}</td>
                                  <td className="px-3 py-2">
                                    {it.stock_in_item?.expiration
                                      ? formatDate(it.stock_in_item.expiration)
                                      : "—"}
                                  </td>
                                  <td className="px-3 py-2 text-right tabular-nums">{r.boxes}</td>
                                  <td className="px-3 py-2 text-right tabular-nums">
                                    {idx === 0 ? it.total_boxes : ""}
                                  </td>
                                </tr>
                              );
                            });
                          })}
                        </tbody>
                      </table>
                    </div>
                  )}

                  {/* 3. Replacement from unposted stock-in */}
                  {outItem && (
                    <>
                      <div className="grid grid-cols-2 gap-4">
                        <Field>
                          <Label>Product code</Label>
                          <Select value={damagedProduct?.product_code ?? ""} disabled>
                            <SelectTrigger className="w-full">
                              <SelectValue placeholder="Product code" />
                            </SelectTrigger>
                            <SelectContent>
                              {damagedProduct && (
                                <SelectItem value={damagedProduct.product_code}>
                                  {damagedProduct.product_code} — {damagedProduct.description}
                                </SelectItem>
                              )}
                            </SelectContent>
                          </Select>
                        </Field>

                        <Field>
                          <Label htmlFor="expiration" required>Expiration (available stock-in)</Label>
                          <div className="flex gap-2">
                            <Select
                              value={stockInUuid}
                              onValueChange={(v) => { setStockInUuid(v); setRackNumber(""); setAvailability(null); setBoxes(""); }}
                            >
                              <SelectTrigger id="expiration" className="w-full">
                                <SelectValue placeholder={replacementOptions.length ? "Select expiration" : "No available stock"} />
                              </SelectTrigger>
                              <SelectContent>
                                {replacementOptions.map((s) => (
                                  <SelectItem key={s.uuid} value={s.uuid}>
                                    {formatDate(s.expiration)} · Ts {s.transaction_number}
                                    {s.tagging ? ` · ${s.tagging}` : ""}
                                  </SelectItem>
                                ))}
                              </SelectContent>
                            </Select>
                            <Button type="button" variant="secondary" onClick={search} disabled={!stockInUuid || searching}>
                              <Search /> Search
                            </Button>
                          </div>
                          <InputError message={errors.stock_in_item_id ?? searchError ?? undefined} />
                        </Field>

                        <Field>
                          <Label htmlFor="rack_number" required>Replacement Rack Number</Label>
                          <Select
                            value={rackNumber}
                            onValueChange={setRackNumber}
                            disabled={!selectedReplacement}
                          >
                            <SelectTrigger id="rack_number" className="w-full">
                              <SelectValue placeholder="Select rack number" />
                            </SelectTrigger>
                            <SelectContent>
                              {(selectedReplacement?.racks ?? []).map((rack) => (
                                <SelectItem
                                  key={rack.rack_number}
                                  value={rack.rack_number}
                                >
                                  {rack.rack_number} · {rack.boxes} boxes
                                </SelectItem>
                              ))}
                            </SelectContent>
                          </Select>
                          <InputError message={errors.rack_number} />
                        </Field>
                      </div>

                      {availability && (
                        <div className="rounded-md border bg-muted/30 px-4 py-3 text-sm">
                          Available in stock-in <strong>{availability.transaction_number}</strong>:{" "}
                          <strong className="tabular-nums">{availability.total_boxes.toLocaleString()}</strong> box(es)
                          <span className="text-muted-foreground"> · damaged line released {outItem.total_boxes}</span>
                        </div>
                      )}

                      <div className="grid grid-cols-2 gap-4">
                        <Field>
                          <Label htmlFor="box_adjustment" required>Box adjustment</Label>
                          <Input
                            id="box_adjustment"
                            name="box_adjustment"
                            type="number"
                            min={1}
                            max={max || undefined}
                            value={boxes}
                            disabled={!availability}
                            onChange={(e) => setBoxes(e.target.value)}
                          />
                          {availability && boxes !== "" && boxesInvalid && (
                            <p className="text-sm text-destructive">Enter a whole number from 1 to {max}.</p>
                          )}
                          <InputError message={errors.box_adjustment} />
                        </Field>

                        <Field>
                          <Label htmlFor="status" required>Status</Label>
                          <Select name="status" defaultValue="Active">
                            <SelectTrigger id="status" className="w-full">
                              <SelectValue placeholder="Select status" />
                            </SelectTrigger>
                            <SelectContent>
                              {["Active", "Inactive"].map((s) => (
                                <SelectItem key={s} value={s}>{s}</SelectItem>
                              ))}
                            </SelectContent>
                          </Select>
                          <InputError message={errors.status} />
                        </Field>
                      </div>
                    </>
                  )}
                </FieldGroup>

                <DialogFooter>
                  <DialogClose asChild>
                    <Button type="button" variant="outline">Cancel</Button>
                  </DialogClose>
                  <Button type="submit" disabled={processing || !outItem || !rackNumber || !stockInUuid || boxesInvalid}>
                    <SaveIcon /> Save
                  </Button>
                </DialogFooter>
              </div>
            )}
          </Form>
        </DialogContent>
      </Dialog>

      {/* Edit (quantity + status only) */}
      <Dialog open={!!editItem} onOpenChange={(o) => !o && setEditItem(null)}>
        <DialogContent className="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>Edit stock adjustment item.</DialogTitle>
            <DialogDescription>
              {editItem?.product_code} · exp {editItem ? formatDate(editItem.expiration) : ""}
            </DialogDescription>
          </DialogHeader>
          {editItem && (
            <Form {...update.form(editItem.uuid)} onSuccess={() => setEditItem(null)}>
              {({ processing, errors }) => (
                <div className="space-y-4">
                  <FieldGroup className="gap-4">
                    <Field>
                      <Label htmlFor="edit_box_adjustment" required>Box adjustment</Label>
                      <Input
                        id="edit_box_adjustment"
                        name="box_adjustment"
                        type="number"
                        min={1}
                        defaultValue={editItem.box_adjustment}
                      />
                      <InputError message={errors.box_adjustment} />
                    </Field>
                    <Field>
                      <Label htmlFor="edit_status" required>Status</Label>
                      <Select name="status" defaultValue={editItem.status}>
                        <SelectTrigger id="edit_status" className="w-full">
                          <SelectValue placeholder="Select status" />
                        </SelectTrigger>
                        <SelectContent>
                          {["Active", "Inactive"].map((s) => (
                            <SelectItem key={s} value={s}>{s}</SelectItem>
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
          )}
        </DialogContent>
      </Dialog>

      {/* Delete */}
      <AlertDialog open={!!deleteItem} onOpenChange={(v) => !v && setDeleteItem(null)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Are you absolutely sure?</AlertDialogTitle>
            <AlertDialogDescription>
              This removes the adjustment for <strong>{deleteItem?.product_code}</strong> and returns{" "}
              <strong>{deleteItem?.box_adjustment}</strong> box(es) to the stock-in batch.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            {deleteAction && (
              <Form {...deleteAction} onSuccess={() => setDeleteItem(null)}>
                {({ processing }) => (
                  <Button type="submit" variant="destructive" disabled={processing}>Delete</Button>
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
  breadcrumbs: [{ title: "Stock adjustments", href: stockAdjustmentIndex() }],
};