# Leave Details API Testing - File Index

## 📑 Quick Navigation Guide

### 🎯 **START HERE**
👉 Read: **LEAVE_API_TESTING_SUMMARY.md** (in project root)
- Overview of all files created
- Quick start options
- File directory structure
- Common errors & solutions

---

## 📚 Documentation Files (in `/docs` folder)

### 1️⃣ **LEAVE_DETAILS_API_README.md** (Best Overview)
- Complete overview of all testing materials
- Quick start guide  
- Testing checklist
- Integration examples (React, Vue.js)
- Troubleshooting guide
- Best practices
- Performance metrics

**Best for**: Understanding the big picture

---

### 2️⃣ **LEAVE_DETAILS_API_QUICK_REFERENCE.md** (Fastest Lookup)
- Quick start (3 steps)
- Copy-paste cURL commands
- Response format examples
- Testing in Python, JavaScript, Postman
- Common HTTP status codes
- Troubleshooting quick answers

**Best for**: Quick answers and copy-paste commands

---

### 3️⃣ **LEAVE_DETAILS_API_TEST.md** (Most Detailed)
- All 7 test scenarios with full examples
- Complete request/response samples
- cURL, Python, JavaScript examples
- Postman instructions
- Response structure definition
- PHPUnit code examples
- Related endpoints
- Performance considerations

**Best for**: Understanding all test scenarios in detail

---

### 4️⃣ **Leave_Details_API.postman_collection.json** (GUI Testing)
- Pre-configured Postman collection
- 6 test cases ready to import
- Headers and authentication configured
- Example responses included
- Environment variables set up

**Best for**: Testing with Postman GUI

---

### 5️⃣ **LEAVE_MANAGEMENT_API.md** (Full API Docs)
- Complete Leave Management API documentation
- All endpoints documented
- Authentication details
- Rate limiting information
- Related functionality

**Best for**: Understanding the full API

---

## 🔧 Test Scripts (in project root)

### 6️⃣ **test_leave_details_api.sh** (Bash/Linux/Mac)
- Automated testing script for Unix-like systems
- Auto token retrieval
- Formatted output with `jq`
- Configurable parameters
- Error handling

**Usage**:
```bash
bash test_leave_details_api.sh [base_url] [email] [password] [leave_id]
bash test_leave_details_api.sh http://localhost:8000 john@example.com password123 1
```

---

### 7️⃣ **test_leave_details_api.bat** (Windows Batch)
- Automated testing script for Windows
- Auto token retrieval
- PowerShell integration
- Configurable parameters
- Error handling

**Usage**:
```cmd
test_leave_details_api.bat [base_url] [email] [password] [leave_id]
test_leave_details_api.bat http://localhost:8000 john@example.com password123 1
```

---

## ✅ Test Suite (in `/tests/Feature`)

### 8️⃣ **ApiLeaveDetailsTest.php** (PHPUnit Tests)
- Laravel PHPUnit test suite
- Multiple test cases
- Mock data setup
- Assertion examples
- User authentication testing

**Usage**:
```bash
php artisan test tests/Feature/ApiLeaveDetailsTest.php --verbose
```

---

## 🗂️ Directory Structure

```
puppy_api/
├── LEAVE_API_TESTING_SUMMARY.md ......... START HERE! Overview
├── test_leave_details_api.sh ........... Bash test script
├── test_leave_details_api.bat .......... Windows test script
│
├── docs/
│   ├── INDEX.md ........................ This file
│   ├── LEAVE_MANAGEMENT_API.md ......... Full API docs
│   ├── LEAVE_DETAILS_API_README.md ..... Complete overview
│   ├── LEAVE_DETAILS_API_QUICK_REFERENCE.md . Quick guide
│   ├── LEAVE_DETAILS_API_TEST.md ....... Detailed testing
│   └── Leave_Details_API.postman_collection.json . Postman
│
├── tests/Feature/
│   └── ApiLeaveDetailsTest.php ......... PHPUnit tests
│
└── app/Http/Controllers/Api/
    └── LeaveController.php ............ API implementation
```

---

## 🚀 Choose Your Testing Method

### **Method 1: Using cURL (Simplest)**
- **Time**: 2 minutes
- **Tools**: Terminal + curl command
- **Files**: LEAVE_DETAILS_API_QUICK_REFERENCE.md
- **Best for**: Quick testing, scripts

### **Method 2: Using Postman (GUI)**
- **Time**: 5 minutes
- **Tools**: Postman app
- **Files**: Leave_Details_API.postman_collection.json
- **Best for**: Visual testing, UI users

### **Method 3: Using Shell Script (Automated)**
- **Time**: 30 seconds
- **Tools**: Terminal
- **Files**: test_leave_details_api.sh or .bat
- **Best for**: Automated testing, CI/CD

### **Method 4: Using Python (Integration)**
- **Time**: 10 minutes
- **Tools**: Python, requests library
- **Files**: LEAVE_DETAILS_API_QUICK_REFERENCE.md
- **Best for**: Integration, automation

### **Method 5: Using JavaScript (Web)**
- **Time**: 10 minutes
- **Tools**: Browser console, fetch API
- **Files**: LEAVE_DETAILS_API_QUICK_REFERENCE.md
- **Best for**: Frontend integration

### **Method 6: Using PHPUnit (CI/CD)**
- **Time**: 5 minutes
- **Tools**: PHP, Laravel, PHPUnit
- **Files**: tests/Feature/ApiLeaveDetailsTest.php
- **Best for**: Continuous integration, automated testing

---

## 📖 Recommended Reading Path

### For First-Time Users:
1. Read: **LEAVE_API_TESTING_SUMMARY.md** (5 min)
2. Choose testing method from **QUICK_REFERENCE.md** (5 min)
3. Follow your method's example (5-10 min)
4. Test the endpoint (2-5 min)
5. Read: **LEAVE_DETAILS_API_README.md** for details (10 min)

