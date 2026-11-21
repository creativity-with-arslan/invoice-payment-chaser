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

    const savedWorkspaceId = localStorage.getItem(this.workspaceKey);

    const savedWorkspace = workspaces.find(
      (workspace) => workspace.id === Number(savedWorkspaceId),
    );

    const workspaceToSelect = savedWorkspace ?? workspaces[0];

    this.setActiveWorkspace(workspaceToSelect);
  }

  setActiveWorkspace(workspace: Workspace | null): void {
    this.activeWorkspace.set(workspace);

    if (workspace) {
      localStorage.setItem(this.workspaceKey, String(workspace.id));
    } else {
      localStorage.removeItem(this.workspaceKey);
    }
  }

  clearWorkspaces(): void {
    this.workspaces.set([]);
    this.setActiveWorkspace(null);
  }
}
