export type StockInUnpostRequest = {
  id: number;
  stock_in_id: number;
  reason: string;
  status: "Pending" | "Approved" | "Rejected";
  review_note: string | null;
  reviewed_at: string | null;
  stock_in?: { uuid: string; transaction_number: string };
  requester?: { id: number; name: string };
  reviewer?: { id: number; name: string } | null;
};