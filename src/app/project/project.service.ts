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
     return this.http.post(this.apiurl+'project/uploadsrs',formData,{  observe: 'response' });
  }
  extractTextFromSRS(srsId:number):Observable<any>{
    return this.http.post(this.apiurl+'project/extractText',{srsId:srsId},{  observe: 'response' });
  }
  getPolishContentFromAI(srsId:number):Observable<any>{
    return this.http.post(this.apiurl+'project/getModelResponse',{srsId:srsId},{  observe: 'response' });
  }
}
