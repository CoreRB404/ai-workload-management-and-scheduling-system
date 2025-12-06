# Smart Class Scheduling System
## Level 0 Data Flow Diagram (Context Diagram)

---

### Document Information
- **System Name:** Smart Class Scheduling System
- **Diagram Type:** Level 0 Data Flow Diagram
- **Version:** 1.0
- **Date:** October 17, 2025
- **Author:** System Development Team

---

## System Overview

The Smart Class Scheduling System is a **Machine Learning-powered** academic scheduling solution that uses **pure ML predictions** to create, manage, and optimize class schedules. The system leverages trained ML models for intelligent resource allocation, conflict detection, and comprehensive reporting for educational institutions.

**Note:** Traditional algorithms (genetic, greedy, constraint satisfaction) have been removed. The system now operates exclusively on ML predictions.

---

## DFD Components

### External Entities
1. **Administrator** - System administrator with full access to manage resources and schedules
2. **Teacher** - Faculty member who can view schedules and personal information

### Core Processes
1. **Process 1.0** - Manage Resources (Teachers/Classes/Rooms/Sections)
2. **Process 2.0** - AI Schedule Generation (Genetic Algorithm)
3. **Process 3.0** - Conflict Detection & Validation
4. **Process 4.0** - Workload Balancing & Optimization
5. **Process 5.0** - Manual Schedule Adjustment
6. **Process 6.0** - Generate Reports & Analytics
7. **Process 7.0** - Export to PDF/Excel
8. **Process 8.0** - View Personal Schedule & Information

### Data Stores
- **D1: Users** - User authentication and profile information
- **D2: Teachers** - Faculty information and availability
- **D3: Classes** - Course information and requirements
- **D4: Rooms** - Classroom information and capacity
- **D5: Sections** - Student groups and class assignments
- **D6: Schedules** - Generated and finalized schedules

---

## Visual Representation

