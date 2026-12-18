
import {
  Component,
  OnInit,
  ChangeDetectorRef,
  inject,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';

import { InvoiceService } from '../../../core/invoices/invoice.service';

import {
  Invoice,
  InvoiceStatus,
} from '../../../core/invoices/invoice.models';

import { CanDirective } from '../../../shared/directives/can.directive';

@Component({
  selector: 'app-invoice-detail',
  standalone: true,
  imports: [CommonModule, RouterLink, CanDirective],
  templateUrl: './invoice-detail.html',
})
export class InvoiceDetailComponent implements OnInit {
  private readonly invoiceService = inject(InvoiceService);
  private readonly route = inject(ActivatedRoute);
  private readonly cdr = inject(ChangeDetectorRef);
private readonly router = inject(Router);
  invoice: Invoice | null = null;

  loading = true;
  downloadingPdf = false;
  sendingEmail = false;
deleting = false;
  errorMessage = '';
  actionSuccessMessage = '';

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));

    if (!Number.isInteger(id) || id <= 0) {
      this.loading = false;
      this.errorMessage = 'Invalid invoice ID.';
      return;
    }

    this.loadInvoice(id);
  }

  loadInvoice(id: number): void {
    this.loading = true;
    this.errorMessage = '';

    this.invoiceService.show(id).subscribe({
      next: (response) => {
        this.invoice = response.data;
        this.loading = false;
        this.cdr.detectChanges();
      },

      error: (error) => {
        this.loading = false;

        this.errorMessage =
          error.error?.message ||
          'Unable to load this invoice. Please try again.';

        this.cdr.detectChanges();
      },
    });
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

  downloadPdf(): void {
    if (!this.invoice || this.downloadingPdf) {
      return;
    }

    this.downloadingPdf = true;
    this.errorMessage = '';
    this.actionSuccessMessage = '';

    this.invoiceService.downloadPdf(this.invoice.id).subscribe({
      next: (blob) => {
        this.downloadingPdf = false;

        if (!blob.size) {
          this.errorMessage = 'The generated PDF file is empty.';
          this.cdr.detectChanges();
          return;
        }

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = `${this.invoice!.number}.pdf`;

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        URL.revokeObjectURL(url);

        this.actionSuccessMessage = 'Invoice PDF downloaded successfully.';

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.downloadingPdf = false;

        this.errorMessage =
          error.error?.message ||
          'Unable to download the invoice PDF. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }

  sendInvoice(): void {
    if (!this.invoice || this.sendingEmail) {
      return;
    }

    this.sendingEmail = true;
    this.errorMessage = '';
    this.actionSuccessMessage = '';

    this.invoiceService.send(this.invoice.id).subscribe({
      next: (response) => {
        this.sendingEmail = false;

        this.actionSuccessMessage =
          `${response.message} Email log ID: ${response.email_log_id}.`;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.sendingEmail = false;

        this.errorMessage =
          error.error?.message ||
          'Unable to send the invoice email. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }
  deleteInvoice(): void {
  if (!this.invoice || this.deleting) {
    return;
  }

  if (this.invoice.status !== 'draft') {
    this.errorMessage = 'Only draft invoices can be deleted.';
    return;
  }

  const confirmed = window.confirm(
    `Are you sure you want to delete invoice ${this.invoice.number}? This action cannot be undone.`,
  );

  if (!confirmed) {
    return;
  }

  this.deleting = true;
  this.errorMessage = '';

  this.invoiceService.delete(this.invoice.id).subscribe({
    next: () => {
      this.router.navigate(['/invoices']);
    },

    error: (error) => {
      this.deleting = false;

      this.errorMessage =
        error.error?.message ||
        'Unable to delete this invoice. Please try again.';

      this.cdr.detectChanges();
    },
  });
}
}
