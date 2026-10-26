import { Component, OnInit } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthServiceService } from 'src/app/services/auth-service.service';

@Component({
  selector: 'app-login',
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.css']
})
export class LoginComponent implements OnInit {
  loginForm!: FormGroup;
  isSubmitted = false;
  showPassword = false;
  isLoading = false;
  loginError: string | null = null;
  loginSuccess: string | null = null;

  // Forgot Password modal state
  showForgotPasswordModal = false;
  forgotPasswordEmail = '';
  forgotPasswordSubmitted = false;
  forgotPasswordLoading = false;
  forgotPasswordSuccess = false;
  resStatus: any;
  constructor(
    private fb: FormBuilder,
    private router: Router,
    private auth:AuthServiceService
  ) {}

  ngOnInit(): void {
    this.initForm();
  }

  private initForm(): void {
    this.loginForm = this.fb.group({
      username: ['', [Validators.required, Validators.minLength(3)]],
      password: ['', [Validators.required, Validators.minLength(6)]],
      rememberMe: [true]
    });
  }

  // Getter for easy form control access in template
  get f() {
    return this.loginForm.controls;
  }

  togglePasswordVisibility(): void {
    this.showPassword = !this.showPassword;
  }

  onSubmit(): void {
    this.isSubmitted = true;
    this.loginError = null;

    if (this.loginForm.invalid) {
      return;
    }
    this.isLoading = true;
    const payload={
      email:this.loginForm.get('username')?.value,
      password:this.loginForm.get('password')?.value
    }
    this.auth.login(payload).subscribe({
      next: (response:any) => {
        this.isLoading = false;
        if (response.status === 200) {
          this.loginSuccess = 'Login successful!';
          this.resStatus=response.body.data;
          console.log('Login successful:', this.resStatus);
          localStorage.setItem('userData', JSON.stringify(this.resStatus));
          this.router.navigate(['/dashboard']);
        }},
        error:(err:any)=>{
          console.log(err);
          this.isLoading = false;
        }});;
    
  }

  fillDemoCredentials(role: 'admin' | 'employee'): void {
    if (role === 'admin') {
      this.loginForm.patchValue({
        username: 'admin@company.com',
        password: 'Password@2026',
        rememberMe: true
      });
    } else {
      this.loginForm.patchValue({
        username: 'john.doe',
        password: 'Employee@2026',
        rememberMe: false
      });
    }
    this.isSubmitted = false;
    this.loginError = null;
  }

  openForgotPassword(): void {
    this.showForgotPasswordModal = true;
    this.forgotPasswordEmail = this.loginForm.get('username')?.value || '';
    this.forgotPasswordSubmitted = false;
    this.forgotPasswordSuccess = false;
  }

  closeForgotPassword(): void {
    this.showForgotPasswordModal = false;
  }

  handleForgotPasswordSubmit(): void {
    this.forgotPasswordSubmitted = true;
    if (!this.forgotPasswordEmail || !this.forgotPasswordEmail.includes('@')) {
      return;
    }

    this.forgotPasswordLoading = true;
    setTimeout(() => {
      this.forgotPasswordLoading = false;
      this.forgotPasswordSuccess = true;
    }, 800);
  }
}
