import { Component, ViewChild, ElementRef,OnInit} from '@angular/core';
import { ProjectService } from '../project.service';
import { switchMap } from 'rxjs/operators';

@Component({
  selector: 'app-resource-matching',
  templateUrl: './resource-matching.component.html',
  styleUrls: ['./resource-matching.component.css']
})
export class ResourceMatchingComponent implements OnInit{
  srsfile:any='';
  airesponse:any={};
  fileUploadResponse:any={};
  aiStep:number=0;
  srsId:number=0;
  totalKeyPoints:number=0;
  @ViewChild('srsFileInput')srsFileInput!:ElementRef<HTMLInputElement>;
  constructor(private projectService:ProjectService){

  }
  ngOnInit(): void {
    this.loadAIResponse();
  }
  onselectfile(event:Event){
    localStorage.removeItem('srsId');
    localStorage.removeItem('aiSteps');
    const input = event.target as HTMLInputElement;
    this.srsfile = input.files?.[0] ?? null;
    const formData = new FormData();
    formData.append('srsFile',this.srsfile);
    this.projectService.uploadSrs(formData).subscribe({
      next:(res:any)=>{
        if(res.status===200){
          this.fileUploadResponse = res.body.data;
          localStorage.setItem('srsId',this.fileUploadResponse.id);
        }
      },
      error:(err:any)=>{

      }
    })
  }
  analyzeSRSWithAI(){
    if(this.fileUploadResponse && this.fileUploadResponse.id>0){
      this.projectService.extractTextFromSRS(this.fileUploadResponse.id).pipe(
      switchMap((extractRes: any) => {
      return this.projectService.getPolishContentFromAI(this.fileUploadResponse.id);
  })
    ).subscribe({
      next: (res: any) => {
        console.log('Gemini response:', res);
        localStorage.setItem('aiSteps', 'yes');
        this.airesponse = res.body.result;
        this.totalKeyPoints=Object.keys(this.airesponse).length
      },
      error: (err: any) => {
        console.log(err);
      }
    });
    }
  }
  loadAIResponse(){
    if(localStorage.getItem('srsId') && localStorage.getItem('aiSteps')==='yes'){
      this.srsId = parseInt(localStorage.getItem('srsId') || '0', 10);
      if(this.srsId>0){
        this.projectService.getPolishContentFromAI(this.srsId).subscribe({
          next: (res: any) => {
            console.log('Gemini response:', res);
            this.airesponse = res.body.result;
             this.totalKeyPoints=Object.keys(this.airesponse).length
          },
          error: (err: any) => {
            console.log(err);
          }
        });
      }
  }
  }
}
