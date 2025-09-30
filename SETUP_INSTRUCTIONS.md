# AI-Driven Workload Management System Setup Instructions

## 🎯 Overview
This is a complete AI-Driven Workload Management System for Educational Institutions built with CodeIgniter 4. The system features role-based dashboards, AI-powered scheduling, and comprehensive reporting.

## 📋 Prerequisites
- XAMPP or similar PHP development environment (PHP 8.1+)
- MySQL Database
- Web browser (Chrome, Firefox, Safari recommended)

## 🚀 Installation Steps

### 1. Database Setup
1. Start XAMPP and ensure MySQL and Apache are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `workload_management`
4. Execute the following SQL to create tables and sample data:

```sql
-- Create database
CREATE DATABASE workload_management;
USE workload_management;

-- 1. Users Table (login + roles)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','staff') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Teachers Table (linked to users)
CREATE TABLE teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    specialization VARCHAR(100),
    max_hours_per_week INT DEFAULT 20,
    availability TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 3. Classes Table (subjects/courses)
CREATE TABLE classes (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    hours_per_week INT NOT NULL,
    preferred_time VARCHAR(50)
);

-- 4. Rooms Table (classrooms/labs)
CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(50) NOT NULL,
    capacity INT NOT NULL,
    type ENUM('classroom','lab','hall') DEFAULT 'classroom'
);

-- 5. Schedules Table (AI-generated or manual schedules)
CREATE TABLE schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    room_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'),
    time_slot VARCHAR(50),
    status ENUM('AI_ASSIGNED','MANUAL_ADJUSTED') DEFAULT 'AI_ASSIGNED',
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE
);

-- Sample Data with proper hashed passwords
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Doe', 'jdoe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher'),
('Jane Smith', 'jsmith@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- Teachers (link teacher to user_id=2)
INSERT INTO teachers (user_id, specialization, max_hours_per_week, availability) VALUES
(2, 'Mathematics', 18, 'Mon AM, Tue PM, Wed AM, Thu Full Day, Fri AM');

-- Classes
INSERT INTO classes (class_name, subject, hours_per_week, preferred_time) VALUES
('Grade 10 - Algebra', 'Mathematics', 4, 'Morning'),
('Grade 9 - Geometry', 'Mathematics', 3, 'Afternoon'),
('Grade 11 - Calculus', 'Mathematics', 4, 'Morning'),
('Grade 8 - Basic Math', 'Mathematics', 3, 'Morning');

-- Rooms
INSERT INTO rooms (room_name, capacity, type) VALUES
('Room A-101', 40, 'classroom'),
('Math Lab', 30, 'lab'),
('Hall 1', 100, 'hall'),
('Room B-201', 35, 'classroom');

-- Sample Schedules (initially AI-assigned)
INSERT INTO schedules (class_id, teacher_id, room_id, day_of_week, time_slot, status) VALUES
(1, 1, 1, 'Monday', '08:00-10:00', 'AI_ASSIGNED'),
(2, 1, 2, 'Tuesday', '13:00-15:00', 'AI_ASSIGNED');
```

### 2. Application Configuration
1. Navigate to your project directory (`c:\xampp\htdocs\cccc`)
2. The `.env` file should already be configured with:
   - Database: `workload_management`
   - Username: `root`
   - Password: (empty for XAMPP default)

### 3. Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/cccc`
3. You'll be redirected to the login page

## 👥 Demo Accounts

### Administrator Account
- **Email:** admin@example.com
- **Password:** password123
- **Features:** Full system access, manage teachers/classes/rooms, AI scheduling, reports

### Teacher Account  
- **Email:** jdoe@example.com
- **Password:** password123
- **Features:** View personal schedule, update availability, request changes

### Staff Account
- **Email:** jsmith@example.com
- **Password:** password123
- **Features:** Room management, attendance tracking, resource allocation

## 🔧 System Features

### 🔸 Authentication & Security
- ✅ Role-based access control (Admin/Teacher/Staff)
- ✅ Secure password hashing
- ✅ Session management
- ✅ Protected routes and middleware

### 🔸 Dashboard Features

#### Admin Dashboard
- ✅ System overview with statistics
- ✅ Teacher, class, and room management
- ✅ AI-powered schedule generation
- ✅ Comprehensive reporting and analytics
- ✅ Schedule conflict detection

