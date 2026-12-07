
import { Routes } from '@angular/router';

import { Login } from './features/auth/login/login';
import { Register } from './features/auth/register/register';
import { Dashboard } from './features/dashboard/dashboard';
import { AcceptInvitation } from './features/invitations/accept-invitation';
import { TeamManagement } from './features/team/team-management';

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
{
  path: 'team',
  component: TeamManagement,
  canActivate: [permissionGuard],
  data: {
    permission: 'members.manage',
  },
},

  {
    path: '**',
    redirectTo: 'login',
  },
];
