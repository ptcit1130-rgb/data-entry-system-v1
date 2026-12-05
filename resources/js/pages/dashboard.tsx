import { Head } from "@inertiajs/react";
import { useEffect, useState } from "react";
import {
  ArrowDownRight,
  ArrowUpRight,
  Apple,
  Banana,
  CalendarDays,
  Cherry,
  Citrus,
  Clock,
  CupSoda,
  Grape,
  Leaf,
  Minus,
  Package,
  Sprout,
  Sun,
  TreePalm,
  type LucideIcon,
} from "lucide-react";
import {
  Bar,
  BarChart,
  CartesianGrid,
  XAxis,
  YAxis
} from "recharts";
import {
  ChartContainer,
  ChartLegend,
  ChartLegendContent,
  ChartTooltip,
  ChartTooltipContent,
  type ChartConfig,
} from "@/components/ui/chart";
import { dashboard } from "@/routes";

const chartConfig = {
  value: {
    label: "Boxes",
    color: "var(--chart-1)"
  },
  in: {
    label: "Stock in",
    color: "var(--chart-1)"
  },
  out: {
    label: "Stock out",
    color: "var(--chart-2)"
  }
} satisfies ChartConfig;

type Trend = "up" | "down" | "flat";

type Stat = {
  key: string;
  label: string;
  /** Total boxes on hand. */
  value: number;
  /** Boxes in Full racks. */
  full?: number;
  /** Boxes in Partial racks. */
  partial?: number;
  /** Percentage change vs previous period. null/undefined hides the trend. */
  change?: number | null;
  /** Whether a rising number is good news. Defaults to true. */
  upIsGood?: boolean;
  hint?: string;
};

type StatGroup = {
  title: string;
  stats: Stat[];
};

type TimelinePoint = {
  label: string;
  in: Record<string, number>;
  out: Record<string, number>;
};

type Timeline = Record<"daily" | "monthly" | "annual", TimelinePoint[]>;

type DashboardProps = {
  groups?: StatGroup[];
  timeline?: Timeline;
};

/** Icon is chosen from the label (case-insensitive). */
const labelIcons: Record<string, LucideIcon> = {
  apple: Apple,
  orange: Citrus,
  pineapple: TreePalm,
  "lemon tea": CupSoda,
  mango: Banana,
  dalandan: Citrus,
  calamansi: Citrus,
  "mix berry": Cherry,
  "orange mango": Sun,
  guyabano: Leaf,
  lychee: Grape,
  guava: Sprout,
};

function getIcon(stat: Stat): LucideIcon {
  return labelIcons[stat.label.trim().toLowerCase()] ?? Package;
}

function getTrend(change?: number | null): Trend | null {
  if (change == null) return null;
  if (change > 0) return "up";
  if (change < 0) return "down";
  return "flat";
}

/* ---------- Stock level (share of total stock) ---------- */

type StockLevel = "low" | "mid" | "over";

/** Below this fraction of an even split => Low. */
const LOW_RATIO = 0.5;
/** At or above this fraction of an even split => Over. */
const OVER_RATIO = 1.5;

const levelMeta: Record<StockLevel, { label: string; className: string }> = {
  low: {
    label: "Low",
    className:
      "bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300",
  },
  mid: {
    label: "Mid",
    className:
      "bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300",
  },
  over: {
    label: "Over",
    className:
      "bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300",
  },
};

/**
 * Share of the total stock (0-100) and its level.
 * The level compares the share with an even split across all products.
 */
function getStockLevel(
  value: number,
  total: number,
  count: number,
): { share: number; level: StockLevel } {
  const share = total > 0 ? (value / total) * 100 : 0;
  const evenShare = count > 0 ? 100 / count : 0;
  const ratio = evenShare > 0 ? share / evenShare : 0;

  const level: StockLevel =
    ratio < LOW_RATIO ? "low" : ratio >= OVER_RATIO ? "over" : "mid";

  return { share, level };
}

/* ---------- Live clock ---------- */

/** Current time, refreshed every `intervalMs`. Null until mounted to avoid SSR/hydration mismatch. */
function useNow(intervalMs = 1000): Date | null {
  const [now, setNow] = useState<Date | null>(null);

  useEffect(() => {
    setNow(new Date());
    const id = setInterval(() => setNow(new Date()), intervalMs);
    return () => clearInterval(id);
  }, [intervalMs]);

  return now;
}

const dateFormat = new Intl.DateTimeFormat(undefined, {
  weekday: "long",
  year: "numeric",
  month: "long",
  day: "numeric",
});

const timeFormat = new Intl.DateTimeFormat(undefined, {
  hour: "numeric",
  minute: "2-digit",
  second: "2-digit",
  hour12: true,
});

function DateTimeDisplay() {
  const now = useNow();

  return (
    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
      <p className="flex items-center gap-1.5">
        <CalendarDays className="size-4" aria-hidden />
        <span>{now ? dateFormat.format(now) : "\u00A0"}</span>
      </p>
      <p className="flex items-center gap-1.5">
        <Clock className="size-4" aria-hidden />
        <time dateTime={now?.toISOString()} className="min-w-24 font-medium tabular-nums text-foreground">
          {now ? timeFormat.format(now) : "--:--:--"}
        </time>
      </p>
    </div>
  );
}

