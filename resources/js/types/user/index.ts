export type User = {
  id: number;
  name: string;
  email: string;
  email_verified_at: string | null;
  created_at: string;
  updated_at: string;
  tenant_branch_id: number | null;
  tenant_branch: {
    id: number;
    name: string;
    complete_address: string | null;
  } | null;
  role: string | null;
};