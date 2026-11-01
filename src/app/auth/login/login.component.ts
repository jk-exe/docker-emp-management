import {
  Component,
  OnInit,
  AfterViewInit,
  OnDestroy,
  ElementRef,
  ViewChild,
  NgZone
} from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthServiceService } from 'src/app/services/auth-service.service';

interface WorkplaceNode {
  x: number;
  y: number;
  originX: number;
  originY: number;
  vx: number;
  vy: number;
  radius: number;
  baseRadius: number;
  label: string;
  tag: string;
  isHub?: boolean;
  color: string;
  glowColor: string;
  pulsePhase: number;
  pulseSpeed: number;
  ringAngle: number;
}

interface SynapsePulse {
  fromIndex: number;
  toIndex: number;
  progress: number;
  speed: number;
  color: string;
}

interface AmbientParticle {
  x: number;
  y: number;
  vx: number;
  vy: number;
  size: number;
  alpha: number;
  maxAlpha: number;
  color: string;
}

@Component({
  selector: 'app-login',
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.css']
})
export class LoginComponent implements OnInit, AfterViewInit, OnDestroy {
  @ViewChild('aiCanvas', { static: false }) canvasRef!: ElementRef<HTMLCanvasElement>;

  loginForm!: FormGroup;
  isSubmitted = false;
  showPassword = false;
  isLoading = false;
  loginError: string | null = null;
  loginSuccess: string | null = null;

  // Forgot Password modal state
  showForgotPasswordModal = false;
  forgotPasswordEmail = '';
  forgotPasswordSubmitted = false;
  forgotPasswordLoading = false;
  forgotPasswordSuccess = false;
  resStatus: any;

  // Canvas animation internals
  private ctx: CanvasRenderingContext2D | null = null;
  private animationFrameId: number | null = null;
  private nodes: WorkplaceNode[] = [];
  private pulses: SynapsePulse[] = [];
  private particles: AmbientParticle[] = [];
  private mouse = { x: -1000, y: -1000, isHovered: false };
  private canvasWidth = 0;
  private canvasHeight = 0;
  private resizeObserver: ResizeObserver | null = null;
  private isDestroyed = false;

  constructor(
    private fb: FormBuilder,
    private router: Router,
    private auth: AuthServiceService,
    private ngZone: NgZone
  ) {}

  ngOnInit(): void {
    this.initForm();
  }

  ngAfterViewInit(): void {
    this.setupCanvas();
  }

  ngOnDestroy(): void {
    this.isDestroyed = true;
    if (this.animationFrameId !== null) {
      cancelAnimationFrame(this.animationFrameId);
      this.animationFrameId = null;
    }
    if (this.resizeObserver) {
      this.resizeObserver.disconnect();
      this.resizeObserver = null;
    }
  }

  private initForm(): void {
    this.loginForm = this.fb.group({
      username: ['', [Validators.required, Validators.minLength(3)]],
      password: ['', [Validators.required, Validators.minLength(6)]],
      rememberMe: [true]
    });
  }

  // Getter for easy form control access in template
  get f() {
    return this.loginForm.controls;
  }

  togglePasswordVisibility(): void {
    this.showPassword = !this.showPassword;
  }

  onSubmit(): void {
    this.isSubmitted = true;
    this.loginError = null;

    if (this.loginForm.invalid) {
      return;
    }
    this.isLoading = true;
    const payload = {
      email: this.loginForm.get('username')?.value,
      password: this.loginForm.get('password')?.value
    };

    this.auth.login(payload).subscribe({
      next: (response: any) => {
        this.isLoading = false;
        if (response.status === 200) {
          this.loginSuccess = 'Login successful! Redirecting...';
          this.resStatus = response.body.data;
          localStorage.setItem('userData', JSON.stringify(this.resStatus));
          this.router.navigate(['/dashboard']);
        }
      },
      error: (err: any) => {
        this.isLoading = false;
        this.loginError = err?.error?.message || 'Invalid credentials. Please verify your email and password.';
      }
    });
  }

  fillDemoCredentials(role: 'admin' | 'employee'): void {
    if (role === 'admin') {
      this.loginForm.patchValue({
        username: 'admin@company.com',
        password: 'Password@2026',
        rememberMe: true
      });
    } else {
      this.loginForm.patchValue({
        username: 'john.doe',
        password: 'Employee@2026',
        rememberMe: false
      });
    }
    this.isSubmitted = false;
    this.loginError = null;
  }

