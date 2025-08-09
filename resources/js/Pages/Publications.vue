<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-purple-100 py-10">
        <div class="max-w-2xl mx-auto bg-white shadow-lg rounded-lg p-8">
            <h1 class="text-3xl font-extrabold text-purple-700 mb-6 text-center">
                Publicaciones de Bariloche
            </h1>

            <!-- Crear publicación -->
            <form @submit.prevent="createPublication" class="mb-8 bg-purple-50 p-6 rounded-lg shadow">
                <input v-model="form.title" type="text" placeholder="Título"
                    class="border-2 border-purple-300 p-3 w-full mb-4 rounded focus:outline-none focus:border-purple-500"
                    required />
                <textarea v-model="form.description" placeholder="Descripción"
                    class="border-2 border-purple-300 p-3 w-full mb-4 rounded focus:outline-none focus:border-purple-500"></textarea>
                <input type="file" @change="onFileChange" class="mb-4" />
                <button type="submit" :disabled="loading"
                    class="bg-gradient-to-r from-purple-500 to-blue-500 text-white px-6 py-2 rounded-lg font-bold shadow hover:scale-105 transition-transform">
                    {{ loading ? 'Publicando...' : 'Publicar' }}
                </button>
                <div v-if="error" class="mt-2 text-red-500 text-sm">{{ error }}</div>
            </form>

            <!-- Lista -->
            <div v-if="publications.length === 0" class="text-center text-gray-500">No hay publicaciones aún.</div>

            <div v-for="pub in publications" :key="pub.id"
                class="bg-white border border-purple-100 p-6 mb-6 rounded-lg shadow hover:shadow-xl transition-shadow">
                <h2 class="text-xl font-bold text-blue-700 mb-2">{{ pub.title }}</h2>
                <p class="mb-2 text-gray-700 whitespace-pre-line">{{ pub.description }}</p>
                <img v-if="imgUrl(pub)" :src="imgUrl(pub)" class="max-w-xs my-2 rounded shadow" />

                <div class="flex items-center justify-between mt-3">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-purple-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 10a4 4 0 100-8 4 4 0 000 8zm-6 8a6 6 0 1112 0H4z" />
                        </svg>
                        <small class="text-gray-600">Por: {{ pub.user?.name }}</small>
                    </div>

                    <!-- LIKE -->
                    <button @click="toggleLike(pub)" class="flex items-center gap-1 text-purple-600 hover:opacity-80">
                        <span v-if="pub.liked" aria-label="Quitar like">❤️</span>
                        <span v-else aria-label="Dar like">🤍</span>
                        <span class="text-sm">{{ pub.likes_count || 0 }}</span>
                    </button>
                </div>
            </div>

            <!-- Sentinel para scroll infinito -->
            <div ref="sentinel" class="h-8 flex items-center justify-center text-sm text-gray-500">
                <span v-if="loadingMore">Cargando…</span>
                <span v-else-if="!nextUrl && publications.length">No hay más publicaciones</span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'

// axios ya viene con baseURL '/api' desde bootstrap.js
const api = window.axios

// 👇 cliente "root" SIN /api para pedir el csrf-cookie
const root = window.axios.create({
    baseURL: '/',           // <— clave: raíz del sitio
    withCredentials: true,  // envía cookies
})

// Estado
const publications = ref([])
const form = ref({ title: '', description: '', image: null })
const loading = ref(false)
const error = ref('')

// Infinite scroll
const nextUrl = ref(null)
const loadingMore = ref(false)
const sentinel = ref(null)
let observer = null

// Helpers
const imgUrl = (pub) => pub.image_url ?? (pub.image ? `/storage/${pub.image}` : '')
const onFileChange = (e) => { form.value.image = e.target.files[0] }

// Cargar publicaciones (soporta cursorPaginate)
async function fetchPublications(url = '/publications') {
    const { data } = await api.get(url)
    const items = data.data ?? data
    // evitar duplicados
    const seen = new Set(publications.value.map(p => p.id))
    publications.value.push(...items.filter(p => !seen.has(p.id)))
    nextUrl.value = data.next_page_url || null
}

// Crear publicación
async function createPublication() {
    loading.value = true
    error.value = ''

    const fd = new FormData()
    fd.append('title', form.value.title)
    fd.append('description', form.value.description || '')
    if (form.value.image) fd.append('image', form.value.image)

    try {
        await api.post('/publications', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
        form.value = { title: '', description: '', image: null }
        // refrescar lista desde cero
        publications.value = []
        nextUrl.value = null
        await fetchPublications()
    } catch (e) {
        error.value = e.response?.data?.message || 'Error al publicar. Verifica los datos.'
    } finally {
        loading.value = false
    }
}

// Toggle like
async function toggleLike(pub) {
    try {
        if (pub.liked) {
            const { data } = await api.delete(`/publications/${pub.id}/like`)
            pub.liked = data.liked
            pub.likes_count = data.count
        } else {
            const { data } = await api.post(`/publications/${pub.id}/like`)
            pub.liked = data.liked
            pub.likes_count = data.count
        }
    } catch (e) {
        console.error(e)
    }
}



// Observer para scroll infinito
function startObserver() {
    observer = new IntersectionObserver(async (entries) => {
        if (entries[0].isIntersecting && nextUrl.value && !loadingMore.value) {
            loadingMore.value = true
            try { await fetchPublications(nextUrl.value) } finally { loadingMore.value = false }
        }
    }, { rootMargin: '200px' })
    if (sentinel.value) observer.observe(sentinel.value)
}

onMounted(async () => {
    // 1) Cookie CSRF
    await root.get('http://localhost:8000/sanctum/csrf-cookie', { withCredentials: true })

    // 2) LOGIN (usa un user real)
    await root.post('http://localhost:8000/login',
        { email: 'usuario@demo.com', password: 'password' },
        { withCredentials: true, headers: { Accept: 'application/json' } }
    )

    // 3) Ahora sí, ya hay sesión
    await fetchPublications()
    startObserver()
})




</script>

<style scoped>
body {
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
}

.bg-gradient-to-br {
    min-height: 100vh;
}

.shadow-lg {
    box-shadow: 0 10px 20px rgba(80, 0, 120, 0.08);
}

.shadow {
    box-shadow: 0 2px 8px rgba(80, 0, 120, 0.06);
}

.hover\:shadow-xl:hover {
    box-shadow: 0 8px 32px rgba(80, 0, 120, 0.12);
}

.transition-shadow {
    transition: box-shadow 0.2s;
}

.transition-transform {
    transition: transform 0.2s;
}

.hover\:scale-105:hover {
    transform: scale(1.05);
}
</style>
