import { Injectable } from '@angular/core';
import { HttpClient,HttpHeaders,HttpResponse } from '@angular/common/http';
import { Observable,Subject } from 'rxjs';
@Injectable({
  providedIn: 'root'
})
export class AuthServiceService {
 private apiurl = 'http://localhost:7005/';
  constructor(private http:HttpClient) { }
  login(formData: any): Observable<HttpResponse<any>> {
    const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'auth/login', formData, { headers, observe: 'response' });
  }
 refreshToken(refreshToken: string): Observable<HttpResponse<any>> {
  console.log('Refresh token:', refreshToken); // Log the refresh token
  const headers = new HttpHeaders({
    'Content-Type': 'application/json',
    'Authorization': `Bearer ${refreshToken}`
  });

  return this.http.post<any>(
    this.apiurl + 'auth/refresh',
    { refresh_token: refreshToken },
    { headers, observe: 'response' }
  );
}
  saveTokens(response: any): void {
    const userData = JSON.parse(
      localStorage.getItem('userData') || '{}'
    );

    userData.access_token = response.access_token;
    userData.refresh_token = response.refresh_token;

    localStorage.setItem('userData', JSON.stringify(userData));
  }
  logout(): void {
    localStorage.removeItem('userData');
  }
}
