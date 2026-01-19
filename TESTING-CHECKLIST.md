# WP Media Guard - Testing Checklist

This document provides a comprehensive checklist for testing WP Media Guard in a local WordPress environment.

## Prerequisites

Before testing, ensure you have:

- ✅ WordPress 6.0 or higher installed
- ✅ PHP 8.0 or higher
- ✅ A local WordPress development environment (e.g., Local, XAMPP, MAMP, Laragon)
- ✅ Administrator access to WordPress
- ✅ Imagick or GD extension enabled (optional, for watermark/blur features)

## Installation Testing

### 1. Plugin Installation

- [ ] Upload plugin to `/wp-content/plugins/wp-media-guard/`
- [ ] Verify all files are present (wp-media-guard.php, includes/, assets/)
- [ ] Navigate to Plugins page in WordPress admin
- [ ] Locate "WP Media Guard" in the plugins list
- [ ] Click "Activate"
- [ ] Verify no errors appear
- [ ] Check that a "Settings" link appears under the plugin name

### 2. Initial Configuration Check

- [ ] Navigate to **Settings → WP Media Guard**
- [ ] Verify all settings sections are visible:
  - Hotlink Protection
  - Watermark & Blur
  - Upload Logging & Review
- [ ] Check "System Information" section shows:
  - Plugin Version: 0.1.0
  - WordPress Version
  - PHP Version
  - Imagick/GD status
- [ ] Verify default settings are applied:
  - Hotlink Protection: Enabled
  - Allowed Domains: Contains your site domain
  - Allow Empty Referer: Checked
  - Watermark Mode: Off
  - Logging Enabled: Checked

## Feature Testing

### Hotlink Protection

#### Test 1: Same-Site Access (Should Allow)

- [ ] Upload an image to Media Library
- [ ] Create a post/page and insert the image
- [ ] View the post/page in browser
- [ ] Verify image displays correctly
- [ ] Right-click → "Open Image in New Tab"
- [ ] Verify image loads successfully

#### Test 2: External Hotlink (Should Block)

- [ ] Enable hotlink protection in settings
- [ ] Save settings
- [ ] Get direct URL to an uploaded image
- [ ] Create a test HTML file on a different domain/localhost:
  ```html
  <!DOCTYPE html>
  <html>
  <body>
    <img src="YOUR_IMAGE_URL_HERE" alt="Test">
  </body>
  </html>
  ```
- [ ] Open the test file in browser
- [ ] Verify image shows "Access denied: Hotlinking is not permitted" or doesn't load
- [ ] Check that visiting the image URL directly shows 403 error

#### Test 3: Allowlist Domain

- [ ] Add a test domain to the allowlist (e.g., `test.local`)
- [ ] Save settings
- [ ] Create test HTML file on that domain with your image
- [ ] Verify image loads successfully from the allowlisted domain

#### Test 4: Empty Referer

- [ ] Uncheck "Allow Empty Referer" in settings
- [ ] Save settings
- [ ] Use curl or Postman to request image without referer:
  ```bash
  curl -I YOUR_IMAGE_URL
  ```
- [ ] Verify it returns 403 status
- [ ] Re-check "Allow Empty Referer"
- [ ] Test again - should now return 200 OK

### Watermark Feature

#### Test 5: Create/Use Default Watermark

- [ ] Navigate to `wp-content/plugins/wp-media-guard/assets/`
- [ ] If PHP is available, run: `php create-watermark.php`
- [ ] Verify `default-watermark.png` is created
- [ ] Alternative: Convert SVG to PNG using ImageMagick or online tool

#### Test 6: Enable Watermark Mode

- [ ] Navigate to **Settings → WP Media Guard**
- [ ] Set Watermark Mode to "Watermark"
- [ ] Set Opacity to 50
- [ ] Set Position to "Bottom Right"
- [ ] Save settings
- [ ] Upload a new image to Media Library
- [ ] Wait for upload to complete
- [ ] View the image in Media Library
- [ ] Click on image to see details
- [ ] Check thumbnail sizes (150×150, medium, etc.)
- [ ] Verify watermark appears on thumbnails
- [ ] Verify original image has NO watermark

