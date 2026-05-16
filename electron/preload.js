// Preload script – runs in renderer context with limited Node access
const { contextBridge } = require('electron')

contextBridge.exposeInMainWorld('electron', {
  platform: process.platform,
  version: process.versions.electron,
})