#### Teacher Dashboard
- ✅ Personal schedule view
- ✅ Workload tracking
- ✅ Availability management
- ✅ Schedule change requests

#### Staff Dashboard
- ✅ Room utilization monitoring
- ✅ Attendance tracking
- ✅ Resource management
- ✅ Daily schedule overview

### 🔸 AI Scheduling Engine
- ✅ Constraint satisfaction algorithms
- ✅ Teacher workload optimization
- ✅ Room allocation efficiency
- ✅ Conflict resolution
- ✅ Preference consideration
- ✅ Automatic load balancing

### 🔸 Data Management
- ✅ CRUD operations for all entities
- ✅ Form validation and security
- ✅ Relationship management
- ✅ Data integrity constraints

## 🎨 User Interface Features
- ✅ Responsive Bootstrap 5 design
- ✅ Modern gradient UI with Font Awesome icons
- ✅ Interactive charts and analytics
- ✅ Role-specific navigation
- ✅ Real-time notifications
- ✅ Mobile-friendly interface

## 🔍 How to Use

### For Administrators:
1. **Login** with admin credentials
2. **Add Teachers** - Navigate to Teachers > Add Teacher
3. **Add Classes** - Navigate to Classes > Add Class  
4. **Add Rooms** - Navigate to Rooms > Add Room
5. **Generate AI Schedule** - Click "Generate AI Schedule" button
6. **View Reports** - Navigate to Reports for analytics

### For Teachers:
1. **Login** with teacher credentials
2. **View Schedule** - See your assigned classes
3. **Update Profile** - Modify specialization and max hours
4. **Set Availability** - Update your preferred time slots
5. **Request Changes** - Submit schedule modification requests

### For Staff:
1. **Login** with staff credentials
2. **Monitor Rooms** - Check room utilization and availability
3. **Track Attendance** - Manage class attendance
4. **View Reports** - Access staff-specific analytics

## 🧠 AI Scheduling Algorithm

The system uses advanced algorithms including:
- **Constraint Satisfaction Programming** - Ensures no conflicts
- **Greedy Optimization** - Balances teacher workloads
- **Preference Matching** - Considers time preferences
- **Load Balancing** - Distributes work evenly
- **Conflict Resolution** - Handles scheduling conflicts automatically

## 📊 Reporting & Analytics

### Available Reports:
- Teacher workload distribution
- Room utilization rates
- Schedule efficiency metrics
- Conflict analysis
- Daily/weekly usage patterns

## 🔧 Technical Details

### Built With:
- **Backend:** CodeIgniter 4 (PHP 8.1+)
- **Database:** MySQL 8.0
- **Frontend:** Bootstrap 5, Font Awesome, Chart.js
- **Architecture:** MVC Pattern with Libraries

### Key Components:
- **Models:** User, Teacher, Class, Room, Schedule
- **Controllers:** Auth, Admin, Teacher, Staff
- **Libraries:** AIScheduler (custom AI engine)
- **Views:** Role-based responsive templates

## 🚨 Troubleshooting

### Common Issues:

1. **Database Connection Error**
   - Verify MySQL is running in XAMPP
   - Check database credentials in `.env` file
   - Ensure `workload_management` database exists

2. **Login Issues**
   - Use exact email addresses provided
   - Password is: `password123` for all demo accounts
   - Clear browser cache if needed

3. **Permission Errors**
   - Ensure `writable` folder has proper permissions
   - Check Apache is running on port 80

4. **AI Scheduling Not Working**
   - Ensure you have at least one teacher, class, and room
   - Check for data validation errors
   - Verify foreign key relationships

## 🔄 Next Steps / Extensions

Potential future enhancements:
- Email notifications system
- Advanced calendar integration  
- Mobile app companion
- Advanced AI using machine learning
- Multi-campus support
- API development for integrations

## 📞 Support

If you encounter any issues:
1. Check the troubleshooting section above
2. Verify all prerequisites are met
3. Ensure sample data is properly loaded
4. Check browser console for JavaScript errors

---

**🎉 Congratulations!** You now have a fully functional AI-Driven Workload Management System for Educational Institutions. The system is ready to streamline your institution's scheduling processes with intelligent automation and comprehensive management features.