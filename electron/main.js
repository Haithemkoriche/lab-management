import { app, BrowserWindow, shell, Tray, Menu, nativeImage, ipcMain, dialog } from 'electron'
import { spawn } from 'child_process'
import path from 'path'
import { fileURLToPath } from 'url'
import http from 'http'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
const ROOT = path.join(__dirname, '..')
const APP_URL = 'http://127.0.0.1:8000'
const isDev = process.env.NODE_ENV === 'development'

let mainWindow = null
let splashWindow = null
let tray = null
let phpProcess = null

// ─── Splash Screen ─────────────────────────────────────────────────────────────
function createSplash() {
  splashWindow = new BrowserWindow({
    width: 420,
    height: 280,
    frame: false,
    transparent: true,
    alwaysOnTop: true,
    resizable: false,
    skipTaskbar: true,
    webPreferences: { nodeIntegration: true, contextIsolation: false },
  })
  splashWindow.loadURL(`data:text/html,${encodeURIComponent(`
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
          font-family: 'Segoe UI', sans-serif;
          background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
          color: white;
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: center;
          height: 100vh;
          border-radius: 12px;
          overflow: hidden;
        }
        .icon { font-size: 52px; margin-bottom: 12px; }
        h1 { font-size: 22px; font-weight: 700; letter-spacing: 1px; }
        p  { font-size: 12px; opacity: 0.6; margin-top: 4px; margin-bottom: 28px; }
        .bar-bg {
          width: 260px; height: 4px;
          background: rgba(255,255,255,0.15);
          border-radius: 4px; overflow: hidden;
        }
        .bar {
          height: 100%; width: 0;
          background: linear-gradient(90deg, #7367f0, #9e95f5);
          border-radius: 4px;
          animation: load 2.8s ease forwards;
        }
        @keyframes load {
          0%   { width: 0; }
          40%  { width: 55%; }
          80%  { width: 85%; }
          100% { width: 100%; }
        }
        .status { font-size: 11px; opacity: 0.5; margin-top: 10px; }
      </style>
    </head>
    <body>
      <div class="icon">🧬</div>
      <h1>Lab Management</h1>
      <p>Medical Laboratory System</p>
      <div class="bar-bg"><div class="bar"></div></div>
      <div class="status">Starting services…</div>
    </body>
    </html>
  `)}`)
}

// ─── Main Window ───────────────────────────────────────────────────────────────
function createMainWindow() {
  mainWindow = new BrowserWindow({
    width: 1400,
    height: 900,
    minWidth: 1024,
    minHeight: 680,
    show: false,
    title: 'Lab Management',
    icon: path.join(__dirname, 'icon.png'),
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true,
      preload: path.join(__dirname, 'preload.js'),
    },
    backgroundColor: '#f8f7fa',
  })

  mainWindow.loadURL(APP_URL)

  // Open external links in system browser
  mainWindow.webContents.setWindowOpenHandler(({ url }) => {
    if (!url.startsWith(APP_URL)) shell.openExternal(url)
    return { action: 'deny' }
  })

  mainWindow.once('ready-to-show', () => {
    if (splashWindow && !splashWindow.isDestroyed()) {
      splashWindow.destroy()
      splashWindow = null
    }
    mainWindow.show()
    mainWindow.focus()
  })

  mainWindow.on('close', e => {
    if (tray) {
      e.preventDefault()
      mainWindow.hide()
    }
  })

  mainWindow.on('closed', () => { mainWindow = null })

  if (isDev) mainWindow.webContents.openDevTools()
}

// ─── System Tray ───────────────────────────────────────────────────────────────
function createTray() {
  // Simple 16x16 colored icon as fallback
  const iconPath = path.join(__dirname, 'icon.png')
  const img = nativeImage.createFromPath(iconPath)
  tray = new Tray(img.isEmpty() ? nativeImage.createEmpty() : img)

  const menu = Menu.buildFromTemplate([
    { label: '🧬 Lab Management', enabled: false },
    { type: 'separator' },
    {
      label: 'Show Window', click: () => {
        if (mainWindow) { mainWindow.show(); mainWindow.focus() }
      },
    },
    { type: 'separator' },
    {
      label: 'Quit', click: () => {
        tray = null
        killPhp()
        app.exit(0)
      },
    },
  ])

  tray.setToolTip('Lab Management')
  tray.setContextMenu(menu)
  tray.on('double-click', () => {
    if (mainWindow) { mainWindow.show(); mainWindow.focus() }
  })
}

// ─── Laravel Server ────────────────────────────────────────────────────────────
function startLaravel() {
  return new Promise((resolve, reject) => {
    const phpExe = process.platform === 'win32' ? 'php' : 'php'
    phpProcess = spawn(phpExe, ['artisan', 'serve', '--port=8000', '--host=127.0.0.1'], {
      cwd: ROOT,
      shell: true,
      env: { ...process.env, APP_ENV: 'production' },
    })

    phpProcess.stderr.on('data', d => console.log('[Laravel]', d.toString()))
    phpProcess.stdout.on('data', d => console.log('[Laravel]', d.toString()))
    phpProcess.on('error', reject)

    // Poll until ready
    const poll = setInterval(() => {
      http.get(APP_URL + '/up', res => {
        if (res.statusCode === 200) {
          clearInterval(poll)
          resolve()
        }
      }).on('error', () => {})
    }, 500)

    // Timeout after 30s
    setTimeout(() => { clearInterval(poll); resolve() }, 30000)
  })
}

function killPhp() {
  if (phpProcess) {
    try { phpProcess.kill() } catch (e) {}
    phpProcess = null
  }
}

// ─── App Lifecycle ─────────────────────────────────────────────────────────────
app.whenReady().then(async () => {
  createSplash()

  try {
    if (!isDev) await startLaravel()
    else await new Promise(r => setTimeout(r, 1500)) // short delay in dev
  } catch (e) {
    console.error('Failed to start Laravel:', e)
  }

  createMainWindow()
  createTray()
})

app.on('window-all-closed', () => {
  // Don't quit — we have the tray
})

app.on('activate', () => {
  if (mainWindow) mainWindow.show()
})

app.on('before-quit', () => {
  killPhp()
})
