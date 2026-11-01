import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { ResourceMatchingComponent } from './resource-matching/resource-matching.component';

const routes: Routes = [
  {
    path: 'resource-matching',
    component: ResourceMatchingComponent
  },
  {
    path: 'resource-map',
    redirectTo: 'resource-matching',
    pathMatch: 'full'
  },
  {
    path: '',
    redirectTo: 'resource-matching',
    pathMatch: 'full'
  }
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule]
})
export class ProjectRoutingModule { }
