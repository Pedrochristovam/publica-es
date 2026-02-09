<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IA Connect - Feed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: radial-gradient(circle at 20% 20%, #1f2937 0, #0f172a 35%, #0b1021 100%); }
        .glass { background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08); backdrop-filter: blur(12px); }
        .badge { border-radius: 9999px; padding: 4px 10px; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body class="text-slate-100 min-h-screen" x-data="app()" x-init="init()">
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
    <header class="glass rounded-2xl p-6 flex flex-col gap-3 shadow-xl">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-sky-300">IA Connect</p>
                <h1 class="text-3xl font-bold text-white">Rede corporativa de IA</h1>
                <p class="text-sm text-slate-300">Compartilhe conhecimento, avanços de setor e soluções rápidas.</p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="openForm()" class="px-4 py-2 rounded-full bg-gradient-to-r from-sky-500 to-blue-600 text-sm font-semibold shadow-lg hover:scale-[1.01] transition">
                    Nova Publicação
                </button>
                <template x-if="me">
                    <div class="glass px-3 py-2 rounded-xl text-xs">
                        <p class="font-semibold" x-text="me.full_name"></p>
                        <p class="text-slate-400" x-text="me.email"></p>
                    </div>
                </template>
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div class="glass rounded-xl p-3">
                <h3 class="text-sm font-semibold mb-2">Autenticação</h3>
                <template x-if="!me">
                    <div class="flex flex-col md:flex-row gap-3 items-start md:items-end">
                        <div class="flex-1">
                            <label class="text-xs text-slate-300">Email</label>
                            <input x-model="auth.email" type="email" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                        </div>
                        <div class="flex-1">
                            <label class="text-xs text-slate-300">Senha</label>
                            <input x-model="auth.password" type="password" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                        </div>
                        <div class="flex gap-2">
                            <button @click="login()" class="px-3 py-2 bg-sky-500 rounded-lg text-sm font-semibold">Login</button>
                            <button @click="register()" class="px-3 py-2 bg-slate-700 rounded-lg text-sm font-semibold">Registrar</button>
                        </div>
                    </div>
                </template>
                <template x-if="me">
                    <div class="flex items-center gap-3">
                        <span class="badge bg-emerald-500/20 text-emerald-200 border border-emerald-500/40">Logado</span>
                        <span class="text-sm text-slate-300" x-text="me.role"></span>
                        <button @click="logout()" class="px-3 py-2 bg-slate-700 rounded-lg text-sm font-semibold">Sair</button>
                    </div>
                </template>
                <p class="text-xs text-slate-400 mt-2">Admin seed: admin@example.com / password123</p>
            </div>
            <div class="glass rounded-xl p-3">
                <h3 class="text-sm font-semibold mb-2">Busca e filtros</h3>
                <div class="flex flex-col gap-3">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 relative">
                            <input x-model="search" @input.debounce.300ms="fetchPosts" type="text" placeholder="Buscar por título ou descrição" class="w-full px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                        </div>
                        <select x-model="category" @change="fetchPosts" class="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                            <template x-for="cat in categories" :key="cat">
                                <option x-text="cat"></option>
                            </template>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button :class="tab === 'feed' ? 'bg-sky-500 text-white' : 'bg-slate-800 text-slate-200'" class="px-3 py-2 rounded-lg text-sm font-semibold" @click="tab='feed'; fetchPosts()">Feed</button>
                        <button :class="tab === 'quick' ? 'bg-sky-500 text-white' : 'bg-slate-800 text-slate-200'" class="px-3 py-2 rounded-lg text-sm font-semibold" @click="tab='quick'; fetchPosts()">Soluções Rápidas</button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <section class="grid gap-4">
        <template x-if="loading">
            <div class="text-center text-slate-400">Carregando...</div>
        </template>
        <template x-if="!loading && posts.length === 0">
            <div class="glass rounded-xl p-6 text-center text-slate-300">Nenhuma publicação encontrada.</div>
        </template>
        <template x-for="post in posts" :key="post.id">
            <article
                class="glass rounded-2xl p-5 shadow-xl border transition hover:border-sky-400/40"
                :class="{
                    'border-yellow-400 bg-white/10': post.is_urgent == 1,
                    'border-red-500 bg-red-500/10': post.category === 'Atendimento' && post.assigned_professional,
                }"
            >
                <div class="flex justify-between items-start gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-sky-500/30 flex items-center justify-center font-bold text-sky-100">
                            <span x-text="post.author_name?.slice(0,2)?.toUpperCase()"></span>
                        </div>
                        <div>
                            <p class="font-semibold text-white" x-text="post.title"></p>
                            <p class="text-xs text-slate-400" x-text="post.author_name + ' • ' + new Date(post.created_date).toLocaleString('pt-BR')"></p>
                        </div>
                    </div>
                    <div class="flex gap-2 flex-wrap justify-end">
                        <span class="badge bg-slate-800 text-slate-100 border border-slate-600" x-text="typeLabel(post.post_type)"></span>
                        <span class="badge bg-sky-500/20 text-sky-100 border border-sky-500/40" x-text="post.category"></span>
                        <template x-if="post.assigned_professional">
                            <span class="badge bg-red-500/20 text-red-100 border border-red-500/40" x-text="'Prof: ' + post.assigned_professional"></span>
                        </template>
                        <template x-if="post.sector">
                            <span class="badge bg-amber-500/20 text-amber-100 border border-amber-500/40" x-text="post.sector"></span>
                        </template>
                        <template x-if="post.process_status">
                            <span class="badge bg-slate-700 text-slate-100 border border-slate-500" x-text="post.process_status"></span>
                        </template>
                        <template x-if="post.is_pinned == 1">
                            <span class="badge bg-emerald-500/20 text-emerald-100 border border-emerald-500/40">Fixado</span>
                        </template>
                        <template x-if="post.is_urgent == 1">
                            <span class="badge bg-yellow-400 text-black">Urgente</span>
                        </template>
                    </div>
                </div>

                <p class="text-slate-200 mt-3" x-text="post.description"></p>
                <template x-if="post.image_url">
                    <img :src="post.image_url" alt="Imagem" class="mt-3 rounded-xl border border-slate-700 max-h-64 object-cover w-full">
                </template>
                <template x-if="post.link">
                    <a :href="post.link" target="_blank" class="mt-2 inline-flex items-center gap-2 text-sky-200 text-sm underline">
                        Abrir link
                    </a>
                </template>

                <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-slate-300">
                    <button @click="toggleLike(post)" class="flex items-center gap-1 px-3 py-2 rounded-lg border border-slate-700 hover:border-sky-400/60"
                        :class="post.liked_by_me ? 'bg-sky-500/20 text-sky-100 border-sky-500/60' : ''">
                        <span x-text="post.liked_by_me ? '♥' : '♡'"></span>
                        <span x-text="post.likes_count"></span>
                    </button>
                    <span class="px-3 py-2 rounded-lg border border-slate-700">Comentários: <span x-text="post.comments_count"></span></span>
                    <button @click="post.showComments = !post.showComments; loadComments(post)" class="px-3 py-2 rounded-lg border border-slate-700 hover:border-sky-400/60">Ver comentários</button>
                    <button @click="sharePost(post)" class="px-3 py-2 rounded-lg border border-slate-700 hover:border-sky-400/60">Compartilhar</button>
                    <template x-if="canDelete(post)">
                        <button @click="deletePost(post)" class="px-3 py-2 rounded-lg border border-red-500/60 text-red-200 hover:bg-red-500/10">Deletar</button>
                    </template>
                </div>

                <div x-show="post.showComments" class="mt-4 border-t border-slate-700 pt-4 space-y-3">
                    <template x-if="post.comments && post.comments.length === 0">
                        <p class="text-sm text-slate-400">Sem comentários ainda.</p>
                    </template>
                    <template x-for="c in post.comments" :key="c.id">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-slate-800 flex items-center justify-center text-xs font-bold" x-text="c.author_name.slice(0,2).toUpperCase()"></div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-white" x-text="c.author_name"></p>
                                <p class="text-xs text-slate-400" x-text="new Date(c.created_date).toLocaleString('pt-BR')"></p>
                                <p class="text-slate-200 text-sm mt-1" x-text="c.content"></p>
                            </div>
                        </div>
                    </template>
                    <template x-if="me">
                        <div class="flex gap-2">
                            <input x-model="post.newComment" type="text" placeholder="Adicionar comentário" class="flex-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                            <button @click="addComment(post)" class="px-3 py-2 rounded-lg bg-sky-500 text-white text-sm font-semibold">Enviar</button>
                        </div>
                    </template>
                    <template x-if="!me">
                        <p class="text-xs text-slate-400">Faça login para comentar.</p>
                    </template>
                </div>
            </article>
        </template>
    </section>
