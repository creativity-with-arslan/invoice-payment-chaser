
import { Router, RouterLink } from '@angular/router';
import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CanDirective } from '../../shared/directives/can.directive';

import { AuthService } from '../../core/auth/auth.service';
import { WorkspaceService } from '../../core/workspace/workspace.service';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink, CanDirective],
  templateUrl: './dashboard.html',
  host: {
    class: 'block min-h-screen overflow-x-hidden bg-[#f5f7fb] font-sans text-[#1e293b]',
  },
})
export class Dashboard {
  isMobileMenuOpen = false;

  constructor(
    public readonly authService: AuthService,
    public readonly workspaceService: WorkspaceService,
    private readonly router: Router,
  ) {}

  toggleMobileMenu(): void {
    this.isMobileMenuOpen = !this.isMobileMenuOpen;
  }

  closeMobileMenu(): void {
    this.isMobileMenuOpen = false;
  }

  selectWorkspace(workspaceId: number): void {
    const workspace = this.workspaceService.workspaces().find(
      (item) => item.id === workspaceId,
    );

    if (!workspace) {
      return;
    }

    this.workspaceService.setActiveWorkspace(workspace);
    this.closeMobileMenu();

    this.authService.loadCurrentUser().subscribe();
  }

  logout(): void {
    this.closeMobileMenu();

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
