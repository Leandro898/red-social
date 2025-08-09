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
                    <button @click="toggleLike(pub)" class="flex items-center gap-1 text-purple-600 hover:opacity-80"
                        :disabled="pub.__likeLoading">
                        <span v-if="pub.liked" aria-label="Quitar like">❤️</span>
                        <span v-else aria-label="Dar like">🤍</span>
                        <span class="text-sm">{{ pub.likes_count || 0 }}</span>
                    </button>
                </div>

                <!-- Comentarios -->
                <div class="mt-4 border-t pt-4">
                    <!-- Form nuevo comentario -->
                    <div class="flex gap-2 items-start mb-3">
                        <input v-model="newComment[pub.id]" @keyup.enter="addComment(pub)" type="text"
                            placeholder="Escribe un comentario…" class="flex-1 border rounded px-3 py-2" />
                        <button @click="addComment(pub)"
                            class="px-3 py-2 bg-purple-600 text-white rounded hover:opacity-90">
                            Comentar
                        </button>
                    </div>

                    <!-- Botón cargar comentarios / estado -->
                    <div v-if="!commentsMap[pub.id]?.items?.length">
                        <button @click="fetchComments(pub)" class="text-sm text-purple-600 hover:underline">
                            Ver comentarios
                        </button>
                    </div>

                    <!-- Lista de comentarios -->
                    <ul v-else class="space-y-2">
                        <li v-for="c in commentsMap[pub.id].items" :key="c.id" class="text-sm flex items-start gap-2">
                            <strong>{{ c.user?.name }}:</strong>

                            <template v-if="c.__editing">
                                <input v-model="c.__bodyEdit" class="border rounded px-2 py-1 flex-1" />
                                <button @click="saveEdit(c)" class="text-blue-600 text-xs ml-2">Guardar</button>
                                <button @click="cancelEdit(c)" class="text-gray-500 text-xs ml-1">Cancelar</button>
                            </template>
                            <template v-else>
                                <span class="flex-1">{{ c.body }}</span>
                                <small class="text-gray-500"> · {{ formatDate(c.created_at) }}</small>
                            </template>

                            <!-- Menú ⋯ -->
                            <div v-if="canManage(c, pub)" class="ml-auto relative">
                                <button @click.stop="c.__menu = !c.__menu" class="px-2 text-gray-500">⋯</button>

                                <div v-if="c.__menu" @click.stop
                                    class="absolute right-0 z-10 bg-white border rounded shadow text-sm py-1 w-36">
                                    <button v-if="!c.__editing" @click="startEdit(c); c.__menu = false"
                                        class="block w-full text-left px-3 py-1 hover:bg-gray-100">
                                        Editar
                                    </button>
                                    <button @click="deleteComment(pub, c); c.__menu = false"
                                        class="block w-full text-left px-3 py-1 hover:bg-gray-100 text-red-600">
                                        Eliminar
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <!-- Cargar más -->
                    <div v-if="commentsMap[pub.id]?.next" class="mt-2">
                        <button @click="fetchComments(pub, commentsMap[pub.id].next)"
                            class="text-xs text-blue-600 hover:underline" :disabled="commentsMap[pub.id].loading">
                            {{ commentsMap[pub.id].loading ? 'Cargando…' : 'Cargar más' }}
                        </button>
                    </div>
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

// cliente "root" para csrf/login (solo para PRUEBAS en dev)
const root = window.axios.create({
    baseURL: 'http://localhost:8000',
    withCredentials: true,
    headers: { Accept: 'application/json' },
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

// Comentarios
const commentsMap = ref({}) // { [pubId]: { items: [], next: null, loading: false } }
const newComment = ref({})  // { [pubId]: 'texto' }

// Usuario actual y permisos para comentarios
const me = ref(null)
const canManage = (c, pub) =>
    me.value && (me.value.id === c.user_id || me.value.id === pub.user_id)

// Helpers
const imgUrl = (pub) => pub.image_url ?? (pub.image ? `/storage/${pub.image}` : '')
const onFileChange = (e) => { form.value.image = e.target.files[0] }
const formatDate = (iso) => new Date(iso).toLocaleString()

// Cerrar todos los menús de comentarios
function closeAllMenus() {
    Object.values(commentsMap.value).forEach(st => {
        st.items.forEach(i => { i.__menu = false })
    })
}
function onDocClick() { closeAllMenus() }

// Cargar publicaciones (paginación clásica)
async function fetchPublications(url = '/publications') {
    const { data } = await api.get(url)
    const items = data.data ?? data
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
        publications.value = []
        nextUrl.value = null
        await fetchPublications()
    } catch (e) {
        error.value = e.response?.data?.message || 'Error al publicar. Verifica los datos.'
    } finally {
        loading.value = false
    }
}

// Toggle like (con lock simple)
async function toggleLike(pub) {
    try {
        if (pub.__likeLoading) return
        pub.__likeLoading = true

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
        console.error('like error', e.response?.status, e.response?.data)
    } finally {
        pub.__likeLoading = false
    }
}

// Comentarios
async function fetchComments(pub, url = null) {
    const key = pub.id
    if (!commentsMap.value[key]) commentsMap.value[key] = { items: [], next: null, loading: false }

    const st = commentsMap.value[key]
    if (st.loading) return

    st.loading = true
    try {
        const endpoint = url || `/publications/${key}/comments`
        const { data } = await api.get(endpoint)
        const items = data.data ?? data
        st.items.push(...items)
        st.next = data.next_page_url || null
    } finally {
        st.loading = false
    }
}

async function addComment(pub) {
    const text = (newComment.value[pub.id] || '').trim()
    if (!text) return
    try {
        const { data } = await api.post(`/publications/${pub.id}/comments`, { body: text })
        if (!commentsMap.value[pub.id]) commentsMap.value[pub.id] = { items: [], next: null, loading: false }
        commentsMap.value[pub.id].items.unshift(data) // prepend
        newComment.value[pub.id] = ''
    } catch (e) {
        console.error('comment error', e.response?.status, e.response?.data)
    }
}

// === edición / eliminación de comentarios ===
function startEdit(c) {
    c.__editing = true
    c.__bodyEdit = c.body
}
function cancelEdit(c) { c.__editing = false }

async function saveEdit(c) {
    try {
        const { data } = await api.patch(`/comments/${c.id}`, { body: c.__bodyEdit })
        c.body = data.body
        c.__editing = false
    } catch (e) {
        console.error('update comment', e.response?.status, e.response?.data)
    }
}

async function deleteComment(pub, c) {
    const snippet = (c.body || '').slice(0, 80)
    const ok = window.confirm(`¿Eliminar el comentario de ${c.user?.name ?? 'usuario'}?\n"${snippet}"`)
    if (!ok) return

    try {
        await api.delete(`/comments/${c.id}`)
        const st = commentsMap.value[pub.id]
        st.items = st.items.filter(i => i.id !== c.id)
    } catch (e) {
        console.error('delete comment', e.response?.status, e.response?.data)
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
    // PRUEBA: login aquí. En producción mover a tu flujo de auth.
    await root.get('/sanctum/csrf-cookie')
    await root.post('/login', { email: 'usuario@demo.com', password: 'password' })

    // Cargar usuario actual para permisos de comentarios
    const { data: meData } = await api.get('/me')
    me.value = meData

    await fetchPublications()
    startObserver()

    // cerrar menús al click afuera
    document.addEventListener('click', onDocClick)
})

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocClick)
    if (observer) observer.disconnect()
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