</div>

<!-- Modal de criação -->
<div x-show="showForm" class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center px-4" style="display:none">
    <div class="glass w-full max-w-2xl rounded-2xl p-6 relative">
        <button class="absolute top-3 right-3 text-slate-400 hover:text-white" @click="showForm=false">✕</button>
        <h2 class="text-xl font-bold mb-4">Nova Publicação</h2>
        <div class="flex gap-2 mb-4">
            <template x-for="t in postTypes" :key="t.value">
                <button @click="form.post_type=t.value; syncFlags()" :class="form.post_type===t.value ? 'bg-sky-500 text-white' : 'bg-slate-800 text-slate-200'" class="px-3 py-2 rounded-lg text-sm font-semibold">
                    <span x-text="t.label"></span>
                </button>
            </template>
        </div>
        <div class="grid md:grid-cols-2 gap-3">
            <div>
                <label class="text-xs text-slate-300">Título*</label>
                <input x-model="form.title" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
            </div>
            <div>
                <label class="text-xs text-slate-300">Categoria*</label>
                <select x-model="form.category" @change="syncFlags()" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                    <template x-for="cat in categories" :key="cat">
                        <option x-text="cat"></option>
                    </template>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="text-xs text-slate-300">Descrição*</label>
                <textarea x-model="form.description" rows="3" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm"></textarea>
            </div>
            <template x-if="['sector_update','next_visit'].includes(form.post_type)">
                <div>
                    <label class="text-xs text-slate-300">Setor*</label>
                    <input x-model="form.sector" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                </div>
            </template>
            <div>
                <label class="text-xs text-slate-300">Status do processo</label>
                <input x-model="form.process_status" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
            </div>
            <div>
                <label class="text-xs text-slate-300">Imagem (URL)</label>
                <input x-model="form.image_url" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
            </div>
            <div>
                <label class="text-xs text-slate-300">Link (URL)</label>
                <input x-model="form.link" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
            </div>
            <template x-if="form.category === 'Atendimento'">
                <div>
                    <label class="text-xs text-slate-300">Profissional*</label>
                    <select x-model="form.assigned_professional" class="w-full mt-1 px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm">
                        <option value="">Selecione</option>
                        <template x-for="pro in professionals" :key="pro">
                            <option x-text="pro"></option>
                        </template>
                    </select>
                </div>
            </template>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <button @click="showForm=false" class="px-4 py-2 rounded-lg bg-slate-700 text-sm font-semibold">Cancelar</button>
            <button @click="submitPost()" class="px-4 py-2 rounded-lg bg-gradient-to-r from-sky-500 to-blue-600 text-sm font-semibold">Publicar</button>
        </div>
    </div>
