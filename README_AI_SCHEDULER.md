# AI Schedule Management System for Professors

A CodeIgniter 4 web application that uses AI/ML algorithms to automatically generate optimal class schedules for professors based on historical scheduling patterns and data.

## Features

### 🤖 AI-Powered Scheduling
- **Machine Learning Based**: Analyzes historical scheduling data to identify successful patterns
- **Intelligent Teacher Assignment**: Assigns teachers based on past performance ratings
- **Optimal Time Slot Selection**: Chooses the best time slots based on historical success rates
- **Smart Room Allocation**: Matches rooms to subjects and sections effectively
- **Confidence Scoring**: Each AI-generated schedule comes with a confidence score

### 📊 Comprehensive Management
- **Teachers Management**: Add, edit, and manage teacher profiles with workload limits
- **Subjects Management**: Organize subjects by level and hours per week
- **Rooms Management**: Track rooms with capacity, type, and facilities
- **Sections Management**: Manage student sections by level and program
- **Historical Data**: Track past schedules to improve AI recommendations

### 🔍 Schedule Features
- **Conflict Detection**: Automatically prevents scheduling conflicts
- **Multiple Views**: List view and calendar view for schedules
- **Draft System**: Generate schedules as drafts for review before activation
- **Optimization**: AI can optimize existing schedules for better performance
- **Performance Tracking**: Rate schedule effectiveness to improve future generations

## System Requirements

- **XAMPP** (Apache + MySQL + PHP 7.4 or higher)
- **PHP 7.4+** with extensions:
  - intl
  - mbstring
  - json
  - mysqlnd
- **Composer** (PHP dependency manager)
- **MySQL 5.7+** or **MariaDB 10.3+**

## Installation Instructions

### 1. Clone or Copy Files
```bash
# Your files are already in: c:\xampp\htdocs\cccc - Copy
```

### 2. Install Dependencies
Open PowerShell and navigate to your project:
```powershell
cd "c:\xampp\htdocs\cccc - Copy"
composer install
```

### 3. Configure Database
1. Start XAMPP and run Apache + MySQL
2. Open phpMyAdmin: http://localhost/phpmyadmin
3. Create a new database called `ai_scheduler`

4. Configure `.env` file:
```powershell
# Copy env file
cp env .env

# Edit .env file and update these lines:
# CI_ENVIRONMENT = development
# database.default.hostname = localhost
# database.default.database = ai_scheduler
# database.default.username = root
# database.default.password = 
# database.default.DBDriver = MySQLi
```

### 4. Run Migrations
```powershell
php spark migrate
```

### 5. Seed Sample Data
```powershell
php spark db:seed InitialDataSeeder
```

### 6. Start the Application
Make sure XAMPP Apache is running, then visit:
```
http://localhost/cccc%20-%20Copy/public
```

Or for cleaner URL, configure virtual host (optional):
```
http://localhost:8080
php spark serve
```

## Usage Guide

### 1. Dashboard
- View statistics of teachers, subjects, rooms, and sections
- Quick access to all management features
- See AI-generated schedule counts

### 2. Generate AI Schedule
1. Go to **Dashboard** > **Generate AI Schedule**
2. Select **Semester** and **School Year**
3. Click **Generate AI Schedule**
4. The AI will:
   - Analyze historical data
   - Assign best teachers for each subject
   - Find optimal time slots
   - Allocate appropriate rooms
   - Check for conflicts
   - Create draft schedules

### 3. Review & Activate Schedules
1. Go to **Schedules** page
2. Filter by semester/year and status "Draft"
3. Review the generated schedules
4. Click **Activate All Draft Schedules** to make them active
5. Or use **Optimize with AI** to improve them further

### 4. Manage Data
- **Teachers**: Add professors with their max hours/week and preferences
- **Subjects**: Define courses with units and hours per week
- **Rooms**: Add classrooms with capacity and type
- **Sections**: Create student sections by year level

### 5. View Schedules
- **List View**: See all schedules in a table format
- **Calendar View**: Visual weekly calendar showing all classes
- **Teacher Schedule**: View individual teacher's timetable

## How the AI Works

### 1. Data Collection
The system collects historical scheduling data including:
- Teacher-subject assignments and their success rates
- Time slot preferences and performance
- Room utilization patterns
- Conflict history

