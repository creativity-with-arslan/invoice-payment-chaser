
import {
  Component,
  OnInit,
  inject,
  ChangeDetectorRef,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';

import { ClientService } from '../../../core/clients/client.service';

import {
  Client,
  ClientListResponse,
} from '../../../core/clients/client.models';

import { CanDirective } from '../../../shared/directives/can.directive';

@Component({
  selector: 'app-client-list',
  standalone: true,
  imports: [CommonModule, RouterLink, FormsModule, CanDirective],
  templateUrl: './client-list.html',
})
export class ClientListComponent implements OnInit {
  private readonly clientService = inject(ClientService);
  private readonly cdr = inject(ChangeDetectorRef);

  clients: Client[] = [];

  searchTerm = '';

  loading = false;
  errorMessage = '';

  currentPage = 1;
  lastPage = 1;
  totalClients = 0;

  ngOnInit(): void {
    this.loadClients();
  }

  loadClients(page = 1): void {
    this.loading = true;
    this.errorMessage = '';

    this.clientService.list(this.searchTerm, page).subscribe({
      next: (response: ClientListResponse) => {
        this.clients = response.data;
        this.currentPage = response.meta.current_page;
        this.lastPage = response.meta.last_page;
        this.totalClients = response.meta.total;
        this.loading = false;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.loading = false;

        this.errorMessage =
          error.error?.message || 'Unable to load clients. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }

  searchClients(): void {
    this.loadClients(1);
  }

  clearSearch(): void {
    this.searchTerm = '';
    this.loadClients(1);
  }

  changePage(page: number): void {
    if (page < 1 || page > this.lastPage) {
      return;
    }

    this.loadClients(page);
  }
}
