import { useMemo, useState } from "react";
import { Head, router } from "@inertiajs/react";
import {
    AlertTriangle,
    Boxes,
    CalendarClock,
    ExternalLink,
    Layers,
    PackageCheck,
    PackageOpen,
    ReceiptText,
    RefreshCw,
    Search,
    Warehouse,
    X,
} from "lucide-react";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { index as rackingIndex } from "@/routes/racking";
import { show as stockInShow } from "@/routes/stock-ins";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { TooltipProvider } from "@/components/ui/tooltip";
import { RackContext, RackAllocation } from "@/components/rack/rack-context";
import { resolveLayout } from "@/pages/available-stock/layouts";
import { formatExpiration } from "@/lib/format-date";
import { cn } from "@/lib/utils";

type LayoutInfo = { key: string; label: string; skus: string[] };
type Tier = "critical" | "mid" | "far";

type Props = {
    layouts: LayoutInfo[];
    layout: LayoutInfo | null;
    racks: RackAllocation[];
};

const SHELF_LIFE_DAYS = 240; // expiration = manufactured + 8 months

const TIER = {
    critical: {
        label: "Critical",
        hint: "≤ 60 days",
        text: "text-red-600",
        bar: "bg-red-500",
        dot: "bg-red-500",
    },
    mid: {
        label: "Mid",
        hint: "≤ 120 days",
        text: "text-amber-600",
        bar: "bg-amber-500",
        dot: "bg-amber-500",
    },
    far: {
        label: "Far",
        hint: "> 120 days",
        text: "text-green-600",
        bar: "bg-green-500",
        dot: "bg-green-500",
    },
} as const;

const tagText = (v?: string) => (v && v.trim() && v.trim() !== "-" ? v : "—");

