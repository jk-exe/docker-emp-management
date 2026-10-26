import { Component, OnInit, OnDestroy, ViewChild } from '@angular/core';
import { EmployeeService } from '../services/employee.service';
import { FormsModule } from '@angular/forms';
import {MessageService} from '../../core/services/message.service';
import { EmployeeModalComponent } from '../../core/component/employee-modal/employee-modal.component';
import { EmployeeFormComponent } from '../employee-form/employee-form.component';
import { interval, Subscription } from 'rxjs';
import { startWith, switchMap, takeWhile } from 'rxjs/operators';
export interface AiChatMessage {
  sender: 'user' | 'assistant';
  text: string;
  time: string;
  isError?: boolean;
}

interface emp {
  name?: string,

};
@Component({
  selector: 'app-emp-list',
  templateUrl: './emp-list.component.html',
  styleUrls: ['./emp-list.component.css']
})

export class EmpListComponent implements OnInit, OnDestroy {
  currentPage = 1;
  totalPages = 0;
  totalRecords = 0;
  perPage = 10;
  isLoading = false;
  sortDirection: 'asc' | 'desc' = 'asc';
  sortColumnName: string = '';
  searchTerm: string = '';
  @ViewChild('empModal') empModalComponent!: EmployeeModalComponent;
  @ViewChild('empFormModal') empFormModalComponent!: EmployeeFormComponent;
  constructor(private employeeService: EmployeeService,private msgService:MessageService) { }
  employees: any[] = [];
  filteredEmployees: any[] = [];
  selectedEmployee: any = null;
  isModalOpen: boolean = true;
  isExporting: boolean = false;
  exportId: number | null = null;
  exportProgress = 0;
  exportStatus = '';
  exportFileName = '';
  exportSubscription?: Subscription;
  aiResponses: string[] = [];
  chatMessages: AiChatMessage[] = [];
  isAiLoading: boolean = false;
  aiUserInputText: string = '';
  ngOnInit(): void {
    this.getEmployees();
  }

  ngOnDestroy(): void {
    this.exportSubscription?.unsubscribe();
  }

  getEmployees() {
    this.employees = [];
    this.isLoading = true;
    const formData = {
      page: this.currentPage,
      perpage: this.perPage
    };
    this.employeeService.getEmployees(formData).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.status == "200") {
          this.employees = res.body.data;
          this.filteredEmployees = this.employees;
          this.totalRecords = res.body.total;
          this.totalPages = res.body.totalPages;
          this.perPage = res.body.perpage;
          console.log(this.totalPages);
        }
      },
      error: (err: any) => {
        console.log(err);
      }
    })
  }
  goToPage(page: number) {
    if (page < 1 || page > this.totalPages) {
      return;
    }

    this.currentPage = page;
    this.getEmployees();
  }
  getcount(i: number): number {
    return (Number(this.currentPage) - 1) * Number(this.perPage) + Number(i + 1);
  }
  sortColumn(cname: string) {
    if (this.sortColumnName === cname) {
      this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortColumnName = cname;
      this.sortDirection = 'asc';
    }
    if (this.sortDirection === 'desc') {
      this.employees.sort((a, b) => {
        return b[cname].localeCompare(a[cname]);
      });
    } else {
      this.employees.sort((a, b) => {
        return a[cname].localeCompare(b[cname]);
      });
    }

  }
  onSearch() {
    const term = this.searchTerm.trim().toLowerCase();
    if (this.searchTerm.trim() !== '') {
      this.filteredEmployees = this.employees.filter((employee: any) => {
        return (employee.empName?.toLowerCase().includes(term) ||
          employee.emailId?.toLowerCase().includes(term) ||
          employee.mobileNo?.toLowerCase().includes(term))
      });
    } else {
      this.filteredEmployees = this.employees;
    }
  }
  showModal(employee: any) {
    this.selectedEmployee = employee;
    console.log(employee);
    const empId=employee.id;
    //this.isModalOpen = true;
    this.employeeService.getEmployees({id:empId}).subscribe({
      next:(res:any)=>{
        if(res.status==200){
          this.selectedEmployee=res.body.data;
          console.log(this.selectedEmployee,'after fetch');
          this.empModalComponent.open(this.selectedEmployee[0]);
        }
      },error:(err:any)=>{
        console.log(err);
      }
    });
    
  }
  editEmployee(employee: any) {
    if(employee)
    {
      this.selectedEmployee = employee;
      this.employeeService.getEmployees({id:employee.id}).subscribe({
      next:(res:any)=>{
        if(res.status==200){
          this.selectedEmployee=res.body.data;
          this.empFormModalComponent.open(this.selectedEmployee[0]);
        }
      },error:(err:any)=>{
        console.log(err);
      }
    });
    }else{
    this.empFormModalComponent.open();
    }
 
    
  }
 
