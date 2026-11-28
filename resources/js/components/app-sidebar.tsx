import { Link } from "@inertiajs/react";
import {
    BookOpen,
    Activity,
    LayoutGrid,
    NotebookTabs,
    ListStart,
    BriefcaseBusiness,
    UserCog,
    Warehouse,
    ChartCandlestick,
    ReceiptTextIcon,
    History,
    Layers2Icon,
} from "lucide-react";
import AppLogo from "@/components/app-logo";
import { NavFooter } from "@/components/nav-footer";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { dashboard } from "@/routes";
import type { NavItem } from "@/types";
import { index as productCategoryIndex } from "@/routes/product-categories";
import { index as productItemIndex } from "@/routes/product-items";
import { index as specialistIndex } from "@/routes/specialists";
import { index as businessPartnerIndex } from "@/routes/business-partners";
import { index as tenantBranchIndex } from "@/routes/tenant-branches";
import { index as stockInIndex } from "@/routes/stock-ins";
import { index as stockOutIndex } from "@/routes/stock-outs";
import { usePage } from "@inertiajs/react";
import { index as stockInUnpostRequestIndex } from "@/routes/stock-in-unpost-requests";
import { UnpostBellBadge } from "@/components/unpost-bell-icon";
import { ClipboardCheck } from "lucide-react";
import { index as rackingIndex } from "@/routes/racking";
import { index as stockInHistory } from "@/routes/stock-in-histories";
import { index as stockOutHistory } from "@/routes/stock-out-histories";
import { index as activityLogs } from "@/routes/activity-logs";

const mainNavItems: NavItem[] = [
    { title: "Dashboard", href: dashboard(), icon: LayoutGrid },
    { title: "Tenant Branch", href: tenantBranchIndex(), icon: Warehouse },
    {
        title: "Product Category",
        href: productCategoryIndex(),
        icon: NotebookTabs,
    },
    { title: "Product Item", href: productItemIndex(), icon: ListStart },
    { title: "Distributor Specialist", href: specialistIndex(), icon: UserCog },
    {
        title: "Business Partner",
        href: businessPartnerIndex(),
        icon: BriefcaseBusiness,
    },
    { title: "Stock In", href: stockInIndex(), icon: ChartCandlestick },
    { title: "Stock Out", href: stockOutIndex(), icon: ReceiptTextIcon },
    { title: "Racking Details", href: rackingIndex(), icon: Layers2Icon },
];

const footerNavItems: NavItem[] = [
    {
        title: "Stocks In History",
        href: stockInHistory(),
        icon: History,
    },
    {
        title: "Stocks Out History",
        href: stockOutHistory(),
        icon: History,
    },
    {
        title: "Activity Logs",
        href: activityLogs(),
        icon: Activity,
    },
];

export function AppSidebar() {
    const { auth, unpostPendingCount } = usePage().props as any;

    const isReviewer = (auth?.roles ?? []).some((r: string) =>
        ["audit", "admin"].includes(r),
    );

    const navItems: NavItem[] = [
        ...mainNavItems,
        ...(isReviewer
            ? [
                  {
                      title: "Requests",
                      href: stockInUnpostRequestIndex(),
                      icon: ClipboardCheck,
                      trailing: <UnpostBellBadge />,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
