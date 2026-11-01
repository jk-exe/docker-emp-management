import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ResourceMatchingComponent } from './resource-matching.component';

describe('ResourceMatchingComponent', () => {
  let component: ResourceMatchingComponent;
  let fixture: ComponentFixture<ResourceMatchingComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ResourceMatchingComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ResourceMatchingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
