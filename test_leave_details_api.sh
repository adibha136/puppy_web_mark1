#!/bin/bash

# Leave Details API Testing Script
# This script tests the GET /api/leaves/{id} endpoint

# Configuration
BASE_URL="${1:-http://localhost:8000}"
EMAIL="${2:-john@example.com}"
PASSWORD="${3:-password123}"
LEAVE_ID="${4:-1}"

echo "=========================================="
echo "Leave Details API Test Script"
echo "=========================================="
echo "Base URL: $BASE_URL"
echo "Testing Leave ID: $LEAVE_ID"
echo ""

# Step 1: Login and get token
echo "Step 1: Logging in to get access token..."
echo "-------------------------------------------"

LOGIN_RESPONSE=$(curl -s -X POST "$BASE_URL/api/auth/login" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{
    \"email\": \"$EMAIL\",
    \"password\": \"$PASSWORD\"
  }")

echo "Login Response:"
echo "$LOGIN_RESPONSE" | jq '.' 2>/dev/null || echo "$LOGIN_RESPONSE"
echo ""

# Extract token
TOKEN=$(echo "$LOGIN_RESPONSE" | jq -r '.data.access_token' 2>/dev/null)

if [ -z "$TOKEN" ] || [ "$TOKEN" = "null" ]; then
  echo "Error: Failed to get access token. Check your credentials."
  echo "Login details used:"
  echo "  Email: $EMAIL"
  echo "  Password: $PASSWORD"
  exit 1
fi

echo "✓ Access token obtained: ${TOKEN:0:20}..."
echo ""

# Step 2: Get leave details
echo "Step 2: Retrieving leave details for Leave ID: $LEAVE_ID"
echo "-------------------------------------------"

LEAVE_RESPONSE=$(curl -s -X GET "$BASE_URL/api/leaves/$LEAVE_ID" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json")

echo "Leave Details Response:"
echo "$LEAVE_RESPONSE" | jq '.' 2>/dev/null || echo "$LEAVE_RESPONSE"
echo ""

# Step 3: Extract and display key information
echo "Step 3: Extracted Information"
echo "-------------------------------------------"

STATUS=$(echo "$LEAVE_RESPONSE" | jq -r '.status' 2>/dev/null)
MESSAGE=$(echo "$LEAVE_RESPONSE" | jq -r '.message' 2>/dev/null)

if [ "$STATUS" = "success" ]; then
  echo "✓ Status: SUCCESS"
  echo "  Message: $MESSAGE"
  echo ""
  
  # Extract leave details
  LEAVE_DATA=$(echo "$LEAVE_RESPONSE" | jq '.data' 2>/dev/null)
  
  if [ ! -z "$LEAVE_DATA" ] && [ "$LEAVE_DATA" != "null" ]; then
    echo "Leave Information:"
    LEAVE_ID=$(echo "$LEAVE_DATA" | jq -r '.id' 2>/dev/null)
    USER_ID=$(echo "$LEAVE_DATA" | jq -r '.user_id' 2>/dev/null)
    USER_NAME=$(echo "$LEAVE_DATA" | jq -r '.user.name' 2>/dev/null)
    LEAVE_TYPE=$(echo "$LEAVE_DATA" | jq -r '.type.type_name' 2>/dev/null)
    DURATION=$(echo "$LEAVE_DATA" | jq -r '.duration' 2>/dev/null)
    LEAVE_DATE=$(echo "$LEAVE_DATA" | jq -r '.leave_date' 2>/dev/null)
    REASON=$(echo "$LEAVE_DATA" | jq -r '.reason' 2>/dev/null)
    LEAVE_STATUS=$(echo "$LEAVE_DATA" | jq -r '.status' 2>/dev/null)
    PAID=$(echo "$LEAVE_DATA" | jq -r '.paid' 2>/dev/null)
    COUNT=$(echo "$LEAVE_DATA" | jq -r '.count' 2>/dev/null)
    
    echo "  Leave ID: $LEAVE_ID"
    echo "  User: $USER_NAME (ID: $USER_ID)"
    echo "  Leave Type: $LEAVE_TYPE"
    echo "  Duration: $DURATION"
    echo "  Date: $LEAVE_DATE"
    echo "  Days: $COUNT"
    echo "  Paid: $PAID"
    echo "  Status: $LEAVE_STATUS"
    echo "  Reason: $REASON"
    echo ""
    
    # Check for approval details
    APPROVED_AT=$(echo "$LEAVE_DATA" | jq -r '.approved_at' 2>/dev/null)
    if [ ! -z "$APPROVED_AT" ] && [ "$APPROVED_AT" != "null" ]; then
      APPROVED_BY_NAME=$(echo "$LEAVE_DATA" | jq -r '.approvedBy.name' 2>/dev/null)
      APPROVE_REASON=$(echo "$LEAVE_DATA" | jq -r '.approve_reason' 2>/dev/null)
      echo "Approval Details:"
      echo "  Approved At: $APPROVED_AT"
      echo "  Approved By: $APPROVED_BY_NAME"
      echo "  Approval Reason: $APPROVE_REASON"
      echo ""
    fi
    
    # Check for rejection details
    REJECT_REASON=$(echo "$LEAVE_DATA" | jq -r '.reject_reason' 2>/dev/null)
    if [ ! -z "$REJECT_REASON" ] && [ "$REJECT_REASON" != "null" ]; then
      echo "Rejection Details:"
      echo "  Rejection Reason: $REJECT_REASON"
      echo ""
    fi
    
    # Check for files
    FILES=$(echo "$LEAVE_DATA" | jq '.files | length' 2>/dev/null)
    if [ "$FILES" -gt 0 ]; then
      echo "Attached Files ($FILES):"
      echo "$LEAVE_DATA" | jq -r '.files[] | "  - \(.file_name) (\(.file_size) bytes)"' 2>/dev/null
      echo ""
    else
      echo "Attached Files: None"
      echo ""
    fi
  fi
else
  echo "✗ Error: $MESSAGE"
  echo "Please check if:"
  echo "  - The leave ID exists: $LEAVE_ID"
  echo "  - You are authenticated with the correct token"
  echo "  - You have permission to view this leave"
  exit 1
fi

echo "=========================================="
echo "Test completed successfully!"
echo "=========================================="
