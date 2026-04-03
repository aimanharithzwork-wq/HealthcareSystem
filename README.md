# ClinicAI | Smart Healthcare System

A full-stack clinic management system with an integrated AI Symptom Checker.

## 🚀 Quick Setup (XAMPP Required)

1.  **Clone / Copy** this project into your `C:\xampp\htdocs\HealthcareSystem` folder.
2.  **Start Services**: Open XAMPP Control Panel and start **Apache** and **MySQL**.
3.  **Import Database**:
    *   Go to [phpMyAdmin](http://localhost/phpmyadmin).
    *   Create a database: `healthcare_system`.
    *   Import [database/schema.sql](database/schema.sql).
4.  **AI Integration**:
    *   Edit [config/database.php](config/database.php) and add your `OPENAI_API_KEY`.
5.  **Access the App**: [http://localhost/HealthcareSystem](http://localhost/HealthcareSystem)

---

## 👩‍💻 Development (Optional Node.js Workflow)

If you have Node.js installed, we've provided a `package.json` to make development easier:

```bash
# 1. Install dependencies (for live reloading & formatting)
npm install

# 2. Start local development session (with auto-refresh)
npm run dev
```

### ✨ Features
*   **AI Symptom Checker**: Smart medical analysis using OpenAI GPT-series.
*   **Appointment Booking**: Real-time slot generation for doctors.
*   **Dual Dashboards**: Specialist views for Doctors and history views for Patients.
*   **JWT Auth**: Secure, stateless session management.
*   **SPA Architecture**: Fast, no-reload experience.

### 🔐 Default Accounts (Password: Patient@1234 or Doctor@1234)
*   **Patient**: `john.doe@email.com`
*   **Doctor**: `sarah.mitchell@clinicai.com`
*   **Admin**: `admin@clinicai.com` (pw: Admin@1234)

---

Built by **Antigravity AI** for the future of healthcare.
