import { Component, Input, OnInit, OnDestroy, HostListener,ViewChild,ElementRef } from '@angular/core';
import { Modal } from 'bootstrap';
@Component({
  selector: 'app-employee-modal',
  templateUrl: './employee-modal.component.html',
  styleUrls: ['./employee-modal.component.css']
})
export class EmployeeModalComponent{
  empDetails: any = null;
  isOpen: boolean = false;
  copiedField: string | null = null;
    @ViewChild('employeeModal')
  employeeModal!: ElementRef;
  modal: any;
  constructor() {    
 
  }

  open(empDetails?: any){
    this.empDetails = empDetails;
    this.modal = new Modal(this.employeeModal.nativeElement);
    this.modal.show();
  }
  close(){
    this.modal.hide();
  }
}

