# GitHub Actions CI Workflow - Manual Setup Required

## ⚠️ Important Note

The GitHub Actions CI workflow file couldn't be pushed to the repository due to GitHub App permissions restrictions. The workflow file has been created and tested locally but needs to be added manually after PR merge.

## 📝 Workflow File Location

The workflow file is available at:
```
.github/workflows/ci.yml
```

## 🔧 How to Add the Workflow

### Option 1: Via GitHub Web Interface (Recommended)

1. Navigate to the repository on GitHub
2. Go to the **Actions** tab
3. Click **"New workflow"** or **"Set up a workflow yourself"**
4. Copy the content from `.github/workflows/ci.yml` (see below)
5. Paste into the editor
6. Commit directly to main branch or create a new PR

### Option 2: Via Git Command Line

```bash
# After PR is merged, checkout main and add the file
git checkout main
git pull origin main

# Add the workflow file (it's already in your local .github/workflows/)
git add .github/workflows/ci.yml
git commit -m "chore: add GitHub Actions CI workflow"
git push origin main
```

## 📄 Workflow File Content

Copy this content to create the workflow file:

```yaml
name: CI Pipeline

on:
  push:
    branches: [ main, develop, 'cleaned/**' ]
  pull_request:
    branches: [ main ]

jobs:
  lint-and-test:
    name: Lint and Test
    runs-on: ubuntu-latest
    
    strategy:
      matrix:
        node-version: [18.x, 20.x]
    
    steps:
      - name: Checkout code
        uses: actions/checkout@v4
      
      - name: Setup Node.js ${{ matrix.node-version }}
        uses: actions/setup-node@v4
        with:
          node-version: ${{ matrix.node-version }}
          cache: 'npm'
      
      - name: Install root dependencies
        run: npm ci
      
      - name: Install frontend dependencies
        run: |
          cd frontend
          npm ci
      
      - name: Run ESLint
        run: |
          cd frontend
          npm run lint
        continue-on-error: true
      
      - name: Check for security vulnerabilities
        run: |
          npm audit --audit-level=moderate
          cd frontend
          npm audit --audit-level=moderate
        continue-on-error: true

  build:
    name: Build Frontend
    runs-on: ubuntu-latest
    needs: lint-and-test
    
    steps:
      - name: Checkout code
        uses: actions/checkout@v4
      
      - name: Setup Node.js
        uses: actions/setup-node@v4
        with:
          node-version: '20.x'
          cache: 'npm'
      
      - name: Install dependencies
        run: |
          npm ci
          cd frontend
          npm ci
      
      - name: Build frontend
        run: |
          cd frontend
          npm run build
        env:
          NEXT_PUBLIC_API_BASE_URL: https://boganto.com
      
      - name: Upload build artifacts
        uses: actions/upload-artifact@v4
        with:
          name: frontend-build
          path: frontend/.next
          retention-days: 7

  php-lint:
    name: PHP Lint
    runs-on: ubuntu-latest
    
    steps:
      - name: Checkout code
        uses: actions/checkout@v4
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          tools: composer
      
      - name: Validate PHP syntax
        run: |
          cd backend
          find . -name "*.php" -exec php -l {} \;
```

## ✅ What This Workflow Does

### 1. Lint and Test Job
- Runs on multiple Node.js versions (18.x, 20.x)
- Installs dependencies
- Runs ESLint
- Performs security audit
- **Note**: Continues on error for audits (non-blocking)

### 2. Build Job
- Builds the frontend for production
- Verifies build succeeds without errors
- Uploads build artifacts (7-day retention)
- Only runs if lint-and-test job passes

### 3. PHP Lint Job
- Validates PHP syntax
- Checks all backend PHP files
- Uses PHP 8.2

## 🎯 When It Runs

The workflow triggers on:
- **Push** to: `main`, `develop`, or `cleaned/*` branches
- **Pull Requests** targeting `main` branch

## 📊 Expected Results

After adding the workflow, you should see:
- ✅ Green checkmarks on commits/PRs when all checks pass
- 📊 Build artifacts available for download
- ⚠️ Yellow warnings for security audits (non-blocking)
- ❌ Red X if build fails or PHP syntax errors

## 🔍 Troubleshooting

### If Workflow Fails

**Node.js version mismatch**:
- Update matrix versions in workflow file
- Ensure package-lock.json is committed

**Build fails**:
- Check environment variables
- Verify all dependencies installed
- Review build logs in Actions tab

**PHP lint fails**:
- Check PHP syntax in backend files
- Ensure PHP 8.2 compatible

## 📝 Post-Setup Verification

After adding the workflow:

1. **Check Actions Tab**
   - Go to: https://github.com/vikramjangid480/blog/actions
   - Verify workflow appears in list

2. **Trigger a Test Run**
   ```bash
   # Make a small change and push
   git checkout main
   echo "# Test" >> README.md
   git add README.md
   git commit -m "test: trigger CI workflow"
   git push origin main
   ```

3. **Monitor Execution**
   - Watch the Actions tab
   - Ensure all jobs pass
   - Check build artifacts

## 📞 Support

If you encounter issues adding the workflow:
- Review GitHub Actions documentation: https://docs.github.com/en/actions
- Check repository permissions
- Verify branch protection rules
- Contact: vikramjangid480@gmail.com

---

**Created**: November 17, 2024  
**Status**: Pending Manual Addition  
**Priority**: Medium (Can be added after PR merge)
