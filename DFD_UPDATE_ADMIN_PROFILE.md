# DFD Update for Admin Profile Feature

## 📊 What to Add/Modify in Your DFD

After adding the **Admin Profile** feature, you need to update your Level 0 DFD to reflect that **both Admin and Teacher** can now manage their own profiles.

---

## 🔄 Option 1: Modify Process 8 (Recommended)

### Current Process 8:
```
╔════════════════╗
║   PROCESS 8    ║
║  View Personal ║
║   Schedule &   ║
║   Information  ║
║  (Teacher)     ║
╚════════════════╝
```

### Updated Process 8:
```
╔════════════════╗
║   PROCESS 8    ║
║  View Personal ║
║   Schedule &   ║
║ Manage Profile ║
║ (Admin/Teacher)║
╚════════════════╝
```

**Renamed to:** "View Personal Schedule & Manage Profile"

---

## 📝 Updated Data Flows to Add

Add these **new data flows** to your DFD:

### New Flows for Admin Profile:

| Flow # | From | To | Data Description |
|--------|------|-------|------------------|
| **41** | Administrator | Process 8 | View/Edit profile request (name, email) |
| **42** | Administrator | Process 8 | Change password request (current pwd, new pwd) |
| **43** | Process 8 | Administrator | Updated profile confirmation |
| **44** | Process 8 | D1: Users | Update admin user data (name, email, password hash) |
| **45** | D1: Users | Process 8 | Read admin user profile data |

### Updated Flow 38-40 (Now for both Admin and Teacher):

| Flow # | From | To | Data Description |
|--------|------|-------|------------------|
| **38** | D6, D2, D1 | Process 8 | User profile and schedule data *(now includes Admin)* |
| **39** | Process 8 | D2, D1 | Updated profile and availability *(now includes Admin)* |
| **40** | Process 8 | Admin/Teacher | Personal schedule and profile info *(now includes Admin)* |

---

## 🎯 Updated Process 8 Description

### Process 8: View Personal Schedule & Manage Profile (Admin/Teacher)

**Purpose:** Allows both Admin and Teacher users to view their personal schedules, manage their profiles, and update their account information.

**Input:** 
- View schedule request (Admin/Teacher)
- Update availability (Teacher only)
- Request schedule change (Teacher only)
- **NEW:** View/Edit profile request (Admin/Teacher)
- **NEW:** Change password request (Admin/Teacher)

**Process:** 
- Retrieve user-specific schedules from Schedules database
- Display personal schedule information
- Validate and update user profile data
- Hash and update passwords securely
- Update teacher availability (Teachers only)
- Process schedule change requests (Teachers only)
- **NEW:** Update admin profile information (Admin)
- **NEW:** Verify current password and update with new hashed password (Admin)

**Output:** 
- Personal schedule display
- Profile update confirmations
- Updated user information
- Schedule change status

**Database Interactions:**
- **Read from:** D1: Users, D2: Teachers, D6: Schedules
- **Write to:** D1: Users, D2: Teachers

---

## 🔧 Alternative: Create Separate Process (Not Recommended)

If you want to keep them completely separate:

### Process 8: View Personal Schedule & Information (Teacher)
*Keep existing process as-is*

### NEW Process 9: Manage User Profile (Admin/Teacher)
```
╔════════════════╗
║   PROCESS 9    ║
║  Manage User   ║
║    Profile     ║
║ (Admin/Teacher)║
╚════════════════╝
```

**But this is NOT recommended because:**
- Creates redundancy (both processes do similar things)
- Makes DFD more complex unnecessarily
- Profile management is closely related to viewing personal info

---

## ✅ RECOMMENDED CHANGES (Summary)

### 1. Rename Process 8:
**From:** "View Personal Schedule & Information (Teacher)"  
**To:** "View Personal Schedule & Manage Profile (Admin/Teacher)"

### 2. Add Data Flows:
- **Flow 41:** Admin → Process 8 (View/Edit profile)
- **Flow 42:** Admin → Process 8 (Change password)
- **Flow 43:** Process 8 → Admin (Profile update confirmation)
- **Flow 44:** Process 8 → D1:Users (Update admin profile)
- **Flow 45:** D1:Users → Process 8 (Read admin profile)

### 3. Update Existing Flows:
- **Flow 35-40:** Change description to include "Admin/Teacher" instead of just "Teacher"

### 4. Update Process 8 Description:
Add these capabilities:
- View/edit personal profile (name, email)
- Change password with verification
- Admin-specific profile management

---

## 📋 Updated Data Flow Table (Flows 35-45)

| Flow # | From | To | Data Description |
|--------|------|-------|------------------|
| **PERSONAL PROFILE MANAGEMENT FLOWS (Updated)** |
| 35 | Admin/Teacher | Process 8 | View personal schedule request |
| 36 | Teacher | Process 8 | Update availability information |
| 37 | Teacher | Process 8 | Request schedule change |
| 38 | D6, D2, D1 | Process 8 | User schedule and profile data |
| 39 | Process 8 | D2, D1 | Updated profile and availability |
| 40 | Process 8 | Admin/Teacher | Personal schedule and profile info |
| **NEW ADMIN PROFILE FLOWS** |
| 41 | Administrator | Process 8 | View/Edit profile request (name, email) |
| 42 | Administrator | Process 8 | Change password request (current, new) |
| 43 | Process 8 | Administrator | Profile update confirmation |
| 44 | Process 8 | D1: Users | Update admin user data |
| 45 | D1: Users | Process 8 | Read admin profile data |

---

## 🎨 Visual Update for Your DFD Diagram

In your visual DFD (the image you showed me earlier):

### Update the Process 8 Box:
**Change the label from:**
```
View Personal
Schedule
(Teacher)
```

**To:**
```
View Personal
Schedule &
Manage Profile
(Admin/Teacher)
```

### Add New Arrows:
1. **Admin → Process 8** (Flow 41-42): Profile & password requests
2. **Process 8 → Admin** (Flow 43): Profile confirmations
3. **Process 8 ↔ D1:Users** (Flow 44-45): Read/write admin profile

---

## 📊 Summary of Changes

| What Changed | Old | New |
|-------------|-----|-----|
| **Process Name** | View Personal Schedule & Information (Teacher) | View Personal Schedule & Manage Profile (Admin/Teacher) |
| **Users** | Teacher only | Admin + Teacher |
| **New Flows** | 40 flows (1-40) | 45 flows (1-45) |
| **Database Access** | D1, D2, D6 (read-only for admin) | D1, D2, D6 (read/write for admin) |
| **Admin Functions** | None | View/edit profile, change password |

---

## ✨ Why This Makes Sense

1. **Consistency:** Both Admin and Teacher manage their own profiles through the same logical process
2. **Simplicity:** Keeps DFD clean without adding unnecessary processes
3. **Accuracy:** Reflects actual system implementation (AdminController::profile() + TeacherController::profile())
4. **Scalability:** Easy to add Staff profile later if needed

---

## 🎯 Final Note

**You DON'T need to create a new process.** Just:
1. ✅ Rename Process 8 to include Admin
2. ✅ Add 5 new data flows (41-45)
3. ✅ Update flows 35-40 descriptions to say "Admin/Teacher"
4. ✅ Update the visual diagram to show Admin connecting to Process 8

**That's it!** Simple and accurate. 🚀