```
╔═════════════════════════════════════════════════════════════════════════════╗
║         SMART CLASS SCHEDULING SYSTEM - LEVEL 0 DFD                         ║
╚═════════════════════════════════════════════════════════════════════════════╝


  ┌─────────────────┐                                      ┌──────────────────┐
  │                 │                                      │                  │
  │                 │─────(1) Login Credentials──────────>│                  │
  │                 │                                      │   ╔════════╗    │
  │                 │<────(2) Authentication Token────────│   ║Database║    │
  │                 │                                      │   ║ System ║    │
  │                 │─────(3) Teacher Data───────────────>│   ╚════════╝    │
  │                 │                                      │                  │
  │                 │<────(4) Teacher List────────────────│   ┌──────────┐   │
  │  Administrator  │                                      │   │  Users   │   │
  │                 │─────(5) Class Data─────────────────>│   │ Teachers │   │
  │                 │                                      │   │  Classes │   │
  │                 │<────(6) Class List──────────────────│   │  Rooms   │   │
  │                 │                                      │   │ Sections │   │
  │                 │─────(7) Room Data──────────────────>│   │ Schedules│   │
  │                 │                                      │   └──────────┘   │
  │                 │<────(8) Room List───────────────────│                  │
  │                 │                                      │                  │
  │                 │─────(9) Section Data───────────────>│                  │
  │                 │                                      │                  │
  │                 │<───(10) Section List────────────────│                  │
  │                 │                                      │                  │
  └────────┬────────┘                                      └─────────┬────────┘
           │                                                         │
           │                                                         │
           │            ┌─────────────────────────────┐             │
           │            │                             │             │
           │            │  ┌───────────────────────┐  │             │
           └───────────>│  │     PROCESS 1.0       │  │<────────────┘
                        │  │  Manage Resources     │  │
      (11) Schedule     │  │  ─────────────────    │  │  (12) Resource Data
         Request        │  │  • Teachers           │  │       • Teacher Availability
                        │  │  • Classes            │  │       • Class Requirements
                        │  │  • Rooms              │  │       • Room Availability
                        │  │  • Sections           │  │       • Section Information
                        │  │                       │  │
                        │  └───────────┬───────────┘  │
                        └──────────────┼──────────────┘
                                       │
                                       │ (13) Resource Data
                                       ▼
                        ┌──────────────────────────────┐
                        │                              │
                        │  ┌────────────────────────┐  │
                        │  │    PROCESS 2.0         │  │────(14)──> Generated
                        │  │  AI Schedule Generation│  │             Schedule
                        │  │  ───────────────────── │  │             Preview
                        │  │  • Genetic Algorithm   │  │
                        │  │  • Optimization Engine │  │
                        │  │  • Constraint Solver   │  │
                        │  └───────────┬────────────┘  │
                        └──────────────┼───────────────┘
                                       │
                                       │ (15) Generated Schedules
                                       ▼
                        ┌──────────────────────────────┐
                        │                              │
                        │  ┌────────────────────────┐  │
                        │  │    PROCESS 3.0         │  │────(16)──> Conflict
                        │  │  Conflict Detection &  │  │             Report
                        │  │    Validation          │  │
                        │  │  ───────────────────── │  │
                        │  │  • Teacher Conflicts   │  │
                        │  │  • Room Conflicts      │  │
                        │  │  • Time Conflicts      │  │
                        │  └───────────┬────────────┘  │
                        └──────────────┼───────────────┘
                                       │
                                       │ (17) Validated Schedules
                                       ▼
                        ┌──────────────────────────────┐
                        │                              │
                        │  ┌────────────────────────┐  │
      (18) Balance      │  │    PROCESS 4.0         │  │────(19)──> Workload
         Request   ────>│  │  Workload Balancing &  │  │             Analysis
                        │  │    Optimization        │  │             Report
                        │  │  ───────────────────── │  │
                        │  │  • Load Distribution   │  │
                        │  │  • Fairness Algorithm  │  │
                        │  └───────────┬────────────┘  │
                        └──────────────┼───────────────┘
                                       │
                                       │ (20) Optimized Schedules
                                       ▼
                        ┌──────────────────────────────┐
                        │                              │
                        │  ┌────────────────────────┐  │
      (21) Manual       │  │    PROCESS 5.0         │  │────(22)──> Update
      Adjustment   ────>│  │  Manual Schedule       │  │             Confirmation
                        │  │    Adjustment          │  │
                        │  │  ───────────────────── │  │
                        │  │  • Override AI         │  │
                        │  │  • Custom Changes      │  │
                        │  └───────────┬────────────┘  │
                        └──────────────┼───────────────┘
                                       │
                                       │ (23) Final Schedules
                                       ▼
                        ┌──────────────────────────────┐       ┌──────────────┐
                        │                              │       │              │
                        │  ┌────────────────────────┐  │       │  ╔════════╗  │
      (24) Report       │  │    PROCESS 6.0         │  │──(25)─>  ║Database║  │
         Request   ────>│  │  Generate Reports &    │  │ Schedule ║ System ║  │
                        │  │    Analytics           │  │<─(26)──  ╚════════╝  │
                        │  │  ───────────────────── │  │ Statistics            │
                        │  │  • Dashboard           │  │                       │
                        │  │  • Statistics          │  │                       │
                        │  │  • Performance Metrics │  │                       │
                        │  └───────────┬────────────┘  │                       │
                        └──────────────┼───────────────┘                       │
                                       │                                        │
                                       │ (27) Reports & Analytics               │
                                       ▼                                        │
                        ┌──────────────────────────────┐                       │
                        │                              │                       │
                        │  ┌────────────────────────┐  │                       │
      (28) Export       │  │    PROCESS 7.0         │  │────(29)──> PDF/Excel │
         Request   ────>│  │  Export to PDF/Excel   │  │             Files    │
                        │  │  ───────────────────── │  │                       │
                        │  │  • PDF Generation      │  │                       │
                        │  │  • Excel Export        │  │                       │
                        │  │  • Format Conversion   │  │                       │
                        │  └────────────────────────┘  │                       │
                        └──────────────────────────────┘                       │
                                       │                                        │
                                       │ (30) Personal Schedule Data            │
                                       ▼                                        │
  ┌─────────────────┐   ┌──────────────────────────────┐                      │
  │                 │   │                              │                       │
  │                 │   │  ┌────────────────────────┐  │                       │
  │                 │<──│  │    PROCESS 8.0         │  │                       │
  │    Teacher      │   │  │  View Personal         │  │                       │
  │                 │   │  │  Schedule & Info       │  │                       │
  │                 │───│  │  ───────────────────── │  │                       │
  │                 │   │  │  • My Schedule         │  │                       │
  │                 │   │  │  • Profile Management  │  │                       │
  │                 │   │  └───────────┬────────────┘  │                       │
  └────────┬────────┘   └──────────────┼───────────────┘                       │
           │                           │                                        │
           │                           │ (31) User Data Request                 │
           │                           ▼                                        │
           │            ┌──────────────────────────────┐                       │
           │            │                              │                       │
           └───────────>│       ╔════════════╗         │<──────────────────────┘
      (32) Login        │       ║  Database  ║         │
      Credentials       │       ║   System   ║         │
                        │       ╚════════════╝         │
                        │                              │
                        └──────────────────────────────┘
                                       │
                                       │ (33) Authentication & Data
                                       ▼
                              [Teacher Interface]
```

