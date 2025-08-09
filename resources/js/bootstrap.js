// resources/js/bootstrap.js
import axios from 'axios'

window.axios = axios

// Cabecera estándar para peticiones AJAX
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

// **Punto base** de la API (Laravel ya publica las rutas bajo /api)
window.axios.defaults.baseURL = '/api'

// Aceptar JSON por defecto
window.axios.defaults.headers.common['Accept'] = 'application/json'

// Si usaras cookies/sesión con Sanctum, recién ahí:
// window.axios.defaults.withCredentials = true
