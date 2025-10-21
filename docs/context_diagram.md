# Smart Class Scheduling System - Context Diagram (Level 0)

## Overview
This Context Diagram shows the Smart Class Scheduling System as a single process, with external entities (Administrator and Teacher) interacting with it.

---

## Context Diagram Code

```
:title Smart Class Scheduling System - Context Diagram
direction right

// External Entities
Administrator [shape: rectangle, color: lightblue, icon: user-shield]
Teacher [shape: rectangle, color: lightgreen, icon: user-check]

// The System (Single Process)
Smart Class Scheduling System [shape: circle, color: orange, icon: cpu]

// Administrator Flows
Administrator > Smart Class Scheduling System: Login credentials
Administrator > Smart Class Scheduling System: Manage teachers, classes, rooms, sections
Administrator > Smart Class Scheduling System: Generate AI schedule request
Administrator > Smart Class Scheduling System: Balance workload request
Administrator > Smart Class Scheduling System: Manual schedule adjustments
Administrator > Smart Class Scheduling System: View/edit admin profile
Administrator > Smart Class Scheduling System: Change password
Administrator > Smart Class Scheduling System: Generate reports request
Administrator > Smart Class Scheduling System: Export PDF request

Smart Class Scheduling System > Administrator: Authentication token
Smart Class Scheduling System > Administrator: Resource confirmations
Smart Class Scheduling System > Administrator: Generated schedules
Smart Class Scheduling System > Administrator: Conflict reports
Smart Class Scheduling System > Administrator: Workload reports
Smart Class Scheduling System > Administrator: Profile update confirmation
Smart Class Scheduling System > Administrator: Reports and analytics
Smart Class Scheduling System > Administrator: PDF files

// Teacher Flows
Teacher > Smart Class Scheduling System: Login credentials
Teacher > Smart Class Scheduling System: View personal schedule request
Teacher > Smart Class Scheduling System: View/edit teacher profile
Teacher > Smart Class Scheduling System: Update availability
Teacher > Smart Class Scheduling System: Request schedule change
Teacher > Smart Class Scheduling System: Generate teacher reports request
Teacher > Smart Class Scheduling System: Export PDF request

Smart Class Scheduling System > Teacher: Authentication token
Smart Class Scheduling System > Teacher: Personal schedule
Smart Class Scheduling System > Teacher: Profile update confirmation
Smart Class Scheduling System > Teacher: Availability confirmation
Smart Class Scheduling System > Teacher: Teacher reports
Smart Class Scheduling System > Teacher: PDF files
```

---

## Context Diagram Description

### External Entities:
1. **Administrator** - System admin who manages all resources and generates schedules
2. **Teacher** - Faculty member who views schedules and manages personal profile

### System:
**Smart Class Scheduling System** - The complete AI-driven workload management system

### Data Flows:

#### Administrator → System:
- Login credentials
- Manage resources (teachers, classes, rooms, sections)
- AI schedule generation requests
- Workload balancing requests
- Manual schedule adjustments
- Profile management (view/edit profile, change password)
- Report generation requests
- PDF export requests

#### System → Administrator:
- Authentication tokens
- Resource operation confirmations
- Generated schedules with conflict detection
- Conflict and workload reports
- Profile update confirmations
- Analytics and reports
- PDF files (schedules, reports)

#### Teacher → System:
- Login credentials
- Personal schedule view requests
- Profile management (view/edit, update availability)
- Schedule change requests
- Report requests
- PDF export requests

#### System → Teacher:
- Authentication tokens
- Personal schedule information
- Profile update confirmations
- Availability confirmations
- Teacher-specific reports
- PDF files (personal schedule)

---

## Visual Layout

```
                    Login credentials
                    Manage resources
                    Generate schedules
                    Reports requests
    Administrator ──────────────────────> Smart Class
                                           Scheduling
                  <──────────────────────  System
                    Auth tokens              (Center)
                    Confirmations
                    Schedules & Reports
                    PDF files


                    Login credentials
                    View schedule
                    Update profile
    Teacher      ──────────────────────>  Smart Class
                                           Scheduling
                  <──────────────────────  System
                    Auth tokens
                    Personal schedule
                    Confirmations
                    PDF files
```

---

## Notes:
- This is a **high-level view** - internal databases and processes are hidden
- All 6 databases (Users, Teachers, Classes, Rooms, Sections, Schedules) are **inside** the system
- All 9 processes are **inside** the system
- Only **external entities** (Admin, Teacher) are shown outside
- Data flows are **simplified** to show main interactions

---

## Comparison to Level 1 DFD:
- **Context Diagram (Level 0):** System as single circle, external entities only
- **Level 1 DFD (Detailed):** System exploded into 9 processes + 6 databases + detailed flows

