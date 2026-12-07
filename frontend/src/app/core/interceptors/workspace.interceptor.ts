
import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';

import { WorkspaceService } from '../workspace/workspace.service';

export const workspaceInterceptor: HttpInterceptorFn = (request, next) => {
  const workspaceService = inject(WorkspaceService);
  const workspaceId = workspaceService.getActiveWorkspaceId();

  if (!workspaceId) {
    return next(request);
  }

  const workspaceRequest = request.clone({
    setHeaders: {
      'X-Workspace-Id': String(workspaceId),
    },
  });

  return next(workspaceRequest);
};