startExport() {
  this.isExporting = true;
  this.exportProgress = 0;
  this.exportStatus = 'Starting...';

  this.employeeService.exportEmployee({}).subscribe({
    next: (res: any) => {
      if (res.status == 200) {
        this.exportId = res?.body?.exportId;
        console.log('Export ID:', this.exportId);
        this.startProgressPolling(this.exportId!);
      } else {
        this.isExporting = false;
        this.exportStatus = 'Export failed';
      }
    },

    error: (error) => {
      console.error(error);
      this.isExporting = false;
      this.exportStatus = 'Export failed';
    }
  });
}

startProgressPolling(exportId: number) {

  this.exportSubscription = interval(1000)
    .pipe(
      startWith(0),

      switchMap(() =>
        this.employeeService.getExportProgress(exportId)
      ),

      takeWhile(
        (res: any) =>
          res?.body?.job_status !== 'completed' &&
          res?.body?.job_status !== 'failed',
        true
      )
    )
    .subscribe({

      next: (res) => {
        const data = res?.body;
        if (!data) return;

        // If complete_percent is null or undefined, calculate from processed and total records
        if (data.complete_percent === null || data.complete_percent === undefined || data.complete_percent === 'null') {
          data.complete_percent = data.total_records > 0
            ? ((data.processed_records / data.total_records) * 100).toFixed(2)
            : '0';
        }

        this.exportProgress = Number(data.complete_percent);
        this.exportStatus = data.job_status;
        this.exportFileName = data.file_name;

        console.log(data,
          data.processed_records,
          '/',
          data.total_records,
          data.complete_percent + '%'
        );

        if (data.job_status === 'completed') {
          console.log('Export completed');
          this.isExporting = false;
          this.exportProgress = 100;
        }

        if (data.job_status === 'failed') {
          console.log('Export failed');
          this.isExporting = false;
        }
      },

      error: (error) => {
        console.error('Progress API error:', error);
        this.exportStatus = 'failed';
        this.isExporting = false;
      }

    });
}
download(fileName: string) {
this.employeeService.downloadFile(fileName).subscribe({
  next: (res) => {
    const blob = res.body;

    if (blob) {
      const url = window.URL.createObjectURL(blob);
      const link = document.createElement('a');

      link.href = url;
      link.download = fileName;
      link.click();

      window.URL.revokeObjectURL(url);
    }
  },
  error: (err) => {
    console.error('Download failed:', err);
  }
});
}


get visiblePages(): number[] {
  const pages: number[] = [];
  const windowSize = 10;

  // Keep the current page within a group of 10 pages
  const start =
    Math.floor((this.currentPage - 1) / windowSize) * windowSize + 1;

  const end = Math.min(start + windowSize - 1, this.totalPages);

  for (let page = start; page <= end; page++) {
    pages.push(page);
  }

  return pages;
}
fetchAiResponse(userInput: string) {
  const query = userInput ? userInput.trim() : '';
  if (!query) {
    return;
  }
  console.log('User Input:', query);

  const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  this.chatMessages.push({
    sender: 'user',
    text: query,
    time: timeStr
  });

  this.isAiLoading = true;
  this.aiUserInputText = '';
  this.scrollChatToBottom();

  this.employeeService.fetchAiResponse(query).subscribe({
    next: (res: any) => {
      this.isAiLoading = false;
      if (res.status === 200) {
        const rawData = res.body?.data;
        let aiResponseText = '';
        if (typeof rawData === 'string') {
          aiResponseText = rawData;
        } else if (typeof rawData === 'object' && rawData !== null) {
          aiResponseText = rawData.reply || rawData.message || rawData.answer || rawData.text || JSON.stringify(rawData);
        } else if (rawData !== undefined && rawData !== null) {
          aiResponseText = String(rawData);
        } else {
          aiResponseText = 'No response data received from AI.';
        }

        if (aiResponseText) {
          this.aiResponses.push(aiResponseText);
          this.chatMessages.push({
            sender: 'assistant',
            text: aiResponseText,
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
          });
          console.log('AI Response:', this.aiResponses);
        }
      } else {
        const errorMsg = `AI service returned status: ${res.status}`;
        this.chatMessages.push({
          sender: 'assistant',
          text: errorMsg,
          time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
          isError: true
        });
        console.error('AI response failed with status:', res.status);
      }
      this.scrollChatToBottom();
    },
    error: (err) => {
      this.isAiLoading = false;
      const errorMsg = 'Failed to connect to AI Assistant. Please ensure the backend AI service is running.';
      this.chatMessages.push({
        sender: 'assistant',
        text: errorMsg,
        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        isError: true
      });
      console.error('Error fetching AI response:', err);
      this.scrollChatToBottom();
    }
  });
}

clearAiChat() {
  this.chatMessages = [];
  this.aiResponses = [];
  this.isAiLoading = false;
  this.aiUserInputText = '';
}

scrollChatToBottom() {
  setTimeout(() => {
    const chatContainer = document.querySelector('.ai-chat-body');
    if (chatContainer) {
      chatContainer.scrollTop = chatContainer.scrollHeight;
    }
  }, 100);
}

}