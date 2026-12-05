import { Head } from "@inertiajs/react";
import { useState } from "react";
import {
    ArrowDownRight,
    ArrowUpRight,
    Apple,
    Banana,
    Cherry,
    Citrus,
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
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from "recharts";
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from "@/components/ui/chart";
import { dashboard } from "@/routes";

const chartConfig = {
    value: {
        label: "Boxes",
        color: "var(--chart-1)",
    },
} satisfies ChartConfig;

type Trend = "up" | "down" | "flat";

type Stat = {
    key: string;
    label: string;
    value: number | string;
    /** Optional manual icon. If omitted, the icon is picked from the label. */
    icon?: LucideIcon;
    /** Percentage change vs previous period. Omit to hide the trend. */
    change?: number;
    /**
     * Whether a rising number is good news. Defaults to true.
     * Set false for things like refunds, failed payments, open tickets.
     */
    upIsGood?: boolean;
    hint?: string;
};

type StatGroup = {
    title: string;
    stats: Stat[];
};

type DashboardProps = {
    /** Optional overrides from the controller, keyed by Stat.key. */
    stats?: Record<string, { value: number | string; change?: number }>;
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
    return stat.icon ?? labelIcons[stat.label.trim().toLowerCase()] ?? Package;
}

const groups: StatGroup[] = [
    {
        title: "Smally",
        stats: [
            { key: "total_users", label: "Apple", value: 12480, change: 4.2 },
            { key: "new_users", label: "Orange", value: 386, change: 12.8 },
            { key: "active_users", label: "Pineapple", value: 8214, change: 2.1 },
            { key: "churned_users", label: "Lemon Tea", value: 94, change: -6.4, upIsGood: false },
            { key: "banned_users", label: "Mango", value: 17, change: 0, upIsGood: false },
            { key: "banned_users_2", label: "Dalandan", value: 17, change: 0, upIsGood: false },
            { key: "banned_users_3", label: "Calamansi", value: 17, change: 0, upIsGood: false },
            { key: "banned_users_4", label: "Mix Berry", value: 17, change: 0, upIsGood: false },
            { key: "banned_users_5", label: "Orange Mango", value: 17, change: 0, upIsGood: false },
        ],
    },
    {
        title: "Kiddo",
        stats: [
            { key: "revenue", label: "Apple", value: "184,320", change: 8.5 },
            { key: "avg_order", label: "Orange", value: "6,240", change: 1.3 },
            { key: "mrr", label: "Pineapple", value: "41,900", change: 3.7 },
        ],
    },
    {
        title: "Yippy",
        stats: [
            { key: "total_orders", label: "Apple", value: 2954, change: 5.9 },
            { key: "pending_orders", label: "Orange", value: 143, change: 14.2, upIsGood: false },
            { key: "shipped_orders", label: "Guyabano", value: 2610, change: 6.0 },
        ],
    },
    {
        title: "Biggy",
        stats: [
            { key: "open_tickets", label: "Apple", value: 37, change: 8.0, upIsGood: false },
            { key: "avg_response", label: "Orange", value: "2,000", change: -9.5, upIsGood: false },
            { key: "satisfaction", label: "Pineapple", value: "400", change: 0.6 },
            { key: "resolved_tickets", label: "Mango", value: "2,140", change: 3.3 },
            { key: "resolved_tickets_2", label: "Guyabano", value: "2,140", change: 3.3 },
            { key: "resolved_tickets_3", label: "Lychee", value: "2,140", change: 3.3 },
            { key: "resolved_tickets_4", label: "Calamansi", value: "2,140", change: 3.3 },
            { key: "resolved_tickets_5", label: "Guava", value: "2,140", change: 3.3 },
        ],
    },
];

function getTrend(change?: number): Trend | null {
    if (change === undefined) return null;
    if (change > 0) return "up";
    if (change < 0) return "down";
    return "flat";
}

/** 
 * Numbers and plain/currency strings can be charted; things like "2h 14m" cannot. 
 */
function toNumber(value: number | string): number | null {
    if (typeof value === "number") return value;
    return /^\$?[\d,]+(\.\d+)?$/.test(value)
        ? parseFloat(value.replace(/[$,]/g, ""))
        : null;
}

function StatCard({ stat }: { stat: Stat }) {
    const { label, value, change, upIsGood = true, hint } = stat;
    const Icon = getIcon(stat);
    const trend = getTrend(change);

    const isGood =
        trend === "flat" ? null : trend === "up" ? upIsGood : !upIsGood;

    const trendColor =
        isGood === null
            ? "text-muted-foreground"
            : isGood
              ? "text-emerald-600 dark:text-emerald-400"
              : "text-rose-600 dark:text-rose-400";

    const TrendIcon =
        trend === "up" ? ArrowUpRight : trend === "down" ? ArrowDownRight : Minus;

    return (
        <div className="flex min-w-0 flex-col justify-between gap-2 rounded-lg border border-sidebar-border/70 bg-card py-2 px-2.5 text-card-foreground dark:border-sidebar-border">
            <div className="flex items-start justify-between gap-1">
                <p className="truncate text-xs text-muted-foreground">{label}</p>
                <Icon className="size-3.5 shrink-0 text-muted-foreground" aria-hidden />
            </div>

            <div className="flex flex-wrap items-end justify-between gap-1">
                <p className="text-base font-semibold tracking-tight tabular-nums">
                    {typeof value === "number" ? value.toLocaleString() : value}
                </p>

                {trend && change !== undefined && (
                    <p
                        className={`flex items-center gap-0.5 text-[10px] font-medium tabular-nums ${trendColor}`}
                        title={hint ?? "Compared with the previous 30 days"}
                    >
                        <TrendIcon className="size-3" aria-hidden />
                        {Math.abs(change).toFixed(1)}%
                        <span className="sr-only">
                            {trend === "up"
                                ? "increase"
                                : trend === "down"
                                  ? "decrease"
                                  : "no change"}
                        </span>
                    </p>
                )}
            </div>
        </div>
    );
}

function StatsChart({
    groups,
    overrides,
}: {
    groups: StatGroup[];
    overrides: NonNullable<DashboardProps["stats"]>;
}) {
    const [active, setActive] = useState(groups[0].title);
    const group = groups.find((g) => g.title === active) ?? groups[0];

    const data = group.stats.flatMap((s) => {
        const merged = { ...s, ...overrides[s.key] };
        const n = toNumber(merged.value);
        return n === null ? [] : [{ name: s.label, value: n }];
    });

    return (
        <div className="flex h-full min-h-96 flex-col gap-4 rounded-xl border border-sidebar-border/70 bg-card p-4 text-card-foreground dark:border-sidebar-border">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-base font-semibold">{group.title} overview</h2>
                <div className="flex flex-wrap gap-1" role="tablist" aria-label="Chart group">
                    {groups.map((g) => (
                        <button
                            key={g.title}
                            type="button"
                            role="tab"
                            aria-selected={g.title === active}
                            onClick={() => setActive(g.title)}
                            className={`rounded-md px-2.5 py-1 text-xs font-medium transition-colors ${
                                g.title === active
                                    ? "bg-primary text-primary-foreground"
                                    : "text-muted-foreground hover:bg-muted"
                            }`}
                        >
                            {g.title}
                        </button>
                    ))}
                </div>
            </div>

            <ChartContainer config={chartConfig} className="min-h-72 w-full flex-1">
                <BarChart accessibilityLayer data={data}>
                    <CartesianGrid vertical={false} />
                    <XAxis
                        dataKey="name"
                        tickLine={false}
                        axisLine={false}
                        tickMargin={8}
                        interval={0}
                        angle={-30}
                        textAnchor="end"
                        height={56}
                    />
                    <YAxis tickLine={false} axisLine={false} width={48} />
                    <ChartTooltip content={<ChartTooltipContent />} />
                    <Bar dataKey="value" fill="var(--color-value)" radius={4} />
                </BarChart>
            </ChartContainer>
        </div>
    );
}

/** Groups listed together here share one row. Others get a row of their own. */
const rowLayout: string[][] = [["Smally"], ["Kiddo", "Yippy"], ["Biggy"]];

function GroupSection({
    group,
    overrides,
    cols,
}: {
    group: StatGroup;
    overrides: NonNullable<DashboardProps["stats"]>;
    cols: string;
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
                    <StatCard key={stat.key} stat={{ ...stat, ...overrides[stat.key] }} />
                ))}
            </div>
        </section>
    );
}

export default function Dashboard({ stats: overrides = {} }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                {/* Top: stat groups. Groups in the same rowLayout entry share a row. */}
                <div className="flex min-w-0 flex-col gap-6">
                    {rowLayout.map((titles) => {
                        const rowGroups = titles
                            .map((t) => groups.find((g) => g.title === t))
                            .filter((g): g is StatGroup => Boolean(g));
                        const shared = rowGroups.length > 1;

                        return (
                            <div
                                key={titles.join("-")}
                                className={shared ? "grid grid-cols-2 gap-6" : ""}>
                                {rowGroups.map((group) => (
                                    <GroupSection
                                        key={group.title}
                                        group={group}
                                        overrides={overrides}
                                        cols={shared ? "grid-cols-3" : "grid-cols-5"}
                                    />
                                ))}
                            </div>
                        );
                    })}
                </div>

                {/* Bottom: chart */}
                <div className="h-96 min-w-0">
                    <StatsChart groups={groups} overrides={overrides} />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: "Dashboard",
            href: dashboard(),
        },
    ],
};