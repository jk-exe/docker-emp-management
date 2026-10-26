import { Injectable } from '@angular/core';
import { ActivatedRouteSnapshot, CanActivate, RouterStateSnapshot, UrlTree,Router } from '@angular/router';
import { Observable } from 'rxjs';

@Injectable({
  providedIn: 'root'
})
export class AuthGuard implements CanActivate {
  constructor(private router: Router) {}
  canActivate(): boolean | UrlTree {
    const userDetails = localStorage.getItem('userData');

    try {
      const user = userDetails ? JSON.parse(userDetails) : null;

      if (user?.access_token) {
        return true;
      }
    } catch {
      // Invalid localStorage data: treat as logged out.
    }

    return this.router.createUrlTree(['/login']);
  }
  
}