#### Test 7: Test Different Positions

- [ ] Change position to "Top Left" and save
- [ ] Upload new image
- [ ] Verify watermark is in top-left corner
- [ ] Repeat for other positions: Top Right, Bottom Left, Center

#### Test 8: Custom Watermark

- [ ] Create a custom watermark PNG (e.g., your logo)
- [ ] Upload it to WordPress Media Library
- [ ] Note the path (e.g., `2026/01/my-logo.png`)
- [ ] Enter path in "Custom Watermark Path" field
- [ ] Save settings
- [ ] Upload new image
- [ ] Verify custom watermark is applied

#### Test 9: Blur Mode

- [ ] Change Watermark Mode to "Blur"
- [ ] Set Blur Strength to 5
- [ ] Save settings
- [ ] Upload new image
- [ ] Verify thumbnail images are blurred
- [ ] Verify original image is NOT blurred
- [ ] Try different blur strengths (1-10)

#### Test 10: Different Image Formats

- [ ] Test watermark/blur with:
  - [ ] JPEG (.jpg)
  - [ ] PNG (.png)
  - [ ] GIF (.gif)
  - [ ] WebP (.webp) (if supported)
- [ ] Verify each format processes correctly

### Upload Logging & Review

#### Test 11: Upload Logging

- [ ] Ensure "Enable Upload Logging" is checked
- [ ] Set "Default Review Status" to "Pending"
- [ ] Upload a new image
- [ ] Navigate to **Media → Media Guard**
- [ ] Verify the uploaded image appears in the list
- [ ] Check that all columns show data:
  - Thumbnail
  - File Name
  - Type (image/jpeg, etc.)
  - User (your username)
  - Date (today's date)
  - Status (Pending)

#### Test 12: Review Actions

- [ ] In the Media Guard page, find a pending item
- [ ] Click "Approve" link
- [ ] Verify status changes to "Approved" (green badge)
- [ ] Find another pending item
- [ ] Click "Reject" link
- [ ] Verify status changes to "Rejected" (red badge)

#### Test 13: Status Filters

- [ ] Click "Pending" filter at top of page
- [ ] Verify only pending items show
- [ ] Click "Approved" filter
- [ ] Verify only approved items show
- [ ] Click "Rejected" filter
- [ ] Verify only rejected items show
- [ ] Click "All" filter
- [ ] Verify all items show

#### Test 14: Bulk Actions

- [ ] Check the "Select All" checkbox at top of table
- [ ] Verify all item checkboxes are checked
- [ ] Select "Approve" from Bulk Actions dropdown
- [ ] Click "Apply"
- [ ] Verify all selected items are now Approved
- [ ] Check a few items manually
- [ ] Select "Reject" from dropdown
- [ ] Click "Apply"
- [ ] Verify selected items are now Rejected

#### Test 15: Media Library Column

- [ ] Navigate to **Media → Library**
- [ ] Verify "Review Status" column is visible
- [ ] Check that status badges appear for uploaded images
- [ ] Click quick action links (Approve/Reject)
- [ ] Verify status updates without page reload

#### Test 16: Non-Image Files

- [ ] Upload a PDF file
- [ ] Navigate to **Media → Media Guard**
- [ ] Verify PDF shows as "Approved" automatically
- [ ] Upload a video file (MP4)
- [ ] Verify it's also auto-approved

### Settings Validation

#### Test 17: Settings Persistence

- [ ] Change all settings to non-default values
- [ ] Save settings
- [ ] Navigate away from settings page
- [ ] Return to **Settings → WP Media Guard**
- [ ] Verify all settings retained their values

#### Test 18: Settings Sanitization

- [ ] Try entering invalid values (negative numbers, etc.)
- [ ] Save settings
- [ ] Verify WordPress sanitizes/rejects invalid input
- [ ] Check that site remains functional

### Security Testing

#### Test 19: Unauthorized Access

- [ ] Log out of WordPress
- [ ] Try to access: `wp-admin/options-general.php?page=wp-media-guard`
- [ ] Verify redirect to login page
- [ ] Try to access: `wp-admin/upload.php?page=wp-media-guard-review`
- [ ] Verify redirect to login page

#### Test 20: User Capabilities

- [ ] Create a test user with "Contributor" role
- [ ] Log in as that user
- [ ] Verify they cannot access plugin settings
- [ ] Create a user with "Author" role (has upload_files)
- [ ] Log in as that user
- [ ] Verify they can access Media Guard review page
- [ ] Verify they can approve/reject items

### Performance Testing

#### Test 21: Large Uploads

- [ ] Upload a large image (5+ MB)
- [ ] Verify watermark/blur processes without timeout
- [ ] Check that WordPress generates all thumbnail sizes
- [ ] Verify all thumbnails have watermark/blur applied

#### Test 22: Multiple Uploads

- [ ] Upload 10+ images at once
- [ ] Verify all process correctly
- [ ] Check Media Guard review page lists all
- [ ] Verify no PHP memory errors

### Compatibility Testing

#### Test 23: Plugin Conflicts

- [ ] Test with common plugins installed:
  - [ ] WooCommerce
  - [ ] Contact Form 7
  - [ ] Yoast SEO
  - [ ] Elementor
- [ ] Verify no JavaScript conflicts
- [ ] Verify no PHP errors in debug log

#### Test 24: Theme Compatibility

- [ ] Test with default WordPress themes:
  - [ ] Twenty Twenty-Three
  - [ ] Twenty Twenty-Four
- [ ] Verify images display correctly
- [ ] Check admin pages render properly

#### Test 25: Multisite (Optional)

If you have a multisite setup:
- [ ] Network activate the plugin
- [ ] Test on individual sites
- [ ] Verify settings are per-site
- [ ] Check that hotlink protection works across network

## Deactivation & Cleanup

#### Test 26: Plugin Deactivation

- [ ] Deactivate the plugin
- [ ] Verify no errors
- [ ] Check that images still display (hotlink protection disabled)
- [ ] Navigate to Media Library
- [ ] Verify no PHP errors (columns might be missing)

#### Test 27: Plugin Reactivation

- [ ] Reactivate the plugin
- [ ] Verify settings are preserved
- [ ] Check that all features work again

#### Test 28: Plugin Deletion

- [ ] Deactivate plugin
- [ ] Delete plugin via WordPress admin
- [ ] Verify plugin files are removed
- [ ] Note: Settings remain in database (expected behavior)
- [ ] Check that no orphaned data causes issues

## Final Checks

- [ ] Check WordPress debug.log for any PHP warnings/notices
- [ ] Test with WordPress debug mode enabled: `WP_DEBUG = true`
- [ ] Verify no JavaScript console errors
- [ ] Test with different browsers (Chrome, Firefox, Safari, Edge)
- [ ] Test responsive design on mobile device/emulator
- [ ] Review all admin notices - no errors should appear

## Common Issues & Solutions

### Issue: Watermark not appearing
**Solution:** Check that Imagick or GD is installed. Upload a new image (doesn't affect existing).

### Issue: Hotlink protection not working
**Solution:** Verify uploads URL path is correct. Some CDN setups may bypass PHP.

### Issue: 404 on admin pages
**Solution:** Re-save permalinks (**Settings → Permalinks → Save Changes**).

### Issue: PHP errors about classes not found
**Solution:** Verify autoloader in wp-media-guard.php is working. Check file permissions.

### Issue: Settings not saving
**Solution:** Check write permissions on database. Verify no caching plugins interfering.

## Success Criteria

All tests should pass with:
- ✅ No PHP errors or warnings
- ✅ No JavaScript console errors
- ✅ All features working as documented
- ✅ Security checks passing
- ✅ Performance acceptable (no timeouts)
- ✅ Settings persisting correctly

---

**Note:** This is a comprehensive checklist. Not all tests may be applicable to your environment. Focus on the features you intend to use.

**Tip:** Test incrementally - verify basic functionality before testing advanced features.
