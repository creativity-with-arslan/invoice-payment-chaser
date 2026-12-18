export type InvoiceStatus =
  | 'draft'
  | 'sent'
  | 'viewed'
  | 'partially_paid'
  | 'paid'
  | 'overdue'
  | 'void';

export interface InvoiceClient {
  id: number;
  name: string;
  company: string | null;
  email: string | null;
}

export interface InvoiceItem {
  id: number;
  description: string;
  quantity: string | number;
  unit_price: number;
  tax_rate: string | number;
  line_total: number;
}

export interface Invoice {
  id: number;
  workspace_id: number;
  client_id: number;
  client: InvoiceClient | null;

  number: string;
  status: InvoiceStatus;

  issue_date: string | null;
  due_date: string | null;

  currency: string;

  subtotal: number;
  tax_total: number;
  discount_total: number;
  total: number;

  amount_paid: number;
  balance_due: number;

  notes?: string | null;
  items?: InvoiceItem[];

  sent_at: string | null;
  paid_at?: string | null;

  created_at: string;
  updated_at: string;
}

export interface InvoiceListResponse {
  data: Invoice[];
  links?: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface InvoiceResponse {
  data: Invoice;
}

export interface InvoiceItemPayload {
  description: string;
  quantity: string;
  unit_price: number;
  tax_rate: string;
}

export interface InvoicePayload {
  client_id: number;
  issue_date: string;
  due_date: string;
  currency: string;
  discount_total: number;
  notes: string | null;
  items: InvoiceItemPayload[];
}

export interface InvoiceSendResponse {
  message: string;
  email_log_id: number;
  status: string;
}