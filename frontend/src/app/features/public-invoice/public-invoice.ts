import {
  Component,
  OnInit,
  ChangeDetectorRef,
  inject,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import { ActivatedRoute } from '@angular/router';

import { PublicInvoiceService } from '../../core/invoices/public-invoice.service';
import { PublicInvoice } from '../../core/invoices/public-invoice.models';

@Component({
  selector: 'app-public-invoice',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './public-invoice.html',
})
export class PublicInvoiceComponent implements OnInit {
  private readonly invoiceService = inject(PublicInvoiceService);
  private readonly route = inject(ActivatedRoute);
  private readonly cdr = inject(ChangeDetectorRef);

  invoice: PublicInvoice | null = null;

  loading = true;
  errorMessage = '';

  ngOnInit(): void {
    const token = this.route.snapshot.paramMap.get('token');

    if (!token) {
      this.loading = false;
      this.errorMessage = 'Invalid invoice link.';
      return;
    }

    this.loadInvoice(token);
  }

  loadInvoice(token: string): void {
    this.loading = true;
    this.errorMessage = '';

    this.invoiceService.show(token).subscribe({
      next: (response) => {
        this.invoice = response.data;
        this.loading = false;
        this.cdr.detectChanges();
      },

      error: (error) => {
        this.loading = false;

        this.errorMessage =
          error.error?.message ||
          'Unable to load this invoice. Please check the link.';

        this.cdr.detectChanges();
      },
    });
  }

  formatMoney(amount: number): number {
    return amount / 100;
  }
}