export type StockIn = {
  id: number;
  uuid: string;
  transaction_number: number;
  source: string;
  transaction_type_in: string;
  recieved: string;
  remarks: "Completed" | "Incomplete" | "This Transaction Has Been Closed";
  commit: "Post" | "Posted";
  status: "Active" | "Inactive";
  pending_unpost_request?: { id: number; reason: string; created_at: string } | null;
  latest_unpost_request?: {
    id: number;
    status: "Pending" | "Approved" | "Rejected";
    review_note: string | null;
  } | null;
}