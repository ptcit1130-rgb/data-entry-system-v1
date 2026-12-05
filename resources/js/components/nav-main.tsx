import { Link } from '@inertiajs/react';
import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';
import { usePage } from "@inertiajs/react";

export function NavMain({ items  = [], label }: { items: NavItem[], label?: string; }) {
  const { isCurrentUrl } = useCurrentUrl();

  const { url } = usePage();
  const path = url.split("?")[0];

  const isItemActive = (item: NavItem) =>
    isCurrentUrl(item.href) ||
    (item.activePaths ?? []).some((p) => path === p || path.startsWith(p + '/'));

  return (
    <SidebarGroup className="px-2 py-0">
      {label && <SidebarGroupLabel>{label}</SidebarGroupLabel>}
      <SidebarMenu>
        {items.map((item) => (
          <SidebarMenuItem key={item.title}>
            <SidebarMenuButton
              asChild
              isActive={isItemActive(item)}
              tooltip={{ children: item.title }}
            >
              <Link href={item.href} prefetch>
                {item.icon && <item.icon />}
                <span>{item.title}</span>
                {item.trailing}
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        ))}
      </SidebarMenu>
    </SidebarGroup>
  );
}
