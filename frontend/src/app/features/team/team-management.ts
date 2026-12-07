
import {
  Component,
  OnInit,
  ChangeDetectorRef,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import {
  InvitationRecord,
  InvitationRole,
  InvitationService,
} from '../../core/workspace/invitation.service';

@Component({
  selector: 'app-team-management',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './team-management.html',
})
export class TeamManagement implements OnInit {
  email = '';
  role: InvitationRole = 'staff';

  invitations: InvitationRecord[] = [];

  loading = false;
  submitting = false;

  errorMessage = '';
  successMessage = '';

  constructor(
    private readonly invitationService: InvitationService,
    private readonly changeDetector: ChangeDetectorRef,
  ) {}

  ngOnInit(): void {
    this.loadInvitations();
  }

  loadInvitations(): void {
    this.loading = true;
    this.errorMessage = '';
    this.changeDetector.markForCheck();

    this.invitationService.list().subscribe({
      next: (response) => {
        this.invitations = response.invitations;
        this.loading = false;

        this.changeDetector.markForCheck();
      },
      error: (error) => {
        this.loading = false;
        this.errorMessage =
          error.error?.message ??
          'Unable to load workspace invitations.';

        this.changeDetector.markForCheck();
      },
    });
  }

  sendInvitation(): void {
    this.errorMessage = '';
    this.successMessage = '';

    const normalizedEmail = this.email.trim().toLowerCase();

    if (!normalizedEmail) {
      this.errorMessage = 'Please enter an email address.';
      return;
    }

    this.submitting = true;
    this.changeDetector.markForCheck();

    this.invitationService.create({
      email: normalizedEmail,
      role: this.role,
    }).subscribe({
      next: () => {
        this.submitting = false;
        this.email = '';
        this.role = 'staff';

        this.successMessage =
          'Invitation created successfully. The email has been queued for delivery.';

        this.changeDetector.markForCheck();
        this.loadInvitations();
      },
      error: (error) => {
        this.submitting = false;

        this.errorMessage =
          error.error?.errors?.email?.[0] ??
          error.error?.message ??
          'Unable to create the invitation.';

        this.changeDetector.markForCheck();
      },
    });
  }
}