/* ---------- Stat card ---------- */
function StatCard({
  stat,
  total,
  count,
}: {
  stat: Stat;
  total: number;
  count: number;
}) {
  const { label, value, full = 0, partial = 0 } = stat;

  const Icon = getIcon(stat);
  const { share, level } = getStockLevel(value, total, count);
  const meta = levelMeta[level];

  return (
    <div className="flex min-w-0 flex-col justify-between gap-2 rounded-lg border border-sidebar-border/70 bg-card py-2 px-2.5 text-card-foreground dark:border-sidebar-border">
      <div className="flex items-start justify-between gap-1">
        <p className="truncate text-xs text-muted-foreground">{label}</p>
        <Icon className="size-3.5 shrink-0 text-muted-foreground" aria-hidden />
      </div>

      <dl className="grid grid-cols-3 gap-1">
        <div className="min-w-0">
          <dt className="truncate text-[10px] text-muted-foreground">Full</dt>
          <dd className="text-sm font-semibold tabular-nums">{full.toLocaleString()}</dd>
        </div>
        <div className="min-w-0">
          <dt className="truncate text-[10px] text-muted-foreground">Partial</dt>
          <dd className="text-sm font-semibold tabular-nums">{partial.toLocaleString()}</dd>
        </div>
        <div className="min-w-0">
          <dt className="truncate text-[10px] text-muted-foreground">Total</dt>
          <dd className="text-sm font-semibold tabular-nums">{value.toLocaleString()}</dd>
        </div>
      </dl>

      <div
        className="flex items-center justify-between gap-1"
        title="Share of the total stock on hand"
      >
        <span className="text-[10px] font-medium tabular-nums text-muted-foreground">
          {share.toFixed(1)}%
        </span>
        <span
          className={`rounded px-1.5 py-0.5 text-[10px] font-semibold leading-none ${meta.className}`}
        >
          {meta.label}
        </span>
      </div>
    </div>
  );
}

/* ---------- Chart ---------- */
type Period = "current" | "daily" | "monthly" | "annual";

const periods: { value: Period; label: string }[] = [
  { value: "current", label: "Current" },
  { value: "daily", label: "Daily" },
  { value: "monthly", label: "Monthly" },
  { value: "annual", label: "Annual" },
];

const periodHint: Record<Period, string> = {
  current: "Boxes",
  daily: "Last 30 days",
  monthly: "Last 12 months",
  annual: "Last 5 years",
};

function TabButton({
  active,
  onClick,
  children,
}: {
  active: boolean;
  onClick: () => void;
  children: React.ReactNode;
}) {
  return (
    <button type="button" role="tab" aria-selected={active} onClick={onClick}
      className={`rounded-md px-2.5 py-1 text-xs font-medium cursor-pointer transition-colors ${active ? "bg-primary text-primary-foreground" : "text-muted-foreground hover:bg-muted"}`}>
      {children}
    </button>
  );
}

