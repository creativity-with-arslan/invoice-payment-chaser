
import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { EMPTY, of } from 'rxjs';
import {
  catchError,
  finalize,
  map,
  switchMap,
  tap,
} from 'rxjs/operators';
import {  Observable} from 'rxjs';
import { AuthService } from '../../core/auth/auth.service';
import { WorkspaceService } from '../../core/workspace/workspace.service';
import { InvitationService } from '../../core/workspace/invitation.service';

@Component({
  selector: 'app-accept-invitation',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './accept-invitation.html',
})
export class AcceptInvitation implements OnInit {
  loading = false;
  errorMessage = '';

  constructor(
    private readonly route: ActivatedRoute,
    private readonly router: Router,
    private readonly authService: AuthService,
    private readonly workspaceService: WorkspaceService,
    private readonly invitationService: InvitationService,
  ) {}

  ngOnInit(): void {
    const token = this.route.snapshot.queryParamMap.get('token');

    if (!token) {
      this.errorMessage = 'The invitation link is missing its token.';
      return;
    }

    if (!this.authService.getToken()) {
      this.router.navigate(['/login'], {
        queryParams: { invitationToken: token },
      });
      return;
    }

    this.acceptInvitation(token);
  }

  private acceptInvitation(token: string): void {
    this.loading = true;
    this.errorMessage = '';

  const prepareUser$: Observable<void> = this.authService.currentUser()
  ? of(undefined)
  : this.authService.loadCurrentUser().pipe(
      tap((response) => {
        this.workspaceService.initializeWorkspaces(
          response.user.workspaces ?? [],
        );
      }),
      map(() => undefined),
    );

    prepareUser$
      .pipe(
        switchMap(() => this.invitationService.accept(token)),

        switchMap((acceptResponse) =>
          this.authService.loadCurrentUser().pipe(
            map((meResponse) => {
              this.workspaceService.initializeWorkspaces(
                meResponse.user.workspaces ?? [],
              );

              const joinedWorkspace =
                this.workspaceService.workspaces().find(
                  (workspace) =>
                    workspace.id === acceptResponse.workspace.id,
                );

              if (!joinedWorkspace) {
                throw new Error(
                  'The invitation was accepted, but the new workspace could not be loaded.',
                );
              }

              this.workspaceService.setActiveWorkspace(
                joinedWorkspace,
              );

              return joinedWorkspace;
            }),
          ),
        ),

        switchMap(() => this.authService.loadCurrentUser()),

        tap(() => {
          this.router.navigate(['/dashboard']);
        }),

        catchError((error) => {
          this.errorMessage =
            error.error?.message ??
            error.message ??
            'Unable to accept this invitation. Please try again.';

          return EMPTY;
        }),

        finalize(() => {
          this.loading = false;
        }),
      )
      .subscribe();
  }
}
