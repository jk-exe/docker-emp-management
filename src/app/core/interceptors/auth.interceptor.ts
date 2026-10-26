
import { Injectable } from '@angular/core';

import {
  HttpRequest,
  HttpHandler,
  HttpEvent,
  HttpInterceptor,
  HttpErrorResponse,
  HttpResponse
} from '@angular/common/http';

import {
  catchError,
  filter,
  switchMap,
  take,
  finalize
} from 'rxjs/operators';

import {
  Observable,
  BehaviorSubject,
  throwError
} from 'rxjs';

import { AuthServiceService } from
  'src/app/services/auth-service.service';

@Injectable()
export class AuthInterceptor implements HttpInterceptor {

  private isRefreshing = false;

  private refreshTokenSubject =
    new BehaviorSubject<string | null>(null);

  constructor(
    private authService: AuthServiceService
  ) {}

  intercept(
    request: HttpRequest<unknown>,
    next: HttpHandler
  ): Observable<HttpEvent<unknown>> {
      console.log('interceptor is calling',this.isRefreshing);
    const isRefreshRequest =
      request.url.includes('/auth/refresh');

    // Preserve the refresh token header supplied by the service.
    if (!isRefreshRequest) {
      const userDetails =
        localStorage.getItem('userData');

      if (userDetails) {
        try {
          const accessToken =
            JSON.parse(userDetails).access_token;

          if (accessToken) {
            request = request.clone({
              setHeaders: {
                Authorization: `Bearer ${accessToken}`
              }
            });
          }
        } catch {
          // Ignore malformed localStorage data.
        }
      }
    }

    return next.handle(request).pipe(
      catchError((error: HttpErrorResponse) => {

        if (
          error.status === 401 &&
          !isRefreshRequest
        ) {
          return this.handle401Error(request, next);
        }

        return throwError(() => error);
      })
    );
  }

  private handle401Error(
    request: HttpRequest<unknown>,
    next: HttpHandler
  ): Observable<HttpEvent<unknown>> {
    console.log('handle calling');
    const userDetails =
      localStorage.getItem('userData');
    console.log('error funct',userDetails);
    let refreshToken: string | null = null;

    try {
      refreshToken = userDetails
        ? JSON.parse(userDetails).refresh_token ?? null
        : null;
    } catch {
      refreshToken = null;
    }

    if (!refreshToken) {
      return throwError(() =>
        new Error('Refresh token is missing. Please log in again.')
      );
    }

    // Only the first failed request starts the refresh.
    if (!this.isRefreshing) {
      console.log('here');
      this.isRefreshing = true;
      this.refreshTokenSubject.next(null);

      return this.authService
        .refreshToken(refreshToken)
        .pipe(
          switchMap((response: HttpResponse<any>) => {

            // Your service uses observe: 'response'.
            const tokens = response.body;

            if (!tokens?.access_token) {
              return throwError(() =>
                new Error('Refresh API returned no access token.')
              );
            }

            this.authService.saveTokens(tokens);

            this.refreshTokenSubject.next(
              tokens.access_token
            );

            // Retry the original failed request.
            return next.handle(
              request.clone({
                setHeaders: {
                  Authorization:
                    `Bearer ${tokens.access_token}`
                }
              })
            );
          }),

          catchError((error) => {
            // Notify requests waiting for the refresh.
            this.refreshTokenSubject.error(error);

            return throwError(() => error);
          }),

          finalize(() => {
            this.isRefreshing = false;

            // Prepare a fresh subject for the next refresh attempt.
            this.refreshTokenSubject =
              new BehaviorSubject<string | null>(null);
          })
        );
    }

    // Another request is already refreshing.
    return this.refreshTokenSubject.pipe(
      filter(
        (token): token is string => token !== null
      ),
      take(1),
      switchMap((token) =>
        next.handle(
          request.clone({
            setHeaders: {
              Authorization: `Bearer ${token}`
            }
          })
        )
      )
    );
  }
}
