module.exports = {
  apps: [
    {
      name: 'boganto-frontend',
      script: 'npm',
      args: 'start',
      cwd: './frontend',
      instances: 1,
      autorestart: true,
      watch: false,
      max_memory_restart: '1G',
      env: {
        NODE_ENV: 'production',
        PORT: 3000
      },
      env_development: {
        NODE_ENV: 'development',
        PORT: 5173
      }
    },
    {
      name: 'boganto-backend',
      script: 'php',
      args: ['-S', '0.0.0.0:8000', 'server.php'],
      cwd: './backend',
      instances: 1,
      autorestart: true,
      watch: false,
      max_memory_restart: '512M',
      env: {
        APP_ENV: 'production'
      },
      env_development: {
        APP_ENV: 'development'
      }
    }
  ]
}
