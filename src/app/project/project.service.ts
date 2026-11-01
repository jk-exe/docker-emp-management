import { Injectable } from '@angular/core';
import { HttpHeaders, HttpClient, HttpResponse } from '@angular/common/http';
import { Observable, Subject } from 'rxjs';
import { environment } from 'src/environments';

@Injectable({
  providedIn: 'root'
})
export class ProjectService {
  apiurl=environment.apiUrl;
  constructor(private http:HttpClient) { }
  uploadSrs(formData:any){
     return this.http.post(this.apiurl+'employee/save',formData,{  observe: 'response' });
  }
}
