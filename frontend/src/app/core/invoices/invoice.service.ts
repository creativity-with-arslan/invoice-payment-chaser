import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';

import { API_BASE_URL } from '../api.config';

import {
  InvoiceListResponse,
  InvoicePayload,
  InvoiceResponse,
  InvoiceSendResponse,
} from './invoice.models';

@Injectable({
  providedIn: 'root',
})
export class InvoiceService {
  private readonly http = inject(HttpClient);

  list(
    search = '',
    status = '',
    page = 1,
  ): Observable<InvoiceListResponse> {
    let params = new HttpParams().set('page', page);

    if (search.trim()) {
      params = params.set('search', search.trim());
    }

    if (status) {
      params = params.set('status', status);
    }

    return this.http.get<InvoiceListResponse>(
      `${API_BASE_URL}/invoices`,
      { params },
    );
  }

  show(id: number): Observable<InvoiceResponse> {
    return this.http.get<InvoiceResponse>(
      `${API_BASE_URL}/invoices/${id}`,
    );
  }

  create(payload: InvoicePayload): Observable<InvoiceResponse> {
    return this.http.post<InvoiceResponse>(
      `${API_BASE_URL}/invoices`,
      payload,
    );
  }

update(
  id: number,
  payload: InvoicePayload,
): Observable<InvoiceResponse> {
  return this.http.put<InvoiceResponse>(
    `${API_BASE_URL}/invoices/${id}`,
    payload,
  );
}

delete(id: number): Observable<{ message: string }> {
  return this.http.delete<{ message: string }>(
    `${API_BASE_URL}/invoices/${id}`,
  );
}
  downloadPdf(id: number): Observable<Blob> {
    return this.http.get(
      `${API_BASE_URL}/invoices/${id}/pdf`,
      { responseType: 'blob' },
    );
  }

  send(id: number): Observable<InvoiceSendResponse> {
    return this.http.post<InvoiceSendResponse>(
      `${API_BASE_URL}/invoices/${id}/send`,
      {},
    );
  }
}