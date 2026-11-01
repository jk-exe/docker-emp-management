import { Component, ViewChild, ElementRef, } from '@angular/core';
import { ProjectService } from '../project.service';


@Component({
  selector: 'app-resource-matching',
  templateUrl: './resource-matching.component.html',
  styleUrls: ['./resource-matching.component.css']
})
export class ResourceMatchingComponent {
  srsfile:any='';
  airesponse:any={};

  @ViewChild('srsFileInput')srsFileInput!:ElementRef<HTMLInputElement>;
  constructor(private projectService:ProjectService){

  }
  onselectfile(event:Event){
    const input = event.target as HTMLInputElement;
    this.srsfile = input.files?.[0] ?? null;
    const formData = new FormData();
    formData.append('srsFile',this.srsfile);
    this.projectService.uploadSrs(formData).subscribe({
      next:(res:any)=>{
        if(res.status===200){
          this.airesponse=res.body.data;
        }
      },
      error:(err:any)=>{

      }
    })
  }

}
