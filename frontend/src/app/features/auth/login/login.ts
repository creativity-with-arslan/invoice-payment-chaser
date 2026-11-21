import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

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

  constructor(
    private readonly authService: AuthService,
    private readonly workspaceService: WorkspaceService,
    private readonly router: Router,
  ) {}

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

        this.loading = false;
        this.router.navigate(['/dashboard']);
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
