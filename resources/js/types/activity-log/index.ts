export type ActivityLog = {
  id: number;
  log_name: string | null;
  description: string;
  event: string | null;
  subject_type: string | null;
  subject_id: number | null;
  causer: string | null;
  properties: { attributes?: Record<string, unknown>; old?: Record<string, unknown> } & Record<string, unknown>;
  created_at: string;
  attribute_changes?: { attributes?: Record<string, unknown>; old?: Record<string, unknown> } | null;
};