
export interface Client {
  id: number;
  name: string;
  company: string | null;
  email: string | null;
  extra_emails: string[] | null;
  phone: string | null;

  address: {
    line_1: string | null;
    line_2: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    country: string | null;
  };

  tax_id: string | null;
  default_currency: string;
  default_payment_terms_days: number;
  notes: string | null;
  reminders_enabled: boolean;
  created_at: string;
  updated_at: string;
}

export interface ClientListResponse {
  data: Client[];
  links: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
  meta: {
    current_page: number;
    from: number | null;
    last_page: number;
    links: {
      url: string | null;
      label: string;
      page: number | null;
      active: boolean;
    }[];
    path: string;
    per_page: number;
    to: number | null;
    total: number;
  };
}

export interface ClientResponse {
  data: Client;
}

export interface ClientPayload {
  name: string;
  company?: string | null;
  email?: string | null;
  extra_emails?: string[] | null;
  phone?: string | null;

  address_line_1?: string | null;
  address_line_2?: string | null;
  city?: string | null;
  state?: string | null;
  postal_code?: string | null;
  country?: string | null;

  tax_id?: string | null;
  default_currency?: string;
  default_payment_terms_days?: number;
  notes?: string | null;
  reminders_enabled?: boolean;
}
