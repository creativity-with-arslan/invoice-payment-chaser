
import { Injectable, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap } from 'rxjs';

import { API_BASE_URL } from '../api.config';
import {
  AuthResponse,
  LoginRequest,
  MeResponse,
  RegisterRequest,
  User,
  ApiMessageResponse,
} from './auth.models';

@Injectable({
  providedIn: 'root',
})
export class AuthService {
  private readonly tokenKey = 'ipc_auth_token';

  readonly currentUser = signal<User | null>(null);
  readonly isAuthenticated = signal(false);
  readonly permissions = signal<string[]>([]);

  constructor(private readonly http: HttpClient) {
    this.isAuthenticated.set(!!this.getToken());
  }

  getToken(): string | null {
    return localStorage.getItem(this.tokenKey);
  }

  private saveToken(token: string): void {
    localStorage.setItem(this.tokenKey, token);
    this.isAuthenticated.set(true);
  }

  private clearAuth(): void {
    localStorage.removeItem(this.tokenKey);
    this.currentUser.set(null);
    this.permissions.set([]);
    this.isAuthenticated.set(false);
  }

  login(payload: LoginRequest): Observable<AuthResponse> {
    return this.http
      .post<AuthResponse>(`${API_BASE_URL}/auth/login`, payload)
      .pipe(
        tap((response) => {
          this.saveToken(response.token);
          this.currentUser.set(response.user);
          this.permissions.set([]);
        }),
      );
  }

  register(payload: RegisterRequest): Observable<AuthResponse> {
    return this.http
      .post<AuthResponse>(`${API_BASE_URL}/auth/register`, payload)
      .pipe(
        tap((response) => {
          this.saveToken(response.token);
          this.currentUser.set(response.user);
          this.permissions.set([]);
        }),
      );
  }

  loadCurrentUser(): Observable<MeResponse> {
    return this.http.get<MeResponse>(`${API_BASE_URL}/me`).pipe(
      tap((response) => {
        this.currentUser.set(response.user);
        this.permissions.set(response.permissions ?? []);
        this.isAuthenticated.set(true);
      }),
    );
  }

  hasPermission(permission: string): boolean {
    return this.permissions().includes(permission);
  }

  logout(): Observable<ApiMessageResponse> {
    return this.http
      .post<ApiMessageResponse>(`${API_BASE_URL}/auth/logout`, {})
      .pipe(
        tap(() => this.clearAuth()),
      );
  }

  logoutLocally(): void {
    this.clearAuth();
  }
}
