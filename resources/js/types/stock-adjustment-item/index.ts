import { RackDistribution } from "@/types/stoct-out-item";

export type StockAdjustmentItem = {
  id: number;
  uuid: string;
  stock_out_item_id: number;
  stock_in_item_id: number;
  product_code: string;
  expiration: string;
  tagging: string;
  rack_number: string;
  box_adjustment: number;
  status: "Active" | "Inactive";
  stock_out_item?: { stock_out?: { widrawal_slip_number: string } };
  stock_in_item?: { stock_in?: { transaction_number: number } };
};

export type StockOutOption = {
  uuid: string;
  widrawal_slip_number: string;
  stock_out_items: {
    uuid: string;
    total_boxes: number;
    total_box_distributes: RackDistribution[] | null;
    stock_in_item?: {
      expiration: string;
      tagging: string;
      product_item?: { product_code: string; description: string };
    };
  }[];
};

export type ReplacementStock = {
  uuid: string;
  product_code: string;
  description: string;
  transaction_number: number;
  tagging: string;
  racks: {
    rack_number: string;
    product_code: string;
    tagging: string;
    boxes: number;
    status?: "Full" | "Partial";
  }[];
  expiration: string;
};