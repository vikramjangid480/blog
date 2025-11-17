# Boganto Blog - Frontend

Next.js-based frontend for Boganto Blog platform.

## 🚀 Quick Start

```bash
# Install dependencies
npm install

# Development server (port 5173)
npm run dev

# Production build
npm run build

# Start production server (port 3000)
npm start

# Lint code
npm run lint
```

## 📁 Project Structure

```
frontend/
├── components/          # React components
├── contexts/           # React contexts (Auth, etc.)
├── pages/              # Next.js pages and API routes
├── public/             # Static assets
├── styles/             # CSS stylesheets
├── utils/              # Utility functions
├── next.config.js      # Next.js configuration
└── tailwind.config.js  # Tailwind CSS configuration
```

## ⚙️ Configuration

### Environment Variables

Create `.env` file:

```env
NEXT_PUBLIC_API_BASE_URL=http://localhost:8000
NODE_ENV=development
```

### Base Path Configuration

The app is configured to serve from `/blog` path. Modify `next.config.js` if needed.

## 🔧 Available Scripts

- `npm run dev` - Start development server
- `npm run build` - Create production build
- `npm start` - Start production server
- `npm run lint` - Run ESLint
- `npm run postbuild` - Generate sitemap

## 📚 Tech Stack

- **Framework**: Next.js 13
- **UI Library**: React 18
- **Styling**: Tailwind CSS
- **HTTP Client**: Axios
- **Icons**: Lucide React
- **SEO**: next-sitemap

## 🔍 Key Features

- Server-side rendering (SSR)
- Static site generation (SSG)
- API routes
- Image optimization
- SEO optimization
- Responsive design

## 📝 Notes

- Default development port: 5173
- Default production port: 3000
- Base path: `/blog`
- Requires backend API running

For more information, see [main README](../README.md)
