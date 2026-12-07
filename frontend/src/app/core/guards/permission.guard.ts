
import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { catchError, map, of } from 'rxjs';

import { AuthService } from '../auth/auth.service';
import { WorkspaceService } from '../workspace/workspace.service';

export const permissionGuard: CanActivateFn = (route) => {
  const authService = inject(AuthService);
  const workspaceService = inject(WorkspaceService);
  const router = inject(Router);

  const requiredPermission = route.data['permission'] as
    | string
    | undefined;

  // Check whether the user has a valid login token.
  if (!authService.getToken()) {
    return router.createUrlTree(['/login']);
  }

  // If no permission is configured, allow access.
  if (!requiredPermission) {
    return true;
  }

  // If the user is already loaded, check permissions immediately.
  if (authService.currentUser()) {
    return authService.hasPermission(requiredPermission)
      ? true
      : router.createUrlTree(['/dashboard']);
  }

  // On browser refresh, load the user and permissions first.
  return authService.loadCurrentUser().pipe(
    map((response) => {
      workspaceService.initializeWorkspaces(
        response.user.workspaces ?? [],
      );

      return authService.hasPermission(requiredPermission)
        ? true
        : router.createUrlTree(['/dashboard']);
    }),
    catchError(() => {
      authService.logoutLocally();
      workspaceService.clearWorkspaces();

      return of(router.createUrlTree(['/login']));
    }),
  );
};
