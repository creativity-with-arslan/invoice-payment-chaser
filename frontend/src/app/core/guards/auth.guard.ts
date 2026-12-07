
import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, map, of } from 'rxjs';

import { AuthService } from '../auth/auth.service';
import { WorkspaceService } from '../workspace/workspace.service';

export const authGuard: CanActivateFn = () => {
  const authService = inject(AuthService);
  const workspaceService = inject(WorkspaceService);
  const router = inject(Router);

  if (!authService.getToken()) {
    return router.createUrlTree(['/login']);
  }

  if (authService.currentUser()) {
    return true;
  }

  return authService.loadCurrentUser().pipe(
    map((response) => {
      workspaceService.initializeWorkspaces(
        response.user.workspaces ?? [],
      );

      return true;
    }),
    catchError(() => {
      authService.logoutLocally();
      workspaceService.clearWorkspaces();

      return of(router.createUrlTree(['/login']));
    }),
  );
};
