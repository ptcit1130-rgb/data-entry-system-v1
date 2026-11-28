import { usePage } from "@inertiajs/react";
import { Bell } from "lucide-react";

export function UnpostBellBadge() {
  const { unpostPendingCount } = usePage().props as { unpostPendingCount?: number };
  const count = unpostPendingCount ?? 0;

  if (count === 0) return null;

  return (
    <div
      className="relative inline-flex shrink-0 pr-2 pt-1.5"
      aria-label={`${count} pending unpost requests`}
    >
      <Bell className="size-5 text-blue-500" />
      <span className="absolute right-1 top-0.5 flex size-[13px] items-center justify-center rounded-full bg-red-600 text-[10px] font-bold leading-none text-white ring-2 ring-sidebar">
        {count > 9 ? "9+" : count}
      </span>
    </div>
  );
}