import { InvoiceDetailComponent } from './features/invoices/invoice-detail/invoice-detail';
import { Routes } from '@angular/router';
import { InvoiceFormComponent } from './features/invoices/invoice-form/invoice-form';
import { InvoiceListComponent } from './features/invoices/invoice-list/invoice-list';
import { Login } from './features/auth/login/login';
import { Register } from './features/auth/register/register';
import { Dashboard } from './features/dashboard/dashboard';
import { AcceptInvitation } from './features/invitations/accept-invitation';
import { TeamManagement } from './features/team/team-management';
import { PublicInvoiceComponent } from './features/public-invoice/public-invoice';
import { ClientListComponent } from './features/clients/client-list/client-list';
import { ClientFormComponent } from './features/clients/client-form/client-form';
import { ClientDetailComponent } from './features/clients/client-detail/client-detail';

import { authGuard } from './core/guards/auth.guard';
import { permissionGuard } from './core/guards/permission.guard';

export const routes: Routes = [
  {
    path: '',
    redirectTo: 'login',
    pathMatch: 'full',
  },
  {
    path: 'login',
    component: Login,
  },
  {
    path: 'register',
    component: Register,
  },
  {
    path: 'accept-invitation',
    component: AcceptInvitation,
  },
  {
    path: 'dashboard',
    component: Dashboard,
    canActivate: [authGuard],
  },

  // Team Management
  {
    path: 'team',
    component: TeamManagement,
    canActivate: [permissionGuard],
    data: {
      permission: 'members.manage',
    },
  },
// Create Invoice
{
  path: 'invoices/new',
  component: InvoiceFormComponent,
  canActivate: [permissionGuard],
  data: {
    permission: 'invoices.create',
  },
},
// Edit Draft Invoice
{
  path: 'invoices/:id/edit',
  component: InvoiceFormComponent,
  canActivate: [permissionGuard],
  data: {
    permission: 'invoices.update',
  },
},
// Invoice Details
{
  path: 'invoices/:id',
  component: InvoiceDetailComponent,
  canActivate: [permissionGuard],
  data: {
    permission: 'invoices.view',
  },
},
// Invoice List
{
  path: 'invoices',
  component: InvoiceListComponent,
  canActivate: [permissionGuard],
  data: {
    permission: 'invoices.view',
  },
},
  // Clients List
  {
    path: 'clients',
    component: ClientListComponent,
    canActivate: [permissionGuard],
    data: {
      permission: 'clients.view',
    },
  },

  // Create Client
  {
    path: 'clients/new',
    component: ClientFormComponent,
    canActivate: [permissionGuard],
    data: {
      permission: 'clients.manage',
    },
  },

  // Edit Client
  {
    path: 'clients/:id/edit',
    component: ClientFormComponent,
    canActivate: [permissionGuard],
    data: {
      permission: 'clients.manage',
    },
  },

  // Client Details
  {
    path: 'clients/:id',
    component: ClientDetailComponent,
    canActivate: [permissionGuard],
    data: {
      permission: 'clients.view',
    },
  },

{
  path: 'i/:token',
  component: PublicInvoiceComponent,
},

  {
    path: '**',
    redirectTo: 'login',
  },
];
