# Boganto Blog - Premium Bookstore Blog Platform

A modern, production-ready blog platform built with Next.js (frontend) and PHP (backend), designed for Boganto bookstore.

## 🚀 Features

- **Modern Frontend**: Next.js 13 with React, Tailwind CSS
- **RESTful Backend**: PHP-based API with MySQL database
- **Admin Panel**: Secure admin interface for content management
- **SEO Optimized**: Automatic sitemap generation, meta tags
- **Responsive Design**: Mobile-first approach
- **Image Optimization**: Next.js image optimization with CDN support
- **Session Management**: Secure authentication with session handling

## 📋 Table of Contents

- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Environment Configuration](#environment-configuration)
- [Development](#development)
- [Production Deployment](#production-deployment)
- [Project Structure](#project-structure)
- [API Documentation](#api-documentation)
- [Security](#security)
- [Known Issues & Caveats](#known-issues--caveats)

## 🔧 Prerequisites

- **Node.js**: v18.x or v20.x (LTS versions recommended)
- **PHP**: v8.0 or higher
- **MySQL**: v5.7 or higher (or MariaDB 10.3+)
- **npm**: v9.x or higher
- **Git**: Latest version

## 📦 Installation

### 1. Clone the repository

```bash
git clone https://github.com/vikramjangid480/blog.git
cd blog
```

### 2. Install dependencies

```bash
# Install root dependencies (PM2, etc.)
npm install

# Install frontend dependencies
cd frontend
npm install
cd ..
```

### 3. Database Setup

```bash
# Import the database schema
mysql -u root -p < backend/database.sql

# Or using phpMyAdmin:
# 1. Create database 'boganto_blog'
# 2. Import backend/database.sql
```

### 4. Configure environment variables

```bash
# Copy environment templates
cp .env.example .env
cp frontend/.env.example frontend/.env

# Edit .env files with your configuration
nano .env
nano frontend/.env
```

## ⚙️ Environment Configuration

### Backend Configuration (.env)

```env
# Database
DB_HOST=localhost
DB_NAME=boganto_blog
DB_USER=root
DB_PASSWORD=your_secure_password

# Application
APP_ENV=development
APP_URL=http://localhost:8000
ALLOWED_ORIGINS=http://localhost:5173,http://localhost:3000
```

### Frontend Configuration (frontend/.env)

```env
NEXT_PUBLIC_API_BASE_URL=http://localhost:8000
NODE_ENV=development
```

## 🛠️ Development

### Using PM2 (Recommended)

```bash
# Start both frontend and backend
npm run dev

# View logs
npm run logs

# Restart services
npm run restart

# Stop services
npm run stop
```

### Manual Start

```bash
# Terminal 1: Start backend
cd backend
php -S localhost:8000 server.php

# Terminal 2: Start frontend
cd frontend
npm run dev
```

### Access Points

- **Frontend**: http://localhost:5173
- **Backend API**: http://localhost:8000
- **Admin Panel**: http://localhost:5173/admin

## 🚀 Production Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md) for comprehensive deployment guide including:
- NGINX configuration
- Docker deployment
- SSL/TLS setup
- Performance optimization
- Security hardening

### Quick Production Build

```bash
# Build frontend
cd frontend
npm run build

# Start production server
npm start
```

## 📁 Project Structure

```
blog/
├── backend/                 # PHP backend
│   ├── config.php          # Database & CORS configuration
│   ├── server.php          # Main router
│   ├── auth.php            # Authentication
│   ├── login.php           # Login handler
│   ├── getBlogs.php        # Blog retrieval
│   ├── addBlog.php         # Blog creation
│   ├── getBanner.php       # Banner management
│   ├── getCategories.php   # Category management
│   ├── adminBanners.php    # Admin banner operations
│   ├── adminRelatedBooks.php # Related books management
│   ├── database.sql        # Database schema
│   ├── deploy.sh           # Deployment script
│   └── NGINX_CONFIG.conf   # NGINX configuration template
│
├── frontend/               # Next.js frontend
│   ├── components/         # React components
│   │   ├── BlogCard.jsx
│   │   ├── CategoryFilter.jsx
│   │   ├── Footer.jsx
│   │   ├── Header.jsx
│   │   ├── HeroBanner.jsx
│   │   ├── ProtectedAdminRoute.jsx
│   │   └── Sidebar.jsx
│   │
│   ├── contexts/           # React contexts
│   │   └── AuthContext.jsx # Authentication context
│   │
│   ├── pages/              # Next.js pages
│   │   ├── _app.js         # App wrapper
│   │   ├── _document.js    # HTML document
│   │   ├── index.js        # Home page
│   │   ├── admin/          # Admin pages
│   │   ├── api/            # API routes
│   │   ├── blog/           # Blog pages
│   │   ├── category/       # Category pages
│   │   └── tag/            # Tag pages
│   │
│   ├── public/             # Static assets
│   ├── styles/             # CSS styles
│   ├── utils/              # Utility functions
│   │   ├── api.js          # API client
│   │   ├── auth.js         # Auth utilities
│   │   └── constants.js    # Constants
│   │
│   ├── next.config.js      # Next.js configuration
│   ├── tailwind.config.js  # Tailwind CSS config
│   └── package.json        # Dependencies
│
├── uploads/                # User-uploaded files
├── .github/                # GitHub Actions workflows
│   └── workflows/
│       └── ci.yml          # CI/CD pipeline
│
├── ecosystem.config.js     # PM2 configuration
├── ecosystem.backend.js    # Backend PM2 config
├── package.json            # Root dependencies
├── .env.example            # Environment template
├── .gitignore              # Git ignore rules
├── README.md               # This file
└── DEPLOYMENT.md           # Deployment guide
```

## 🔌 API Documentation

### Public Endpoints

```
GET  /api/blogs              - Get all blogs (with pagination)
GET  /api/blogs/:id          - Get blog by ID
GET  /api/blogs/slug/:slug   - Get blog by slug
GET  /api/categories         - Get all categories
GET  /api/banner             - Get banner data
```

### Admin Endpoints (Authentication Required)

```
POST /api/auth/login         - Admin login
GET  /api/auth/login         - Check auth status
DELETE /api/auth/login       - Logout
POST /api/admin/blogs        - Create new blog
PUT  /api/admin/blogs/:id    - Update blog
DELETE /api/admin/blogs/:id  - Delete blog
```

### API Response Format

```json
{
  "success": true,
  "data": { ... },
  "message": "Optional message"
}
```

## 🔒 Security

### Implemented Security Measures

1. **Input Sanitization**: All user inputs are sanitized
2. **CORS Configuration**: Strict origin validation
3. **File Upload Validation**: MIME type checking, size limits
4. **SQL Injection Prevention**: PDO prepared statements
5. **XSS Protection**: HTML special characters encoding
6. **CSRF Protection**: Session-based validation
7. **Secure Headers**: CSP, X-Frame-Options, etc.

### Security Best Practices

- Never commit `.env` files
- Use strong database passwords
- Regularly update dependencies
- Enable HTTPS in production
- Implement rate limiting
- Regular security audits

## 🧪 Testing

```bash
# Lint frontend code
cd frontend
npm run lint

# Security audit
npm audit

# PHP syntax check
cd backend
php -l *.php
```

## 🐛 Known Issues & Caveats

### Security Vulnerabilities

⚠️ **Next.js Security**: Version 13.4.19 has known security vulnerabilities. Upgrading to Next.js 14+ requires code changes (breaking changes).

**Recommendation**: Plan upgrade to Next.js 14 or 15 in next sprint.

⚠️ **PM2 DevDependency**: PM2 in frontend devDependencies has a low-severity vulnerability. This only affects development environment.

### Configuration Notes

1. **Base Path**: Frontend is configured to serve from `/blog` path
2. **Image Domains**: Update `next.config.js` for additional image domains
3. **PHP Session**: Requires `session.save_path` writable directory
4. **Upload Directory**: Ensure `uploads/` has proper write permissions (755)

### Browser Compatibility

- Modern browsers (last 2 versions)
- IE11 not supported
- Requires JavaScript enabled

## 📊 Performance Optimization

### Frontend

- Static page generation where possible
- Image optimization with Next.js Image component
- Code splitting and lazy loading
- Tailwind CSS purging in production

### Backend

- Database query optimization with indexes
- Response caching for public endpoints
- Image compression for uploads
- GZIP compression via NGINX

## 🤝 Contributing

1. Create a new branch: `git checkout -b feature/your-feature`
2. Make changes and test thoroughly
3. Commit: `git commit -m "feat: add your feature"`
4. Push: `git push origin feature/your-feature`
5. Create Pull Request

### Commit Convention

Follow conventional commits:
- `feat:` - New feature
- `fix:` - Bug fix
- `docs:` - Documentation changes
- `refactor:` - Code refactoring
- `chore:` - Maintenance tasks

## 📝 License

Proprietary - Boganto.com

## 👥 Support

For support, email: support@boganto.com

---

**Last Updated**: November 2024  
**Version**: 1.0.0  
**Maintainer**: Vikram Jangid
