<template>
    <div class="min-h-screen bg-gradient-to-br from-blue-50 to-purple-100 py-10">
        <div class="max-w-2xl mx-auto bg-white shadow-lg rounded-lg p-8">
            <h1 class="text-3xl font-extrabold text-purple-700 mb-6 text-center">Publicaciones de Bariloche</h1>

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

            <div v-if="publications.length === 0" class="text-center text-gray-500">No hay publicaciones aún.</div>

            <div v-for="pub in publications" :key="pub.id"
                class="bg-white border border-purple-100 p-6 mb-6 rounded-lg shadow hover:shadow-xl transition-shadow">
                <h2 class="text-xl font-bold text-blue-700 mb-2">{{ pub.title }}</h2>
                <p class="mb-2 text-gray-700">{{ pub.description }}</p>
                <img v-if="imgUrl(pub)" :src="imgUrl(pub)" class="max-w-xs my-2 rounded shadow" />
                <div class="flex items-center mt-2">
                    <svg class="w-5 h-5 text-purple-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 10a4 4 0 100-8 4 4 0 000 8zm-6 8a6 6 0 1112 0H4z" />
                    </svg>
                    <small class="text-gray-600">Por: {{ pub.user?.name }}</small>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'

// Usamos el axios global configurado en bootstrap.js
const api = window.axios

const publications = ref([])
const form = ref({ title: '', description: '', image: null })
const loading = ref(false)
const error = ref('')

// Si el backend devuelve image_url úsalo; si no, arma /storage/<path>
const imgUrl = (pub) => pub.image_url ?? (pub.image ? `/storage/${pub.image}` : '')

const onFileChange = (e) => { form.value.image = e.target.files[0] }

async function fetchPublications() {
    try {
        const res = await api.get('/publications')
        // Soporta paginado (data.data) o array directo (data)
        publications.value = res.data?.data ?? res.data ?? []
    } catch (e) {
        error.value = 'No se pudieron cargar las publicaciones.'
    }
}

async function createPublication() {
    loading.value = true
    error.value = ''

    const fd = new FormData()
    fd.append('title', form.value.title)
    fd.append('description', form.value.description || '')
    if (form.value.image) fd.append('image', form.value.image)

    try {
        await api.post('/publications', fd, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        form.value = { title: '', description: '', image: null }
        await fetchPublications()
    } catch (e) {
        error.value = 'Error al publicar. Verifica los datos.'
    } finally {
        loading.value = false
    }
}

onMounted(fetchPublications)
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
