import { Component, EventEmitter, Input, Output } from '@angular/core';
import { Router } from '@angular/router';

@Component({
  selector: 'app-sidebar',
  templateUrl: './sidebar.component.html',
  styleUrls: ['./sidebar.component.css']
})
export class SidebarComponent {
  @Input() isCollapsed: boolean = false;
  @Output() toggleCollapse = new EventEmitter<void>();
  @Output() closeMobile = new EventEmitter<void>();

  // Employee menu with submenu state (open by default so user sees submenu immediately)
  isEmployeeMenuOpen: boolean = true;

  constructor(private router: Router) {}

  toggleEmployeeMenu(): void {
    if (this.isCollapsed) {
      // If sidebar is collapsed, open the sidebar first
      this.toggleCollapse.emit();
      this.isEmployeeMenuOpen = true;
    } else {
      this.isEmployeeMenuOpen = !this.isEmployeeMenuOpen;
    }
  }

  onToggleSidebar(): void {
    this.toggleCollapse.emit();
  }

  onCloseMobile(): void {
    this.closeMobile.emit();
  }

  logout(): void {
    this.closeMobile.emit();
    this.router.navigate(['/login']);
  }
}