  openForgotPassword(): void {
    this.showForgotPasswordModal = true;
    this.forgotPasswordEmail = this.loginForm.get('username')?.value || '';
    this.forgotPasswordSubmitted = false;
    this.forgotPasswordSuccess = false;
  }

  closeForgotPassword(): void {
    this.showForgotPasswordModal = false;
  }

  handleForgotPasswordSubmit(): void {
    this.forgotPasswordSubmitted = true;
    if (!this.forgotPasswordEmail || !this.forgotPasswordEmail.includes('@')) {
      return;
    }

    this.forgotPasswordLoading = true;
    setTimeout(() => {
      this.forgotPasswordLoading = false;
      this.forgotPasswordSuccess = true;
    }, 800);
  }

  // =========================================================================
  // AI WORKPLACE MANAGEMENT CANVAS ANIMATION ENGINE
  // =========================================================================
  private setupCanvas(): void {
    if (!this.canvasRef || !this.canvasRef.nativeElement) {
      return;
    }

    const canvas = this.canvasRef.nativeElement;
    this.ctx = canvas.getContext('2d');
    if (!this.ctx) return;

    // Handle high DPI display and resize observer
    const parent = canvas.parentElement;
    if (parent) {
      this.resizeCanvas(canvas, parent);
      if (typeof ResizeObserver !== 'undefined') {
        this.resizeObserver = new ResizeObserver(() => {
          if (!this.isDestroyed) {
            this.resizeCanvas(canvas, parent);
            this.initNodesAndNetwork();
          }
        });
        this.resizeObserver.observe(parent);
      }
    } else {
      this.resizeCanvas(canvas);
    }

    this.initNodesAndNetwork();
    this.initAmbientParticles();

    // Mouse interactive events
    canvas.addEventListener('mousemove', (e: MouseEvent) => {
      const rect = canvas.getBoundingClientRect();
      this.mouse.x = e.clientX - rect.left;
      this.mouse.y = e.clientY - rect.top;
      this.mouse.isHovered = true;
    });

    canvas.addEventListener('mouseleave', () => {
      this.mouse.isHovered = false;
      this.mouse.x = -1000;
      this.mouse.y = -1000;
    });

    // Run animation outside Angular zone for high 60fps performance without triggering change detection
    this.ngZone.runOutsideAngular(() => {
      this.animate();
    });
  }