</div>

<script>
function app() {
    return {
        posts: [],
        loading: false,
        tab: 'feed',
        search: '',
        category: 'Todos',
        categories: ['Todos','Automação','Análise de Dados','Criação de Conteúdo','Atendimento','Produtividade','Outros'],
        postTypes: [
            { value: 'knowledge', label: 'Conhecimento' },
            { value: 'sector_update', label: 'Avanço de Setor' },
            { value: 'next_visit', label: 'Próxima Visita' },
            { value: 'quick_solution', label: 'Solução Rápida' },
        ],
        professionals: ['IVAN','PEDRO','CARLOS'],
        form: {
            post_type: 'knowledge',
            title: '',
            description: '',
            sector: '',
            process_status: '',
            image_url: '',
            link: '',
            category: 'Automação',
            assigned_professional: '',
            is_urgent: 0,
            is_pinned: 0,
        },
        showForm: false,
        me: null,
        auth: { email: '', password: '' },

        async init() {
            await this.fetchMe();
            await this.fetchPosts();
            this.syncFlags();
            lucide.createIcons();
        },

        apiUrl(path) { return `api.php${path}`; },

        async api(path, options = {}) {
            const opts = {
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                ...options,
            };
            if (opts.body && typeof opts.body !== 'string') {
                opts.body = JSON.stringify(opts.body);
            }
            const res = await fetch(this.apiUrl(path), opts);
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw data;
            return data;
        },

        typeLabel(type) {
            return {
                knowledge: 'Conhecimento',
                sector_update: 'Avanço de Setor',
                next_visit: 'Próxima Visita',
                quick_solution: 'Solução Rápida',
            }[type] || type;
        },

        canDelete(post) {
            if (!this.me) return false;
            return this.me.role === 'admin' || Number(post.user_id) === Number(this.me.id);
        },

        syncFlags() {
            this.form.is_urgent = this.form.post_type === 'next_visit' ? 1 : 0;
            this.form.is_pinned = this.form.post_type === 'quick_solution' ? 1 : 0;
        },

        openForm() {
            if (!this.me) {
                alert('Faça login para publicar.');
                return;
            }
            this.showForm = true;
        },

        async fetchMe() {
            try {
                const res = await this.api('/auth/me');
                this.me = res.user;
            } catch (e) {
                this.me = null;
            }
        },

        async login() {
            try {
                const res = await this.api('/auth/login', { method: 'POST', body: this.auth });
                this.me = res.user;
                await this.fetchPosts();
            } catch (e) {
                alert(e.error || 'Erro ao fazer login');
            }
        },

        async register() {
            try {
                const res = await this.api('/auth/register', { method: 'POST', body: this.auth });
                this.me = res.user;
                await this.fetchPosts();
            } catch (e) {
                alert(e.error || 'Erro ao registrar');
            }
        },

        async logout() {
            await this.api('/auth/logout', { method: 'POST' }).catch(() => {});
            this.me = null;
        },

        async fetchPosts() {
            this.loading = true;
            try {
                const params = new URLSearchParams();
                if (this.search) params.set('q', this.search);
                if (this.category && this.category !== 'Todos') params.set('category', this.category);
                params.set('tab', this.tab);
                const res = await fetch(this.apiUrl('/posts') + '?' + params.toString());
                const data = await res.json();
                this.posts = (data.data || []).map(p => ({ ...p, showComments: false, comments: [], newComment: '' }));
            } catch (e) {
                alert('Erro ao carregar posts');
            } finally {
                this.loading = false;
            }
        },

        async submitPost() {
            this.syncFlags();
            try {
                const payload = { ...this.form };
                const res = await this.api('/posts', { method: 'POST', body: payload });
                this.posts.unshift({ ...res.data, showComments: false, comments: [], newComment: '' });
                this.showForm = false;
                this.form.title = '';
                this.form.description = '';
                this.form.sector = '';
                this.form.process_status = '';
                this.form.image_url = '';
                this.form.link = '';
                this.form.assigned_professional = '';
                alert('Publicação criada!');
            } catch (e) {
                const msg = e.errors ? Object.values(e.errors).join('\\n') : e.error;
                alert(msg || 'Erro ao publicar');
            }
        },

        async toggleLike(post) {
            if (!this.me) {
                alert('Faça login para curtir.');
                return;
            }
            try {
                const res = await this.api(`/posts/${post.id}/like`, { method: 'POST' });
                Object.assign(post, res.data, { showComments: post.showComments, comments: post.comments });
            } catch (e) {
                alert('Erro ao curtir');
            }
        },

        async loadComments(post) {
            if (post.comments && post.comments.length > 0) return;
            try {
                const res = await this.api(`/posts/${post.id}/comments`, { method: 'GET' });
                post.comments = res.data || [];
            } catch (e) {
                post.comments = [];
            }
        },

        async addComment(post) {
            if (!post.newComment || post.newComment.trim() === '') return;
            try {
                await this.api(`/posts/${post.id}/comments`, { method: 'POST', body: { content: post.newComment } });
                post.comments.push({
                    id: Date.now(),
                    content: post.newComment,
                    author_name: this.me.full_name,
                    author_email: this.me.email,
                    created_date: new Date().toISOString(),
                });
                post.newComment = '';
                post.comments_count += 1;
            } catch (e) {
                alert('Erro ao comentar');
            }
        },

        async deletePost(post) {
            if (!confirm('Deseja deletar este post?')) return;
            try {
                await this.api(`/posts/${post.id}`, { method: 'DELETE' });
                this.posts = this.posts.filter(p => p.id !== post.id);
            } catch (e) {
                alert(e.error || 'Erro ao deletar');
            }
        },

        async sharePost(post) {
            if (navigator.share) {
                try {
                    await navigator.share({ title: post.title, text: post.description, url: window.location.href });
                } catch (e) { /* ignore */ }
            } else {
                navigator.clipboard.writeText(post.title + ' - ' + (post.link || window.location.href));
                alert('Link copiado!');
            }
        },
    };
}
</script>
</body>
</html>
