import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

import { API_BASE_URL } from '../api.config';
import { PublicInvoiceResponse } from './public-invoice.models';

@Injectable({
  providedIn: 'root',
})
export class PublicInvoiceService {
  private readonly http = inject(HttpClient);

  show(token: string): Observable<PublicInvoiceResponse> {
    return this.http.get<PublicInvoiceResponse>(
      `${API_BASE_URL}/public/invoices/${encodeURIComponent(token)}`,
    );
  }
}