### 2. Pattern Analysis
The AI analyzes:
- Which teachers perform best with which subjects
- What time slots have highest success rates
- Which rooms work best for specific subjects
- Historical conflicts and how to avoid them

### 3. Schedule Generation
For each section:
1. **Find Best Teacher**: 
   - Query historical data for teachers who taught the subject
   - Filter by performance rating (≥3.5/5.0)
   - Check teacher workload capacity
   - Select highest-rated teacher with availability

2. **Select Time Slots**:
   - Get successful time patterns from history
   - Calculate confidence scores based on performance
   - Fill remaining hours with available slots
   - Ensure no teacher/section conflicts

3. **Allocate Rooms**:
   - Check historical room preferences for subjects
   - Verify room capacity matches section size
   - Confirm room availability at chosen time
   - Fall back to any suitable available room

4. **Validate**:
   - Check all three conflict types (teacher, room, section)
   - Ensure no time overlaps
   - Verify all constraints are met

### 4. Confidence Scoring
Each generated schedule gets a confidence score (0-100%):
- **70% from Performance**: Based on historical performance rating
- **30% from Frequency**: Based on how often this pattern succeeded
- Higher scores indicate more reliable AI predictions

### 5. Optimization
The optimize feature:
- Reviews existing draft schedules
- Searches for better alternatives in historical data
- Swaps to higher-confidence time slots when available
- Ensures no conflicts are introduced

## Database Schema

### Tables
1. **teachers** - Professor information and preferences
2. **subjects** - Course catalog with credits and hours
3. **rooms** - Classroom inventory with capacity
4. **sections** - Student groups by year and program
5. **schedules** - Current/draft schedule assignments
6. **historical_schedules** - Past schedules for AI training

### Key Relationships
- Schedules link: Teacher + Subject + Section + Room + Time
- Historical data includes performance ratings
- AI queries historical data to make predictions

## File Structure

```
app/
├── Controllers/          # Request handlers
│   ├── Dashboard.php    # Main dashboard & AI generation
│   ├── Teachers.php     # Teacher CRUD
│   ├── Subjects.php     # Subject CRUD
│   ├── Rooms.php        # Room CRUD
│   ├── Sections.php     # Section CRUD
│   └── Schedules.php    # Schedule management
├── Models/              # Database models
│   ├── TeacherModel.php
│   ├── SubjectModel.php
│   ├── RoomModel.php
│   ├── SectionModel.php
│   ├── ScheduleModel.php
│   └── HistoricalScheduleModel.php
├── Libraries/           # Custom libraries
│   └── AIScheduler.php  # AI scheduling engine
├── Views/               # UI templates
│   ├── layout.php       # Main layout
│   ├── dashboard.php    # Dashboard view
│   └── schedules/       # Schedule views
└── Database/
    ├── Migrations/      # Database migrations
    └── Seeds/           # Sample data seeders
```

## Troubleshooting

### Database Connection Error
- Verify MySQL is running in XAMPP
- Check .env database credentials
- Ensure database `ai_scheduler` exists

### Migrations Fail
- Drop all tables and run migrations again
- Check MySQL user has CREATE TABLE permissions

### AI Not Working
- Ensure you've seeded historical data
- Check that historical_schedules table has records
- Verify teachers, subjects, rooms, and sections exist

### No Schedules Generated
- Add more historical data for better AI training
- Ensure sections exist for the semester/year
- Check that subjects match section levels
- Verify teachers have available capacity

## Future Enhancements

- **Advanced ML Model**: Integrate TensorFlow or scikit-learn
- **Genetic Algorithms**: For more complex optimization
- **Constraint Solver**: Add more scheduling rules
- **User Authentication**: Multi-user support
- **Email Notifications**: Alert teachers of their schedules
- **Export Features**: PDF/Excel export of schedules
- **Mobile App**: React Native mobile interface
- **Analytics Dashboard**: Detailed scheduling insights

## Credits

Built with:
- **CodeIgniter 4** - PHP Framework
- **Bootstrap 5** - UI Framework
- **Font Awesome** - Icons
- **Custom AI Algorithms** - Schedule optimization

## License

This project is open-source and available for educational purposes.

---

**Developer**: AI Schedule Management System
**Version**: 1.0.0
**Date**: November 2025
