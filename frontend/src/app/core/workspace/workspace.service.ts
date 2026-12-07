
import { Injectable, signal } from '@angular/core';

import { Workspace } from '../auth/auth.models';

@Injectable({
  providedIn: 'root',
})
export class WorkspaceService {
  private readonly workspaceKey = 'ipc_active_workspace';

  readonly workspaces = signal<Workspace[]>([]);
  readonly activeWorkspace = signal<Workspace | null>(null);

  initializeWorkspaces(workspaces: Workspace[]): void {
    this.workspaces.set(workspaces);

    if (workspaces.length === 0) {
      this.setActiveWorkspace(null);
      return;
    }

    const savedWorkspaceId = this.getSavedWorkspaceId();

    const savedWorkspace = workspaces.find(
      (workspace) => workspace.id === savedWorkspaceId,
    );

    const workspaceToSelect = savedWorkspace ?? workspaces[0];

    this.setActiveWorkspace(workspaceToSelect);
  }

  setActiveWorkspace(workspace: Workspace | null): void {
    this.activeWorkspace.set(workspace);

    if (workspace) {
      if (typeof localStorage !== 'undefined') {
        localStorage.setItem(this.workspaceKey, String(workspace.id));
      }
    } else if (typeof localStorage !== 'undefined') {
      localStorage.removeItem(this.workspaceKey);
    }
  }

  getActiveWorkspaceId(): number | null {
    const activeWorkspace = this.activeWorkspace();

    if (activeWorkspace) {
      return activeWorkspace.id;
    }

    return this.getSavedWorkspaceId();
  }

  private getSavedWorkspaceId(): number | null {
    if (typeof localStorage === 'undefined') {
      return null;
    }

    const savedId = localStorage.getItem(this.workspaceKey);

    if (!savedId || !/^\d+$/.test(savedId)) {
      return null;
    }

    return Number(savedId);
  }

  clearWorkspaces(): void {
    this.workspaces.set([]);
    this.setActiveWorkspace(null);
  }
}
