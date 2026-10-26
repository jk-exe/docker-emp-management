import { Component } from '@angular/core';

@Component({
  selector: 'app-dashboard',
  templateUrl: './dashboard.component.html',
  styleUrls: ['./dashboard.component.css']
})
export class DashboardComponent {
  stats = [
    { label: 'Total Employees', value: '154', change: '+12% this month', icon: 'bi-people-fill', color: 'primary' },
    { label: 'Active Departments', value: '8', change: 'All operational', icon: 'bi-diagram-3-fill', color: 'success' },
    { label: 'Pending Approvals', value: '5', change: '3 urgent reviews', icon: 'bi-clock-history', color: 'warning' },
    { label: 'System Health', value: '99.98%', change: 'Optimal performance', icon: 'bi-shield-check', color: 'info' }
  ];

  recentActivities = [
    { title: 'New Employee Onboarded', detail: 'Johnathan Miller joined Frontend Team', time: '12 mins ago', icon: 'bi-person-plus-fill', bg: 'primary' },
    { title: 'Data Export Completed', detail: 'Full employee directory CSV generated', time: '45 mins ago', icon: 'bi-file-earmark-arrow-down-fill', bg: 'success' },
    { title: 'Security Audit Passed', detail: 'Automated SOC2 compliance check verified', time: '2 hours ago', icon: 'bi-shield-lock-fill', bg: 'info' },
    { title: 'Role Permissions Updated', detail: 'HR Manager access granted to Sarah Connor', time: '5 hours ago', icon: 'bi-key-fill', bg: 'warning' }
  ];
}
