import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router } from '@angular/router';

import { AuthService } from '../../core/auth/auth.service';
import { WorkspaceService } from '../../core/workspace/workspace.service';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.scss',
})
export class Dashboard {
  constructor(
    public readonly authService: AuthService,
    public readonly workspaceService: WorkspaceService,
    private readonly router: Router,
  ) {}

  selectWorkspace(workspaceId: number): void {
    const workspace = this.workspaceService.workspaces().find(
      (item) => item.id === workspaceId,
    );

    if (workspace) {
      this.workspaceService.setActiveWorkspace(workspace);
    }
  }

  logout(): void {
    this.authService.logout().subscribe({
      next: () => {
        this.workspaceService.clearWorkspaces();
        this.router.navigate(['/login']);
      },
      error: () => {
        this.authService.logoutLocally();
        this.workspaceService.clearWorkspaces();
        this.router.navigate(['/login']);
      },
    });
  }
}