### For Experienced Developers:
1. Skim: **LEAVE_API_TESTING_SUMMARY.md** (2 min)
2. Import: **Leave_Details_API.postman_collection.json** (1 min)
3. Test: Use Postman or script (1-2 min)
4. Reference: **QUICK_REFERENCE.md** for specific needs

### For Integration Development:
1. Read: **LEAVE_DETAILS_API_README.md** (10 min)
2. Study: **LEAVE_DETAILS_API_TEST.md** (15 min)
3. Review: Integration examples in README (5 min)
4. Implement: Using your framework (varies)

### For QA/Testing:
1. Read: **LEAVE_DETAILS_API_README.md** (10 min)
2. Use: Test checklist from README (5 min)
3. Execute: All 7 test scenarios (15 min)
4. Document: Results and findings (10 min)

---

## 🎯 What to Test

**7 Complete Test Scenarios Included:**

1. ✅ Retrieve pending leave request
2. ✅ Retrieve approved leave with approval details
3. ✅ Retrieve rejected leave with rejection reason
4. ✅ Retrieve leave with multiple files
5. ✅ Non-existent leave (404 error)
6. ✅ No authentication token (401 error)
7. ✅ Invalid token (401 error)

**Additional Testing:**
- ✅ User authorization checks
- ✅ Admin permissions
- ✅ Response structure validation
- ✅ Field type validation
- ✅ Performance testing

---

## 📋 Quick Reference

### API Endpoint
```
GET /api/leaves/{id}
Authorization: Bearer {token}
Accept: application/json
```

### Success Response (200)
```json
{
  "status": "success",
  "message": "Leave retrieved successfully",
  "data": { /* leave details */ }
}
```

### Error Responses
- **401**: No/invalid authentication token
- **404**: Leave not found
- **429**: Rate limit exceeded (60 req/min)
- **500**: Server error

### Response Fields
- `id`: Leave ID
- `user_id`: Employee ID
- `leave_type_id`: Type of leave
- `duration`: "full day" or "half day"
- `leave_date`: Date (YYYY-MM-DD)
- `reason`: Reason for leave
- `status`: pending/approved/rejected
- `paid`: Is paid leave?
- `count`: Number of days
- `user`: Employee details
- `type`: Leave type details
- `files`: Attached documents
- `approvedBy`: Approver details (if approved)

---

## 🔍 File Descriptions

| File | Size | Type | Purpose |
|------|------|------|---------|
| LEAVE_API_TESTING_SUMMARY.md | - | Guide | Overview & navigation |
| INDEX.md | - | Guide | This file |
| LEAVE_DETAILS_API_README.md | 16 KB | Docs | Complete overview |
| LEAVE_DETAILS_API_QUICK_REFERENCE.md | 11 KB | Docs | Quick lookup |
| LEAVE_DETAILS_API_TEST.md | 15 KB | Docs | Detailed testing |
| Leave_Details_API.postman_collection.json | 13 KB | Tool | Postman import |
| test_leave_details_api.sh | 5 KB | Script | Bash testing |
| test_leave_details_api.bat | 6 KB | Script | Windows testing |
| ApiLeaveDetailsTest.php | 8 KB | Tests | PHPUnit suite |

---

## ⚡ Quick Commands

### Login and Get Token
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","password":"password123"}' \
  | jq '.data.access_token' -r
```

### Get Leave Details
```bash
curl -X GET http://localhost:8000/api/leaves/1 \
  -H "Authorization: Bearer TOKEN" \
  -s | jq '.'
```

### Using Test Script (Bash)
```bash
bash test_leave_details_api.sh http://localhost:8000 john@example.com password123 1
```

### Using Test Script (Windows)
```cmd
test_leave_details_api.bat http://localhost:8000 john@example.com password123 1
```

---

## 🆘 Troubleshooting

### Problem: 401 Unauthorized
**Solution**: Get a new token from login endpoint

### Problem: 404 Not Found
**Solution**: Verify leave ID exists using GET /api/leaves

### Problem: 429 Rate Limited
**Solution**: Wait 1 minute, then retry

### Problem: Script won't run
**Solution**: 
- Bash: Check permissions `chmod +x test_leave_details_api.sh`
- Batch: Run cmd as Administrator

---

## 📚 Related Documentation

- **Full API**: LEAVE_MANAGEMENT_API.md
- **Authentication**: docs/API_AUTHENTICATION.md
- **Implementation**: Look at LeaveController.php

---

## ✨ Key Features

✅ 7 Complete test scenarios  
✅ Multiple testing methods (cURL, Postman, Script, PHPUnit)  
✅ Detailed documentation with examples  
✅ Pre-configured Postman collection  
✅ Automated testing scripts  
✅ Integration examples (React, Vue, Angular, Python, JS)  
✅ Troubleshooting guides  
✅ Best practices documentation  
✅ Performance metrics  
✅ API validation rules  

---

## 📞 Getting Help

1. **Quick lookup**: LEAVE_DETAILS_API_QUICK_REFERENCE.md
2. **Detailed help**: LEAVE_DETAILS_API_TEST.md
3. **Overview**: LEAVE_DETAILS_API_README.md
4. **Navigation**: INDEX.md (this file)
5. **Summary**: LEAVE_API_TESTING_SUMMARY.md

---

## 🎉 You're Ready!

All files are prepared and ready to use. 

**Start with**: LEAVE_API_TESTING_SUMMARY.md in the project root

**Happy Testing!** 🚀

---

**Last Updated**: January 16, 2025  
**Status**: ✅ Complete  
**All Files**: Ready to Use
