
import {
  Component,
  OnInit,
  inject,
  ChangeDetectorRef,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';

import { ClientService } from '../../../core/clients/client.service';
import { Client } from '../../../core/clients/client.models';
import { CanDirective } from '../../../shared/directives/can.directive';

@Component({
  selector: 'app-client-detail',
  standalone: true,
  imports: [CommonModule, RouterLink, CanDirective],
  templateUrl: './client-detail.html',
})
export class ClientDetailComponent implements OnInit {
  private readonly clientService = inject(ClientService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);

  client: Client | null = null;

  loading = false;
  deleting = false;
  confirmDelete = false;
  errorMessage = '';

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));

    if (!id || id < 1) {
      this.errorMessage = 'Invalid client ID.';
      return;
    }

    this.loadClient(id);
  }

  loadClient(id: number): void {
    this.loading = true;
    this.errorMessage = '';

    this.clientService.show(id).subscribe({
      next: (response) => {
        this.client = response.data;
        this.loading = false;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.loading = false;

        this.errorMessage =
          error.error?.message || 'Unable to load this client.';

        this.cdr.detectChanges();
      },
    });
  }

  deleteClient(): void {
    if (!this.client || this.deleting) {
      return;
    }

    this.deleting = true;
    this.errorMessage = '';

    this.clientService.delete(this.client.id).subscribe({
      next: () => {
        this.router.navigate(['/clients']);
      },

      error: (error) => {
        this.deleting = false;

        this.errorMessage =
          error.error?.message || 'Unable to delete this client.';

        this.cdr.detectChanges();
      },
    });
  }
}
