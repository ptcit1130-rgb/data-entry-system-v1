import { StockIn } from "@/types/stock-in";
import { StockInItemHistory } from "@/types/stock-in-item-history";

export type StockInHistory = {
  id: number;
  uuid: string;
  event: "Posted" | "Unposted";
  snapshot: Omit<StockIn, "id" | "uuid" | "pending_unpost_request" | "latest_unpost_request">;
  created_at: string;
  stock_in: StockIn;
  user?: { id: number; name: string };
  stock_in_item_histories?: StockInItemHistory[];
};