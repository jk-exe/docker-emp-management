import { Component } from '@angular/core';

@Component({
  selector: 'app-settings',
  templateUrl: './settings.component.html',
  styleUrls: ['./settings.component.css']
})
export class SettingsComponent {
  emailNotifications = true;
  twoFactorAuth = true;
  darkMode = false;
  autoSave = true;
  saved = false;

  saveSettings(): void {
    this.saved = true;
    setTimeout(() => {
      this.saved = false;
    }, 2500);
  }
}