---

## Data Flow Description

### Administrator Data Flows

| Flow # | Source | Destination | Data Description |
|--------|--------|-------------|------------------|
| 1 | Administrator | Database System | Login credentials (username, password) |
| 2 | Database System | Administrator | Authentication token and session data |
| 3 | Administrator | Database System | Teacher information (name, email, department, availability) |
| 4 | Database System | Administrator | Complete list of teachers with details |
| 5 | Administrator | Database System | Class information (subject, code, units, description) |
| 6 | Database System | Administrator | Complete list of classes with requirements |
| 7 | Administrator | Database System | Room information (number, capacity, type, building) |
| 8 | Database System | Administrator | Complete list of available rooms |
| 9 | Administrator | Database System | Section information (section name, year level, students) |
| 10 | Database System | Administrator | Complete list of sections |
| 11 | Administrator | Process 1.0 | Request to generate schedule with parameters |
| 12 | Database System | Process 1.0 | Aggregated resource data for scheduling |
| 13 | Process 1.0 | Process 2.0 | Validated resource data for AI processing |
| 14 | Process 2.0 | Administrator | Preview of AI-generated schedule |
| 15 | Process 2.0 | Process 3.0 | Generated schedules for validation |
| 16 | Process 3.0 | Administrator | Conflict detection report with issues |
| 17 | Process 3.0 | Process 4.0 | Validated schedules for optimization |
| 18 | Administrator | Process 4.0 | Request to balance workload across teachers |
| 19 | Process 4.0 | Administrator | Workload analysis and distribution report |
| 20 | Process 4.0 | Process 5.0 | Optimized schedules for final review |
| 21 | Administrator | Process 5.0 | Manual adjustments and overrides |
| 22 | Process 5.0 | Administrator | Confirmation of schedule updates |
| 23 | Process 5.0 | Database System | Final approved schedules for storage |
| 24 | Administrator | Process 6.0 | Request for reports and analytics |
| 25 | Process 6.0 | Database System | Query for statistical data |
| 26 | Database System | Process 6.0 | Aggregated statistics and metrics |
| 27 | Process 6.0 | Administrator | Reports, dashboards, and analytics |
| 28 | Administrator | Process 7.0 | Request to export schedules |
| 29 | Process 7.0 | Administrator | Generated PDF/Excel files |

### Teacher Data Flows

| Flow # | Source | Destination | Data Description |
|--------|--------|-------------|------------------|
| 30 | Process 8.0 | Teacher | Personal schedule and information |
| 31 | Process 8.0 | Database System | Request for teacher-specific data |
| 32 | Teacher | Database System | Login credentials |
| 33 | Database System | Teacher | Authentication and personal data |

---

## Process Descriptions

### Process 1.0: Manage Resources
**Input:** CRUD requests from Administrator, Resource lists from Database  
**Process:** Validate and manage teachers, classes, rooms, and sections  
**Output:** Updated resource data, Confirmations to Administrator  
**Description:** Handles all create, read, update, and delete operations for system resources. Validates data integrity and ensures consistency across related entities.

### Process 2.0: AI Schedule Generation
**Input:** Resource data from Process 1.0  
**Process:** Apply genetic algorithm to generate optimized schedules  
**Output:** Generated schedules, Schedule preview  
**Description:** Uses genetic algorithm optimization to create schedules that satisfy all constraints including teacher availability, room capacity, time slots, and workload distribution.

