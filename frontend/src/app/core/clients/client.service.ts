
import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';

import { API_BASE_URL } from '../api.config';

import {
  ClientListResponse,
  ClientResponse,
  ClientPayload,
} from './client.models';

@Injectable({
  providedIn: 'root',
})
export class ClientService {
private readonly http = inject(HttpClient); 

list(search = '', page = 1): Observable<ClientListResponse> {
  let params = new HttpParams().set('page', page);

  if (search.trim()) {
    params = params.set('search', search.trim());
  }

  return this.http.get<ClientListResponse>(
    `${API_BASE_URL}/clients`,
    { params },
  );
}



  show(id: number): Observable<ClientResponse> {
    return this.http.get<ClientResponse>(
      `${API_BASE_URL}/clients/${id}`,
    );
  }

  create(payload: ClientPayload): Observable<ClientResponse> {
    return this.http.post<ClientResponse>(
      `${API_BASE_URL}/clients`,
      payload,
    );
  }

  update(
    id: number,
    payload: Partial<ClientPayload>,
  ): Observable<ClientResponse> {
    return this.http.put<ClientResponse>(
      `${API_BASE_URL}/clients/${id}`,
      payload,
    );
  }

  delete(id: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(
      `${API_BASE_URL}/clients/${id}`,
    );
  }
}
