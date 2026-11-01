import { Component, Input, OnInit, OnDestroy, HostListener, ViewChild, ElementRef, Output, EventEmitter } from '@angular/core';
import { Modal } from 'bootstrap';
import { FormBuilder, FormGroup, FormControl, Validators, Form } from '@angular/forms';
import { EmployeeService } from '../services/employee.service';
import { environment } from 'src/environments';
@Component({
  selector: 'app-employee-form',
  templateUrl: './employee-form.component.html',
  styleUrls: ['./employee-form.component.css']
})
export class EmployeeFormComponent implements OnInit {
  @ViewChild('employeeFormModal') employeeFormModal!: ElementRef;
  @ViewChild('emailId') emailIdInput!: ElementRef;
  @ViewChild('mobileNo') mobileNoInput!: ElementRef;
  @ViewChild('address') addressInput!: ElementRef;
  @ViewChild('status') statusInput!: ElementRef;
  @ViewChild('departmentId') departmentIdInput!: ElementRef;
  @ViewChild('empName') empNameInput!: ElementRef;
  @Output() formSubmitted: EventEmitter<any> = new EventEmitter<any>();
  @ViewChild('profileImg')profileImg!:ElementRef<HTMLInputElement>;
  modal: any;
  employee: any;
  empForm: FormGroup;
  departments: any[] = [];
  selectedEmpId: number | null = null;
  isLoading: boolean = false;
  skills: any[] = [];
  secondrySkills:any[]=[];
  certifications:string[]=[];
  designations:any[]=[];
  educationList:any[]=[];
  currentStep:number=1;
  profilePicture:any='';
  apiUrl=environment.apiUrl;
  controlsByStep: { [key: number]: string[] } = {
    1: ['empName', 'emailId', 'mobileNo', 'address', 'gender', 'dob'],
    2: ['doj', 'departmentId', 'designationId', 'status'],
    3: ['primarySkills', 'secondrySkills'],
    4: ['education', 'certifications']
  };
  ngOnInit(): void {
    this.getDepartments();
    this.loadSkills();
    this.loadDesignation();
    this.loadEducation();
    this.empForm.get('primarySkills')?.valueChanges.subscribe((value) => {
  console.log('Primary skills changed:', value);
  this.updateSecondrySkills();
});
this.updateSecondrySkills();
console.log('Gender value:', this.gender?.value);
console.log('Gender touched:', this.gender?.touched);
console.log('Gender errors:', this.gender?.errors);
  }
  constructor(private fb: FormBuilder, private employeeService: EmployeeService) {
    this.empForm = this.fb.group({
      empName: ['', Validators.required],
      emailId: ['', [Validators.required, Validators.email,Validators.maxLength(150)]],
      departmentId: ['',[ Validators.required]],
      mobileNo: ['', [Validators.required, Validators.pattern('^[0-9]{10}$'),Validators.minLength(10), Validators.maxLength(10)]],
      address: ['',[ Validators.required, Validators.minLength(10), Validators.maxLength(200)]],
      status: ['',[ Validators.required]],
      primarySkills:[[],[Validators.required]],
      secondrySkills:[[],[Validators.required]],
      certifications:[[]],
      designationId:['',Validators.required],
      dob:['',Validators.required],
      doj:['',Validators.required],
      gender:['',Validators.required],
      education:['',Validators.required]
    });
  }
  open(employee?: any) {
    this.resetProfileImage();
    this.employee = employee;
    this.selectedEmpId = employee?.id || null;
    this.getDepartments();
    this.setActiveRadio(1);
    this.certifications=[];
    this.empForm.patchValue({
      empName: employee?.empName || '',
      emailId: employee?.emailId || '',
      departmentId: employee?.departmentId || '',
      mobileNo: employee?.mobileNo || '',
      address: employee?.address || '',
      status: employee?.status || '',
      designationId:employee?.designationId||0,
      gender:employee?.gender||'',
      doj:employee?.doj||'',
      dob:employee?.dob||'',
      education:employee?.education||''
    });
    if(employee){
       this.empForm.patchValue({
      primarySkills:employee.skills?.filter((skills:any)=>skills.skillType==1).map((skills:any)=>skills.id),
      secondrySkills:employee.skills?.filter((skills:any)=>skills.skillType==2).map((skills:any)=>skills.id),
    }); 
    this.certifications=employee.certifications.map((cert:any)=>cert.certificationDetails);
    }
   
   
    this.modal = new Modal(this.employeeFormModal.nativeElement);
    this.modal.show();
  }
  close() {
    this.modal.hide();
  }
  getDepartments() {
    this.employeeService.getDepartments().subscribe(
      {
        next: (res: any) => {
          if (res.status === 200) {
            this.departments = res.body.data;
          }
        },
        error: (err: any) => {
          console.error('Error fetching departments:', err);
        }
      });
  }
  onSubmit() {
    this.removeServerError('emailId');
    this.removeServerError('mobileNo');
    if (this.empForm.valid) {
      this.isLoading = true;
      const formData = this.empForm.value;
      if (this.selectedEmpId) {
        formData.id = this.selectedEmpId;
      }
      formData.certifications=this.certifications;
      this.employeeService.saveEmployee(formData).subscribe({
        next: (res: any) => {
          this.isLoading = false;
          if (res.status === 200 || res.status === 201) {
            console.log('Employee updated successfully');
            //this.close();
            this.empForm.reset();
            this.selectedEmpId = null;
            alert(res.body.message);
            this.formSubmitted.emit();
            this.close();
          }
        },
        error: (er: any) => {
          this.isLoading = false;
          const errors = er.error.errors;
          if (errors) {
              if (errors?.emailId) {
              this.empForm.get('emailId')?.setErrors({
                ...this.empForm.get('emailId')?.errors,
                unique: errors.emailId[0]
              });
              this.empForm.get('emailId')?.markAsTouched();
            this.emailIdInput.nativeElement.focus();
          }

          if (errors?.mobileNo) {
            this.empForm.get('mobileNo')?.setErrors({
              ...this.empForm.get('mobileNo')?.errors,
              unique: errors.mobileNo[0]
            });
             this.empForm.get('mobileNo')?.markAsTouched();
            this.mobileNoInput.nativeElement.focus();
          }
          }
        }
      });
    } else {
      this.empForm.markAllAsTouched();
      return;
    }
  }
  get empName() {
    return this.empForm.get('empName');
  }

