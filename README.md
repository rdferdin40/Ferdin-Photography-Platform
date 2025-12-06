# Photography Proof Selection & Delivery Platform

A streamlined, mobile-first photography client gallery system focused on proof selection and final delivery. Built with Laravel 11, Tailwind CSS, and Alpine.js.

## Features

### For Photographers (Admin)
- **Session Management**: Create and manage photo sessions for clients
- **Bulk Photo Upload**: Drag-and-drop upload with automatic processing
- **Automatic Watermarking**: Configurable watermark text and opacity
- **Image Optimization**: Auto-resize and convert to WEBP format
- **Email Notifications**: Automatic client notifications via customizable templates
- **Activity Tracking**: Complete history of all session activities
- **Branding Customization**: Logo, colors, fonts, and messages

### For Clients
- **Code-Based Access**: Simple 8-character access codes (no account required)
- **Mobile-First Gallery**: Optimized for phone/tablet viewing
- **Proof Selection**: Easy tap-to-select interface with visual feedback
- **Full-Screen Lightbox**: Swipe navigation, keyboard shortcuts
- **Final Downloads**: Individual or bulk download with full-res/web options
- **PWA Support**: Install as app on mobile devices

## Tech Stack

- **Backend**: Laravel 11 (PHP 8.3+)
- **Frontend**: Blade + Alpine.js + Tailwind CSS
- **Database**: MySQL
- **Queue**: Database driver (no Redis required)
- **Image Processing**: Intervention Image 2.x
- **Storage**: Local (Cloudflare R2 ready)
- **Email**: Laravel Mail (Resend/Mailgun compatible)

## Quick Start

### Requirements
- PHP 8.3+
- Composer
- Node.js 18+
- MySQL 8.0+
- GD or Imagick PHP extension

### Installation

```bash
# Clone the repository
git clone <repo-url> photography-gallery
cd photography-gallery

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env
# DB_CONNECTION=mysql
# DB_DATABASE=photography_gallery
# DB_USERNAME=your_user
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Seed demo data (optional)
php artisan db:seed

# Create storage link
php artisan storage:link

# Build assets
npm run build

# Start the development server
php artisan serve
```

### Demo Credentials
After seeding:
- **Email**: admin@example.com
- **Password**: password

### Demo Access Codes
- **DEMO1234**: Session awaiting selection
- **DEMO5678**: Session ready for finals
- **DEMO9ABC**: Completed session

## Configuration

### Environment Variables

```env
# Application
APP_NAME="Photography Gallery"
APP_URL=https://gallery.yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=photography_gallery
DB_USERNAME=root
DB_PASSWORD=

# Queue (database driver works fine for low volume)
QUEUE_CONNECTION=database

# Photos Storage
PHOTOS_DISK_DRIVER=local

# Cloudflare R2 (optional, for cloud storage)
# R2_ACCESS_KEY_ID=
# R2_SECRET_ACCESS_KEY=
# R2_BUCKET=your-bucket
# R2_ENDPOINT=https://account.r2.cloudflarestorage.com

# Email
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=your_api_key
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="photos@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### Queue Worker

For processing uploaded photos:

```bash
# Development
php artisan queue:work

# Production (with Supervisor)
# See docs/DEPLOYMENT.md for Supervisor configuration
```

## Usage

### Photographer Workflow

1. **Create Session**: Enter client details, set expiration
2. **Upload Proofs**: Drag-and-drop photos, auto-watermarking applied
3. **Wait for Client**: Client receives email with access code
4. **Review Selections**: See which photos client selected
5. **Upload Finals**: Upload edited versions (no watermark)
6. **Client Downloads**: Client receives notification and downloads

### Client Workflow

1. **Receive Email**: Get access code and gallery link
2. **Enter Code**: Access gallery without creating account
3. **Browse Proofs**: View watermarked proof photos
4. **Select Favorites**: Tap heart icon to select
5. **Submit Selections**: Confirm choices
6. **Download Finals**: When ready, download full-res photos

## Project Structure

```
app/
├── Http/Controllers/
│   ├── Admin/           # Admin panel controllers
│   └── GalleryController.php  # Client gallery
├── Jobs/
│   ├── ProcessPhotoUpload.php
│   └── SendSessionEmail.php
├── Models/
│   ├── PhotoSession.php
│   ├── Photo.php
│   ├── Setting.php
│   └── ...
└── Notifications/

resources/views/
├── admin/               # Admin panel views
├── gallery/             # Client gallery views
└── layouts/             # Layout templates

storage/app/photos/
└── {session_id}/
    ├── proofs/
    │   ├── full/        # Original uploads
    │   ├── web/         # Optimized WEBP
    │   └── watermarked/ # Watermarked versions
    └── finals/
        ├── full/        # Original finals
        └── web/         # Optimized finals
```

## Deployment

### Production Server Requirements
- Ubuntu 22.04 LTS
- Nginx
- PHP 8.3+ with FPM
- MySQL 8.0+
- Supervisor (for queue workers)
- Cloudflare Tunnel (optional)

### Nginx Configuration

```nginx
server {
    listen 80;
    server_name gallery.yourdomain.com;
    root /var/www/photography-gallery/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Supervisor Configuration

```ini
[program:photography-gallery-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/photography-gallery/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/photography-gallery/storage/logs/worker.log
stopwaitsecs=3600
```

### Cron Job

```bash
* * * * * cd /var/www/photography-gallery && php artisan schedule:run >> /dev/null 2>&1
```

## Security

- **Access Codes**: Cryptographically random, exclude ambiguous characters (0,O,1,l,I)
- **Rate Limiting**: 5 attempts per minute per IP for code validation
- **File Security**: Photos served through Laravel, not direct access
- **Session Cookies**: Secure, httpOnly, 30-day expiration
- **CSRF Protection**: All forms protected
- **Input Validation**: Server-side validation on all inputs

## Storage Migration (Local → R2)

When ready to migrate to Cloudflare R2:

1. Configure R2 credentials in `.env`:
```env
PHOTOS_DISK_DRIVER=s3
R2_ACCESS_KEY_ID=your_key
R2_SECRET_ACCESS_KEY=your_secret
R2_BUCKET=your-bucket
R2_ENDPOINT=https://your-account-id.r2.cloudflarestorage.com
```

2. Update `config/filesystems.php` to point photos disk to r2

3. Create migration command to copy existing files

## Customization

### Branding
- Navigate to Admin → Settings → Branding
- Upload logo (auto-resized to 200px height)
- Set primary/secondary colors
- Choose font family
- Add welcome/thank you messages

### Email Templates
- Navigate to Admin → Settings → Email Templates
- Edit subject and body for each notification type
- Use variables like `{{client_name}}`, `{{gallery_url}}`
- Send test emails to verify

### Session Defaults
- Default expiration days
- Default package type
- Watermark text and opacity
- Image quality settings

## License

Proprietary - All rights reserved.