### Process 3.0: Conflict Detection & Validation
**Input:** Generated schedules from Process 2.0  
**Process:** Analyze schedules for conflicts and constraint violations  
**Output:** Validated schedules, Conflict reports  
**Description:** Detects and reports conflicts such as teacher double-booking, room overlaps, and time slot violations. Provides detailed conflict analysis to administrators.

### Process 4.0: Workload Balancing & Optimization
**Input:** Validated schedules from Process 3.0, Balance requests  
**Process:** Analyze and redistribute teaching loads fairly  
**Output:** Optimized schedules, Workload reports  
**Description:** Ensures equitable distribution of teaching hours and classes among faculty members while maintaining schedule quality.

### Process 5.0: Manual Schedule Adjustment
**Input:** Optimized schedules, Manual adjustment requests  
**Process:** Apply administrator overrides and custom changes  
**Output:** Final schedules, Update confirmations  
**Description:** Allows administrators to manually modify AI-generated schedules, override constraints when necessary, and make custom adjustments.

### Process 6.0: Generate Reports & Analytics
**Input:** Report requests, Database statistics  
**Process:** Aggregate data and generate analytical reports  
**Output:** Reports, dashboards, analytics  
**Description:** Produces comprehensive reports including schedule statistics, teacher workload analysis, room utilization, and performance metrics.

### Process 7.0: Export to PDF/Excel
**Input:** Export requests, Schedule data  
**Process:** Format and convert data to PDF/Excel  
**Output:** Downloadable PDF/Excel files  
**Description:** Converts schedule and report data into printable PDF documents or editable Excel spreadsheets for distribution and archival.

### Process 8.0: View Personal Schedule & Information
**Input:** Teacher requests, User authentication  
**Process:** Retrieve and display teacher-specific information  
**Output:** Personal schedule, Profile information  
**Description:** Provides teachers with access to their personal schedules, assigned classes, and profile information. Allows profile updates.

---

## Data Store Descriptions

### D1: Users
**Content:** User accounts, authentication credentials, roles, permissions  
**Access:** Processes 1.0, 8.0  
**Purpose:** Manage system authentication and user access control

### D2: Teachers
**Content:** Faculty information, availability, departments, contact details  
**Access:** Processes 1.0, 2.0, 3.0, 4.0, 6.0, 8.0  
**Purpose:** Store comprehensive teacher data for scheduling and reporting

### D3: Classes
**Content:** Course information, subject codes, units, descriptions, requirements  
**Access:** Processes 1.0, 2.0, 6.0  
**Purpose:** Maintain class catalog and curriculum data

### D4: Rooms
**Content:** Room details, capacity, type, building, availability  
**Access:** Processes 1.0, 2.0, 3.0, 6.0  
**Purpose:** Manage classroom resources and availability

### D5: Sections
**Content:** Student groups, year levels, section assignments  
**Access:** Processes 1.0, 2.0, 6.0  
**Purpose:** Track student sections and class groupings

### D6: Schedules
**Content:** Generated schedules, time slots, room assignments, teacher assignments  
**Access:** Processes 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0  
**Purpose:** Store all schedule data including historical and current schedules

---

## System Constraints

1. **Time Constraints**
   - Standard class duration: 1.5 hours or 3 hours
   - Operating hours: 7:00 AM - 7:00 PM
   - No overlapping time slots for same teacher or room

2. **Resource Constraints**
   - Teacher availability must be respected
   - Room capacity must accommodate section size
   - Maximum teaching hours per teacher per week

3. **Business Rules**
   - One teacher cannot teach multiple sections simultaneously
   - One room cannot host multiple sections simultaneously
   - Each section must have all required classes assigned
   - Workload should be balanced across all teachers

---

## Security Considerations

1. **Authentication:** All users must authenticate before accessing the system
2. **Authorization:** Role-based access control (Administrator vs Teacher)
3. **Data Integrity:** Validation of all input data before database operations
4. **Audit Trail:** Logging of all schedule modifications and administrative actions

---

## Performance Requirements

1. Schedule generation should complete within 30 seconds for typical dataset
2. Conflict detection should be real-time during manual adjustments
3. Reports should generate within 5 seconds
4. System should support concurrent access by multiple users

---

## Future Enhancements

1. Student portal for viewing class schedules
2. Mobile application for teachers
3. Integration with learning management systems
4. Automated notification system for schedule changes
5. Predictive analytics for resource utilization

---

**Document End**