  get emailId() {
    return this.empForm.get('emailId');
  }

  get mobileNo() {
    return this.empForm.get('mobileNo');
  }
  get departmentId() {
    return this.empForm.get('departmentId');
  }
  get status() {
    return this.empForm.get('status');
  }
  get address() {
    return this.empForm.get('address');
  }
  get designationId() {
    return this.empForm.get('designationId');
  }
  get primarySkills() {
    return this.empForm.get('primarySkills');
  }
  get gender() {
    return this.empForm.get('gender');
  }
  get dob() {
    return this.empForm.get('dob');
  }
  get doj() {
    return this.empForm.get('doj');
  }
  get education(){
    return this.empForm.get('education')
  }
  removeServerError(controlName: string) {
  const control = this.empForm.get(controlName);

  if (control?.errors?.['unique']) {
    const errors = { ...control.errors };
    delete errors['unique'];

    control.setErrors(
      Object.keys(errors).length ? errors : null
    );
  }
}
loadSkills(){
  this.employeeService.fetchSkills().subscribe({
    next: (res: any) => {
      if (res.status === 200) {
        this.skills = res.body.data;
        this.secondrySkills=res.body.data;
        console.log('Skills fetched successfully:', res.body.data);
      }
    },
    error: (err: any) => {
      console.error('Error fetching skills:', err);
    }
  });
}
loadEducation(){
  this.employeeService.fetchEducation().subscribe({
    next: (res: any) => {
      if (res.status === 200) {
        this.skills = res.body.data;
        this.educationList=res.body.data;
        console.log('Education fetched successfully:', res.body.data);
      }
    },
    error: (err: any) => {
      console.error('Error fetching skills:', err);
    }
  });
}
updateSecondrySkills(){
  const primaryId:number[] = this.empForm.get('primarySkills')?.value || [];
  console.log(primaryId);
  this.secondrySkills=this.skills.filter((skill:any)=>!primaryId.includes(Number(skill.id)));
  console.log(this.secondrySkills,'secondry');
  const secondaryControl = this.empForm.get('secondrySkills');
  const secondaryIds: number[] = secondaryControl?.value || [];
  secondaryControl?.setValue(secondaryIds.filter(id => !primaryId.includes(Number(id))),
  { emitEvent: false }
);
}
updateCertifications(event:KeyboardEvent){
  if(event.key=='Tab')
  {
    event.preventDefault();
    const input = event.target as HTMLInputElement;
    const cert = input.value.trim();
    console.log(cert);
    if(cert)
    {
      this.certifications.push(cert);
      console.log(this.certifications);
      const control = this.empForm.get('certifications');
      const certifications:string[] = control?.value || [];
      control?.setValue([...certifications,cert]);
      input.value='';
    }
    input.focus();
  }
}
removeCertification(i:number){
    this.certifications.splice(i,1);
    this.empForm.get('certifications')?.setValue([this.certifications]);

  }
  loadDesignation(){
    this.employeeService.fetchDesignation().subscribe({
      next:(res:any)=>{
        if(res.status==200){
          this.designations=res.body?.data;
        }
      },error:(err:any)=>{
        console.log(err);
      }
    })
  }
  //move step//
  gotoStep(step:number){
    if(step < this.currentStep)
    {
      this.currentStep=step;
      return;
    }
    console.log(step);
    const controls = this.controlsByStep[step]||[];
    console.log(controls);
    controls.forEach(element => {
      this.empForm.get(element)?.markAllAsTouched();
      this.empForm.get(element)?.updateValueAndValidity();
    });
    const invalid = controls.some(name=>this.empForm.get(name)?.invalid);
    if(invalid){
      return;
    }
    this.saveEmployee(step);
  }
  saveEmployee(step:number){
    this.isLoading=true;
    const fields = this.controlsByStep[step] || [];
    const emp = this.empForm.value;
    const formData = new FormData();
    Object.keys(emp).forEach(key=>{
      const value = emp[key];
      if (value === null || value === undefined) {
      return;
      }
     if (Array.isArray(value)) {
    formData.append(key, JSON.stringify(value));
  } else if (value !== null && typeof value === 'object') {
    formData.append(key, JSON.stringify(value));
  } else {
    formData.append(key, value ?? '');
  }
    })
      if (this.selectedEmpId) {
        formData.append('id',String(this.selectedEmpId));
      }
      formData.append('step',String(step));
      if (this.profilePicture) {
      formData.append('profileImage', this.profilePicture);
      }
  console.log(formData,'payload');
  this.employeeService.saveEmployee(formData).subscribe({
    next:(res:any)=>{
      this.isLoading=false;
      if(res.status===200 || res.status==201){
        if(step==1 && !this.selectedEmpId){
            this.selectedEmpId = res.body.data.id;
        }
         if (this.currentStep < 4) {
          this.currentStep++;
          this.setActiveRadio(this.currentStep);
        } else {
          this.empForm.patchValue({
                primarySkills: [],
                secondrySkills: [],
                certifications: []
              });

          this.formSubmitted.emit();
          this.empForm.reset();
          this.close();
        }
        alert(res.body.message);
      }
    },
    error:(err:any)=>{
      this.isLoading=false;
         const errors = err.error.errors;
          if (errors) {
              if (errors?.emailId) {
              this.empForm.get('emailId')?.setErrors({
                ...this.empForm.get('emailId')?.errors,
                unique: errors.emailId[0]
              });
              this.empForm.get('emailId')?.markAsTouched();
            this.emailIdInput.nativeElement.focus();
          }

          if (errors?.mobileNo) {
            this.empForm.get('mobileNo')?.setErrors({
              ...this.empForm.get('mobileNo')?.errors,
              unique: errors.mobileNo[0]
            });
             this.empForm.get('mobileNo')?.markAsTouched();
            this.mobileNoInput.nativeElement.focus();
          }
          }
    }
  })
  }
  private setActiveRadio(step: number): void {
  const radio = document.getElementById(
    `stepRadio${step}`
  ) as HTMLInputElement | null;

  if (radio) {
    radio.checked = true;
  }
}
onFileSelected(event: Event): void {
  const input = event.target as HTMLInputElement;
  this.profilePicture = input.files?.[0] ?? null;
}
resetProfileImage(): void {
  this.profilePicture = null;

  if (this.profileImg) {
    this.profileImg.nativeElement.value = '';
  }
}
}


