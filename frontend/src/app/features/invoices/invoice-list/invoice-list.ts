import {
  Component,
  OnInit,
  inject,
  ChangeDetectorRef,
} from '@angular/core';
import { CanDirective } from '../../../shared/directives/can.directive';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';

import { InvoiceService } from '../../../core/invoices/invoice.service';

import {
  Invoice,
  InvoiceListResponse,
  InvoiceStatus,
} from '../../../core/invoices/invoice.models';

@Component({
  selector: 'app-invoice-list',
  standalone: true,
  imports: [CommonModule, RouterLink, FormsModule, CanDirective],
  templateUrl: './invoice-list.html',
})
export class InvoiceListComponent implements OnInit {
  private readonly invoiceService = inject(InvoiceService);
  private readonly cdr = inject(ChangeDetectorRef);

  invoices: Invoice[] = [];

  searchTerm = '';
  statusFilter = '';

  loading = false;
  errorMessage = '';

  currentPage = 1;
  lastPage = 1;
  totalInvoices = 0;

  readonly statuses: { value: InvoiceStatus; label: string }[] = [
    { value: 'draft', label: 'Draft' },
    { value: 'sent', label: 'Sent' },
    { value: 'viewed', label: 'Viewed' },
    { value: 'partially_paid', label: 'Partially Paid' },
    { value: 'paid', label: 'Paid' },
    { value: 'overdue', label: 'Overdue' },
    { value: 'void', label: 'Void' },
  ];

  ngOnInit(): void {
    this.loadInvoices();
  }

  loadInvoices(page = 1): void {
    this.loading = true;
    this.errorMessage = '';

    this.invoiceService
      .list(this.searchTerm, this.statusFilter, page)
      .subscribe({
        next: (response: InvoiceListResponse) => {
          this.invoices = response.data;

          this.currentPage = response.meta.current_page;
          this.lastPage = response.meta.last_page;
          this.totalInvoices = response.meta.total;

          this.loading = false;

          this.cdr.detectChanges();
        },

        error: (error) => {
          this.loading = false;

          this.errorMessage =
            error.error?.message ||
            'Unable to load invoices. Please try again.';

          this.cdr.detectChanges();
        },
      });
  }

  searchInvoices(): void {
    this.loadInvoices(1);
  }

  clearFilters(): void {
    this.searchTerm = '';
    this.statusFilter = '';

    this.loadInvoices(1);
  }

  changePage(page: number): void {
    if (page < 1 || page > this.lastPage) {
      return;
    }

    this.loadInvoices(page);
  }

  formatMoney(amount: number): number {
    return amount / 100;
  }

  formatStatus(status: InvoiceStatus): string {
    return status.replace(/_/g, ' ');
  }

  getStatusClass(status: InvoiceStatus): string {
    const classes: Record<InvoiceStatus, string> = {
      draft: 'bg-slate-100 text-slate-700',
      sent: 'bg-blue-50 text-blue-700',
      viewed: 'bg-violet-50 text-violet-700',
      partially_paid: 'bg-amber-50 text-amber-700',
      paid: 'bg-green-50 text-green-700',
      overdue: 'bg-red-50 text-red-700',
      void: 'bg-gray-100 text-gray-600',
    };

    return classes[status] || 'bg-slate-100 text-slate-700';
  }
}