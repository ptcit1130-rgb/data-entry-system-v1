import { StockOut } from "@/types/stock-out";
import { StockOutItemHistory } from "@/types/stock-out-item-history";

export type StockOutHistory = {
  id: number;
  uuid: string;
  event: string;
  created_at: string;
  snapshot: {
    widrawal_slip_number: string;
    delivery_slip_number: string;
    return_slip_number: string;
    transaction_type_out: string;
    date_released: string;
    status: "Active" | "Inactive";
    distributor: string | null;
    branch: string | null;
  };
  stock_out: StockOut;
  user?: { id: number; name: string };
  stock_out_item_histories?: StockOutItemHistory[];
};