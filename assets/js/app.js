/**
 * ClinicAI - Frontend Single Page App Logic
 * Modular design for routing, auth, and feature management
 */

class ClinicApp {
    constructor() {
        this.apiBase = 'api';
        this.user = null;
        this.token = localStorage.getItem('clinic_token');
        this.init();
    }

    getApiUrl(endpoint, action) {
        return `${this.apiBase}/${endpoint}/index.php?action=${action}`;
    }

    async init() {
        try {
            // Init state
            if (this.token) {
                const valid = await this.checkAuth();
                if (!valid) this.logout();
            }
            
            // Setup Router
            window.addEventListener('hashchange', () => this.handleRoute());
            this.handleRoute();
        } catch (e) {
            console.error('Initialization failed', e);
        } finally {
            // ALWAYS remove loading screen once code has attempted to run
            const loader = document.getElementById('loading-screen');
            if (loader) loader.classList.add('hidden');
        }
    }

    async checkAuth() {
        try {
            const resp = await fetch(this.getApiUrl('auth', 'me'), {
                headers: { 'Authorization': `Bearer ${this.token}` }
            });
            if (resp.ok) {
                const data = await resp.json();
                this.user = data.user;
                this.updateUIForAuth();
                return true;
            }
        } catch (e) {
            console.error('Auth check failed', e);
        }
        return false;
    }

    updateUIForAuth() {
        const authLinks = document.getElementById('auth-links');
        const userLinks = document.getElementById('user-links');
        const userName = document.getElementById('header-user-name');
        
        if (this.user) {
            authLinks.classList.add('hidden');
            userLinks.classList.remove('hidden');
            userName.textContent = this.user.name.split(' ')[0];
            
            // Re-render icons since we un-hid stuff
            if (window.lucide) lucide.createIcons();
        } else {
            authLinks.classList.remove('hidden');
            userLinks.classList.add('hidden');
        }
    }

    logout() {
        localStorage.removeItem('clinic_token');
        this.user = null;
        this.token = null;
        this.updateUIForAuth();
        window.location.hash = '#/login';
    }

    async handleRoute() {
        const hash = window.location.hash || '#/';
        const root = document.getElementById('app-root');
        
        // Simple router logic
        if (hash === '#/') this.renderHome(root);
        else if (hash === '#/login') this.renderLogin(root);
        else if (hash === '#/register') this.renderRegister(root);
        else if (hash === '#/symptoms') this.renderSymptomChecker(root);
        else if (hash === '#/doctors') this.renderDoctorList(root);
        else if (hash === '#/dashboard') {
            if (!this.user) window.location.hash = '#/login';
            else this.renderDashboard(root);
        }
        else if (hash.startsWith('#/doctor/')) {
            const id = hash.split('/')[2];
            this.renderDoctorDetail(root, id);
        }
        else {
            root.innerHTML = `<div class="container text-center mt-4"><h1>404 Not Found</h1></div>`;
        }

        // Always top-scroll and refresh icons
        window.scrollTo(0, 0);
        if (window.lucide) lucide.createIcons();
    }

    // --- Views ---

    renderHome(container) {
        container.innerHTML = `
            <section class="hero">
                <div class="container fade-in">
                    <h1>Healthcare Redefined.</h1>
                    <p>Expert medical care meets artificial intelligence. Check symptoms, book appointments, and manage your health journey in one smart platform.</p>
                    <div style="display: flex; gap: 1rem; justify-content: center;">
                        <a href="#/register" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">Get Started Free</a>
                        <a href="#/symptoms" class="btn btn-outline" style="color: white; border-color: white; padding: 1rem 2rem; font-size: 1.1rem;">Try AI Symptom Checker</a>
                    </div>
                </div>
            </section>
            
            <section class="container mb-4">
                <div class="grid grid-3">
                    <div class="card text-center fade-in">
                        <div style="background: rgba(79, 70, 229, 0.1); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                            <i data-lucide="brain" style="color: var(--primary);"></i>
                        </div>
                        <h3>AI Symptom Checker</h3>
                        <p style="color: var(--text-muted); margin-top: 1rem;">Instant analysis of your health concerns using our advanced medical NLP models.</p>
                    </div>
                    <div class="card text-center fade-in" style="animation-delay: 0.1s">
                        <div style="background: rgba(16, 185, 129, 0.1); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                            <i data-lucide="calendar" style="color: var(--secondary);"></i>
                        </div>
                        <h3>Easy Bookings</h3>
                        <p style="color: var(--text-muted); margin-top: 1rem;">Find the right specialist and book your appointment in seconds without the wait.</p>
                    </div>
                    <div class="card text-center fade-in" style="animation-delay: 0.2s">
                        <div style="background: rgba(245, 158, 11, 0.1); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                            <i data-lucide="shield-check" style="color: var(--accent);"></i>
                        </div>
                        <h3>Secure Health</h3>
                        <p style="color: var(--text-muted); margin-top: 1rem;">Your sensitive health records are protected with industry-standard encryption and privacy.</p>
                    </div>
                </div>
            </section>
        `;
    }

