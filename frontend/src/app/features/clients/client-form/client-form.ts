
import {
  Component,
  OnInit,
  inject,
  ChangeDetectorRef,
} from '@angular/core';

import { CommonModule } from '@angular/common';
import {
  ReactiveFormsModule,
  FormBuilder,
  Validators,
} from '@angular/forms';

import {
  ActivatedRoute,
  Router,
  RouterLink,
} from '@angular/router';

import { ClientService } from '../../../core/clients/client.service';
import { ClientPayload } from '../../../core/clients/client.models';

@Component({
  selector: 'app-client-form',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './client-form.html',
})
export class ClientFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly clientService = inject(ClientService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly cdr = inject(ChangeDetectorRef);

  clientId: number | null = null;

  isEditMode = false;
  loading = false;
  saving = false;
  errorMessage = '';

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    company: [''],
    email: ['', [Validators.email, Validators.maxLength(255)]],
    extra_emails: [''],
    phone: [''],

    address_line_1: [''],
    address_line_2: [''],
    city: [''],
    state: [''],
    postal_code: [''],
    country: [''],

    tax_id: [''],
    default_currency: [''],
    default_payment_terms_days: [30, [Validators.min(0), Validators.max(365)]],
    notes: [''],
    reminders_enabled: [true],
  });

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));

    if (id > 0) {
      this.clientId = id;
      this.isEditMode = true;
      this.loadClient(id);
    }
  }

  loadClient(id: number): void {
    this.loading = true;
    this.errorMessage = '';

    this.clientService.show(id).subscribe({
      next: (response) => {
        const client = response.data;

        this.form.patchValue({
          name: client.name,
          company: client.company ?? '',
          email: client.email ?? '',
          extra_emails: client.extra_emails?.join(', ') ?? '',
          phone: client.phone ?? '',

          address_line_1: client.address.line_1 ?? '',
          address_line_2: client.address.line_2 ?? '',
          city: client.address.city ?? '',
          state: client.address.state ?? '',
          postal_code: client.address.postal_code ?? '',
          country: client.address.country ?? '',

          tax_id: client.tax_id ?? '',
          default_currency: client.default_currency,
          default_payment_terms_days: client.default_payment_terms_days,
          notes: client.notes ?? '',
          reminders_enabled: client.reminders_enabled,
        });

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

  saveClient(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();

    const extraEmails = value.extra_emails
      .split(',')
      .map((email) => email.trim())
      .filter((email) => email.length > 0);

    const payload: ClientPayload = {
      name: value.name.trim(),
      company: value.company.trim() || null,
      email: value.email.trim() || null,
      extra_emails: extraEmails.length > 0 ? extraEmails : null,
      phone: value.phone.trim() || null,

      address_line_1: value.address_line_1.trim() || null,
      address_line_2: value.address_line_2.trim() || null,
      city: value.city.trim() || null,
      state: value.state.trim() || null,
      postal_code: value.postal_code.trim() || null,
      country: value.country.trim() || null,

      tax_id: value.tax_id.trim() || null,
      default_currency: value.default_currency.trim() || undefined,
      default_payment_terms_days: value.default_payment_terms_days,
      notes: value.notes.trim() || null,
      reminders_enabled: value.reminders_enabled,
    };

    this.saving = true;
    this.errorMessage = '';

    const request = this.isEditMode && this.clientId !== null
      ? this.clientService.update(this.clientId, payload)
      : this.clientService.create(payload);

    request.subscribe({
      next: (response) => {
        this.saving = false;
        this.router.navigate(['/clients', response.data.id]);
      },

      error: (error) => {
        this.saving = false;

        this.errorMessage =
          error.error?.message || 'Unable to save the client. Please try again.';

        this.cdr.detectChanges();
      },
    });
  }
}
