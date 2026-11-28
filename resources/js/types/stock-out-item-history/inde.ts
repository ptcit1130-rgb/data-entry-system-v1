import { ProductItem } from "@/types/product-item";

export type ReleasedRack = { rack_number: string; product_code: string; tagging: string; boxes: number };

export type StockOutItemHistory = {
  id: number;
  uuid: string;
  stock_out_history_id: number;
  product_item?: ProductItem;
  tagging: string | null;
  total_boxes: number;
  total_box_distributes: ReleasedRack[] | null;
  expiration: string | null;
  status: "Active" | "Inactive";
};