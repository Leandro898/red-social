<template>
    <div class="max-w-5xl mx-auto">
        <!-- Header con cover -->
        <div class="relative h-40 sm:h-52 bg-gradient-to-r from-purple-600 to-indigo-600 rounded-b-xl shadow-sm">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(255,255,255,.15),transparent_60%)]">
            </div>
        </div>

        <!-- Perfil -->
        <div class="-mt-12 sm:-mt-16 px-4 sm:px-6">
            <div class="bg-white rounded-xl shadow ring-1 ring-black/5 p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <img :src="user?.avatar_url || placeholder"
                        class="w-24 h-24 sm:w-28 sm:h-28 rounded-full object-cover ring-4 ring-white shadow -mt-12 sm:-mt-16"
                        alt="avatar" />
                    <div class="flex-1">
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">{{ user?.name }}</h1>
                        <p class="text-gray-600 whitespace-pre-line mt-1">{{ user?.bio || 'Sin bio' }}</p>
                        <div class="mt-3 flex items-center gap-4 text-sm text-gray-600">
                            <div class="flex items-center gap-1">
                                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path
                                        d="M6 2a1 1 0 00-1 1v2H3a1 1 0 000 2h2v6H3a1 1 0 000 2h2v2a1 1 0 001 1h8a1 1 0 001-1v-2h2a1 1 0 000-2h-2V7h2a1 1 0 100-2h-2V3a1 1 0 00-1-1H6z" />
                                </svg>
                                <span><strong>{{ user?.publications_count || 0 }}</strong> publicaciones</span>
                            </div>
                            <!-- Placeholder para seguir/follow (futuro) -->
                            <button v-if="!isMe" disabled
                                class="px-3 py-1 rounded-full border text-gray-400 cursor-not-allowed">
                                Seguir (próximamente)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Editar perfil (solo propio) -->
                <div v-if="isMe" class="mt-6 border-t pt-6">
                    <h2 class="font-semibold mb-3 text-gray-900">Editar perfil</h2>
                    <form @submit.prevent="save" class="grid sm:grid-cols-2 gap-3">
                        <input v-model="form.name"
                            class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-purple-500"
                            placeholder="Nombre" />
                        <div class="sm:col-span-2">
                            <textarea v-model="form.bio"
                                class="border rounded-lg px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-purple-500"
                                rows="3" placeholder="Bio (máx 500)"></textarea>
                        </div>
                        <div class="sm:col-span-2 flex items-center gap-3">
                            <input type="file" @change="onAvatar" class="block" />
                            <button :disabled="saving"
                                class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:opacity-95 disabled:opacity-60">
                                {{ saving ? 'Guardando…' : 'Guardar' }}
                            </button>
                            <span v-if="err" class="text-red-600 text-sm">{{ err }}</span>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Publicaciones -->
        <div class="px-4 sm:px-6 mt-8">
            <h2 class="font-semibold text-gray-900 mb-3">Publicaciones</h2>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <article v-for="p in pubs" :key="p.id"
                    class="bg-white rounded-xl shadow hover:shadow-md transition p-4 ring-1 ring-black/5">
                    <div class="font-medium text-gray-900 mb-1 line-clamp-1">{{ p.title }}</div>
                    <div class="text-gray-700 mb-2 text-sm whitespace-pre-line line-clamp-3">{{ p.description }}</div>
                    <img v-if="p.image_url" :src="p.image_url" class="rounded-lg w-full object-cover max-h-40" />
                </article>
            </div>

            <div class="mt-4">
                <button v-if="next" @click="loadMore" class="px-4 py-2 rounded-lg border text-sm hover:bg-gray-50">
                    Cargar más
                </button>
                <span v-else class="text-gray-500 text-sm">No hay más</span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
const api = window.axios
const props = defineProps({ userId: Number })

const user = ref(null)
const isMe = ref(false)
const placeholder = 'https://via.placeholder.com/96?text=Avatar'
const form = ref({ name: '', bio: '', avatar: null })
const saving = ref(false)
const err = ref('')

const pubs = ref([])
const next = ref(null)

async function fetchUser() {
    const { data } = await api.get(`/users/${props.userId}`)
    user.value = data
    form.value.name = data.name
    form.value.bio = data.bio || ''
}

async function fetchPubs(url = `/users/${props.userId}/publications`) {
    const { data } = await api.get(url)
    const items = data.data ?? data
    pubs.value.push(...items)
    next.value = data.next_page_url || null
}
async function loadMore() { if (next.value) await fetchPubs(next.value) }

function onAvatar(e) { form.value.avatar = e.target.files[0] }

async function save() {
    saving.value = true; err.value = ''
    try {
        const fd = new FormData()
        if (form.value.name) fd.append('name', form.value.name)
        fd.append('bio', form.value.bio || '')
        if (form.value.avatar) fd.append('avatar', form.value.avatar)

        const { data } = await api.patch('/users/me', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
        user.value = data
    } catch (e) {
        err.value = e.response?.data?.message || 'Error al guardar'
    } finally {
        saving.value = false
    }
}

onMounted(async () => {
    await fetchUser()
    await fetchPubs()
    try {
        const { data: me } = await api.get('/me')
        isMe.value = me?.id === props.userId
    } catch { }
})
</script>