export default function Page({ layouts, layout, racks }: Props) {
    const [query, setQuery] = useState("");
    const [active, setActive] = useState<string | null>(null);
    const [status, setStatus] = useState<"all" | "Full" | "Partial">("all");
    const [tier, setTier] = useState<"all" | Tier>("all");
    const [colorBy, setColorBy] = useState<"status" | "expiry">("status");
    const [refreshing, setRefreshing] = useState(false);

    const Layout = layout ? resolveLayout(layout.skus[0]) : null;

    const byRack = useMemo(
        () => new Map(racks.map((r) => [r.rack_number, r])),
        [racks],
    );

    const boxes = (f: (r: RackAllocation) => boolean = () => true) =>
        racks.filter(f).reduce((s, r) => s + r.boxes, 0);

    const totalBoxes = boxes();
    const tierBoxes = {
        critical: boxes((r) => r.tier === "critical"),
        mid: boxes((r) => r.tier === "mid"),
        far: boxes((r) => r.tier === "far"),
    };
    const full = racks.filter((r) => r.status === "Full").length;
    const partial = racks.filter((r) => r.status === "Partial").length;

    const filtering = status !== "all" || tier !== "all";
    const filter = useMemo(
        () =>
            filtering
                ? (r: RackAllocation) =>
                      (status === "all" || r.status === status) &&
                      (tier === "all" || r.tier === tier)
                : undefined,
        [filtering, status, tier],
    );
    const matches = filter ? racks.filter(filter).length : racks.length;

    const ctx = useMemo(
        () => ({
            byRack,
            released: new Map<string, number>(),
            query: query.trim().toLowerCase(),
            onSelect: () => {},
            onRemove: () => {},
            onInspect: (rack: string) =>
                setActive((cur) => (cur === rack ? null : rack)),
            activeRack: active,
            viewTiers: colorBy === "expiry",
            filter,
            ownRacks: new Set<string>(),
            busy: true, // view only
            remaining: 0,
        }),
        [byRack, query, active, colorBy, filter],
    );

    const detail = active ? byRack.get(active) : undefined;

    const switchLayout = (key: string) => {
        setActive(null);
        setStatus("all");
        setTier("all");
        router.get(
            rackingIndex.url({ query: { layout: key } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const refresh = () =>
        router.reload({
            only: ["racks"],
            onStart: () => setRefreshing(true),
            onFinish: () => setRefreshing(false),
        });

    const clearFilters = () => {
        setStatus("all");
        setTier("all");
        setQuery("");
    };

    return (
        <>
            <Head title="Racking Details" />
            <div className="flex flex-col gap-5 p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "Racking details", href: rackingIndex() },
                    ]}
                />

                {/* Header */}
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <div className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <Warehouse className="size-6" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Racking Details
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                View only. Posted stock currently on the racks.
                            </p>
                        </div>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={refresh}
                        disabled={refreshing}
                    >
                        <RefreshCw
                            className={cn(
                                "size-4",
                                refreshing && "animate-spin",
                            )}
                        />{" "}
                        Refresh
                    </Button>
                </div>

                {/* Layout tabs */}
                <div className="inline-flex w-fit flex-wrap gap-1 rounded-lg bg-muted p-1">
                    {layouts.map((l) => (
                        <button
                            key={l.key}
                            type="button"
                            onClick={() => switchLayout(l.key)}
                            className={cn(
                                "rounded-md px-3 py-1.5 text-sm font-medium transition-colors",
                                layout?.key === l.key
                                    ? "bg-background text-foreground shadow-sm"
                                    : "text-muted-foreground hover:text-foreground",
                            )}
                        >
                            {l.label}
                        </button>
                    ))}
                </div>

                {/* Stats + expiry bar, one row */}
                <div className="grid grid-cols-2 gap-2 lg:grid-cols-8">
                    <Stat
                        icon={<Layers className="size-4" />}
                        label="Occupied racks"
                        value={racks.length}
                    />
                    <Stat
                        icon={<Boxes className="size-4" />}
                        label="Total boxes"
                        value={totalBoxes}
                    />
                    <Stat
                        icon={<PackageCheck className="size-4" />}
                        label="Full racks"
                        value={full}
                        accent="text-green-600"
                    />
                    <Stat
                        icon={<PackageOpen className="size-4" />}
                        label="Partial racks"
                        value={partial}
                        accent="text-amber-600"
                    />

                    <Card className="col-span-4 gap-1 py-2">
                        <CardContent className="space-y-1.5 px-4">
                            <div className="flex items-center justify-between text-xs text-muted-foreground">
                                <span className="flex items-center gap-2">
                                    <CalendarClock className="size-4" /> Boxes
                                    by expiration
                                </span>
                                <span className="tabular-nums">
                                    {totalBoxes.toLocaleString()} boxes
                                </span>
                            </div>

                            <div className="flex h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                {(Object.keys(TIER) as Tier[]).map(
                                    (t) =>
                                        totalBoxes > 0 &&
                                        tierBoxes[t] > 0 && (
                                            <div
                                                key={t}
                                                className={cn(
                                                    "h-full transition-all",
                                                    TIER[t].bar,
                                                )}
                                                style={{
                                                    width: `${(tierBoxes[t] / totalBoxes) * 100}%`,
                                                }}
                                                title={`${TIER[t].label}: ${tierBoxes[t]} boxes`}
                                            />
                                        ),
                                )}
                            </div>

                            <div className="flex justify-between text-xs">
                                {(Object.keys(TIER) as Tier[]).map((t) => (
                                    <span
                                        key={t}
                                        className="flex items-center gap-1"
                                    >
                                        <span
                                            className={cn(
                                                "size-2 rounded-full",
                                                TIER[t].dot,
                                            )}
                                        />
                                        <span className="font-semibold tabular-nums">
                                            {tierBoxes[t].toLocaleString()}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {TIER[t].label}
                                        </span>
                                    </span>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {/* Toolbar */}
                <div className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <div className="relative w-full max-w-sm">
                            <Search className="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                className="pl-8 pr-8"
                                placeholder="Search rack, product code or tagging..."
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                            />
                            {query && (
                                <button
                                    type="button"
                                    aria-label="Clear search"
                                    onClick={() => setQuery("")}
                                    className="absolute right-2 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                                >
                                    <X className="size-4" />
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Chip
                            active={status === "all"}
                            onClick={() => setStatus("all")}
                        >
                            All racks
                        </Chip>
                        <Chip
                            active={status === "Full"}
                            onClick={() => setStatus("Full")}
                            dot="bg-green-500"
                        >
                            Full
                        </Chip>
                        <Chip
                            active={status === "Partial"}
                            onClick={() => setStatus("Partial")}
                            dot="bg-amber-500"
                        >
                            Partial
                        </Chip>
                        <span className="mx-1 h-5 w-px bg-border" />
                        <Chip
                            active={tier === "all"}
                            onClick={() => setTier("all")}
                        >
                            Any expiry
                        </Chip>
                        {(Object.keys(TIER) as Tier[]).map((t) => (
                            <Chip
                                key={t}
                                active={tier === t}
                                onClick={() => setTier(t)}
                                dot={TIER[t].dot}
                            >
                                {TIER[t].label}
                            </Chip>
                        ))}

                        {(filtering || query) && (
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="ml-1 text-xs text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
                            >
                                Clear all · {matches} match
                                {matches === 1 ? "" : "es"}
                            </button>
                        )}

                        <div className="ml-auto inline-flex rounded-lg bg-muted p-1 text-xs">
                            {(["status", "expiry"] as const).map((m) => (
                                <button
                                    key={m}
                                    type="button"
                                    onClick={() => setColorBy(m)}
                                    className={cn(
                                        "rounded-md px-2.5 py-1 font-medium capitalize transition-colors",
                                        colorBy === m
                                            ? "bg-background shadow-sm"
                                            : "text-muted-foreground hover:text-foreground",
                                    )}
                                >
                                    Color by {m}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Map + detail */}
                <div className="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
                    <Card className="gap-0 py-0">
                        <CardHeader className="flex flex-row items-center justify-between border-b px-4 py-3">
                            <CardTitle className="text-base">
                                {layout?.label ?? "Layout"}
                            </CardTitle>
                            <div className="flex flex-wrap gap-3 text-xs text-muted-foreground">
                                {colorBy === "status" ? (
                                    <>
                                        <Legend dot="bg-green-500">Full</Legend>
                                        <Legend dot="bg-amber-500">
                                            Partial
                                        </Legend>
                                    </>
                                ) : (
                                    (Object.keys(TIER) as Tier[]).map((t) => (
                                        <Legend key={t} dot={TIER[t].dot}>
                                            {TIER[t].label}
                                        </Legend>
                                    ))
                                )}
                                <span className="flex items-center gap-1">
                                    <span className="size-2 rounded-full border border-dashed border-muted-foreground" />{" "}
                                    Empty
                                </span>
                            </div>
                        </CardHeader>
                        <CardContent className="overflow-x-auto p-3">
                            <TooltipProvider delayDuration={100}>
                                <RackContext.Provider value={ctx}>
                                    {Layout ? (
                                        <Layout />
                                    ) : (
                                        <p className="p-4 text-sm">
                                            No rack layout for this SKU.
                                        </p>
                                    )}
                                </RackContext.Provider>
                            </TooltipProvider>
                        </CardContent>
                    </Card>

                    <Card className="gap-0 py-0 lg:sticky lg:top-4">
                        <CardHeader className="flex flex-row items-center justify-between border-b px-4 py-3">
                            <CardTitle className="text-base">
                                {detail
                                    ? `Rack ${detail.rack_number}`
                                    : "Rack details"}
                            </CardTitle>
                            {detail && (
                                <button
                                    type="button"
                                    aria-label="Close details"
                                    onClick={() => setActive(null)}
                                    className="text-muted-foreground hover:text-foreground"
                                >
                                    <X className="size-4" />
                                </button>
                            )}
                        </CardHeader>

                        <CardContent className="px-4 py-4">
                            {!detail ? (
                                <div className="flex flex-col items-center gap-2 py-8 text-center text-muted-foreground">
                                    <Warehouse className="size-8 opacity-40" />
                                    <p className="text-sm">
                                        Click an occupied rack to see its
                                        details.
                                    </p>
                                </div>
                            ) : (
                                <div className="space-y-4 text-sm">
                                    <div>
                                        <div className="font-semibold">
                                            {detail.product_code}
                                        </div>
                                        <div className="text-muted-foreground">
                                            {detail.description ?? "—"}
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap gap-2">
                                        <span
                                            className={cn(
                                                "rounded-full border px-2 py-0.5 text-xs font-medium",
                                                detail.status === "Full"
                                                    ? "border-green-500/50 bg-green-500/10 text-green-700"
                                                    : "border-amber-500/50 bg-amber-500/10 text-amber-700",
                                            )}
                                        >
                                            {detail.status}
                                        </span>
                                        {detail.tier && (
                                            <span
                                                className={cn(
                                                    "rounded-full border px-2 py-0.5 text-xs font-medium",
                                                    TIER[detail.tier].text,
                                                )}
                                            >
                                                {TIER[detail.tier].label} expiry
                                            </span>
                                        )}
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <Field
                                            label="Boxes"
                                            value={detail.boxes.toLocaleString()}
                                        />
                                        <Field
                                            label="Tagging"
                                            value={tagText(detail.tagging)}
                                        />
                                    </div>

                                    <div className="space-y-1.5">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs text-muted-foreground">
                                                Expiration
                                            </span>
                                            <span
                                                className={cn(
                                                    "font-medium",
                                                    TIER[detail.tier ?? "far"]
                                                        .text,
                                                )}
                                            >
                                                {detail.expiration
                                                    ? formatExpiration(
                                                          detail.expiration,
                                                      )
                                                    : "—"}
                                            </span>
                                        </div>
                                        {detail.days_left !== undefined && (
                                            <>
                                                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                                    <div
                                                        className={cn(
                                                            "h-full rounded-full",
                                                            TIER[
                                                                detail.tier ??
                                                                    "far"
                                                            ].bar,
                                                        )}
                                                        style={{
                                                            width: `${Math.max(0, Math.min(100, (detail.days_left / SHELF_LIFE_DAYS) * 100))}%`,
                                                        }}
                                                    />
                                                </div>
                                                <div className="flex items-center gap-1 text-xs text-muted-foreground">
                                                    {detail.days_left <= 60 && (
                                                        <AlertTriangle className="size-3 text-red-500" />
                                                    )}
                                                    {detail.days_left < 0
                                                        ? `Expired ${Math.abs(detail.days_left)} days ago`
                                                        : `${detail.days_left} days left`}
                                                </div>
                                            </>
                                        )}
                                    </div>

                                    <div className="flex items-center justify-between rounded-md border px-3 py-2">
                                        <div className="flex items-center gap-2">
                                            <ReceiptText className="size-4 text-muted-foreground" />
                                            <div className="leading-tight">
                                                <div className="text-xs text-muted-foreground">
                                                    Transaction
                                                </div>
                                                <div className="font-medium">
                                                    {detail.transaction_number ??
                                                        "—"}
                                                </div>
                                            </div>
                                        </div>
                                        {detail.stock_in_uuid && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="h-8 px-2"
                                                onClick={() =>
                                                    router.visit(
                                                        stockInShow.url(
                                                            detail.stock_in_uuid!,
                                                        ),
                                                    )
                                                }
                                            >
                                                <ExternalLink className="size-4" />
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

const Stat = ({
    icon,
    label,
    value,
    accent,
}: {
    icon: React.ReactNode;
    label: string;
    value: number;
    accent?: string;
}) => (
    <Card className="gap-1 py-2">
        <CardContent className="space-y-1 px-4">
            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                {icon} {label}
            </div>
            <div className={cn("text-xl font-semibold tabular-nums", accent)}>
                {value.toLocaleString()}
            </div>
        </CardContent>
    </Card>
);

const Chip = ({
    active,
    onClick,
    dot,
    children,
}: {
    active: boolean;
    onClick: () => void;
    dot?: string;
    children: React.ReactNode;
}) => (
    <button
        type="button"
        onClick={onClick}
        className={cn(
            "flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors",
            active
                ? "border-primary bg-primary text-primary-foreground"
                : "hover:bg-muted",
        )}
    >
        {dot && <span className={cn("size-2 rounded-full", dot)} />}
        {children}
    </button>
);

const Legend = ({
    dot,
    children,
}: {
    dot: string;
    children: React.ReactNode;
}) => (
    <span className="flex items-center gap-1">
        <span className={cn("size-2 rounded-full", dot)} /> {children}
    </span>
);

const Field = ({ label, value }: { label: string; value: string }) => (
    <div className="rounded-md bg-muted/50 px-3 py-2">
        <div className="text-xs text-muted-foreground">{label}</div>
        <div className="font-semibold">{value}</div>
    </div>
);