  private resizeCanvas(canvas: HTMLCanvasElement, container?: HTMLElement): void {
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const width = container ? container.clientWidth : window.innerWidth * 0.55;
    const height = container ? container.clientHeight : window.innerHeight;

    this.canvasWidth = width;
    this.canvasHeight = height;

    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    if (this.ctx) {
      this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
  }

  private initNodesAndNetwork(): void {
    const w = this.canvasWidth || 600;
    const h = this.canvasHeight || 800;

    const centerX = w * 0.52;
    const centerY = h * 0.48;

    // AI Workplace Entities
    const definitions = [
      {
        label: 'AI Orchestrator',
        tag: 'Core Copilot',
        relX: 0,
        relY: 0,
        radius: 20,
        color: '#6366f1',
        glowColor: 'rgba(99, 102, 241, 0.45)',
        isHub: true
      },
      {
        label: 'Talent Graph',
        tag: 'Directory AI',
        relX: -0.26,
        relY: -0.24,
        radius: 12,
        color: '#38bdf8',
        glowColor: 'rgba(56, 189, 248, 0.4)'
      },
      {
        label: 'Workforce Sync',
        tag: 'Autonomous Scheduling',
        relX: 0.28,
        relY: -0.22,
        radius: 11,
        color: '#818cf8',
        glowColor: 'rgba(129, 140, 248, 0.4)'
      },
      {
        label: 'Cognitive Ops',
        tag: 'Workflow Engine',
        relX: -0.32,
        relY: 0.16,
        radius: 12,
        color: '#34d399',
        glowColor: 'rgba(52, 211, 153, 0.4)'
      },
      {
        label: 'Resource Matrix',
        tag: 'Smart Allocation',
        relX: 0.3,
        relY: 0.2,
        radius: 11,
        color: '#a78bfa',
        glowColor: 'rgba(167, 139, 250, 0.4)'
      },
      {
        label: 'Team Pulse',
        tag: 'Sentiment & Health',
        relX: -0.1,
        relY: -0.36,
        radius: 9,
        color: '#f472b6',
        glowColor: 'rgba(244, 114, 182, 0.4)'
      },
      {
        label: 'Compliance Engine',
        tag: 'Zero-Trust Policy',
        relX: 0.12,
        relY: 0.36,
        radius: 10,
        color: '#06b6d4',
        glowColor: 'rgba(6, 182, 212, 0.4)'
      },
      {
        label: 'Neural Copilot',
        tag: 'Executive Query',
        relX: -0.05,
        relY: 0.32,
        radius: 9,
        color: '#fbbf24',
        glowColor: 'rgba(251, 191, 36, 0.4)'
      }
    ];

    this.nodes = definitions.map((def, idx) => {
      const originX = centerX + def.relX * w;
      const originY = centerY + def.relY * h;
      return {
        x: originX,
        y: originY,
        originX,
        originY,
        vx: (Math.random() - 0.5) * 0.4,
        vy: (Math.random() - 0.5) * 0.4,
        radius: def.radius,
        baseRadius: def.radius,
        label: def.label,
        tag: def.tag,
        isHub: !!def.isHub,
        color: def.color,
        glowColor: def.glowColor,
        pulsePhase: Math.random() * Math.PI * 2,
        pulseSpeed: 0.02 + Math.random() * 0.02,
        ringAngle: Math.random() * Math.PI * 2
      };
    });

    // Spawn initial synapsing pulses between nodes
    this.pulses = [];
    for (let i = 1; i < this.nodes.length; i++) {
      // Connect hub (index 0) to other nodes
      this.pulses.push({
        fromIndex: 0,
        toIndex: i,
        progress: Math.random(),
        speed: 0.006 + Math.random() * 0.008,
        color: this.nodes[i].color
      });
      // Inbound pulse
      this.pulses.push({
        fromIndex: i,
        toIndex: 0,
        progress: Math.random(),
        speed: 0.005 + Math.random() * 0.007,
        color: this.nodes[i].color
      });
    }

    // Connect adjacent nodes
    const crossConnections = [
      [1, 5],
      [5, 2],
      [2, 4],
      [4, 6],
      [6, 7],
      [7, 3],
      [3, 1]
    ];
    crossConnections.forEach(([from, to]) => {
      if (from < this.nodes.length && to < this.nodes.length) {
        this.pulses.push({
          fromIndex: from,
          toIndex: to,
          progress: Math.random(),
          speed: 0.004 + Math.random() * 0.006,
          color: this.nodes[to].color
        });
      }
    });
  }

  private initAmbientParticles(): void {
    const w = this.canvasWidth || 600;
    const h = this.canvasHeight || 800;
    this.particles = [];
    const count = 35;
    const colors = ['#818cf8', '#38bdf8', '#c084fc', '#34d399', '#f472b6'];

    for (let i = 0; i < count; i++) {
      this.particles.push({
        x: Math.random() * w,
        y: Math.random() * h,
        vx: (Math.random() - 0.5) * 0.3,
        vy: (Math.random() - 0.5) * 0.3,
        size: Math.random() * 2 + 1,
        alpha: Math.random() * 0.5 + 0.2,
        maxAlpha: Math.random() * 0.5 + 0.3,
        color: colors[Math.floor(Math.random() * colors.length)]
      });
    }
  }

  private animate = (): void => {
    if (this.isDestroyed || !this.ctx) return;

    this.ctx.clearRect(0, 0, this.canvasWidth, this.canvasHeight);

    // 1. Draw subtle ambient particles
    this.updateAndDrawParticles();

    // 2. Draw neural workplace mesh connections
    this.drawMeshConnections();

    // 3. Draw energy pulses travelling between nodes
    this.updateAndDrawPulses();

    // 4. Draw workplace nodes and labels
    this.updateAndDrawNodes();

    // 5. Draw interactive mouse light aura if hovered
    this.drawMouseInteractions();

    this.animationFrameId = requestAnimationFrame(this.animate);
  };

  private updateAndDrawParticles(): void {
    if (!this.ctx) return;
    const ctx = this.ctx;
    const w = this.canvasWidth;
    const h = this.canvasHeight;

    for (const p of this.particles) {
      p.x += p.vx;
      p.y += p.vy;

      if (p.x < 0) p.x = w;
      if (p.x > w) p.x = 0;
      if (p.y < 0) p.y = h;
      if (p.y > h) p.y = 0;

      ctx.save();
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
      ctx.fillStyle = p.color;
      ctx.globalAlpha = p.alpha;
      ctx.shadowColor = p.color;
      ctx.shadowBlur = 6;
      ctx.fill();
      ctx.restore();
    }
  }

  private drawMeshConnections(): void {
    if (!this.ctx || this.nodes.length === 0) return;
    const ctx = this.ctx;
    const hub = this.nodes[0];

    // Draw links from hub to all workplace nodes
    for (let i = 1; i < this.nodes.length; i++) {
      const node = this.nodes[i];
      const grad = ctx.createLinearGradient(hub.x, hub.y, node.x, node.y);
      grad.addColorStop(0, 'rgba(99, 102, 241, 0.45)');
      grad.addColorStop(1, `${node.color}55`);

      ctx.save();
      ctx.beginPath();
      ctx.moveTo(hub.x, hub.y);
      ctx.lineTo(node.x, node.y);
      ctx.strokeStyle = grad;
      ctx.lineWidth = 1.3;
      ctx.stroke();
      ctx.restore();
    }

    // Connect perimeter / neighbor nodes
    const links: [number, number][] = [
      [1, 5],
      [5, 2],
      [2, 4],
      [4, 6],
      [6, 7],
      [7, 3],
      [3, 1]
    ];

    for (const [from, to] of links) {
      if (from < this.nodes.length && to < this.nodes.length) {
        const n1 = this.nodes[from];
        const n2 = this.nodes[to];

        ctx.save();
        ctx.beginPath();
        ctx.setLineDash([4, 4]);
        ctx.moveTo(n1.x, n1.y);
        ctx.lineTo(n2.x, n2.y);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.12)';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.restore();
      }
    }
  }

