import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  ActivatedRoute,
  Router,
  RouterLink,
} from '@angular/router';

import { AuthService } from '../../../core/auth/auth.service';
import { WorkspaceService } from '../../../core/workspace/workspace.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [FormsModule, RouterLink],
  templateUrl: './login.html',
  styleUrl: './login.scss',
})
export class Login {
  email = '';
  password = '';
  loading = false;
  errorMessage = '';

  private readonly invitationToken: string | null;

  invitationQueryParams: Record<string, string> = {};

  constructor(
    private readonly authService: AuthService,
    private readonly workspaceService: WorkspaceService,
    private readonly router: Router,
    private readonly route: ActivatedRoute,
  ) {
    this.invitationToken =
      this.route.snapshot.queryParamMap.get('invitationToken');

    if (this.invitationToken) {
      this.invitationQueryParams = {
        invitationToken: this.invitationToken,
      };
    }
  }

  submit(): void {
    if (this.loading) return;

    this.loading = true;
    this.errorMessage = '';

    this.authService.login({
      email: this.email,
      password: this.password,
    }).subscribe({
      next: (response) => {
        this.workspaceService.initializeWorkspaces(
          response.user.workspaces ?? [],
        );

        this.authService.loadCurrentUser().subscribe({
          next: () => {
            this.loading = false;

            if (this.invitationToken) {
              this.router.navigate(['/accept-invitation'], {
                queryParams: { token: this.invitationToken },
              });
              return;
            }

            this.router.navigate(['/dashboard']);
          },
          error: () => {
            this.loading = false;
            this.errorMessage =
              'Login succeeded, but workspace permissions could not be loaded. Please try again.';
          },
        });
      },

      error: (error) => {
        this.loading = false;

        if (error.status === 422) {
          this.errorMessage =
            error.error?.errors?.email?.[0] ??
            'Invalid email or password.';
        } else {
          this.errorMessage =
            error.error?.message ??
            'Unable to login. Please try again.';
        }
      },
    });
  }
}