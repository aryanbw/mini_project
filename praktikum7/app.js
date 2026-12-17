const { createApp, ref, reactive, onMounted } = Vue;

async function api(action, data = {}) {
    const response = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
        credentials: 'same-origin',
    });
    let result = {};
    try {
        result = await response.json();
    } catch (error) {
        throw new Error('Server tidak dapat dijangkau.');
    }
    if (!response.ok || result.success === false) {
        throw new Error(result.message || 'Terjadi kesalahan.');
    }
    return result;
}

const loginRoot = document.getElementById('login-app');
if (loginRoot) {
    createApp({
        setup() {
            const form = reactive({ username: '', password: '' });
            const busy = ref(false);
            const notice = ref('');
            const noticeType = ref('error');
            async function login() {
                busy.value = true;
                notice.value = '';
                try {
                    await api('login', form);
                    window.location.href = 'home.html';
                } catch (error) {
                    notice.value = error.message;
                    noticeType.value = 'error';
                } finally {
                    busy.value = false;
                }
            }
            function goRegister() {
                window.location.href = 'register.html';
            }
            onMounted(async () => {
                try {
                    const result = await api('session');
                    if (result.user) window.location.href = 'home.html';
                } catch (error) {}
            });
            return { form, busy, notice, noticeType, login, goRegister };
        },
    }).mount('#login-app');
}

const registerRoot = document.getElementById('register-app');
if (registerRoot) {
    createApp({
        setup() {
            const form = reactive({ username: '', password: '' });
            const busy = ref(false);
            const notice = ref('');
            const noticeType = ref('error');
            async function register() {
                busy.value = true;
                notice.value = '';
                try {
                    await api('register', form);
                    window.location.href = 'index.html';
                } catch (error) {
                    notice.value = error.message;
                    noticeType.value = 'error';
                } finally {
                    busy.value = false;
                }
            }
            function goBack() {
                window.location.href = 'index.html';
            }
            return { form, busy, notice, noticeType, register, goBack };
        },
    }).mount('#register-app');
}

const homeRoot = document.getElementById('home-app');
if (homeRoot) {
    createApp({
        setup() {
            const form = reactive({ username: '', password: '' });
            const busy = ref(false);
            const notice = ref('');
            const noticeType = ref('error');
            async function update() {
                busy.value = true;
                notice.value = '';
                try {
                    await api('update', form);
                    notice.value = 'Data berhasil diubah.';
                    noticeType.value = 'success';
                    form.password = '';
                } catch (error) {
                    notice.value = error.message;
                    noticeType.value = 'error';
                } finally {
                    busy.value = false;
                }
            }
            async function logout() {
                try {
                    await api('logout');
                } catch (error) {}
                window.location.href = 'index.html';
            }
            onMounted(async () => {
                try {
                    const result = await api('session');
                    if (!result.user) {
                        window.location.href = 'index.html';
                        return;
                    }
                    form.username = result.user.username;
                } catch (error) {
                    window.location.href = 'index.html';
                }
            });
            return { form, busy, notice, noticeType, update, logout };
        },
    }).mount('#home-app');
}
