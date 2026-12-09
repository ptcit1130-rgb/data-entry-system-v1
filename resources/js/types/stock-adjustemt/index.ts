export type StockAdjustment = {
  id: number;
  uuid: string;
  transaction_number: string;
  widrawal_slip: string;
  date: string;
  remarks: string | null;
  status: "Active" | "Inactive";
}