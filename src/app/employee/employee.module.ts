import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';

import { EmployeeRoutingModule } from './employee-routing.module';
import { EmpListComponent } from './emp-list/emp-list.component';
import { FormsModule,ReactiveFormsModule } from '@angular/forms';
import { EmployeeModalComponent } from '../core/component/employee-modal/employee-modal.component';
import { EmployeeFormComponent } from './employee-form/employee-form.component';
import { NgSelectModule } from '@ng-select/ng-select';
@NgModule({
  declarations: [
    EmpListComponent,
    EmployeeModalComponent,
    EmployeeFormComponent
  ],
  imports: [
    CommonModule,
    EmployeeRoutingModule,
    FormsModule,
    ReactiveFormsModule,
    NgSelectModule
  ]
})
export class EmployeeModule { }
