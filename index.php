<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ClinicAI | Smart Healthcare Management</title>
    <meta name="description" content="AI-powered clinic appointment and symptom checking system. Book your visit and get instant health analysis.">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons (CDN) -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Base page layout */
        #app-root {
            min-height: calc(100vh - 70px);
        }
        
        .loading-screen {
            position: fixed;
            inset: 0;
            background: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <!-- App State Loading -->
    <div id="loading-screen" class="loading-screen">
        <div class="spinner"></div>
        <p class="mt-4" style="color: var(--text-muted); font-weight: 500;">Connecting to ClinicAI...</p>
    </div>

    <!-- Navigation Header -->
    <nav class="navbar">
        <div class="container nav-content">
            <a href="/" class="logo" id="nav-logo">
                <img src="assets/img/logo.png" alt="ClinicAI Logo">
                <span>ClinicAI</span>
            </a>
            <div class="nav-links" id="nav-links">
                <a href="#/" class="nav-link">Home</a>
                <a href="#/symptoms" class="nav-link">AI Symptom Checker</a>
                <a href="#/doctors" class="nav-link">Find Doctors</a>
                <div id="auth-links" class="nav-links">
                    <a href="#/login" class="btn btn-outline">Login</a>
                    <a href="#/register" class="btn btn-primary">Sign Up</a>
                </div>
                <div id="user-links" class="nav-links hidden">
                    <a href="#/dashboard" class="nav-link">Dashboard</a>
                    <div id="user-avatar-btn" class="btn btn-outline" style="padding: 0.4rem 0.8rem; border-radius: 50px;">
                        <span id="header-user-name">User</span>
                        <i data-lucide="user"></i>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Root -->
    <main id="app-root" class="fade-in">
        <!-- Content will be injected here by app.js -->
    </main>

    <!-- Site Footer -->
    <footer style="padding: 3rem 0; background: var(--surface); border-top: 1px solid var(--border); margin-top: 5rem;">
        <div class="container">
            <div class="grid grid-3" style="gap: 4rem;">
                <div>
                    <a href="/" class="logo mb-4">
                        <img src="assets/img/logo.png" alt="ClinicAI Logo">
                        <span>ClinicAI</span>
                    </a>
                    <p style="color: var(--text-muted);">Empowering healthcare with artificial intelligence for smarter, faster, and more accessible clinics.</p>
                </div>
                <div>
                    <h4 class="mb-4">Services</h4>
                    <ul style="list-style: none; color: var(--text-muted); display: flex; flex-direction: column; gap: 0.5rem;">
                        <li><a href="#/symptoms" class="nav-link">Symptom Analysis</a></li>
                        <li><a href="#/doctors" class="nav-link">Appointment Booking</a></li>
                        <li><a href="#/telehealth" class="nav-link">Telemedicine</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="mb-4">Connect</h4>
                    <p style="color: var(--text-muted); margin-bottom: 1rem;">Support: support@clinicai.com</p>
                    <div style="display: flex; gap: 1rem;">
                        <i data-lucide="twitter" style="color: var(--text-muted); cursor: pointer;"></i>
                        <i data-lucide="linkedin" style="color: var(--text-muted); cursor: pointer;"></i>
                        <i data-lucide="facebook" style="color: var(--text-muted); cursor: pointer;"></i>
                    </div>
                </div>
            </div>
            <div style="text-align: center; margin-top: 3rem; pt-3; border-top: 1px solid var(--border); padding-top: 2rem;">
                <p style="color: var(--text-muted); font-size: 0.9rem;">&copy; 2026 ClinicAI Healthcare System. Built with &hearts; for the future of medicine.</p>
            </div>
        </div>
    </footer>

    <!-- Templates (Hidden from DOM until needed) -->
    <div id="templates" class="hidden">
        <!-- Templates will be defined here to keep app.js cleaner -->
    </div>

    <!-- Scripts -->
    <script src="assets/js/app.js" type="module"></script>
    <script>
        // Init Lucide icons
        window.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
        });
    </script>
</body>
</html>
