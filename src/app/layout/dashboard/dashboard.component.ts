import { Component, OnInit } from '@angular/core';
import { EmployeeService } from '../../employee/services/employee.service';

@Component({
  selector: 'app-dashboard',
  templateUrl: './dashboard.component.html',
  styleUrls: ['./dashboard.component.css']
})
export class DashboardComponent implements OnInit {
  stats = [
    { label: 'Total Employees', value: '154', change: '+12%', changeLabel: 'vs last month', icon: 'bi-people-fill', color: 'primary' },
    { label: 'Active Departments', value: '8', change: 'All active', changeLabel: 'operational', icon: 'bi-diagram-3-fill', color: 'success' },
    { label: 'Pending Approvals', value: '5', change: '3 urgent', changeLabel: 'requires action', icon: 'bi-clock-history', color: 'warning' },
    { label: 'Active Today', value: '94%', change: '145 online', changeLabel: 'normal attendance', icon: 'bi-check-circle-fill', color: 'info' }
  ];

  departments = [
    { name: 'Engineering', count: 64, percentage: 42, color: 'bg-primary' },
    { name: 'Sales & Marketing', count: 32, percentage: 21, color: 'bg-success' },
    { name: 'Product & Design', count: 28, percentage: 18, color: 'bg-info' },
    { name: 'Operations', count: 16, percentage: 10, color: 'bg-warning' },
    { name: 'Human Resources', count: 14, percentage: 9, color: 'bg-secondary' }
  ];

  recentActivities = [
    { title: 'New Employee Added', detail: 'Johnathan Miller joined Engineering', time: '12m ago', icon: 'bi-person-plus-fill', color: 'primary' },
    { title: 'Export Generated', detail: 'Employee directory CSV downloaded', time: '45m ago', icon: 'bi-download', color: 'success' },
    { title: 'Department Updated', detail: 'Lead assigned for Design team', time: '2h ago', icon: 'bi-pencil-square', color: 'info' },
    { title: 'Role Updated', detail: 'Manager permissions granted to Sarah', time: '5h ago', icon: 'bi-shield-check', color: 'warning' }
  ];

  recentEmployees: any[] = [
    { empName: 'Johnathan Miller', emailId: 'john.m@worksphere.io', department: 'Engineering', designation: 'Frontend Lead' },
    { empName: 'Sarah Jenkins', emailId: 'sarah.j@worksphere.io', department: 'Product', designation: 'Product Designer' },
    { empName: 'Michael Chang', emailId: 'm.chang@worksphere.io', department: 'Operations', designation: 'DevOps Engineer' },
    { empName: 'Priya Sharma', emailId: 'priya.s@worksphere.io', department: 'Human Resources', designation: 'Talent Partner' },
    { empName: 'David Ross', emailId: 'david.r@worksphere.io', department: 'Sales', designation: 'Account Executive' }
  ];

  constructor(private employeeService: EmployeeService) {}

  ngOnInit(): void {
    this.loadEmployeeData();
  }

  loadEmployeeData(): void {
    const query = { page: 1, perpage: 5 };
    this.employeeService.getEmployees(query).subscribe({
      next: (res: any) => {
        if (res?.status === '200' || res?.status === 200) {
          if (res.body?.total) {
            this.stats[0].value = res.body.total.toString();
          }
          if (res.body?.data && Array.isArray(res.body.data) && res.body.data.length > 0) {
            this.recentEmployees = res.body.data.slice(0, 5).map((e: any) => ({
              empName: e.empName || 'Employee',
              emailId: e.emailId || '-',
              department: e.department || 'General',
              designation: e.designation || 'Staff'
            }));
          }
        }
      },
      error: () => {
        // Fallback to initial mock data if server is unreachable
      }
    });
  }

  getInitials(name: string): string {
    if (!name) return 'EP';
    const parts = name.trim().split(' ');
    if (parts.length >= 2) {
      return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.slice(0, 2).toUpperCase();
  }
}