function StatsChart({
  groups,
  timeline,
}: {
  groups: StatGroup[];
  timeline?: Timeline;
}) {
  const [period, setPeriod] = useState<Period>("daily");
  const [scope, setScope] = useState("All");

  const sum = (m: Record<string, number>) =>
    scope === "All"
      ? Object.values(m).reduce((a, b) => a + b, 0)
      : (m[scope] ?? 0);

  const isCurrent = period === "current";

  let data: { name: string; value?: number; in?: number; out?: number }[] = [];

  if (isCurrent) {
    if (scope === "All") {
      data = groups.map((g) => ({
        name: g.title,
        value: g.stats.reduce((a, s) => a + s.value, 0),
      }));
    } else {
      data = (groups.find((g) => g.title === scope)?.stats ?? []).map((s) => ({
        name: s.label,
        value: s.value,
      }));
    }
  } else {
    data = (timeline?.[period] ?? []).map((p) => ({
      name: p.label,
      in: sum(p.in),
      out: sum(p.out),
    }));
  }

  const totalIn  = data.reduce((a, d) => a + (d.in ?? 0), 0);
  const totalOut = data.reduce((a, d) => a + (d.out ?? 0), 0);

  return (
    <div className="flex h-full min-h-96 flex-col gap-4 rounded-xl border border-sidebar-border/70 bg-card p-4 text-card-foreground dark:border-sidebar-border">
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div className="flex flex-col gap-3">
          <h2 className="text-base font-semibold">
            {scope} overview · {periods.find((p) => p.value === period)?.label}
          </h2>
          <p className="text-xs text-muted-foreground">
            {periodHint[period]}
            {!isCurrent && (
              <>
                {" · "}Stock in {totalIn.toLocaleString()} / Stock out{" "} {totalOut.toLocaleString()}
              </>
            )}
          </p>
        </div>

        <div className="flex flex-col items-end gap-4">
          <div className="flex flex-wrap gap-1" role="tablist" aria-label="Chart period">
            {periods.map((p) => (
              <TabButton key={p.value} active={p.value === period} onClick={() => setPeriod(p.value)}>
                {p.label}
              </TabButton>
            ))}
          </div>
          <div className="flex flex-wrap gap-1" role="tablist" aria-label="Chart group">
            {["All", ...groups.map((g) => g.title)].map((title) => (
              <TabButton key={title} active={title === scope} onClick={() => setScope(title)}>
                {title}
              </TabButton>
            ))}
          </div>
        </div>
      </div>

      <ChartContainer config={chartConfig} className="min-h-72 w-full flex-1">
        <BarChart accessibilityLayer
          data={data}
          barGap={6}               
          barCategoryGap="25%" 
          margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
          <CartesianGrid vertical={false} />
          <XAxis
            dataKey="name"
            tickLine={false}
            axisLine={false}
            tickMargin={8}
            interval={period === "daily" ? 1 : 0}
            angle={-30}
            textAnchor="end"
            height={56}
          />
          <YAxis tickLine={false} axisLine={false} width={48} allowDecimals={false} />
          <ChartTooltip
            cursor={{ fill: "var(--muted)", opacity: 0.4 }} 
            content={
              <ChartTooltipContent
                indicator="dot"
                className="min-w-44 gap-2"
                formatter={(value, name, item) => (
                  <div className="flex w-full items-center gap-2">
                    <span className="flex items-center gap-2 text-muted-foreground">
                      <span className="size-2.5 shrink-0 rounded-[2px]"
                        style={{ backgroundColor: item.color }}
                      />
                      {chartConfig[name as keyof typeof chartConfig]?.label ?? name}
                    </span>
                    <span className="font-mono font-medium tabular-nums text-foreground">
                      {Number(value).toLocaleString()}
                    </span>
                  </div>
                )}
              />
            }
          />

          {isCurrent ? (
            <Bar dataKey="value" fill="var(--color-value)" radius={4} maxBarSize={48} />
          ) : (
            <>
              <ChartLegend content={<ChartLegendContent />} />
              <Bar dataKey="in" fill="var(--color-in)" radius={4} maxBarSize={24} />
              <Bar dataKey="out" fill="var(--color-out)" radius={4} maxBarSize={24} />
            </>
          )}
        </BarChart>
      </ChartContainer>
    </div>
  );
}

/* ---------- Layout ---------- */

/** Groups listed together here share one row. Others get a row of their own. */
const rowLayout: string[][] = [["Smally"], ["Kiddo", "Yippy"], ["Biggy"]];

function GroupSection({
  group,
  cols,
  total,
  count,
}: {
  group: StatGroup;
  cols: string;
  total: number;
  count: number;
}) {
  return (
    <section
      className="min-w-0 rounded-xl bg-card/50"
      aria-labelledby={`group-${group.title}`}
    >
      <h2 id={`group-${group.title}`} className="mb-1 text-base font-semibold">
        {group.title}
      </h2>
      <div className={`grid gap-1 ${cols}`}>
        {group.stats.map((stat) => (
          <StatCard key={stat.key} stat={stat} total={total} count={count} />
        ))}
      </div>
    </section>
  );
}

export default function Dashboard({ groups = [], timeline }: DashboardProps) {
  /** Total boxes on hand across every product, and how many products there are. */
  const allStats = groups.flatMap((g) => g.stats);
  const totalStock = allStats.reduce((a, s) => a + s.value, 0);
  const productCount = allStats.length;

  return (
    <>
      <Head title="Dashboard" />
      <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
        {/* Header: live date and time */}
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h1 className="text-lg font-semibold">Overview</h1>
            <p className="text-xs text-muted-foreground">
              Total stock on hand: {totalStock.toLocaleString()} boxes
            </p>
          </div>
          <DateTimeDisplay />
        </div>

        {/* Top: stat groups. Groups in the same rowLayout entry share a row. */}
        <div className="flex min-w-0 flex-col gap-6">
          {rowLayout.map((titles) => {
            const rowGroups = titles
              .map((t) => groups.find((g) => g.title === t))
              .filter((g): g is StatGroup => Boolean(g));
            if (rowGroups.length === 0) return null;
            const shared = rowGroups.length > 1;

            return (
              <div key={titles.join("-")} className={shared ? "grid grid-cols-2 gap-6" : ""}>
                {rowGroups.map((group) => (
                  <GroupSection
                    key={group.title}
                    group={group}
                    cols={shared ? "grid-cols-3" : "grid-cols-5"}
                    total={totalStock}
                    count={productCount}
                  />
                ))}
              </div>
            );
          })}
        </div>

        {/* Bottom: chart */}
        <div className="h-[28rem] min-w-0">
          <StatsChart groups={groups} timeline={timeline} />
        </div>
      </div>
    </>
  );
}

Dashboard.layout = {
  breadcrumbs: [{
    title: "Dashboard",
    href: dashboard(),
  }],
};