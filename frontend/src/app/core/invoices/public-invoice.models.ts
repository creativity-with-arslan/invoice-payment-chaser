export interface PublicInvoiceItem {
  description: string;
  quantity: string | number;
  unit_price: number;
  tax_rate: string | number;
  line_total: number;
}

export interface PublicInvoice {
  number: string;
  status: string;
  issue_date: string;
  due_date: string;
  currency: string;
  subtotal: number;
  tax_total: number;
  discount_total: number;
  total: number;
  amount_paid: number;
  balance_due: number;

  workspace: {
    name: string | null;
    logo_url: string | null;
    brand_color: string | null;
  };

  client: {
    name: string | null;
    company: string | null;
  };

  items: PublicInvoiceItem[];
}

export interface PublicInvoiceResponse {
  data: PublicInvoice;
}