    renderLogin(container) {
        container.innerHTML = `
            <div class="container" style="max-width: 450px; padding: 5rem 0;">
                <div class="card fade-in">
                    <h2 class="mb-4" style="text-align: center;">Welcome Back</h2>
                    <form id="login-form">
                        <div class="form-group">
                            <label class="label">Email Address</label>
                            <input type="email" name="email" class="input" placeholder="you@example.com" required>
                        </div>
                        <div class="form-group mb-4">
                            <label class="label">Password</label>
                            <input type="password" name="password" class="input" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 0.8rem;">Login to ClinicAI</button>
                    </form>
                    <p class="text-center mt-4" style="color: var(--text-muted);">
                        Don't have an account? <a href="#/register" style="color: var(--primary); font-weight: 600;">Sign Up</a>
                    </p>
                </div>
            </div>
        `;

        document.getElementById('login-form').onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            try {
                const resp = await fetch(this.getApiUrl('auth', 'login'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await resp.json();
                
                if (resp.ok) {
                    localStorage.setItem('clinic_token', result.token);
                    this.token = result.token;
                    this.user = result.user;
                    this.updateUIForAuth();
                    window.location.hash = '#/dashboard';
                } else {
                    alert(result.error || 'Login failed');
                }
            } catch (err) {
                alert('Connection error');
            }
        };
    }

    renderRegister(container) {
        container.innerHTML = `
            <div class="container" style="max-width: 500px; padding: 5rem 0;">
                <div class="card fade-in">
                    <h2 class="mb-4" style="text-align: center;">Create Account</h2>
                    <form id="reg-form">
                        <div class="form-group">
                            <label class="label">Full Name</label>
                            <input type="text" name="name" class="input" placeholder="John Doe" required>
                        </div>
                        <div class="form-group">
                            <label class="label">Email Address</label>
                            <input type="email" name="email" class="input" placeholder="you@example.com" required>
                        </div>
                        <div class="form-group">
                            <label class="label">Password</label>
                            <input type="password" name="password" class="input" placeholder="Min 8 characters" required minlength="8">
                        </div>
                        <div class="form-group mb-4">
                            <label class="label">I am a...</label>
                            <select name="role" class="input" required>
                                <option value="patient">Patient</option>
                                <option value="doctor">Medical Doctor</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 0.8rem;">Create My Account</button>
                    </form>
                    <p class="text-center mt-4" style="color: var(--text-muted);">
                        Already have an account? <a href="#/login" style="color: var(--primary); font-weight: 600;">Login</a>
                    </p>
                </div>
            </div>
        `;

        document.getElementById('reg-form').onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            
            try {
                const resp = await fetch(this.getApiUrl('auth', 'register'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await resp.json();
                
                if (resp.ok) {
                    localStorage.setItem('clinic_token', result.token);
                    this.token = result.token;
                    this.user = result.user;
                    this.updateUIForAuth();
                    window.location.hash = '#/dashboard';
                } else {
                    alert(result.error || result.errors?.join('\n') || 'Registration failed');
                }
            } catch (err) {
                alert('Connection error');
            }
        };
    }

    async renderDashboard(container) {
        container.innerHTML = `<div class="container text-center mt-4"><div class="spinner" style="margin: 0 auto"></div><p>Loading your profile...</p></div>`;
        
        try {
            const endpoint = this.user.role === 'doctor' ? 'doctor' : 'patient';
            const resp = await fetch(this.getApiUrl('dashboard', endpoint), {
                headers: { 'Authorization': `Bearer ${this.token}` }
            });
            const data = await resp.json();
            
            if (this.user.role === 'doctor') this.renderDoctorDashboard(container, data);
            else this.renderPatientDashboard(container, data);
        } catch (e) {
            container.innerHTML = `<div class="container text-center mt-4"><h3>Failed to load dashboard.</h3><button class="btn btn-primary mt-4" onclick="location.reload()">Retry</button></div>`;
        }
    }

    renderPatientDashboard(container, data) {
        const { stats, upcoming, recent_checks } = data;
        
        container.innerHTML = `
            <div class="dashboard-layout">
                <aside class="sidebar">
                    <div style="text-align: center; margin-bottom: 2rem;">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 0.5rem;">${this.user.name[0]}</div>
                        <h4 style="margin: 0;">${this.user.name}</h4>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Patient Account</span>
                    </div>
                    <nav>
                        <a href="#/dashboard" class="sidebar-link active"><i data-lucide="layout"></i> Overview</a>
                        <a href="#/doctors" class="sidebar-link"><i data-lucide="search"></i> Find Doctors</a>
                        <a href="#/appointments" class="sidebar-link"><i data-lucide="calendar"></i> My Appointments</a>
                        <a href="#/symptoms" class="sidebar-link"><i data-lucide="brain"></i> Symptom Check</a>
                        <a href="#/profile" class="sidebar-link"><i data-lucide="user"></i> My Profile</a>
                        <button id="logout-btn" class="sidebar-link mt-4" style="color: var(--danger); width: 100%; border: none; background: none; cursor: pointer;"><i data-lucide="log-out"></i> Logout</button>
                    </nav>
                </aside>
                
                <main class="main-content">
                    <header class="mb-4" style="display: flex; justify-content: space-between; align-items: flex-end;">
                        <div>
                            <h2 style="font-size: 1.8rem;">Patient Dashboard</h2>
                            <p style="color: var(--text-muted);">Welcome back to your health portal.</p>
                        </div>
                        <a href="#/doctors" class="btn btn-primary"><i data-lucide="plus"></i> New Appointment</a>
                    </header>
                    
                    <div class="grid grid-3 mb-4">
                        <div class="card" style="border-left: 4px solid var(--primary);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Upcoming</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.upcoming_appointments}</div>
                        </div>
                        <div class="card" style="border-left: 4px solid var(--secondary);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Completed</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.completed_appointments}</div>
                        </div>
                        <div class="card" style="border-left: 4px solid var(--accent);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Symptom Checks</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.symptom_checks}</div>
                        </div>
                    </div>
                    
                    <div class="grid grid-2">
                        <div class="card">
                            <h3 class="mb-4">Upcoming Appointments</h3>
                            ${upcoming.length ? upcoming.map(a => `
                                <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid var(--border);">
                                    <div style="width: 45px; height: 45px; border-radius: 8px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i data-lucide="calendar" style="width: 18px; color: var(--primary);"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <p style="font-weight: 600;">${a.doctor_name}</p>
                                        <p style="font-size: 0.8rem; color: var(--text-muted);">${a.specialization} • ${new Date(a.appointment_date).toLocaleDateString()}</p>
                                    </div>
                                    <span class="badge badge-${a.status}">${a.status}</span>
                                </div>
                            `).join('') : '<p class="text-center" style="color: var(--text-muted); padding: 2rem;">No upcoming appointments.</p>'}
                        </div>
                        
                        <div class="card">
                            <h3 class="mb-4">Recent AI Health Analysis</h3>
                            ${recent_checks.length ? recent_checks.map(c => `
                                <div style="padding: 1rem 0; border-bottom: 1px solid var(--border);">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                        <span class="badge" style="background: ${c.urgency_level === 'emergency' || c.urgency_level === 'high' ? 'var(--danger)' : c.urgency_level === 'medium' ? 'var(--accent)' : 'var(--success)'}; color: white;">${c.urgency_level} urgency</span>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">${new Date(c.created_at).toLocaleDateString()}</span>
                                    </div>
                                    <p style="font-weight: 500;">Symptoms: <span style="font-weight: 400; color: var(--text-muted); font-size: 0.9rem;">${c.symptoms.substring(0, 50)}...</span></p>
                                    <p style="font-size: 0.8rem; color: var(--primary); margin-top: 0.25rem;">Recommendation: Consult ${c.suggested_specialization}</p>
                                </div>
                            `).join('') : '<p class="text-center" style="color: var(--text-muted); padding: 2rem;">No health checks yet.</p>'}
                            <div class="text-center mt-4">
                                <a href="#/symptoms" class="nav-link" style="font-size: 0.9rem; font-weight: 600;">Run new analysis &rarr;</a>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        `;
        
        document.getElementById('logout-btn').onclick = () => this.logout();
    }

    renderDoctorDashboard(container, data) {
        const { stats, today, upcoming, recent_patients } = data;
        
        container.innerHTML = `
            <div class="dashboard-layout">
                <aside class="sidebar">
                    <div style="text-align: center; margin-bottom: 2rem;">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--secondary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 0.5rem;">${this.user.name[0]}</div>
                        <h4 style="margin: 0;">${this.user.name}</h4>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Doctor Account</span>
                    </div>
                    <nav>
                        <a href="#/dashboard" class="sidebar-link active"><i data-lucide="layout"></i> Overview</a>
                        <a href="#/schedule" class="sidebar-link"><i data-lucide="clock"></i> My Schedule</a>
                        <a href="#/patients" class="sidebar-link"><i data-lucide="users"></i> My Patients</a>
                        <a href="#/profile" class="sidebar-link"><i data-lucide="settings"></i> Clinic Settings</a>
                        <button id="logout-btn" class="sidebar-link mt-4" style="color: var(--danger); width: 100%; border: none; background: none; cursor: pointer;"><i data-lucide="log-out"></i> Logout</button>
                    </nav>
                </aside>
                
                <main class="main-content">
                    <header class="mb-4">
                        <h2 style="font-size: 1.8rem;">Doctor's Portal</h2>
                        <p style="color: var(--text-muted);">Efficiency in practice, focus on care.</p>
                    </header>
                    
                    <div class="grid grid-3 mb-4">
                        <div class="card" style="border-top: 4px solid var(--secondary);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Today's Patients</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.today_count}</div>
                        </div>
                        <div class="card" style="border-top: 4px solid var(--accent);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Pending Approval</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.pending_count}</div>
                        </div>
                        <div class="card" style="border-top: 4px solid var(--primary);">
                            <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase;">Total Patients</div>
                            <div style="font-size: 1.8rem; font-weight: 700;">${stats.total_patients}</div>
                        </div>
                    </div>
                    
                    <div class="grid grid-2">
                        <div class="card">
                            <div style="display: flex; justify-content: space-between; align-items: center;" class="mb-4">
                                <h3>Today's Schedule</h3>
                                <span class="badge badge-confirmed">${new Date().toLocaleDateString(undefined, {month: 'short', day: 'numeric'})}</span>
                            </div>
                            
                            ${today.length ? today.map(a => `
                                <div style="display: flex; align-items: center; gap: 1rem; padding: 1.2rem; border-bottom: 1px solid var(--border); background: ${a.status === 'pending' ? 'rgba(245, 158, 11, 0.03)' : 'transparent'}; border-radius: 10px;">
                                    <div style="text-align: center; min-width: 70px;">
                                        <p style="font-weight: 700; color: var(--primary); font-size: 1.1rem;">${a.appointment_time.substring(0, 5)}</p>
                                    </div>
                                    <div style="flex: 1;">
                                        <p style="font-weight: 600;">${a.patient_name}</p>
                                        <p style="font-size: 0.8rem; color: var(--text-muted);">${a.type === 'telemedicine' ? '🎥 Video' : '🏥 In-person'}</p>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <button class="btn btn-outline" style="padding: 0.3rem 0.6rem;"><i data-lucide="eye" style="width: 16px;"></i></button>
                                        ${a.status === 'confirmed' ? `<button class="btn btn-primary" style="padding: 0.3rem 0.6rem;">Start</button>` : `<button class="btn btn-primary" style="padding: 0.3rem 0.6rem; background: var(--secondary);">Accept</button>`}
                                    </div>
                                </div>
                            `).join('') : '<p class="text-center" style="color: var(--text-muted); padding: 3rem;">No appointments scheduled for today.</p>'}
                        </div>
                        
                        <div class="card">
                            <h3 class="mb-4">Patient Database</h3>
                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                ${recent_patients.length ? recent_patients.map(p => `
                                    <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border: 1px solid var(--border); border-radius: 12px;">
                                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #e5e7eb; display: flex; align-items: center; justify-content: center; font-weight: 700;">${p.name[0]}</div>
                                        <div style="flex: 1;">
                                            <p style="font-weight: 600; font-size: 0.95rem;">${p.name}</p>
                                            <p style="font-size: 0.8rem; color: var(--text-muted);">${p.gender} • Last visit: ${new Date(p.last_visit).toLocaleDateString('en-GB')}</p>
                                        </div>
                                        <a href="#/patient-records/${p.id}" style="color: var(--primary);"><i data-lucide="file-text" style="width: 18px;"></i></a>
                                    </div>
                                `).join('') : '<p class="text-center" style="color: var(--text-muted); padding: 2rem;">No patients in your records yet.</p>'}
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        `;
        
        document.getElementById('logout-btn').onclick = () => this.logout();
    }

    renderSymptomChecker(container) {
        container.innerHTML = `
            <div class="container" style="padding: 3rem 0;">
                <div class="text-center mb-4">
                    <h1 style="font-family: 'Outfit', sans-serif; font-size: 2.5rem; margin-bottom: 0.5rem;"><span style="color: var(--primary);">AI</span> Symptom Checker</h1>
                    <p style="color: var(--text-muted); max-width: 600px; margin: 0 auto;">Describe how you're feeling and our clinical-grade AI will provide a preliminary analysis and guide you to the right specialist.</p>
                </div>

                <div class="chat-container card fade-in" style="height: 650px;">
                    <div id="chat-messages" class="chat-messages">
                        <div class="message message-ai">
                            <p>Hello! I am ClinicAI. To help me analyze your situation better, please describe your symptoms in detail (e.g., "I've had a dull headache for 2 days and feel nauseous").</p>
                        </div>
                    </div>
                    
                    <div id="ai-loading" class="text-center hidden" style="padding: 1rem; color: var(--primary);">
                        <div class="spinner" style="margin: 0 auto 0.5rem; width: 25px; height: 25px;"></div>
                        <p style="font-size: 0.9rem; font-weight: 500;">Analyzing medical patterns...</p>
                    </div>

                    <form id="chat-form" class="chat-input-area">
                        <input type="text" id="symptom-input" class="input" placeholder="Enter symptoms here..." autocomplete="off">
                        <button type="submit" class="btn btn-primary" id="send-btn">
                            <i data-lucide="send"></i>
                        </button>
                    </form>
                </div>
                
                <div style="max-width: 800px; margin: 1.5rem auto; text-align: center; font-size: 0.75rem; color: var(--text-muted); line-height: 1.6;">
                    <strong>Disclaimer:</strong> This tool is for informational purposes only. It is not an official medical diagnosis. 
                    If you are experiencing a life-threatening emergency, please call your local emergency services (999/911) immediately.
                </div>
            </div>
        `;

        const chatMessages = document.getElementById('chat-messages');
        const chatForm = document.getElementById('chat-form');
        const input = document.getElementById('symptom-input');
        const loader = document.getElementById('ai-loading');

        chatForm.onsubmit = async (e) => {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;

            // Add user message
            input.value = '';
            chatMessages.innerHTML += `
                <div class="message message-user">
                    <p>${text}</p>
                </div>
            `;
            chatMessages.scrollTop = chatMessages.scrollHeight;

            // Show loading
            loader.classList.remove('hidden');

            try {
                const resp = await fetch(this.getApiUrl('symptoms', 'check'), {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'Authorization': this.token ? `Bearer ${this.token}` : ''
                    },
                    body: JSON.stringify({ symptoms: text })
                });
                const result = await resp.json();
                
                loader.classList.add('hidden');
                
                if (resp.ok) {
                    const analysis = result.analysis;
                    let html = `
                        <div class="message message-ai">
                            <div style="font-weight: 700; font-size: 1.1rem; margin-bottom: 1rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
                                <i data-lucide="activity"></i> Analysis Result
                            </div>
                            <p class="mb-4">${analysis.urgency_message}</p>
                            
                            <h4 style="font-size: 0.95rem; margin-bottom: 0.5rem;">Possible Conditions:</h4>
                            <ul style="margin-bottom: 1rem; padding-left: 1.5rem;">
                                ${analysis.possible_conditions.map(c => `
                                    <li style="margin-bottom: 0.5rem;">
                                        <strong>${c.name}</strong> (${c.probability} Probability)<br>
                                        <small style="color: var(--text-muted)">${c.description}</small>
                                    </li>
                                `).join('')}
                            </ul>

                            <div style="background: rgba(79, 70, 229, 0.05); border: 1px dashed var(--primary); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                                <p style="font-weight: 700; color: var(--primary);">Recommended Action:</p>
                                <p>Book a consultation with a <strong>${analysis.recommended_specialist}</strong></p>
                                <a href="#/doctors?specialization=${analysis.recommended_specialist}" class="btn btn-outline mt-4" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">View Doctors</a>
                            </div>

                            <p style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">${result.disclaimer}</p>
                        </div>
                    `;
                    chatMessages.innerHTML += html;
                } else {
                    chatMessages.innerHTML += `<div class="message message-ai"><p>Sorry, I encountered an error. ${result.error}</p></div>`;
                }
            } catch (err) {
                loader.classList.add('hidden');
                chatMessages.innerHTML += `<div class="message message-ai"><p>Connection error. Please try again.</p></div>`;
            }
            
            chatMessages.scrollTop = chatMessages.scrollHeight;
            if (window.lucide) lucide.createIcons();
        };
    }

    async renderDoctorList(container) {
        const urlParams = new URLSearchParams(window.location.hash.includes('?') ? window.location.hash.split('?')[1] : '');
        const specFilter = urlParams.get('specialization') || '';
        
        container.innerHTML = `
            <div class="container" style="padding: 3rem 0;">
                <header class="mb-4">
                    <h2 style="font-size: 2rem;">Find a Specialist</h2>
                    <p style="color: var(--text-muted);">Trusted medical professionals available for you.</p>
                </header>
                
                <div class="card mb-4" style="background: var(--primary-dark); color: white;">
                    <form id="doctor-search-form" style="display: flex; gap: 1rem;">
                        <div style="flex: 2;">
                            <input type="text" id="doctor-search" class="input" placeholder="Search by name or specialty..." style="border: none;">
                        </div>
                        <div style="flex: 1;">
                            <select id="doctor-spec" class="input" style="border: none;">
                                <option value="">All Specializations</option>
                                <option value="General Practitioner" ${specFilter === 'General Practitioner' ? 'selected' : ''}>General Practitioner</option>
                                <option value="Cardiologist" ${specFilter === 'Cardiologist' ? 'selected' : ''}>Cardiologist</option>
                                <option value="Dermatologist" ${specFilter === 'Dermatologist' ? 'selected' : ''}>Dermatologist</option>
                                <option value="Pediatrician" ${specFilter === 'Pediatrician' ? 'selected' : ''}>Pediatrician</option>
                                <option value="Neurologist" ${specFilter === 'Neurologist' ? 'selected' : ''}>Neurologist</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="background: var(--secondary); border: none;">Search</button>
                    </form>
                </div>
                
                <div id="doctors-grid" class="grid grid-3">
                    <div class="spinner" style="grid-column: span 3; margin: 3rem auto;"></div>
                </div>
            </div>
        `;

        const grid = document.getElementById('doctors-grid');
        const loadDoctors = async (query = '', spec = specFilter) => {
            grid.innerHTML = `<div class="spinner" style="grid-column: span 3; margin: 3rem auto;"></div>`;
            try {
                const resp = await fetch(this.getApiUrl('appointments', 'doctors') + `&search=${query}&specialization=${spec}`);
                const data = await resp.json();
                
                if (!data.doctors.length) {
                    grid.innerHTML = `<div style="grid-column: span 3; padding: 4rem; text-align: center; color: var(--text-muted);">No doctors found matches your criteria.</div>`;
                    return;
                }

                grid.innerHTML = data.doctors.map(d => `
                    <div class="card fade-in">
                        <div style="display: flex; gap: 1.2rem; margin-bottom: 1.2rem;">
                            <div style="width: 70px; height: 70px; border-radius: 12px; background: #e5e7eb; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 700; flex-shrink: 0;">${d.name[4]}</div>
                            <div>
                                <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">${d.name}</h3>
                                <p style="color: var(--primary); font-weight: 600; font-size: 0.9rem;">${d.specialization}</p>
                                <div style="display: flex; align-items: center; gap: 0.3rem; font-size: 0.85rem; color: var(--accent); margin-top: 0.3rem;">
                                    <i data-lucide="star" style="width: 14px; fill: currentColor;"></i>
                                    <span style="font-weight: 700;">${d.rating}</span>
                                    <span style="color: var(--text-muted)">(${d.total_reviews} reviews)</span>
                                </div>
                            </div>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem; line-height: 1.4; height: 3.5rem; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;">
                            ${d.bio || 'Patient-focused medical professional dedicated to providing high-quality healthcare services.'}
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; pt-4; border-top: 1px solid var(--border); padding-top: 1rem;">
                            <div>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Consultation</span>
                                <p style="font-weight: 700;">$${parseFloat(d.consultation_fee).toFixed(2)}</p>
                            </div>
                            <a href="#/doctor/${d.id}" class="btn btn-primary" style="padding: 0.5rem 1rem; border-radius: 30px;">Book Now</a>
                        </div>
                    </div>
                `).join('');
                if (window.lucide) lucide.createIcons();
            } catch (err) {
                grid.innerHTML = `<div style="grid-column: span 3;" class="text-center">Error loading doctors.</div>`;
            }
        };

        document.getElementById('doctor-search-form').onsubmit = (e) => {
            e.preventDefault();
            loadDoctors(document.getElementById('doctor-search').value, document.getElementById('doctor-spec').value);
        };

        loadDoctors();
    }

    async renderDoctorDetail(container, id) {
        container.innerHTML = `<div class="container text-center mt-4"><div class="spinner" style="margin: 3rem auto"></div></div>`;
        
        try {
            const resp = await fetch(this.getApiUrl('appointments', 'doctor') + `&id=${id}`);
            const data = await resp.json();
            const d = data.doctor;
            
            container.innerHTML = `
                <div class="container" style="padding: 3rem 0;">
                    <div class="grid grid-3" style="grid-template-columns: 2fr 1fr; align-items: start;">
                        <div class="fade-in">
                            <div class="card mb-4">
                                <div style="display: flex; gap: 2rem; margin-bottom: 2rem;">
                                    <div style="width: 120px; height: 120px; border-radius: 20%; background: #e5e7eb; display: flex; align-items: center; justify-content: center; font-size: 3.5rem; font-weight: 700;">${d.name[4]}</div>
                                    <div style="flex: 1;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                            <div>
                                                <h1 style="font-size: 2.2rem; margin-bottom: 0.5rem;">${d.name}</h1>
                                                <p style="color: var(--primary); font-weight: 700; font-size: 1.2rem;">${d.specialization}</p>
                                            </div>
                                            <div class="badge badge-confirmed" style="font-size: 0.9rem; padding: 0.5rem 1rem;">Ready for Bookings</div>
                                        </div>
                                        <div style="display: flex; gap: 2rem; margin-top: 1.5rem;">
                                            <div>
                                                <small style="color: var(--text-muted); display: block;">Experience</small>
                                                <strong>${d.years_experience}+ Years</strong>
                                            </div>
                                            <div>
                                                <small style="color: var(--text-muted); display: block;">Patients</small>
                                                <strong>${d.total_reviews * 3}+ Success</strong>
                                            </div>
                                            <div>
                                                <small style="color: var(--text-muted); display: block;">Reviews</small>
                                                <strong>${d.rating} / 5.0</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <h3 class="mb-4">Professional Bio</h3>
                                <p style="color: var(--text-muted); line-height: 1.8; font-size: 1.05rem;">
                                    ${d.bio || 'Highly skilled specialist with a mission to deliver patient-centered care. Committed to staying at the forefront of medical technology and research to ensure the best outcomes for all patients.'}
                                </p>

                                <div class="mt-4" style="padding-top: 2rem; border-top: 1px solid var(--border);">
                                    <h3 class="mb-4">Recent Reviews</h3>
                                    ${data.reviews.length ? data.reviews.map(r => `
                                        <div style="margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #f3f4f6;">
                                            <div style="display:flex; justify-content:space-between; margin-bottom:0.5rem;">
                                                <strong style="font-size: 0.95rem;">${r.patient_name}</strong>
                                                <span style="color: var(--accent); font-size: 0.8rem;">${'★'.repeat(r.rating)}</span>
                                            </div>
                                            <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.5;">"${r.comment}"</p>
                                        </div>
                                    `).join('') : '<p style="color: var(--text-muted);">No reviews yet.</p>'}
                                </div>
                            </div>
                        </div>

                        <div class="card fade-in" style="position: sticky; top: 100px;">
                            <h3 style="margin-bottom: 1.5rem;">Book Appointment</h3>
                            <form id="booking-form">
                                <div class="form-group">
                                    <label class="label">Consultation Type</label>
                                    <select name="type" class="input">
                                        <option value="in_person">In-person Visit</option>
                                        <option value="telemedicine">Video Consultation</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="label">Date</label>
                                    <input type="date" name="date" id="book-date" class="input" min="${new Date().toISOString().split('T')[0]}" required>
                                </div>
                                <div class="form-group" id="slots-area">
                                    <label class="label">Available Slots</label>
                                    <div id="slots-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 200px; overflow-y: auto;">
                                        <p style="grid-column: span 2; font-size: 0.8rem; color: var(--text-muted); text-align: center; padding: 1rem;">Select a date to see availability</p>
                                    </div>
                                </div>
                                <div class="form-group mb-4">
                                    <label class="label">Reason for Visit</label>
                                    <textarea name="reason" class="input" rows="3" placeholder="Briefly describe your concern..." required></textarea>
                                </div>
                                
                                <div style="padding: 1rem; background: #f8fafc; border-radius: 8px; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: var(--text-muted); font-size: 0.9rem;">Fee:</span>
                                    <span style="font-weight: 700; font-size: 1.1rem; color: var(--text-main);">$${parseFloat(d.consultation_fee).toFixed(2)}</span>
                                </div>

                                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 1rem;">Confirm Booking</button>
                            </form>
                        </div>
                    </div>
                </div>
            `;

            const dateInput = document.getElementById('book-date');
            const slotsContainer = document.getElementById('slots-container');
            let selectedTime = null;

            dateInput.onchange = async () => {
                slotsContainer.innerHTML = '<div style="grid-column: span 2; display: flex; justify-content: center;"><div class="spinner" style="width: 20px; height: 20px;"></div></div>';
                try {
                    const resp = await fetch(this.getApiUrl('appointments', 'slots') + `&doctor_id=${id}&date=${dateInput.value}`);
                    const data = await resp.json();
                    
                    if (!data.slots || data.slots.length === 0) {
                        slotsContainer.innerHTML = `<p style="grid-column: span 2; font-size: 0.8rem; color: var(--danger); text-align: center; padding: 1rem;">${data.message || 'No slots available for this day.'}</p>`;
                        return;
                    }

                    slotsContainer.innerHTML = data.slots.map(s => `
                        <div class="slot-btn ${!s.available ? 'disabled' : ''}" data-time="${s.time}" style="padding: 0.5rem; border: 1px solid ${s.available ? 'var(--border)' : '#eee'}; text-align: center; border-radius: 6px; font-size: 0.85rem; cursor: ${s.available ? 'pointer' : 'not-allowed'}; background: ${s.available ? 'white' : '#f9f9f9'}; color: ${s.available ? 'inherit' : '#ccc'};">
                            ${s.display}
                        </div>
                    `).join('');

                    document.querySelectorAll('.slot-btn').forEach(btn => {
                        if (btn.classList.contains('disabled')) return;
                        btn.onclick = () => {
                            document.querySelectorAll('.slot-btn').forEach(b => b.style.borderColor = 'var(--border)');
                            document.querySelectorAll('.slot-btn').forEach(b => b.style.background = 'white');
                            document.querySelectorAll('.slot-btn').forEach(b => b.style.color = 'var(--text-main)');
                            
                            btn.style.borderColor = 'var(--primary)';
                            btn.style.background = 'var(--primary)';
                            btn.style.color = 'white';
                            selectedTime = btn.dataset.time;
                        };
                    });
                } catch (e) {
                    slotsContainer.innerHTML = '<p class="text-center" style="grid-column: span 2;">Error.</p>';
                }
            };

            document.getElementById('booking-form').onsubmit = async (e) => {
                e.preventDefault();
                if (!this.user) {
                    alert('Please login to book an appointment.');
                    window.location.hash = '#/login';
                    return;
                }
                if (!selectedTime) {
                    alert('Please select a time slot.');
                    return;
                }

                const formData = new FormData(e.target);
                const body = {
                    doctor_id: id,
                    appointment_date: formData.get('date'),
                    appointment_time: selectedTime,
                    type: formData.get('type'),
                    reason: formData.get('reason')
                };

                try {
                    const resp = await fetch(this.getApiUrl('appointments', 'book'), {
                        method: 'POST',
                        headers: { 
                            'Content-Type': 'application/json',
                            'Authorization': `Bearer ${this.token}`
                        },
                        body: JSON.stringify(body)
                    });
                    const res = await resp.json();
                    if (resp.ok) {
                        alert('Appointment booked successfully!');
                        window.location.hash = '#/dashboard';
                    } else {
                        alert(res.error || 'Failed to book.');
                    }
                } catch (err) {
                    alert('Network error.');
                }
            };

            if (window.lucide) lucide.createIcons();
        } catch (e) {
            container.innerHTML = `<div class="container text-center"><h3>Doctor not found.</h3></div>`;
        }
    }
}

// Start the APP
new ClinicApp();
