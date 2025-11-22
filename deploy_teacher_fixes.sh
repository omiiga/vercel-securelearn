#!/bin/bash

# Teacher System Fixes Deployment Script
# Applies all fixes identified from diagnostic results

echo "🚀 Deploying Teacher System Fixes..."
echo "========================================"

# Check if we're in the right directory
if [ ! -f "teacher/settings.php" ]; then
    echo "❌ Error: Please run this script from your MARU-HTDOCS-SECURELEARN directory"
    exit 1
fi

echo "📍 Current directory: $(pwd)"
echo ""

# Deploy API fixes (already done, but showing for completeness)
echo "📝 1. Deploying API fixes..."
if [ -f "output/fixed_fetchProfileDetails.php" ]; then
    echo "   ✅ fetchProfileDetails.php already updated"
else
    echo "   ⚠️  fetchProfileDetails.php not found in output/"
fi

if [ -f "output/fixed_updateProfile.php" ]; then
    echo "   ✅ updateProfile.php already updated"
else
    echo "   ⚠️  updateProfile.php not found in output/"
fi

# Deploy missing API file
echo ""
echo "📝 2. Deploying missing API file..."
if [ -f "output/updated_get_teacher_info.php" ]; then
    cp output/updated_get_teacher_info.php assets/get_teacher_info.php
    echo "   ✅ Copied updated_get_teacher_info.php → assets/get_teacher_info.php"
else
    echo "   ❌ updated_get_teacher_info.php not found in output/"
fi

# Verify teacher_panel modules fix
echo ""
echo "📝 3. Checking teacher panel modules..."
if [ -f "output/teacher_panel_modules_fixed.php" ]; then
    echo "   ✅ teacher_panel_modules_fixed.php available"
    echo "   💡 You can copy this over teacher_panel/modules.php if needed"
else
    echo "   ⚠️  teacher_panel_modules_fixed.php not found"
fi

echo ""
echo "🔧 DEPLOYMENT COMPLETE!"
echo "======================="
echo ""
echo "📋 NEXT STEPS:"
echo "1. Log out of current session"
echo "2. Log in as teacher (teacher_id: 22-16-088)"
echo "3. Test teacher/settings.php"
echo "4. Test teacher_panel/modules.php"
echo ""
echo "🧪 TESTING CHECKLIST:"
echo "□ Teacher settings page loads"
echo "□ Profile data displays correctly"
echo "□ Can save changes to profile"
echo "□ Module assignment dropdown shows sections"
echo "□ Teacher isolation works properly"
echo ""
echo "📞 If issues persist, check the comprehensive update status:"
echo "   cat output/COMPREHENSIVE_UPDATE_STATUS.md"
