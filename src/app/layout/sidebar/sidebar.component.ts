import { Component, EventEmitter, Input, OnInit, OnDestroy, Output } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { filter, Subscription } from 'rxjs';

export interface SubMenuItem {
  id: string;
  label: string;
  route: string | any[];
  icon?: string;
  badge?: string;
}

export interface MenuItem {
  id: string;
  label: string;
  icon: string;
  route?: string | any[];
  exact?: boolean;
  children?: SubMenuItem[];
}

@Component({
  selector: 'app-sidebar',
  templateUrl: './sidebar.component.html',
  styleUrls: ['./sidebar.component.css']
})
export class SidebarComponent implements OnInit, OnDestroy {
  @Input() isCollapsed: boolean = false;
  @Output() toggleCollapse = new EventEmitter<void>();
  @Output() closeMobile = new EventEmitter<void>();

  // Tracks open state for each menu with submenus (multi-menu support)
  openSubmenus: { [key: string]: boolean } = {
    employee: true,
    project: false,
    master: false
  };

  // Last active submenu tracking for compatibility
  activeSubmenu: string | null = 'employee';

  private routerSub?: Subscription;

  // Multi-menu navigation structure
  navItems: MenuItem[] = [
    {
      id: 'dashboard',
      label: 'Dashboard',
      icon: 'bi bi-grid-fill',
      route: ['/dashboard'],
      exact: true
    },
    {
      id: 'employee',
      label: 'Employees',
      icon: 'bi bi-people-fill',
      children: [
        {
          id: 'emp-list',
          label: 'Employee List',
          route: ['/employee/emplist'],
          icon: 'bi bi-person-lines-fill'
        },
        // {
        //   id: 'emp-add',
        //   label: 'Add Employee',
        //   route: ['/employee/emplist'],
        //   icon: 'bi bi-person-plus-fill'
        // }
      ]
    },
    {
      id: 'project',
      label: 'Projects',
      icon: 'bi bi-briefcase-fill',
      children: [
        // {
        //   id: 'project-list',
        //   label: 'Project Overview',
        //   route: ['/dashboard'],
        //   icon: 'bi bi-folder2-open'
        // },
        {
          id: 'resource-matching',
          label: 'Resource Matching',
          route: ['/project/resource-matching'],
          icon: 'bi bi-diagram-3'
        }
      ]
    },
    // {
    //   id: 'master',
    //   label: 'Master Data',
    //   icon: 'bi bi-database-fill-gear',
    //   children: [
    //     {
    //       id: 'master-dept',
    //       label: 'Departments',
    //       route: ['/employee/emplist'],
    //       icon: 'bi bi-building'
    //     },
    //     {
    //       id: 'master-desig',
    //       label: 'Designations',
    //       route: ['/employee/emplist'],
    //       icon: 'bi bi-award'
    //     },
    //     {
    //       id: 'master-skills',
    //       label: 'Skills',
    //       route: ['/employee/emplist'],
    //       icon: 'bi bi-lightning-charge'
    //     },
    //     {
    //       id: 'master-edu',
    //       label: 'Education',
    //       route: ['/employee/emplist'],
    //       icon: 'bi bi-mortarboard'
    //     }
    //   ]
    // },
    {
      id: 'reports',
      label: 'Reports & Audit',
      icon: 'bi bi-bar-chart-line-fill',
      route: ['/dashboard']
    },
    {
      id: 'settings',
      label: 'Settings',
      icon: 'bi bi-gear-fill',
      route: ['/settings']
    }
  ];

  // Backward compatibility getters/setters for existing unit tests
  get isEmployeeMenuOpen(): boolean {
    return this.isSubmenuOpen('employee');
  }
  set isEmployeeMenuOpen(val: boolean) {
    this.openSubmenus['employee'] = val;
  }

  constructor(private router: Router) {}

  ngOnInit(): void {
    this.checkActiveRoute();
    this.routerSub = this.router.events
      .pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd))
      .subscribe(() => {
        this.checkActiveRoute();
      });
  }

  ngOnDestroy(): void {
    this.routerSub?.unsubscribe();
  }

  toggleSubmenu(menuKey: string): void {
    if (this.isCollapsed) {
      this.toggleCollapse.emit();
      this.openSubmenus[menuKey] = true;
      this.activeSubmenu = menuKey;
      return;
    }
    this.openSubmenus[menuKey] = !this.openSubmenus[menuKey];
    this.activeSubmenu = this.openSubmenus[menuKey] ? menuKey : null;
  }

  isSubmenuOpen(menuKey: string): boolean {
    return !!this.openSubmenus[menuKey];
  }

  toggleEmployeeMenu(): void {
    this.toggleSubmenu('employee');
  }

  isChildActive(item: MenuItem): boolean {
    if (!item.children || !this.router.url) return false;
    return item.children.some(child => {
      const target = Array.isArray(child.route) ? child.route.join('/') : child.route;
      const cleanTarget = target.startsWith('/') ? target : '/' + target;
      return this.router.url.startsWith(cleanTarget);
    });
  }

  private checkActiveRoute(): void {
    const currentUrl = this.router.url;
    if (!currentUrl) return;

    for (const item of this.navItems) {
      if (item.children) {
        const hasActive = item.children.some(child => {
          const target = Array.isArray(child.route) ? child.route.join('/') : child.route;
          const cleanTarget = target.startsWith('/') ? target : '/' + target;
          return currentUrl.startsWith(cleanTarget);
        });
        if (hasActive) {
          this.openSubmenus[item.id] = true;
        }
      }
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