  private updateAndDrawPulses(): void {
    if (!this.ctx) return;
    const ctx = this.ctx;

    for (const pulse of this.pulses) {
      pulse.progress += pulse.speed;
      if (pulse.progress > 1) {
        pulse.progress = 0;
      }

      const fromNode = this.nodes[pulse.fromIndex];
      const toNode = this.nodes[pulse.toIndex];
      if (!fromNode || !toNode) continue;

      const px = fromNode.x + (toNode.x - fromNode.x) * pulse.progress;
      const py = fromNode.y + (toNode.y - fromNode.y) * pulse.progress;

      ctx.save();
      ctx.beginPath();
      ctx.arc(px, py, 2.5, 0, Math.PI * 2);
      ctx.fillStyle = '#ffffff';
      ctx.shadowColor = pulse.color;
      ctx.shadowBlur = 10;
      ctx.fill();

      // Soft trailing glow
      ctx.beginPath();
      ctx.arc(px, py, 5, 0, Math.PI * 2);
      ctx.fillStyle = pulse.color;
      ctx.globalAlpha = 0.35;
      ctx.fill();
      ctx.restore();
    }
  }

  private updateAndDrawNodes(): void {
    if (!this.ctx) return;
    const ctx = this.ctx;

    this.nodes.forEach((node, idx) => {
      // Gentle floating physics around origin
      node.pulsePhase += node.pulseSpeed;
      node.ringAngle += 0.015;

      // Soft drift
      node.x = node.originX + Math.sin(node.pulsePhase) * 6;
      node.y = node.originY + Math.cos(node.pulsePhase * 0.9) * 6;

      // Mouse gentle repulsion/attraction
      if (this.mouse.isHovered) {
        const dx = this.mouse.x - node.x;
        const dy = this.mouse.y - node.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        const maxDist = 180;
        if (dist < maxDist && dist > 1) {
          const force = (1 - dist / maxDist) * 16;
          node.x += (dx / dist) * force * 0.4;
          node.y += (dy / dist) * force * 0.4;
        }
      }

      // Hub specific rendering (Central AI Orchestrator)
      if (node.isHub) {
        // Pulsing radar rings
        const ringPulse = Math.sin(node.pulsePhase * 1.5) * 6;

        ctx.save();
        // Outer halo
        ctx.beginPath();
        ctx.arc(node.x, node.y, 48 + ringPulse, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(99, 102, 241, 0.2)';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Orbital segmented ring
        ctx.beginPath();
        ctx.arc(node.x, node.y, 34, node.ringAngle, node.ringAngle + Math.PI * 1.3);
        ctx.strokeStyle = '#38bdf8';
        ctx.lineWidth = 1.8;
        ctx.shadowColor = '#38bdf8';
        ctx.shadowBlur = 8;
        ctx.stroke();

        // Second reverse orbital ring
        ctx.beginPath();
        ctx.arc(node.x, node.y, 28, -node.ringAngle * 1.2, -node.ringAngle * 1.2 + Math.PI * 0.8);
        ctx.strokeStyle = '#c084fc';
        ctx.lineWidth = 1.5;
        ctx.stroke();

        // Glowing core
        const coreGrad = ctx.createRadialGradient(node.x, node.y, 2, node.x, node.y, node.radius);
        coreGrad.addColorStop(0, '#ffffff');
        coreGrad.addColorStop(0.4, '#818cf8');
        coreGrad.addColorStop(1, '#4f46e5');

        ctx.beginPath();
        ctx.arc(node.x, node.y, node.radius, 0, Math.PI * 2);
        ctx.fillStyle = coreGrad;
        ctx.shadowColor = '#6366f1';
        ctx.shadowBlur = 24;
        ctx.fill();
        ctx.restore();

        // Hub labels
        this.drawNodeLabel(ctx, node, true);
      } else {
        // Regular workplace domain node
        ctx.save();

        // Outer glow circle
        ctx.beginPath();
        ctx.arc(node.x, node.y, node.radius + 5, 0, Math.PI * 2);
        ctx.fillStyle = node.glowColor;
        ctx.fill();

        // Node base
        ctx.beginPath();
        ctx.arc(node.x, node.y, node.radius, 0, Math.PI * 2);
        ctx.fillStyle = node.color;
        ctx.shadowColor = node.color;
        ctx.shadowBlur = 10;
        ctx.fill();

        // Inner specular white dot
        ctx.beginPath();
        ctx.arc(node.x - node.radius * 0.25, node.y - node.radius * 0.25, node.radius * 0.35, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
        ctx.fill();
        ctx.restore();

        this.drawNodeLabel(ctx, node, false);
      }
    });
  }

  private drawNodeLabel(ctx: CanvasRenderingContext2D, node: WorkplaceNode, isHub: boolean): void {
    ctx.save();
    ctx.font = isHub ? '600 12px "Plus Jakarta Sans", sans-serif' : '500 11px "Plus Jakarta Sans", sans-serif';
    ctx.textAlign = 'center';

    const textY = node.y + node.radius + (isHub ? 22 : 16);

    // Subtle background pill for crisp readability
    const textWidth = ctx.measureText(node.label).width;
    const pillPadding = 8;
    const pillHeight = 18;

    ctx.fillStyle = 'rgba(15, 23, 42, 0.75)';
    ctx.beginPath();
    const rx = node.x - textWidth / 2 - pillPadding;
    const ry = textY - 13;
    const rw = textWidth + pillPadding * 2;
    const rh = pillHeight;
    const radius = 9;

    if (typeof (ctx as any).roundRect === 'function') {
      (ctx as any).roundRect(rx, ry, rw, rh, radius);
    } else {
      ctx.rect(rx, ry, rw, rh);
    }
    ctx.fill();
    ctx.strokeStyle = isHub ? 'rgba(99, 102, 241, 0.4)' : 'rgba(255, 255, 255, 0.12)';
    ctx.lineWidth = 1;
    ctx.stroke();

    // Node Name
    ctx.fillStyle = isHub ? '#ffffff' : '#e2e8f0';
    ctx.fillText(node.label, node.x, textY);

    // Tag / Sublabel
    if (isHub) {
      ctx.font = '500 9px "Plus Jakarta Sans", sans-serif';
      ctx.fillStyle = '#38bdf8';
      ctx.fillText(node.tag.toUpperCase(), node.x, textY + 14);
    }
    ctx.restore();
  }

  private drawMouseInteractions(): void {
    if (!this.ctx || !this.mouse.isHovered) return;
    const ctx = this.ctx;

    ctx.save();
    // Glowing cursor indicator
    ctx.beginPath();
    ctx.arc(this.mouse.x, this.mouse.y, 4, 0, Math.PI * 2);
    ctx.fillStyle = '#38bdf8';
    ctx.shadowColor = '#38bdf8';
    ctx.shadowBlur = 12;
    ctx.fill();

    // Soft cursor aura
    ctx.beginPath();
    ctx.arc(this.mouse.x, this.mouse.y, 22, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(56, 189, 248, 0.12)';
    ctx.fill();

    // Connect closest nodes with dynamic beam
    for (const node of this.nodes) {
      const dx = this.mouse.x - node.x;
      const dy = this.mouse.y - node.y;
      const dist = Math.sqrt(dx * dx + dy * dy);
      if (dist < 150) {
        ctx.beginPath();
        ctx.moveTo(this.mouse.x, this.mouse.y);
        ctx.lineTo(node.x, node.y);
        ctx.strokeStyle = `rgba(56, 189, 248, ${0.4 * (1 - dist / 150)})`;
        ctx.lineWidth = 1;
        ctx.stroke();
      }
    }
    ctx.restore();
  }
}

