import { useMemo, useState } from "react";
import { FileSpreadsheet } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Field, FieldGroup } from "@/components/ui/field";
import {
  Dialog, DialogClose, DialogContent, DialogDescription,
  DialogFooter, DialogHeader, DialogTitle, DialogTrigger,
} from "@/components/ui/dialog";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

type Period = "today" | "monthly" | "annually" | "custom";

type Props = {
  title: string;
  /** Build the download URL from the query, e.g. (q) => download.url({ query: q }) */
  href: (query: Record<string, string>) => string;
  /** Optional extra filter (e.g. Transaction Type In) */
  filter?: { name: string; label: string; options: string[] };
};

const pad = (n: number) => String(n).padStart(2, "0");
const ymd = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

export function ExportDialog({ title, href, filter }: Props) {
  const now = new Date();

  const [period, setPeriod] = useState<Period>("today");
  const [month, setMonth] = useState(`${now.getFullYear()}-${pad(now.getMonth() + 1)}`);
  const [year, setYear] = useState(String(now.getFullYear()));
  const [from, setFrom] = useState(ymd(now));
  const [to, setTo] = useState(ymd(now));
  const [extra, setExtra] = useState("all");

  const range = useMemo<[string, string] | null>(() => {
    if (period === "today") return [ymd(new Date()), ymd(new Date())];

    if (period === "monthly") {
      const [y, m] = month.split("-").map(Number);
      if (!y || !m) return null;
      return [`${y}-${pad(m)}-01`, ymd(new Date(y, m, 0))];
    }

    if (period === "annually") {
      const y = Number(year);
      if (!Number.isInteger(y) || y < 2000 || y > 2100) return null;
      return [`${y}-01-01`, `${y}-12-31`];
    }

    if (!from || !to || to < from) return null;
    return [from, to];
  }, [period, month, year, from, to]);

  const download = () => {
    if (!range) return;

    const query: Record<string, string> = { from: range[0], to: range[1] };
    if (filter && extra !== "all") query[filter.name] = extra;

    window.location.href = href(query);
  };

  return (
    <Dialog>
      <DialogTrigger asChild>
        <Button variant="outline">
          <FileSpreadsheet /> Export
        </Button>
      </DialogTrigger>

      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>Choose the date range to export to Excel.</DialogDescription>
        </DialogHeader>

        <FieldGroup className="gap-4">
          <Field>
            <Label htmlFor="period">Period</Label>
            <Select value={period} onValueChange={(v) => setPeriod(v as Period)}>
              <SelectTrigger id="period" className="w-full">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="today">Today</SelectItem>
                <SelectItem value="monthly">Monthly</SelectItem>
                <SelectItem value="annually">Annually</SelectItem>
                <SelectItem value="custom">Custom (from – to)</SelectItem>
              </SelectContent>
            </Select>
          </Field>

          {period === "monthly" && (
            <Field>
              <Label htmlFor="export_month">Month</Label>
              <Input id="export_month" type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
            </Field>
          )}

          {period === "annually" && (
            <Field>
              <Label htmlFor="export_year">Year</Label>
              <Input id="export_year" type="number" min={2000} max={2100} value={year}
                onChange={(e) => setYear(e.target.value)} />
            </Field>
          )}

          {period === "custom" && (
            <div className="grid grid-cols-2 gap-4">
              <Field>
                <Label htmlFor="export_from">From</Label>
                <Input id="export_from" type="date" value={from} max={to || undefined}
                  onChange={(e) => setFrom(e.target.value)} />
              </Field>
              <Field>
                <Label htmlFor="export_to">To</Label>
                <Input id="export_to" type="date" value={to} min={from || undefined}
                  onChange={(e) => setTo(e.target.value)} />
              </Field>
            </div>
          )}

          {filter && (
            <Field>
              <Label htmlFor="export_filter">{filter.label}</Label>
              <Select value={extra} onValueChange={setExtra}>
                <SelectTrigger id="export_filter" className="w-full">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">All</SelectItem>
                  {filter.options.map((o) => (
                    <SelectItem key={o} value={o}>{o}</SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </Field>
          )}

          <p className="text-sm text-muted-foreground">
            {range ? <>Range: <strong>{range[0]}</strong> to <strong>{range[1]}</strong></> : "Select a valid range."}
          </p>
        </FieldGroup>

        <DialogFooter>
          <DialogClose asChild>
            <Button type="button" variant="outline">Cancel</Button>
          </DialogClose>
          <Button type="button" disabled={!range} onClick={download}>
            <FileSpreadsheet /> Download
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}