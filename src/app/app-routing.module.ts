import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { LayoutModule } from './layout/layout.module';
import { MainLayoutComponent } from './layout/main-layout/main-layout.component';
import { DashboardComponent } from './layout/dashboard/dashboard.component';
import { SettingsComponent } from './layout/settings/settings.component';
import { AuthGuard } from './guards/auth.guard';
const routes: Routes = [
  {
    path: '',
    component: MainLayoutComponent,
    children: [
      {
        path: 'dashboard',
        component: DashboardComponent,
        canActivate: [AuthGuard]
      },
      {
        path: 'employee',
        loadChildren: () =>
          import('./employee/employee.module')
            .then(m => m.EmployeeModule),
        canActivate: [AuthGuard]
      },
      {
        path: 'project',
        loadChildren: () =>
          import('./project/project.module')
            .then(m => m.ProjectModule),
        canActivate: [AuthGuard]
      },
      {
        path: 'settings',
        component: SettingsComponent
      }
    ]
  }
];

@NgModule({
  imports: [RouterModule.forRoot(routes), LayoutModule],
  exports: [RouterModule]
})
export class AppRoutingModule { }
