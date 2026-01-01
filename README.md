# JBM Website - Jammu Province Bachao Manch

A professional website for Jammu Province Bachao Manch with admin panel for content management.

## Features

- **Responsive Design**: Works on all devices
- **Admin Panel**: Secure login and content management
- **Media Gallery**: Upload and display photos
- **Video Gallery**: Upload videos or embed YouTube links
- **Professional UI**: Government organization aesthetic

## File Structure

```
/
├── index.html              # Homepage
├── about.html              # About page
├── departments.html        # Departments page
├── media-gallery.html      # Photo gallery
├── video-gallery.html      # Video gallery
├── constitution.html       # Constitution page
├── membership.html         # Membership form
├── admin/
│   ├── index.html          # Admin login
│   └── dashboard.html      # Admin dashboard
├── api/
│   ├── upload-media.php    # Media upload API
│   ├── upload-video.php    # Video upload API
│   ├── get-media.php       # Get media API
│   └── get-videos.php      # Get videos API
├── uploads/
│   ├── media/              # Uploaded photos
│   └── videos/             # Uploaded videos
├── data/
│   ├── media_gallery.json  # Media metadata
│   └── video_gallery.json  # Video metadata
└── .htaccess               # Server configuration
```

## Deployment Instructions

### Requirements
- Web server with PHP 7.4+ support
- Apache with mod_rewrite enabled
- Write permissions for uploads/ and data/ directories

### Steps

1. **Upload Files**: Upload all files to your web server's public directory

2. **Set Permissions**: Ensure the following directories have write permissions (755 or 777):
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/media/
   chmod 755 uploads/videos/
   chmod 755 data/
   ```

3. **Configure Server**: Ensure your server supports:
   - PHP file uploads
   - JSON file operations
   - .htaccess files (Apache)

4. **Test Upload**: Try uploading a test image through the admin panel

### Admin Access

- **URL**: `yoursite.com/admin/`
- **Username**: `trts`
- **Password**: `trts@123`

### File Upload Limits

- **Photos**: JPG, PNG, GIF up to 10MB
- **Videos**: MP4, AVI, MOV, WMV, WebM up to 100MB
- **YouTube**: Supports YouTube URL embedding

### Security Features

- Protected admin panel with session management
- File type validation
- Directory protection via .htaccess
- Input sanitization and validation

### Hosting Recommendations

**Shared Hosting:**
- Hostinger, Bluehost, SiteGround
- Ensure PHP 7.4+ and file upload support

**Cloud Hosting:**
- Google Cloud Platform
- AWS EC2 with Apache/PHP
- DigitalOcean Droplets

**Free Options (for testing):**
- 000webhost
- InfinityFree
- AwardSpace

### Google Cloud Deployment

1. **Create VM Instance**:
   - Go to Google Cloud Console
   - Create Compute Engine instance
   - Choose Ubuntu 20.04 LTS
   - Allow HTTP/HTTPS traffic

2. **Install LAMP Stack**:
   ```bash
   sudo apt update
   sudo apt install apache2 php libapache2-mod-php php-mysql
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

3. **Upload Files**:
   ```bash
   # Upload via SCP or use Cloud Shell
   scp -r * username@your-vm-ip:/var/www/html/
   ```

4. **Set Permissions**:
   ```bash
   sudo chown -R www-data:www-data /var/www/html/
   sudo chmod -R 755 /var/www/html/uploads/
   sudo chmod -R 755 /var/www/html/data/
   ```

5. **Configure Domain**: Point your domain to the VM's external IP

### Troubleshooting

**Upload Issues:**
- Check PHP upload_max_filesize in php.ini
- Verify directory permissions
- Check server error logs

**Gallery Not Loading:**
- Ensure API files are accessible
- Check file paths in API responses
- Verify JSON file permissions

**Admin Login Issues:**
- Clear browser cache and cookies
- Check JavaScript console for errors
- Verify session storage support

### Customization

**Changing Admin Credentials:**
Edit `admin/index.html` line with login validation:
```javascript
if (username === 'your-username' && password === 'your-password') {
```

**Styling:**
- Modify CSS variables in each HTML file
- Colors, fonts, and spacing can be customized
- Maintain consistent branding across pages

### Support

For technical support or customization requests, contact the development team.

---

© 2025 Jammu Province Bachao Manch. All Rights Reserved.