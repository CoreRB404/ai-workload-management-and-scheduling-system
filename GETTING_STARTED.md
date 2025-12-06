# 🎓 AI WORKLOAD MANAGEMENT & SCHEDULING SYSTEM

## Quick Start Guide for XAMPP

### Prerequisites ✅
- ✅ XAMPP installed (with Apache, MySQL, PHP)
- ✅ Composer installed ([Download](https://getcomposer.org/download/))
- ✅ Modern web browser

### Installation Steps 🚀

#### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Start **Apache**
3. Start **MySQL**

#### Step 2: Create Database
1. Open browser and go to: `http://localhost/phpmyadmin`
2. Click "New" to create database
3. Database name: `ai_scheduler`
4. Collation: `utf8mb4_general_ci`
5. Click "Create"

#### Step 3: Run Setup Script
Open PowerShell in the project directory and run:
```powershell
cd "c:\xampp\htdocs\cccc - Copy"
.\setup.ps1
```

**OR** Manual Setup:
```powershell
# 1. Install dependencies
composer install

# 2. Create environment file
copy env .env

# 3. Run migrations
php spark migrate

# 4. Seed sample data
php spark db:seed InitialDataSeeder
```

#### Step 4: Access the Application
Open browser and visit:
```
http://localhost/cccc%20-%20Copy/public/
```

OR use development server:
```powershell
php spark serve
# Then visit: http://localhost:8080
```

---

## 🤖 System Features

### AI-Powered Scheduling
- **Machine Learning Engine**: Analyzes past schedules to predict optimal arrangements
- **Pattern Recognition**: Identifies successful teacher-subject-time combinations
- **Confidence Scoring**: Each AI suggestion includes reliability percentage
- **Automatic Optimization**: Continuously improves schedule quality

### Core Modules

#### 1. Teachers Management
- Add/Edit/Delete professors
- Set maximum workload hours
- Track department assignments
- View individual schedules

#### 2. Subjects Management
- Define courses with codes
- Set credit units and hours
- Organize by year level
- Link to curriculum

#### 3. Rooms Management
- Track classroom inventory
- Define capacity limits
- Categorize (Lecture/Lab/Mixed)
- Monitor availability

#### 4. Sections Management
- Create student groups
- Define by year and program
- Set enrollment counts
- Organize by semester

#### 5. Schedule Management
- View in list or calendar format
- Create manual schedules
- Review AI-generated drafts
- Activate/Archive schedules

---

## 📊 How the AI Works

### 1. Data Collection Phase
The system stores:
- Teacher-subject assignment history
- Performance ratings (1-5 scale)
- Time slot success rates
- Room utilization patterns
- Conflict occurrences

### 2. Analysis Phase
AI examines:
```
✓ Which teachers excel at which subjects
✓ Optimal time slots for different courses
✓ Effective room-subject pairings
✓ Historical conflict patterns to avoid
```

### 3. Generation Phase
For each section, the AI:

**Step 1: Teacher Selection**
- Queries historical data for subject
- Filters by performance rating ≥ 3.5
- Checks workload capacity
- Selects best available match

**Step 2: Time Slot Selection**
- Retrieves successful time patterns
- Calculates confidence scores
- Ensures no overlaps
- Fills remaining hours

**Step 3: Room Allocation**
- Checks historical preferences
- Verifies capacity requirements
- Confirms availability
- Assigns best match

**Step 4: Validation**
- Detects conflicts (teacher/room/section)
- Validates time constraints
- Ensures workload limits
- Saves as DRAFT status

### 4. Confidence Scoring
```
Score = (Performance Rating × 70%) + (Frequency Bonus × 30%)

Example:
- Performance: 4.5/5 = 63%
- Frequency: 10 times = 30%
- Total Confidence: 93%
```

---

## 🎯 Usage Workflow

### First-Time Setup
1. ✅ Install and configure (Steps above)
2. ✅ Review sample data (Dashboard)
3. ✅ Add your own teachers/subjects/rooms
4. ✅ Create your sections

### Generating AI Schedules

**Method 1: AI Generation** (Recommended)
1. Go to **Dashboard**
2. Click **"Generate AI Schedule"**
3. Select:
   - Semester (First/Second/Summer)
   - School Year (e.g., 2024-2025)
4. Click **"Generate AI Schedule"**
5. Wait for processing (creates DRAFT schedules)
6. Go to **Schedules** page
7. Filter by status: **Draft**
8. Review generated schedules
9. Click **"Activate All Draft Schedules"**

**Method 2: Manual Creation**
1. Go to **Schedules** → **Create Schedule**
2. Fill in all fields
3. System checks for conflicts automatically
4. Save as draft or active

### Viewing Schedules

**List View** (`/schedules`)
- Filterable table
- Shows all details
- AI confidence scores
- Quick actions

**Calendar View** (`/schedules/calendar`)
- Weekly grid layout
- Visual time blocks
- Color-coded by type
- Print-friendly

**Teacher View** (`/teachers/schedule/{id}`)
- Individual timetables
- Workload summary
- Conflict alerts

---

## 📁 System Architecture

### Database Tables

```sql
teachers              # Professor profiles
├── employee_id       # Unique staff ID
├── first_name       
├── last_name        
├── email            
├── department       
├── max_hours_per_week
└── status           # active/inactive

subjects              # Course catalog
├── subject_code     # e.g., CS101
├── subject_name     
├── units            
├── hours_per_week   
└── level            # 1st Year, 2nd Year, etc.

rooms                 # Classroom inventory
├── room_number      
├── building         
├── capacity         
├── room_type        # lecture/laboratory/mixed
└── status           

sections              # Student groups
├── section_name     
├── level            
├── program          
├── student_count    
├── semester         
└── school_year      

schedules             # Active schedules
├── teacher_id       
├── subject_id       
├── section_id       
├── room_id          
├── day_of_week      
├── start_time       
├── end_time         
├── ai_generated     # Boolean
└── confidence_score # 0-100

historical_schedules  # Training data for AI
├── [same as schedules]
├── performance_rating  # 0-5
└── conflicts_count  
```

### Application Flow

```
User Request
    ↓
Routes.php → Controller
    ↓
Model → Database
    ↓
Library (AIScheduler) → ML Logic
    ↓
View → HTML Response
```

---

## 🔧 Configuration

### Environment Variables (.env)
```env
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost/cccc - Copy/public/'

database.default.hostname = localhost
database.default.database = ai_scheduler
database.default.username = root
database.default.password = 
database.default.DBDriver = MySQLi
```

### Time Slots (Default)
```php
07:00 - 08:00
08:00 - 09:00
09:00 - 10:00
10:00 - 11:00
11:00 - 12:00
13:00 - 14:00  // Lunch break assumed
14:00 - 15:00
15:00 - 16:00
16:00 - 17:00
17:00 - 18:00
```

### Days of Week
```
Monday, Tuesday, Wednesday, Thursday, Friday, Saturday
```

---

## 🎨 User Interface

### Dashboard
- Statistics cards (Teachers, Subjects, Rooms, Sections)
- AI-generated schedule count
- Quick action buttons
- Feature highlights

### Navigation Menu
```
├── Dashboard
├── Schedules
│   ├── List View
│   └── Calendar View
├── Teachers
├── Subjects
├── Rooms
├── Sections
└── Generate AI Schedule
```

### Color Scheme
- Primary: Indigo (#4f46e5)
- Secondary: Cyan (#06b6d4)
- Success: Green (#10b981)
- AI Badge: Pink-Purple Gradient

---

## 🐛 Troubleshooting

### Problem: "Database connection failed"
**Solution:**
1. Check XAMPP MySQL is running
2. Verify database `ai_scheduler` exists
3. Check .env credentials
4. Test: `php spark db:table schedules`

### Problem: "No schedules generated"
**Solution:**
1. Ensure historical_schedules has data
2. Check that sections exist for semester/year
3. Verify teachers have capacity
4. Review console for errors: `php spark serve --host localhost --port 8080`

### Problem: "Page not found (404)"
**Solution:**
1. Check `.htaccess` in public folder
2. Enable `mod_rewrite` in Apache
3. Use: `php spark serve` instead

### Problem: "AI confidence scores all low"
**Solution:**
- Add more historical data with high performance ratings
- Ensure historical patterns match current requirements
- Review historical_schedules table for quality data

---

## 📝 Sample Data Included

After running the seeder:
- **5 Teachers** from different departments
- **8 Subjects** across 4 year levels
- **7 Rooms** (lectures and labs)
- **6 Sections** for BS CS and BS IT
- **8 Historical Schedules** for AI training

---

## 🚀 Future Enhancements

- [ ] Advanced ML models (TensorFlow integration)
- [ ] Genetic algorithm optimization
- [ ] User authentication & roles
- [ ] Email notifications to teachers
- [ ] PDF/Excel export
- [ ] Mobile responsive improvements
- [ ] REST API for mobile apps
- [ ] Real-time conflict warnings
- [ ] Drag-and-drop schedule editor
- [ ] Analytics dashboard with charts

---

## 📖 Additional Resources

### CodeIgniter 4 Documentation
https://codeigniter.com/user_guide/

### PHP Documentation
https://www.php.net/docs.php

### Bootstrap 5 Documentation
https://getbootstrap.com/docs/5.3/

---

## 📞 Support

For issues or questions:
1. Check the README_AI_SCHEDULER.md
2. Review CodeIgniter logs: `writable/logs/`
3. Check browser console for JavaScript errors
4. Verify database queries in Debug Toolbar

---

## ✨ Credits

**Technology Stack:**
- CodeIgniter 4 (PHP Framework)
- Bootstrap 5 (UI Framework)
- MySQL (Database)
- Font Awesome (Icons)
- Custom AI Algorithms

**Version:** 1.0.0  
**Date:** November 2025  
**License:** Open Source (Educational)

---

## 🎉 You're All Set!

Your AI Schedule Management System is ready to use. Navigate to the dashboard and start exploring the features!

**Happy Scheduling! 🎓📅**
