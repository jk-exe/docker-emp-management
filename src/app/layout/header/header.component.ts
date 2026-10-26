import { Component, EventEmitter, Input, Output } from '@angular/core';
import { Router } from '@angular/router';

@Component({
  selector: 'app-header',
  templateUrl: './header.component.html',
  styleUrls: ['./header.component.css']
})
export class HeaderComponent {
  @Input() sidebarCollapsed: boolean = false;
  @Output() toggleSidebar = new EventEmitter<void>();

  searchQuery: string = '';
  showNotifications: boolean = false;
  showProfileMenu: boolean = false;

  constructor(private router: Router) {}

  onToggle(): void {
    this.toggleSidebar.emit();
  }

  toggleNotificationDropdown(): void {
    this.showNotifications = !this.showNotifications;
    if (this.showNotifications) {
      this.showProfileMenu = false;
    }
  }

  toggleProfileDropdown(): void {
    this.showProfileMenu = !this.showProfileMenu;
    if (this.showProfileMenu) {
      this.showNotifications = false;
    }
  }

  closeDropdowns(): void {
    this.showNotifications = false;
    this.showProfileMenu = false;
  }

  logout(): void {
    this.closeDropdowns();
    localStorage.removeItem('userData');
    this.router.navigate(['/login']);
  }
}
