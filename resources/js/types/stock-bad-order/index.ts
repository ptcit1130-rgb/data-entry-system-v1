export type StockBadOrder = {
  id: number;
  uuid: string;
  stock_adjustment_item_id: number;
  product_code: string;
  box_damaged: number;
  expiration: string;
  status: "Active" | "Inactive";
  stock_adjustment_item?: {
    stock_adjustment?: { transaction_number: string; widrawal_slip: string };
  };
};