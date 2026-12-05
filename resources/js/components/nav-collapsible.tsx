import { Link, usePage } from "@inertiajs/react";
import { ChevronRight } from "lucide-react";
import type { LucideIcon } from "lucide-react";
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from "@/components/ui/collapsible";
import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarMenuSub,
  SidebarMenuSubButton,
  SidebarMenuSubItem,
} from "@/components/ui/sidebar";
import { useCurrentUrl } from "@/hooks/use-current-url";
import type { NavItem } from "@/types";

type Props = {
  label?: string;
  title: string;
  icon?: LucideIcon;
  items: NavItem[];
};

export function NavCollapsible({ 
  label, 
  title, 
  icon: Icon, 
  items 
}: Props) {
  const { isCurrentUrl } = useCurrentUrl();
  const { url }          = usePage();
  const path             = url.split("?")[0];

  const isItemActive = (item: NavItem) =>
    isCurrentUrl(item.href) ||
    (item.activePaths ?? []).some((p) => path === p || path.startsWith(p + "/"));

  const hasActiveChild = items.some(isItemActive);

  return (
    <SidebarGroup className="px-2 py-0">
      {label && <SidebarGroupLabel>{label}</SidebarGroupLabel>}
      <SidebarMenu>
        <Collapsible
          asChild
          defaultOpen={hasActiveChild}
          className="group/collapsible"
        >
          <SidebarMenuItem>
            <CollapsibleTrigger asChild>
              <SidebarMenuButton tooltip={{ children: title }}>
                {Icon && <Icon />}
                <span>{title}</span>
                <ChevronRight className="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90" />
              </SidebarMenuButton>
            </CollapsibleTrigger>
            <CollapsibleContent>
              <SidebarMenuSub>
                {items.map((item) => (
                  <SidebarMenuSubItem key={item.title}>
                    <SidebarMenuSubButton asChild isActive={isItemActive(item)}>
                      <Link href={item.href} prefetch>
                        <span>{item.title}</span>
                      </Link>
                    </SidebarMenuSubButton>
                  </SidebarMenuSubItem>
                ))}
              </SidebarMenuSub>
            </CollapsibleContent>
          </SidebarMenuItem>
        </Collapsible>
      </SidebarMenu>
    </SidebarGroup>
  );
}