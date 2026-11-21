
import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { HttpErrorResponse } from '@angular/common/http';

import { AuthService } from '../../../core/auth/auth.service';
import { WorkspaceService } from '../../../core/workspace/workspace.service';
import { RegisterRequest } from '../../../core/auth/auth.models';

@Component({
  selector: 'app-register',
  standalone: true,
  imports: [FormsModule, RouterLink],
  templateUrl: './register.html',
  styleUrl: './register.scss'
})
export class Register {
  name = '';
  email = '';
  password = '';
  password_confirmation = '';

  workspace_name = '';
  currency = 'PKR';

  loading = false;
  errorMessage = '';

  constructor(
    private authService: AuthService,
    private workspaceService: WorkspaceService,
    private router: Router
  ) {}

  register(): void {
    if (this.loading) {
      return;
    }

    this.errorMessage = '';

    if (
      !this.name.trim() ||
      !this.email.trim() ||
      !this.password ||
      !this.password_confirmation ||
      !this.workspace_name.trim() ||
      !this.currency
    ) {
      this.errorMessage = 'Please fill in all required fields.';
      return;
    }

    if (this.password !== this.password_confirmation) {
      this.errorMessage = 'Passwords do not match.';
      return;
    }

    const payload: RegisterRequest = {
      name: this.name.trim(),
      email: this.email.trim(),
      password: this.password,
      password_confirmation: this.password_confirmation,
      workspace_name: this.workspace_name.trim(),
      currency: this.currency
    };

    this.loading = true;

    this.authService.register(payload).subscribe({
      next: (response) => {
        this.workspaceService.initializeWorkspaces(
          response.user.workspaces
        );

        this.loading = false;
        this.router.navigate(['/dashboard']);
      },

      error: (error: HttpErrorResponse) => {
        this.loading = false;

        const validationErrors = error.error?.errors;

        if (validationErrors) {
          const firstError = Object.values(
            validationErrors as Record<string, string[]>
          ).flat()[0];

          this.errorMessage =
            firstError || 'Please check your registration details.';
        } else {
          this.errorMessage =
            error.error?.message ||
            'Registration failed. Please try again.';
        }
      }
    });
  }
}
