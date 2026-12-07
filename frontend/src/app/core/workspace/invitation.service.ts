
import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

import { API_BASE_URL } from '../api.config';

export type InvitationRole = 'admin' | 'staff' | 'viewer';

export type InvitationStatus = 'pending' | 'expired' | 'accepted';

export interface InvitationRecord {
  id: number;
  email: string;
  role: InvitationRole;
  status: InvitationStatus;
  expires_at: string;
  accepted_at: string | null;
  created_at: string;
  inviter_name: string | null;
}

export interface InvitationListResponse {
  invitations: InvitationRecord[];
}

export interface CreateInvitationResponse {
  message: string;
  invitation: {
    id: number;
    email: string;
    role: InvitationRole;
    expires_at: string;
  };
}

export interface AcceptInvitationResponse {
  message: string;
  workspace: {
    id: number;
    name: string;
    role: InvitationRole;
  };
}

@Injectable({
  providedIn: 'root',
})
export class InvitationService {
  constructor(private readonly http: HttpClient) {}

  list(): Observable<InvitationListResponse> {
    return this.http.get<InvitationListResponse>(
      `${API_BASE_URL}/invitations`,
    );
  }

  create(payload: {
    email: string;
    role: InvitationRole;
  }): Observable<CreateInvitationResponse> {
    return this.http.post<CreateInvitationResponse>(
      `${API_BASE_URL}/invitations`,
      payload,
    );
  }

  accept(token: string): Observable<AcceptInvitationResponse> {
    return this.http.post<AcceptInvitationResponse>(
      `${API_BASE_URL}/invitations/${encodeURIComponent(token)}/accept`,
      {},
    );
  }
}
