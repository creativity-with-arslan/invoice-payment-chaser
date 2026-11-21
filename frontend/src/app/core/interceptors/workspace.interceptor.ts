import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';

import { WorkspaceService } from '../workspace/workspace.service';

export const workspaceInterceptor: HttpInterceptorFn = (request, next) => {
  const workspaceService = inject(WorkspaceService);
  const workspace = workspaceService.activeWorkspace();

  if (!workspace) {
    return next(request);
  }

  const workspaceRequest = request.clone({
    setHeaders: {
      'X-Workspace-Id': String(workspace.id),
    },
  });

  return next(workspaceRequest);
};
