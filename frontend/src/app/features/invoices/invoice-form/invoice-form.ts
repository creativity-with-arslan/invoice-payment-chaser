
import {
  Component,
  OnInit,
  ChangeDetectorRef,
  inject,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';

import { InvoiceService } from '../../../core/invoices/invoice.service';

import {
  Invoice,
  InvoicePayload,
} from '../../../core/invoices/invoice.models';

import { ClientService } from '../../../core/clients/client.service';
import {
  Client,
  ClientListResponse,
} from '../../../core/clients/client.models';

import { WorkspaceService } from '../../../core/workspace/workspace.service';

interface InvoiceFormItem {
  description: string;
  quantity: string;
  unitPrice: string;
  taxRate: string;
}

interface InvoiceTotals {
  subtotal: number;
  taxTotal: number;
  discountTotal: number;
  total: number;
}

@Component({
  selector: 'app-invoice-form',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './invoice-form.html',
})
export class InvoiceFormComponent implements OnInit {
  private readonly invoiceService = inject(InvoiceService);
  private readonly clientService = inject(ClientService);
  private readonly workspaceService = inject(WorkspaceService);
  private readonly route = inject(ActivatedRoute);
  private readonly cdr = inject(ChangeDetectorRef);

  clients: Client[] = [];

  clientSearch = '';
  selectedClientId: number | null = null;

  clientLoading = false;
  clientErrorMessage = '';

  issueDate = this.getLocalDate();
  dueDate = this.issueDate;

  currency =
    this.workspaceService.activeWorkspace()?.currency || 'PKR';

  discountTotal = '0.00';
  notes = '';

  items: InvoiceFormItem[] = [
    this.createEmptyItem(),
  ];

  isEditMode = false;
  invoiceId: number | null = null;

  pageLoading = false;
  formReady = false;

  loading = false;
  errorMessage = '';
  successMessage = '';

  createdInvoiceNumber = '';
  savedInvoiceId: number | null = null;

  ngOnInit(): void {
    const routeId = this.route.snapshot.paramMap.get('id');

    if (routeId !== null) {
      const id = Number(routeId);

      if (!Number.isInteger(id) || id <= 0) {
        this.errorMessage = 'Invalid invoice ID.';
        return;
      }

      this.isEditMode = true;
      this.invoiceId = id;

      this.loadInvoice(id);
      return;
    }

    this.formReady = true;
    this.loadClients();
  }

  private createEmptyItem(): InvoiceFormItem {
    return {
      description: '',
      quantity: '1',
      unitPrice: '0.00',
      taxRate: '0',
    };
  }

  private getLocalDate(): string {
    const date = new Date();

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
  }

  private addDaysToDate(dateValue: string, days: number): string {
    const date = new Date(`${dateValue}T12:00:00`);

    date.setDate(date.getDate() + days);

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
  }

  loadInvoice(id: number): void {
    this.pageLoading = true;
    this.errorMessage = '';

    this.invoiceService.show(id).subscribe({
      next: (response) => {
        const invoice = response.data;

        if (invoice.status !== 'draft') {
          this.pageLoading = false;
          this.errorMessage =
            'Only draft invoices can be edited.';
          this.cdr.detectChanges();
          return;
        }

        this.populateForm(invoice);

        this.pageLoading = false;
        this.formReady = true;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.pageLoading = false;
        this.formReady = false;

        this.errorMessage =
          error.error?.message ||
          'Unable to load this invoice. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }

  private populateForm(invoice: Invoice): void {
    this.selectedClientId = invoice.client_id;

    this.issueDate = invoice.issue_date || this.getLocalDate();
    this.dueDate = invoice.due_date || this.issueDate;

    this.currency = invoice.currency;

    this.discountTotal = (
      invoice.discount_total / 100
    ).toFixed(2);

    this.notes = invoice.notes || '';

    this.items = (invoice.items || []).map((item) => ({
      description: item.description,
      quantity: String(item.quantity),
      unitPrice: (item.unit_price / 100).toFixed(2),
      taxRate: String(item.tax_rate ?? '0'),
    }));

    if (this.items.length === 0) {
      this.items = [this.createEmptyItem()];
    }

    // Load the selected client's record into the dropdown.
    this.clientSearch = invoice.client?.name || '';

    this.loadClients(this.clientSearch);
  }

  loadClients(search = ''): void {
    this.clientLoading = true;
    this.clientErrorMessage = '';

    this.clientService.list(search, 1).subscribe({
      next: (response: ClientListResponse) => {
        this.clients = response.data;
        this.clientLoading = false;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.clientLoading = false;

        this.clientErrorMessage =
          error.error?.message ||
          'Unable to load clients. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }

  searchClients(): void {
    this.selectedClientId = null;
    this.loadClients(this.clientSearch.trim());
  }

  clearClientSearch(): void {
    this.clientSearch = '';
    this.selectedClientId = null;
    this.loadClients();
  }

  onClientSelected(): void {
    const client = this.clients.find(
      (item) => item.id === this.selectedClientId,
    );

    if (!client) {
      return;
    }

    this.currency = client.default_currency || this.currency;

    this.dueDate = this.addDaysToDate(
      this.issueDate,
      client.default_payment_terms_days ?? 0,
    );
  }

  onIssueDateChanged(): void {
    const client = this.clients.find(
      (item) => item.id === this.selectedClientId,
    );

    if (client && this.issueDate) {
      this.dueDate = this.addDaysToDate(
        this.issueDate,
        client.default_payment_terms_days ?? 0,
      );
    }
  }

  addItem(): void {
    this.items.push(this.createEmptyItem());
  }

  removeItem(index: number): void {
    if (this.items.length <= 1) {
      return;
    }

    this.items.splice(index, 1);
  }

  private toScaledInteger(
    value: string | number | null | undefined,
    scale: number,
  ): number | null {
    const normalized = String(value ?? '').trim();

    if (!/^\d+(?:\.\d+)?$/.test(normalized)) {
      return null;
    }

    const [whole, fraction = ''] = normalized.split('.');

    if (fraction.length > scale) {
      return null;
    }

    const factor = 10 ** scale;
    const paddedFraction = fraction.padEnd(scale, '0');

    const result =
      Number(whole) * factor +
      Number(paddedFraction || '0');

    return Number.isSafeInteger(result) ? result : null;
  }

  calculateLineAmounts(item: InvoiceFormItem): {
    lineTotal: number;
    lineTax: number;
  } {
    const quantity = this.toScaledInteger(item.quantity, 3);
    const unitPrice = this.toScaledInteger(item.unitPrice, 2);
    const taxRate = this.toScaledInteger(item.taxRate || '0', 4);

    if (
      quantity === null ||
      unitPrice === null ||
      taxRate === null ||
      quantity <= 0 ||
      unitPrice < 0 ||
      taxRate < 0 ||
      taxRate > 1000000
    ) {
      return {
        lineTotal: 0,
        lineTax: 0,
      };
    }

    const lineTotal = Math.floor(
      (quantity * unitPrice + 500) / 1000,
    );

    const lineTax = Math.floor(
      (lineTotal * taxRate + 500000) / 1000000,
    );

    return {
      lineTotal,
      lineTax,
    };
  }

  get totals(): InvoiceTotals {
    let subtotal = 0;
    let taxTotal = 0;

    for (const item of this.items) {
      const amounts = this.calculateLineAmounts(item);

      subtotal += amounts.lineTotal;
      taxTotal += amounts.lineTax;
    }

    const enteredDiscount = this.toScaledInteger(
      this.discountTotal || '0',
      2,
    );

    const discountTotal =
      enteredDiscount !== null ? enteredDiscount : 0;

    return {
      subtotal,
      taxTotal,
      discountTotal,
      total: Math.max(
        0,
        subtotal + taxTotal - discountTotal,
      ),
    };
  }

  formatMoney(amount: number): number {
    return amount / 100;
  }

  private validateForm(): boolean {
    if (!this.selectedClientId) {
      this.errorMessage = 'Please select a client.';
      return false;
    }

    if (!this.issueDate || !this.dueDate) {
      this.errorMessage = 'Please enter the issue and due dates.';
      return false;
    }

    if (this.dueDate < this.issueDate) {
      this.errorMessage =
        'The due date cannot be earlier than the issue date.';
      return false;
    }

    if (!/^[A-Za-z]{3}$/.test(this.currency.trim())) {
      this.errorMessage =
        'Currency must be a valid three-letter code, such as PKR.';
      return false;
    }

    if (this.items.length === 0) {
      this.errorMessage = 'Add at least one invoice item.';
      return false;
    }

    for (let index = 0; index < this.items.length; index++) {
      const item = this.items[index];

      if (!item.description.trim()) {
        this.errorMessage =
          `Enter a description for invoice item ${index + 1}.`;
        return false;
      }

      if (item.description.trim().length > 255) {
        this.errorMessage =
          `The description for item ${index + 1} is too long.`;
        return false;
      }

      const quantity = this.toScaledInteger(item.quantity, 3);
      const unitPrice = this.toScaledInteger(item.unitPrice, 2);
      const taxRate = this.toScaledInteger(item.taxRate || '0', 4);

      if (quantity === null || quantity <= 0) {
        this.errorMessage =
          `Item ${index + 1} must have a valid quantity greater than zero, with up to three decimal places.`;
        return false;
      }

      if (unitPrice === null || unitPrice < 0) {
        this.errorMessage =
          `Item ${index + 1} must have a valid price with up to two decimal places.`;
        return false;
      }

      if (
        taxRate === null ||
        taxRate < 0 ||
        taxRate > 1000000
      ) {
        this.errorMessage =
          `Item ${index + 1} must have a tax rate between 0 and 100, with up to four decimal places.`;
        return false;
      }
    }

    const discount = this.toScaledInteger(
      this.discountTotal || '0',
      2,
    );

    if (discount === null || discount < 0) {
      this.errorMessage =
        'Enter a valid discount with up to two decimal places.';
      return false;
    }

    if (discount > this.totals.subtotal + this.totals.taxTotal) {
      this.errorMessage =
        'Discount cannot exceed the invoice amount.';
      return false;
    }

    return true;
  }

  submit(): void {
    this.errorMessage = '';

    if (this.loading || this.createdInvoiceNumber) {
      return;
    }

    if (!this.validateForm()) {
      return;
    }

    const discountInMinorUnits = this.toScaledInteger(
      this.discountTotal || '0',
      2,
    );

    const payload: InvoicePayload = {
      client_id: this.selectedClientId!,
      issue_date: this.issueDate,
      due_date: this.dueDate,
      currency: this.currency.trim().toUpperCase(),
      discount_total: discountInMinorUnits!,
      notes: this.notes.trim() || null,

      items: this.items.map((item) => ({
        description: item.description.trim(),
        quantity: item.quantity,
        unit_price: this.toScaledInteger(item.unitPrice, 2)!,
        tax_rate: item.taxRate || '0',
      })),
    };

    this.loading = true;

    const request = this.isEditMode && this.invoiceId
      ? this.invoiceService.update(this.invoiceId, payload)
      : this.invoiceService.create(payload);

    request.subscribe({
      next: (response) => {
        this.loading = false;
        this.createdInvoiceNumber = response.data.number;
        this.savedInvoiceId = response.data.id;

        this.successMessage = this.isEditMode
          ? `Invoice ${response.data.number} was updated successfully.`
          : `Invoice ${response.data.number} was created successfully as a draft.`;

        this.cdr.detectChanges();
      },

      error: (error) => {
        this.loading = false;

        const validationErrors = error.error?.errors as
          | Record<string, string[]>
          | undefined;

        const firstValidationError = validationErrors
          ? Object.values(validationErrors).flat()[0]
          : null;

        this.errorMessage =
          firstValidationError ||
          error.error?.message ||
          'Unable to save invoice. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }
}
