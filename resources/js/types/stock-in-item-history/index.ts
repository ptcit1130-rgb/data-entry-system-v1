import { ProductItem } from "@/types/product-item";
import { RackDistribution } from "@/types/stock-in-item";

export type StockInItemHistory = {
  id: number;
  uuid: string;
  stock_in_history_id: number;
  stock_in_item_id: number | null;
  product_item?: ProductItem;
  unit_of_measure: string;
  tagging: string | null;
  total_boxes: number;
  total_box_distributes: RackDistribution[] | null;
  manufactured: string;
  expiration: string;
  status: "Active" | "Inactive";
};