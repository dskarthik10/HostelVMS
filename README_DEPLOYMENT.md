# Cloud Deployment Guide - Hostel Visitor Management System

## Quick Deploy to Heroku (Free)

### Step 1: Create Heroku Account
1. Go to https://signup.heroku.com/
2. Sign up for free account
3. Verify your email

### Step 2: Install Heroku CLI (Optional)
- Download from: https://devcenter.heroku.com/articles/heroku-cli
- Or use Git deployment method below

### Step 3: Prepare Your Code
1. Push this project to GitHub:
   ```bash
   git init
   git add .
   git commit -m "Initial commit"
   git branch -M main
   git remote add origin https://github.com/yourusername/hostel-vms.git
   git push -u origin main
   ```

### Step 4: Deploy to Heroku
1. Go to https://dashboard.heroku.com/new-app
2. Create new app (choose any name)
3. Connect GitHub repository
4. Select your repository
5. Enable automatic deploys
6. Click **Deploy Branch**

### Step 5: Add Database
1. In your Heroku app dashboard → **Resources**
2. Search for "ClearDB MySQL" in Add-ons
3. Select **ClearDB Ignite** (Free plan)
4. Provision the add-on

### Step 6: Configure Environment Variables
1. Go to **Settings** → **Config Vars**
2. Add these variables:

```
DB_HOST = your-cleardb-hostname
DB_USER = your-cleardb-username
DB_PASS = your-cleardb-password
DB_NAME = your-cleardb-database
BASE_URL = https://your-app-name.herokuapp.com
HOSTEL_NAME = Your Hostel Name
```

### Step 7: Import Database
1. Get ClearDB credentials from Heroku → Resources → ClearDB → Settings
2. Import database.sql using MySQL client or phpMyAdmin
3. Or run this script in your browser: `https://your-app.herokuapp.com/setup.php`

### Step 8: Configure Email (Optional)
Add these environment variables:
```
MAIL_HOST = smtp.gmail.com
MAIL_USERNAME = your_email@gmail.com
MAIL_PASSWORD = your_gmail_app_password
MAIL_PORT = 587
MAIL_FROM = your_email@gmail.com
```

## Alternative: DigitalOcean App Platform

1. Go to https://cloud.digitalocean.com/apps/new
2. Select "PHP" runtime
3. Connect GitHub repository
4. Add MySQL database component
5. Set environment variables
6. Deploy

## Alternative: Vercel (Serverless)

1. Install Vercel CLI: `npm i -g vercel`
2. Run: `vercel`
3. Add external MySQL database
4. Configure environment variables

## Testing Your Deployment

Once deployed, visit:
- Main site: `https://your-app-name.herokuapp.com/`
- Admin panel: `https://your-app-name.herokuapp.com/admin/`
- Default admin: username=`admin`, password=`admin123`

## Troubleshooting

| Issue | Solution |
|-------|----------|
| 500 Error | Check Heroku logs: `heroku logs --tail` |
| Database Error | Verify DB credentials in Config Vars |
| White Screen | Enable error display temporarily |
| Email Not Working | Check Gmail App Password setup |

## Security Notes

- Change default admin password immediately
- Use HTTPS (automatic on Heroku)
- Keep dependencies updated
- Monitor logs regularly
