import { Injectable } from '@angular/core';
import { HttpHeaders, HttpClient, HttpResponse } from '@angular/common/http';
import { Observable, Subject } from 'rxjs';

@Injectable({
  providedIn: 'root'
})
export class EmployeeService {
  private apiurl = 'http://localhost:7005/';
  
  constructor(private http: HttpClient) { }
  getEmployees(formData: any): Observable<HttpResponse<any>> {
     const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
        return this.http.post(this.apiurl+'employee/fetch', formData, { headers, observe: 'response' });
  }
  getDepartments():Observable<HttpResponse<any>>{
    const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'employee/departments',{},{ headers, observe: 'response' });
  }
  saveEmployee(formData: any): Observable<HttpResponse<any>> {
    const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'employee/save',formData,{ headers, observe: 'response' });
  }
  exportEmployee(formData: any): Observable<HttpResponse<any>> {
    const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'employee/export',{},{ headers, observe: 'response' });
  }
  getExportProgress(exportId: number): Observable<HttpResponse<any>> {
    const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'employee/showProgress',{exportId:exportId},{ headers, observe: 'response' });
  }
 downloadFile(fileName: string) 
 {
     const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
    return this.http.post(this.apiurl+'employee/download',{fileName:fileName},
      { headers, observe: 'response' , responseType: 'blob'});
 }
 fetchAiResponse(userInput: string): Observable<HttpResponse<any>> {
  const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
  return this.http.post(this.apiurl+'ai/chat',{message:userInput},{ headers, observe: 'response' }); 
}
fetchSkills(): Observable<HttpResponse<any>> {
  const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
  return this.http.post(this.apiurl+'master/skills',{},{ headers, observe: 'response' }); 
}
fetchDesignation(): Observable<HttpResponse<any>> {
  const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
  return this.http.post(this.apiurl+'master/designation',{},{ headers, observe: 'response' }); 
}
fetchEducation(): Observable<HttpResponse<any>> {
  const headers = new HttpHeaders({ 'Content-Type': 'application/json' });
  return this.http.post(this.apiurl+'master/education',{},{ headers, observe: 'response' }); 
}
}
