
export interface Workspace {
  id: number;
  name: string;
  slug: string;
  currency: string;
  timezone: string;
  plan: string;
  role: 'owner' | 'admin' | 'staff' | 'viewer';
}

export interface User {
  id: number;
  name: string;
  email: string;
  workspaces: Workspace[];
}

export interface AuthResponse {
  message: string;
  token: string;
  token_type: string;
  user: User;
  workspace?: Workspace;
}

export interface MeResponse {
  user: User;
  active_workspace: Workspace;
  permissions: string[];
}

export interface LoginRequest {
  email: string;
  password: string;
}

export interface RegisterRequest {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  workspace_name: string;
  currency: string;
}

export interface ApiMessageResponse {
  message: string;
}
