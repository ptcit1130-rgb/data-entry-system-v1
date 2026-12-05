import { createContext } from "react";
import { RackDistribution } from "@/types/stock-in-item";

export type RackAllocation = RackDistribution & {
  tier?: "critical" | "mid" | "far";
  expiration?: string;
  days_left?: number;
  product_item_uuid?: string;
  stock_in_item_uuid?: string;

  description?: string;
  transaction_number?: string;
  stock_in_uuid?: string;

  stacking?: number;
};

export type DragState = {
  source: string | null;
  canDrag: (rack: RackAllocation) => boolean;
  onStart: (rack: string) => void;
  onEnd: () => void;
  onDrop: (to: string) => void;
};


export type PickState = {
  productUuid: string;
  selected: Map<string, number>;      
  onToggle: (rack: string) => void;
};

export type RackContextValue = {
  byRack: Map<string, RackAllocation>;
  released: Map<string, number>;
  query: string;
  onSelect: (rack: string) => void;
  onRemove: (rack: string) => void;
  ownRacks: Set<string>;
  busy: boolean;
  remaining: number;
  pick?: PickState;

  onInspect?: (rack: string) => void;
  activeRack?: string | null;
  viewTiers?: boolean;                          // color by expiry tier instead of Full/Partial
  filter?: (r: RackAllocation) => boolean;      // racks that do NOT match are dimmed

  drag?: DragState;
};

export const RackContext = createContext<RackContextValue>({
  byRack: new Map(),
  released: new Map(),
  query: "",
  onSelect: () => { },
  onRemove: () => { },
  ownRacks: new Set(),
  busy: false,
  remaining: 0,
});