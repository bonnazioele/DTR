# DTR System - Multi-User Login TODO

## Task: Add Multi-User Login using localStorage

### Steps to Complete:

- [x] 1. Update index.html - Add login/register forms, user switcher, logout button
- [x] 2. Update script.js - Add authentication functions and user-specific data storage
- [x] 3. Update style.css - Add styles for login forms and user controls

### Feature Details:

1. **User Authentication:**
   - Registration form (username/password)
   - Login form with username/password
   - Users stored in localStorage as `dtrUsers` array

2. **User Data Isolation:**
   - Each user has separate records: `dtrRecords_${username}`
   - Each user has separate target hours: `targetHours_${username}`
   - Current user stored in localStorage: `currentUser`

3. **User Management UI:**
   - Login form when not logged in
   - User switcher dropdown when logged in
   - Logout button
   - Show/hide main DTR content based on auth status

