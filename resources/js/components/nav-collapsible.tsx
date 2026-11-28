import { Link, usePage } from "@inertiajs/react";
import { ChevronRight, type LucideIcon } from "lucide-react";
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
  useSidebar,
} from "@/components/ui/sidebar";

type SubItem = {
  title: string;
  href: any; // Wayfinder route object or string
  icon?: LucideIcon;
};

type Props = {
  title: string;
  icon: LucideIcon;
  items: SubItem[];
  label?: string;
};

const toUrl = (href: any): string =>
  typeof href === "string" ? href : (href?.url ?? "");

export function NavCollapsible({
  title, 
  icon: Icon, 
  items,
  label
}: Props) {
  const { url: currentUrl } = usePage();
  const { state, setOpen } = useSidebar();

  const isActive = (href: any) =>
    currentUrl.split("?")[0].startsWith(toUrl(href).split("?")[0]);

  const hasActiveChild = items.some((i) => isActive(i.href));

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
              <SidebarMenuButton
                tooltip={title}
                isActive={hasActiveChild}
                onClick={() => {
                  if (state === "collapsed") setOpen(true);
                }}>
                <Icon />
                <span>{title}</span>
                <ChevronRight className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
              </SidebarMenuButton>
            </CollapsibleTrigger>

            <CollapsibleContent>
              <SidebarMenuSub>
                {items.map((item) => (
                  <SidebarMenuSubItem key={item.title}>
                    <SidebarMenuSubButton
                      asChild
                      isActive={isActive(item.href)}
                    >
                      <Link href={item.href} prefetch>
                        {item.icon && <item.icon />}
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